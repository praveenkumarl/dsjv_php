<?php
/*
 * A new member signing up from the app: what they can buy, the request they send after
 * paying by UPI, and the admin's approval. No user is created until an admin approves.
 */
require_once __DIR__ . '/upi.php';

// committee categories are given by an admin, never chosen by the person signing up
const SIGNUP_CATEGORIES = array('STUDENT' => 'DSJV மாணவர் / DSJV Student', 'OUTSIDER' => 'மற்றவர் / Others');
const SIGNUP_WAITING_LIMIT = 200; // the page needs no sign-in, so the queue is capped

function signup_ready($db)
{
	return upi_ready($db) && (bool)$db->query("SHOW TABLES LIKE 'pkg\\_signup'")->num_rows;
}

// Sign-up is offered only when there is somewhere for the money to go.
function signup_open($db)
{
	return signup_ready($db) && upi_setting($db, 'upi_id') !== '';
}

function signup_valid_key($key)
{
	return is_string($key) && (bool)preg_match('/^[A-Za-z0-9._\-]{8,48}$/', $key);
}

function signup_registered($db, $key)
{
	return (bool)biz_q($db, 'SELECT 1 FROM user WHERE imei=?', array($key));
}

// Packages with a new-member price: array(code => array('name' => , 'price' => array(category => amount)))
function signup_offers($db)
{
	$prices = biz_prices($db);
	$offers = array();
	foreach (biz_choices(biz_packages($db)) as $code => $package) {
		if (in_array($code, BIZ_ROLE_CODES, true)) continue;
		$price = array();
		foreach (SIGNUP_CATEGORIES as $category => $unused) {
			$value = $prices['package'][$code][$category]['new'] ?? null;
			if ($value !== null && $value > 0) $price[$category] = $value;
		}
		if ($price) $offers[$code] = array('name' => $package['name_ta'] . ' / ' . $package['name_en'], 'all' => (int)$package['all_modules'], 'price' => $price);
	}
	return $offers;
}

function signup_last($db, $key)
{
	return biz_q($db, 'SELECT * FROM pkg_signup WHERE device_key=? ORDER BY id DESC LIMIT 1', array($key))[0] ?? null;
}

// The amount is worked out here, never taken from the page.
function signup_submit($db, $key, array $in)
{
	$fail = function ($code) { return array('error' => $code); };
	if (!signup_valid_key($key) || signup_registered($db, $key)) return $fail('device');
	$name = mb_substr(trim((string)($in['name'] ?? '')), 0, 48);
	$phone = preg_replace('/[\s\-]/', '', (string)($in['phone'] ?? ''));
	$place = mb_substr(trim((string)($in['place'] ?? '')), 0, 20);
	$category = (string)($in['category'] ?? '');
	$utr = preg_replace('/\s+/', '', (string)($in['utr'] ?? ''));
	if ($name === '') return $fail('name');
	if (!preg_match('/^\d{10}$/', $phone)) return $fail('phone');
	if (!isset(SIGNUP_CATEGORIES[$category])) return $fail('category');

	$offers = signup_offers($db);
	$ticked = array_values(array_intersect(array_keys($offers), array_map('strval', (array)($in['packages'] ?? array()))));
	$pick = $ticked ? biz_resolve(biz_packages($db), biz_modules($db), $ticked, array()) : null;
	if (!$pick) return $fail('package');
	$quote = biz_quote_all(biz_prices($db), $pick['packages'], array(), $category, 'new');
	if ($quote['missing'] || $quote['total'] <= 0) return $fail('package');
	if (!preg_match('/^\d{12}$/', $utr)) return $fail('utr');

	// the number may already belong to someone, typed with or without the country code
	if (biz_q($db, 'SELECT 1 FROM user WHERE RIGHT(phone,10)=?', array($phone))) return $fail('registered');
	if (biz_q($db, 'SELECT 1 FROM pkg_request WHERE utr_live=? UNION SELECT 1 FROM pkg_signup WHERE utr_live=?', array($utr, $utr))) return $fail('used');
	if (biz_q($db, 'SELECT 1 FROM pkg_signup WHERE device_live=? OR phone_live=?', array($key, $phone))) return $fail('waiting');
	if (biz_q($db, "SELECT COUNT(*) n FROM pkg_signup WHERE status='sent'")[0]['n'] >= SIGNUP_WAITING_LIMIT) return $fail('busy');

	$packages = biz_packages($db);
	$names = implode(' + ', array_map(function ($code) use ($packages) { return $packages[$code]['name_en']; }, $pick['packages']));
	try {
		biz_q($db, 'INSERT INTO pkg_signup (device_key, phone, name, place, packages, package_name, category_code, amount, utr, utr_live, device_live, phone_live, created_at)
			VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array($key, $phone, $name, $place, implode(',', $pick['packages']), mb_substr($names, 0, 200),
			$category, $quote['total'], $utr, $utr, $key, $phone, upi_now()));
	} catch (mysqli_sql_exception $error) {
		if ($error->getCode() === 1062) return $fail('waiting');
		throw $error;
	}
	return array('id' => $db->insert_id);
}

function signup_pending($db)
{
	return signup_ready($db) ? biz_q($db, "SELECT * FROM pkg_signup WHERE status='sent' ORDER BY id") : array();
}

// Creates the user and records the payment. Claimed first, so two taps cannot do it twice.
function signup_approve($db, $id, $actorPhone, $actorRole)
{
	if (!biz_q($db, "UPDATE pkg_signup SET status='working' WHERE id=? AND status='sent'", array((int)$id))) {
		return array('error' => 'This request has already been dealt with.');
	}
	$release = function () use ($db, $id) { biz_q($db, "UPDATE pkg_signup SET status='sent' WHERE id=? AND status='working'", array((int)$id)); };
	try {
		$request = biz_q($db, 'SELECT * FROM pkg_signup WHERE id=?', array((int)$id))[0];
		$result = biz_record_payment($db, array('packages' => explode(',', $request['packages']), 'pay_type' => 'new', 'category' => $request['category_code'],
			'amount' => (string)(float)$request['amount'], 'sow' => '', 'paid_on' => substr($request['created_at'], 0, 10), 'name' => $request['name'],
			'phone' => $request['phone'], 'place' => $request['place'], 'device_key' => $request['device_key'], 'note' => 'UPI ref ' . $request['utr']), $actorPhone, $actorRole);
	} catch (Exception $error) {
		$release();
		throw $error;
	}
	if (isset($result['error'])) {
		$release();
		return $result;
	}
	// the user now exists, so the device and number need no holding; the reference stays used
	biz_q($db, "UPDATE pkg_signup SET status='approved', device_live=NULL, phone_live=NULL, payment_id=?, decided_at=?, decided_by=? WHERE id=?",
		array($result['id'], upi_now(), $actorPhone, (int)$id));
	return $result;
}

function signup_reject($db, $id, $reason, $actorPhone)
{
	return (bool)biz_q($db, "UPDATE pkg_signup SET status='rejected', utr_live=NULL, device_live=NULL, phone_live=NULL, reason=?, decided_at=?, decided_by=?
		WHERE id=? AND status='sent'", array(mb_substr(trim((string)$reason), 0, 200), upi_now(), $actorPhone, (int)$id));
}
