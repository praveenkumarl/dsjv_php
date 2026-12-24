<?php
/*
 * Packages, payments, dashboard and report data. Every function takes the database
 * connection, so the tests can run them against a throwaway database.
 */

const BIZ_ROLE_CODES = array('ADMIN', 'SUPER');
// the old combined packages, and the code for a user who holds several
const BIZ_COMBO_CODES = array('BIRTHMATCH', 'BIRTHPANCH', 'BIRTHPANCHMATCH', 'BIRTHTHARA', 'JAMAMATCH', 'JAMABIRTH');
const BIZ_CUSTOM = 'CUSTOM';
// a single package is ticked for a user who has its main module
const BIZ_CORE_MODULE = array('MUHURTHAM' => 'guide', 'BIRTH' => 'birth', 'MATCH' => 'matching', 'PANCHANG' => 'panchang',
	'JAMAKOL' => 'jamakol', 'PRASANNAM' => 'prasannam', 'NUMEROLOGY' => 'numerology');
const BIZ_FOLLOWUP_STATUSES = array('Pending', 'Will Pay', 'No Reply', 'Switch Off', 'Not Interested');
const BIZ_SOW_DEFAULT = array('new' => 100, 'renewal' => 200);

function biz_db()
{
	static $db = null;
	if ($db === null) {
		require_once dirname(__DIR__) . '/db.php';
		$db = dbConnect('');
		$db->set_charset('utf8mb4');
	}
	return $db;
}

// Prepared statement: returns the rows of a SELECT, or the affected row count.
function biz_q($db, $sql, array $params = array())
{
	$statement = $db->prepare($sql);
	if ($params) {
		$values = array_values($params);
		$statement->bind_param(str_repeat('s', count($values)), ...$values);
	}
	$statement->execute();
	$result = $statement->get_result();
	$out = $result ? $result->fetch_all(MYSQLI_ASSOC) : $statement->affected_rows;
	$statement->close();
	return $out;
}

function biz_ready($db)
{
	return (bool)$db->query("SHOW TABLES LIKE 'pkg\\_followup'")->num_rows;
}

// Modules of one user's package and add-ons, or null when the database has no answer.
function biz_modules_for($db, $type, $phone = '')
{
	if (!biz_ready($db)) return null;
	$package = biz_q($db, 'SELECT all_modules FROM pkg_package WHERE code=?', array($type));
	if (!$package) return null;
	$sql = $package[0]['all_modules']
		? 'SELECT code FROM pkg_module ORDER BY sort_order'
		: 'SELECT m.code FROM pkg_module m WHERE m.code IN (SELECT module_code FROM pkg_package_module WHERE package_code=?
			UNION SELECT module_code FROM pkg_user_module WHERE phone=?) ORDER BY m.sort_order';
	return array_column(biz_q($db, $sql, $package[0]['all_modules'] ? array() : array($type, $phone)), 'code');
}

function biz_packages($db)
{
	$packages = array();
	foreach (biz_q($db, 'SELECT * FROM pkg_package ORDER BY sort_order, name_en') as $row) {
		$packages[$row['code']] = $row + array('modules' => array());
	}
	foreach (biz_q($db, 'SELECT * FROM pkg_package_module') as $row) {
		if (isset($packages[$row['package_code']])) $packages[$row['package_code']]['modules'][] = $row['module_code'];
	}
	return $packages;
}

// The fixed user types plus any package created in the app, for the user-type dropdowns.
function biz_type_list(array $defaults, $current = '')
{
	try {
		$db = biz_db();
		if (!biz_ready($db)) return $defaults;
		$packages = biz_packages($db);
		// packages no longer offered are listed only for the user who has one
		return array_values(array_filter(array_unique(array_merge($defaults, array_keys($packages))), function ($code) use ($packages, $current) {
			return $code === $current || !isset($packages[$code]) || $packages[$code]['active'];
		}));
	} catch (Throwable $error) {
		error_log('database: package list unavailable: ' . $error->getMessage());
		return $defaults;
	}
}

// Add-ons and profile are keyed by mobile number, so they follow a changed number.
function biz_rename_phone($db, $old, $new)
{
	if ($old === '' || $new === '' || $old === $new || !biz_ready($db)) return;
	biz_q($db, 'UPDATE IGNORE pkg_user_module SET phone=? WHERE phone=?', array($new, $old));
	biz_q($db, 'UPDATE IGNORE pkg_user_profile SET phone=? WHERE phone=?', array($new, $old));
}

function biz_groups($db) { return array_column(biz_q($db, 'SELECT name FROM pkg_group ORDER BY id'), 'name'); }

function biz_modules($db) { return array_column(biz_q($db, 'SELECT * FROM pkg_module ORDER BY sort_order'), null, 'code'); }
function biz_categories($db) { return array_column(biz_q($db, 'SELECT * FROM pkg_category ORDER BY sort_order'), null, 'code'); }

// [item_type][item_code][category] => array('new' => float|null, 'renewal' => float|null)
function biz_prices($db)
{
	$prices = array();
	foreach (biz_q($db, 'SELECT * FROM pkg_price') as $row) {
		$prices[$row['item_type']][$row['item_code']][$row['category_code']] = array(
			'new' => $row['new_price'] === null ? null : (float)$row['new_price'],
			'renewal' => $row['renewal_price'] === null ? null : (float)$row['renewal_price']);
	}
	return $prices;
}

// "" means not set; anything else must be a sensible amount
function biz_amount($value)
{
	$value = trim((string)$value);
	if ($value === '') return null;
	return is_numeric($value) && $value >= 0 && $value <= 1000000 ? round((float)$value, 2) : false;
}

function biz_save_prices($db, $itemType, $code, array $rows)
{
	foreach (biz_categories($db) as $category => $unused) {
		$new = biz_amount($rows[$category]['new'] ?? '');
		$renewal = biz_amount($rows[$category]['renewal'] ?? '');
		if ($new === false || $renewal === false) return 'Prices must be numbers of 0 or more.';
		biz_q($db, 'INSERT INTO pkg_price (item_type, item_code, category_code, new_price, renewal_price) VALUES (?,?,?,?,?)
			ON DUPLICATE KEY UPDATE new_price=VALUES(new_price), renewal_price=VALUES(renewal_price)',
			array($itemType, $code, $category, $new, $renewal));
	}
	return '';
}

// Creates or updates a package. Returns an error message, or "" when saved.
function biz_save_package($db, array $in, $isNew)
{
	$code = strtoupper(trim((string)($in['code'] ?? '')));
	$name = trim((string)($in['name_en'] ?? ''));
	$tamil = trim((string)($in['name_ta'] ?? '')) ?: $name;
	if (!preg_match('/^[A-Z][A-Z0-9_]{1,19}$/', $code) || $code === 'FREE') return 'The code needs 2 to 20 capital letters or digits, and cannot be FREE.';
	if ($name === '') return 'Enter the package name.';
	$existing = biz_packages($db)[$code] ?? null;
	if ($isNew && $existing) return "A package with the code $code already exists.";
	if (!$isNew && !$existing) return 'That package no longer exists.';
	$modules = array_values(array_intersect(array_keys(biz_modules($db)), (array)($in['modules'] ?? array())));
	$all = $existing ? (int)$existing['all_modules'] : 0;
	if (!$all && !$modules) return 'Tick at least one module.';
	$days = max(1, min(3660, (int)($in['duration_days'] ?? 365)));
	$active = empty($in['active']) ? 0 : 1;

	$db->begin_transaction();
	biz_q($db, 'INSERT INTO pkg_package (code, name_en, name_ta, active, duration_days, sort_order) VALUES (?,?,?,?,?,50)
		ON DUPLICATE KEY UPDATE name_en=VALUES(name_en), name_ta=VALUES(name_ta), active=VALUES(active), duration_days=VALUES(duration_days)',
		array($code, mb_substr($name, 0, 60), mb_substr($tamil, 0, 80), $active, $days));
	if (!$all) {
		biz_q($db, 'DELETE FROM pkg_package_module WHERE package_code=?', array($code));
		foreach ($modules as $module) biz_q($db, 'INSERT INTO pkg_package_module VALUES (?,?)', array($code, $module));
	}
	$error = biz_save_prices($db, 'package', $code, (array)($in['price'] ?? array()));
	if ($error !== '') { $db->rollback(); return $error; }
	$db->commit();
	return '';
}

function biz_delete_package($db, $code)
{
	$package = biz_packages($db)[$code] ?? null;
	if (!$package) return 'That package no longer exists.';
	if ($package['is_builtin']) return 'Built-in packages cannot be deleted. Untick "Offered" instead.';
	$used = biz_q($db, 'SELECT (SELECT COUNT(*) FROM user WHERE user_type=?) + (SELECT COUNT(*) FROM pkg_payment WHERE package_code=?) n', array($code, $code));
	if ($used[0]['n'] > 0) return 'Users or payments use this package. Untick "Offered" instead.';
	biz_q($db, 'DELETE FROM pkg_package_module WHERE package_code=?', array($code));
	biz_q($db, "DELETE FROM pkg_price WHERE item_type='package' AND item_code=?", array($code));
	biz_q($db, 'DELETE FROM pkg_package WHERE code=?', array($code));
	return '';
}

// The packages that can be ticked: single ones and any the admin created, not the old combinations.
function biz_choices(array $packages)
{
	return array_filter($packages, function ($p) {
		return $p['active'] && $p['code'] !== BIZ_CUSTOM && !in_array($p['code'], BIZ_COMBO_CODES, true);
	});
}

// What to tick for a user: the packages that make up what they have, and any modules left over.
function biz_selection($db, array $user)
{
	$packages = biz_packages($db);
	$code = $user['user_type'];
	if ($code === 'FREE') {
		// an expired member gets what they last paid for
		$code = biz_q($db, 'SELECT package_code FROM pkg_payment WHERE user_rowid=? AND cancelled=0 ORDER BY id DESC LIMIT 1', array((int)$user['rowid']))[0]['package_code'] ?? '';
	}
	if (!isset($packages[$code])) return array('packages' => array(), 'addons' => array());
	if ($packages[$code]['all_modules']) return array('packages' => array($code), 'addons' => array());
	$have = (array)biz_modules_for($db, $code, $user['phone']);
	$ticked = $covered = array();
	foreach (biz_choices($packages) as $key => $p) {
		if ($p['all_modules']) continue;
		$core = BIZ_CORE_MODULE[$key] ?? null;
		$fits = $core ? in_array($core, $have, true) : !array_diff($p['modules'], $have) && array_diff($p['modules'], $covered);
		if ($fits) {
			$ticked[] = $key;
			$covered = array_merge($covered, $p['modules']);
		}
	}
	return array('packages' => $ticked, 'addons' => array_values(array_diff($have, $covered)));
}

/*
 * Turns the ticks into what is stored and priced. One package alone keeps its own code;
 * several (or extra modules) become CUSTOM with the modules listed against the user.
 */
function biz_resolve(array $packages, array $modules, array $ticked, array $addons)
{
	$ticked = array_values(array_intersect(array_keys($packages), $ticked));
	foreach (array('ADMIN', 'SUPER', 'PAID') as $whole) {
		if (in_array($whole, $ticked, true)) return array('code' => $whole, 'packages' => array($whole), 'addons' => array(), 'modules' => array());
	}
	$covered = array();
	$all = false;
	foreach ($ticked as $code) {
		$covered = array_merge($covered, $packages[$code]['modules']);
		if ($packages[$code]['all_modules']) $all = $code;
	}
	if ($all) return array('code' => $all, 'packages' => array($all), 'addons' => array(), 'modules' => array());
	$addons = array_values(array_diff(array_intersect(array_keys($modules), $addons), $covered));
	if (!$ticked && !$addons) return null;
	$single = count($ticked) === 1 && !$addons;
	return array('code' => $single ? $ticked[0] : BIZ_CUSTOM, 'packages' => $ticked, 'addons' => $addons,
		'modules' => $single ? array() : array_values(array_intersect(array_keys($modules), array_merge($covered, $addons))));
}

// Price of several packages and add-ons together for one member category.
function biz_quote_all(array $prices, array $packages, array $addons, $category, $type)
{
	$items = array();
	foreach ($packages as $code) $items[] = array('package', $code);
	foreach ($addons as $code) $items[] = array('module', $code);
	$total = 0;
	$missing = array();
	foreach ($items as $item) {
		$price = $prices[$item[0]][$item[1]][$category][$type] ?? null;
		if ($price === null) $missing[] = $item[1];
		else $total += $price;
	}
	return array('total' => $total, 'missing' => $missing);
}

// Price of a package plus add-ons for one member category. Unset prices are listed, not guessed.
function biz_quote(array $prices, $package, array $addons, $category, $type)
{
	$items = array(array('package', $package));
	foreach ($addons as $module) $items[] = array('module', $module);
	$total = 0;
	$missing = array();
	foreach ($items as $item) {
		$price = $prices[$item[0]][$item[1]][$category][$type] ?? null;
		if ($price === null) $missing[] = $item[1];
		else $total += $price;
	}
	return array('total' => $total, 'missing' => $missing);
}

// SOW takes its share first; Mani and Praveen split the rest equally.
function biz_shares($amount, $sow)
{
	$sow = max(0, min((float)$amount, (float)$sow));
	$half = round(($amount - $sow) / 2, 2);
	return array('sow' => $sow, 'mani' => $half, 'praveen' => round($amount - $sow - $half, 2));
}

// A renewal paid early starts where the current subscription ends, so no days are lost.
function biz_valid_until($paidOn, $currentExpiry, $type, $days)
{
	$from = $paidOn;
	if ($type === 'renewal' && $currentExpiry && $currentExpiry > $paidOn) $from = $currentExpiry;
	return date('Y-m-d', strtotime($from . ' +' . (int)$days . ' days'));
}

function biz_date($value)
{
	$date = DateTime::createFromFormat('!Y-m-d', (string)$value);
	return $date && $date->format('Y-m-d') === $value;
}

function biz_user_sql()
{
	return 'SELECT u.rowid, u.name, u.phone, u.imei, u.place, u.tz, u.user_type, u.registered_date, t.expiry_date,
		p.category_code, p.gender, p.w_group FROM user u
		LEFT JOIN user_trial t ON t.imei = u.imei LEFT JOIN pkg_user_profile p ON p.phone = CONVERT(u.phone USING utf8mb4) COLLATE utf8mb4_general_ci';
}

function biz_user($db, $rowid)
{
	$rows = biz_q($db, biz_user_sql() . ' WHERE u.rowid=?', array((int)$rowid));
	if (!$rows) return null;
	$rows[0]['addons'] = array_column(biz_q($db, 'SELECT module_code FROM pkg_user_module WHERE phone=?', array($rows[0]['phone'])), 'module_code');
	return $rows[0];
}

function biz_find_users($db, $term)
{
	$like = '%' . addcslashes(trim($term), '%_\\') . '%';
	return biz_q($db, biz_user_sql() . ' WHERE u.name LIKE ? OR u.phone LIKE ? OR u.rowid=? ORDER BY u.registered_date DESC LIMIT 25',
		array($like, $like, ctype_digit(trim($term)) ? (int)$term : 0));
}

/*
 * Records a payment and gives the user what was paid for. A user who is not in the
 * system yet is created (needs the device key). Returns array('id' => n) or array('error' => text).
 */
function biz_record_payment($db, array $in, $actorPhone, $actorRole)
{
	$fail = function ($text) { return array('error' => $text); };
	$packages = biz_packages($db);
	$modules = biz_modules($db);
	$categories = biz_categories($db);

	$ticked = array_map('strval', (array)($in['packages'] ?? $in['package'] ?? array()));
	// only offered packages can be bought
	$pick = biz_resolve(array_filter($packages, function ($p) { return $p['active']; }), $modules, $ticked, (array)($in['addons'] ?? array()));
	if (!$pick) return $fail('Tick at least one package.');
	$code = $pick['code'];
	$type = ($in['pay_type'] ?? '') === 'renewal' ? 'renewal' : 'new';
	$category = (string)($in['category'] ?? '');
	// a one-tap renewal of a member who has no category yet records it blank
	if (!isset($categories[$category]) && !($category === '' && !empty($in['quick']))) return $fail('Choose the member category.');
	$amount = biz_amount($in['amount'] ?? '');
	if ($amount === null || $amount === false) return $fail('Enter the amount received (0 if free).');
	$sow = biz_amount($in['sow'] ?? '');
	if ($sow === false) return $fail('The SOW share must be a number.');
	if ($sow === null) $sow = min($amount, BIZ_SOW_DEFAULT[$type]);
	if ($sow > $amount) return $fail('The SOW share cannot be more than the amount.');
	$paidOn = (string)($in['paid_on'] ?? '');
	if (!biz_date($paidOn)) return $fail('Enter the payment date.');
	$days = 0;
	foreach ($pick['packages'] as $one) $days = max($days, (int)$packages[$one]['duration_days']);
	$days = $days ?: 365;

	$rowid = (int)($in['rowid'] ?? 0);
	$user = $rowid ? biz_user($db, $rowid) : null;
	if ($rowid && !$user) return $fail('That user no longer exists.');
	// only an admin may hand out, or touch, the two staff roles
	if ($actorRole !== 'ADMIN' && (in_array($code, BIZ_ROLE_CODES, true) || ($user && $user['user_type'] === 'ADMIN'))) {
		return $fail('Only an admin can change admin or super user accounts.');
	}

	$name = $user ? $user['name'] : mb_substr(trim((string)($in['name'] ?? '')), 0, 48);
	$phone = $user ? $user['phone'] : preg_replace('/[\s\-]/', '', (string)($in['phone'] ?? ''));
	$place = mb_substr(trim((string)($in['place'] ?? ($user['place'] ?? ''))), 0, 20);
	$gender = in_array($in['gender'] ?? '', array('Male', 'Female'), true) ? $in['gender'] : '';
	$group = mb_substr(trim((string)($in['w_group'] ?? '')), 0, 30);
	$note = mb_substr(trim((string)($in['note'] ?? '')), 0, 200);

	$previousType = $user ? $user['user_type'] : 'FREE';
	$previousExpiry = $user ? $user['expiry_date'] : null;

	$db->begin_transaction();
	try {
		if (!$user) {
			$key = trim((string)($in['device_key'] ?? ''));
			$zone = in_array($in['tz'] ?? '', DateTimeZone::listIdentifiers(), true) ? $in['tz'] : 'Asia/Kolkata';
			if ($name === '') throw new DomainException('Enter the name.');
			if (!preg_match('/^\+?\d{8,15}$/', $phone)) throw new DomainException('Enter the mobile number (8 to 15 digits).');
			if ($key === '' || strlen($key) > 48) throw new DomainException('Enter the device key from the user\'s Help screen (up to 48 characters).');
			if (biz_q($db, 'SELECT 1 FROM user WHERE phone=? OR imei=?', array($phone, $key))) {
				throw new DomainException('This mobile number or device key is already registered. Find the user above and record the payment there.');
			}
			$seconds = (new DateTime('now', new DateTimeZone($zone)))->getOffset();
			$offset = ($seconds < 0 ? '-' : '') . gmdate('H:i:s', abs($seconds));
			biz_q($db, "INSERT INTO user (name, phone, pass, imei, place, tz, GMT_offset, GMT_offset_dsl, last_login, user_type, registered_date)
				VALUES (?,?,'mobile user',?,?,?,?,?,NULL,?,CONVERT_TZ(LOCALTIMESTAMP(),'+00:00','+05:30'))",
				array($name, $phone, $key, $place, $zone, $offset, $offset, $code));
			$rowid = (int)biz_q($db, 'SELECT rowid FROM user WHERE imei=?', array($key))[0]['rowid'];
			$user = biz_user($db, $rowid);
			$currentExpiry = null;
		} else {
			$currentExpiry = $user['user_type'] === 'FREE' ? null : $user['expiry_date'];
			biz_q($db, 'UPDATE user SET user_type=?, place=? WHERE rowid=?', array($code, $place, $rowid));
		}

		$validUntil = (string)($in['valid_until'] ?? '');
		if (!biz_date($validUntil)) $validUntil = biz_valid_until($paidOn, $currentExpiry, $type, $days);
		if ($validUntil <= $paidOn) throw new DomainException('"Valid until" must be after the payment date.');

		if (biz_q($db, 'SELECT 1 FROM user_trial WHERE imei=?', array($user['imei']))) {
			biz_q($db, 'UPDATE user_trial SET expiry_date=? WHERE imei=?', array($validUntil, $user['imei']));
		} else {
			biz_q($db, 'INSERT INTO user_trial (phone, imei, expiry_date) VALUES (?,?,?)', array($phone, $user['imei'], $validUntil));
		}
		biz_q($db, 'DELETE FROM pkg_user_module WHERE phone=?', array($phone));
		foreach ($pick['modules'] as $module) biz_q($db, 'INSERT INTO pkg_user_module VALUES (?,?)', array($phone, $module));
		if ($group !== '') biz_q($db, 'INSERT IGNORE INTO pkg_group (name) VALUES (?)', array($group));
		biz_q($db, 'REPLACE INTO pkg_user_profile (phone, category_code, gender, w_group) VALUES (?,?,?,?)', array($phone, $category, $gender, $group));

		$share = biz_shares($amount, $sow);
		$packageNames = implode(' + ', array_map(function ($one) use ($packages) { return $packages[$one]['name_en']; }, $pick['packages'])) ?: 'Modules only';
		$addonNames = implode(', ', array_map(function ($module) use ($modules) { return $modules[$module]['name_en']; }, $pick['addons']));
		biz_q($db, 'INSERT INTO pkg_payment (user_rowid, phone, name, gender, place, package_code, package_name, addons, category_name,
			pay_type, amount, sow_share, mani_share, praveen_share, paid_on, valid_until, w_group, note, created_by, previous_type, previous_expiry)
			VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
			array($rowid, $phone, $name, $gender, $place, $code, mb_substr($packageNames, 0, 200), mb_substr($addonNames, 0, 200), $categories[$category]['name'] ?? '',
				$type, $amount, $share['sow'], $share['mani'], $share['praveen'], $paidOn, $validUntil, $group, $note, $actorPhone, $previousType, $previousExpiry));
		$id = $db->insert_id;
		$db->commit();
		return array('id' => $id, 'valid_until' => $validUntil);
	} catch (DomainException $error) {
		$db->rollback();
		return $fail($error->getMessage());
	} catch (Exception $error) {
		$db->rollback();
		error_log('database: payment not saved: ' . $error->getMessage());
		return $fail('The payment could not be saved. Nothing was changed.');
	}
}

/*
 * A mistaken entry is kept but left out of every total. If it is the user's latest payment,
 * their package and expiry date go back to what they were before it.
 */
function biz_cancel_payment($db, $id, $actorRole = 'ADMIN')
{
	$payment = biz_q($db, 'SELECT * FROM pkg_payment WHERE id=? AND cancelled=0', array((int)$id))[0] ?? null;
	if (!$payment) return false;
	$user = biz_user($db, $payment['user_rowid']);
	if ($actorRole !== 'ADMIN' && ($payment['package_code'] === 'ADMIN' || ($user && $user['user_type'] === 'ADMIN'))) return false;
	$db->begin_transaction();
	biz_q($db, 'UPDATE pkg_payment SET cancelled=1 WHERE id=?', array((int)$id));
	$later = biz_q($db, 'SELECT 1 FROM pkg_payment WHERE user_rowid=? AND cancelled=0 AND id>?', array($payment['user_rowid'], (int)$id));
	if ($user && !$later && $payment['previous_type'] !== '') {
		biz_q($db, 'UPDATE user SET user_type=? WHERE rowid=?', array($payment['previous_type'], $payment['user_rowid']));
		// someone with no earlier date ends on the day they were entered
		biz_q($db, 'UPDATE user_trial SET expiry_date=? WHERE imei=?', array($payment['previous_expiry'] ?: $payment['paid_on'], $user['imei']));
	}
	$db->commit();
	return true;
}

// The price to renew what the user already has, or null when it needs the full form.
function biz_renewal_offer($db, $rowid)
{
	$user = biz_user($db, $rowid);
	if (!$user || in_array($user['user_type'], BIZ_ROLE_CODES, true)) return null;
	$packages = biz_packages($db);
	$have = biz_selection($db, $user);
	$pick = biz_resolve(array_filter($packages, function ($p) { return $p['active']; }), biz_modules($db), $have['packages'], $have['addons']);
	if (!$pick || in_array($pick['code'], BIZ_ROLE_CODES, true)) return null;
	$prices = biz_prices($db);
	$category = (string)$user['category_code'];
	// without a category the price is only certain when every category pays the same
	$totals = array();
	foreach ($category !== '' ? array($category) : array_keys(biz_categories($db)) as $one) {
		$quote = biz_quote_all($prices, $pick['packages'], $pick['addons'], $one, 'renewal');
		if ($quote['missing']) return null;
		$totals[] = $quote['total'];
	}
	if (count(array_unique($totals)) !== 1) return null;
	$names = implode(' + ', array_map(function ($code) use ($packages) { return $packages[$code]['name_en']; }, $pick['packages']));
	return array('user' => $user, 'packages' => $pick['packages'], 'name' => $names, 'addons' => $pick['addons'], 'amount' => $totals[0]);
}

// One tap: same package and add-ons, listed renewal price, paid today.
function biz_renew($db, $rowid, $actorPhone, $actorRole, $today = null)
{
	$today = $today ?: date('Y-m-d');
	$offer = biz_renewal_offer($db, $rowid);
	if (!$offer) return array('error' => 'There is no fixed renewal price for this user. Use the form to choose it.');
	// guards against a double tap
	if (biz_q($db, "SELECT 1 FROM pkg_payment WHERE user_rowid=? AND cancelled=0 AND pay_type='renewal' AND paid_on=?", array((int)$rowid, $today))) {
		return array('error' => 'This user has already been renewed today.');
	}
	$user = $offer['user'];
	return biz_record_payment($db, array('rowid' => $rowid, 'packages' => $offer['packages'], 'addons' => $offer['addons'], 'pay_type' => 'renewal',
		'category' => (string)$user['category_code'], 'amount' => (string)$offer['amount'], 'sow' => '', 'paid_on' => $today,
		'gender' => (string)$user['gender'], 'w_group' => (string)$user['w_group'], 'quick' => 1), $actorPhone, $actorRole);
}

// Paying users whose subscription ends in the period, with the follow-up noted against it.
function biz_due($db, $from, $to)
{
	return biz_q($db, "SELECT u.rowid, u.name, u.phone, u.place, u.user_type, t.expiry_date, p.category_code, p.gender, p.w_group,
			COALESCE(f.status,'Pending') status, COALESCE(f.note,'') note
		FROM user u JOIN user_trial t ON t.imei=u.imei LEFT JOIN pkg_user_profile p ON p.phone = CONVERT(u.phone USING utf8mb4) COLLATE utf8mb4_general_ci
		LEFT JOIN pkg_followup f ON f.user_rowid=u.rowid AND f.due_date=t.expiry_date
		WHERE t.expiry_date BETWEEN ? AND ? AND u.user_type NOT IN ('ADMIN','SUPER') AND (u.user_type<>'FREE' OR f.user_rowid IS NOT NULL)
			-- paid already: a payment runs well past this date has paid, even if the date was not updated
			AND NOT EXISTS (SELECT 1 FROM pkg_payment x WHERE x.user_rowid=u.rowid AND x.cancelled=0 AND x.valid_until>DATE_ADD(t.expiry_date, INTERVAL 30 DAY))
		ORDER BY t.expiry_date, u.name", array($from, $to));
}

function biz_save_followup($db, $rowid, $dueDate, $status, $note, $actorPhone)
{
	if (!biz_date($dueDate) || !in_array($status, BIZ_FOLLOWUP_STATUSES, true) || !biz_user($db, $rowid)) return false;
	biz_q($db, 'INSERT INTO pkg_followup (user_rowid, due_date, status, note, updated_by) VALUES (?,?,?,?,?)
		ON DUPLICATE KEY UPDATE status=VALUES(status), note=VALUES(note), updated_by=VALUES(updated_by)',
		array((int)$rowid, $dueDate, $status, mb_substr(trim($note), 0, 200), $actorPhone));
	return true;
}

function biz_dashboard($db, $today)
{
	$users = biz_q($db, "SELECT COUNT(*) total,
			COALESCE(SUM(u.user_type<>'FREE' AND t.expiry_date>=?),0) active,
			COALESCE(SUM(u.user_type='FREE'),0) free,
			COALESCE(SUM(u.user_type<>'FREE' AND t.expiry_date<?),0) expired,
			COALESCE(SUM(u.user_type NOT IN ('FREE','ADMIN','SUPER') AND t.expiry_date BETWEEN ? AND DATE_ADD(?, INTERVAL 30 DAY)),0) due
		FROM user u LEFT JOIN user_trial t ON t.imei=u.imei", array($today, $today, $today, $today))[0];
	$money = biz_q($db, "SELECT COALESCE(SUM(amount),0) year_amount,
			COALESCE(SUM(IF(paid_on>=DATE_FORMAT(?,'%Y-%m-01'),amount,0)),0) month_amount,
			COALESCE(SUM(sow_share),0) sow, COALESCE(SUM(mani_share),0) mani, COALESCE(SUM(praveen_share),0) praveen
		FROM pkg_payment WHERE cancelled=0 AND paid_on BETWEEN DATE_FORMAT(?,'%Y-01-01') AND ?", array($today, $today, $today))[0];

	$since = date('Y-m-01', strtotime(substr($today, 0, 7) . '-01 -11 months'));
	$months = array();
	for ($i = 0; $i < 12; $i++) $months[date('Y-m', strtotime("$since +$i months"))] = 0;
	$registered = $revenue = $months;
	foreach (biz_q($db, "SELECT DATE_FORMAT(registered_date,'%Y-%m') m, COUNT(*) n FROM user WHERE registered_date>=? GROUP BY m", array($since)) as $row) {
		if (isset($registered[$row['m']])) $registered[$row['m']] = (int)$row['n'];
	}
	foreach (biz_q($db, "SELECT DATE_FORMAT(paid_on,'%Y-%m') m, SUM(amount) n FROM pkg_payment WHERE cancelled=0 AND paid_on>=? GROUP BY m", array($since)) as $row) {
		if (isset($revenue[$row['m']])) $revenue[$row['m']] = (float)$row['n'];
	}

	// activity_log is large: both queries stay inside its time index
	$from = date('Y-m-d', strtotime("$today -29 days"));
	$daily = array();
	for ($i = 0; $i < 30; $i++) $daily[date('Y-m-d', strtotime("$from +$i days"))] = 0;
	foreach (biz_q($db, 'SELECT DATE(activity_time) d, COUNT(DISTINCT phone) n FROM activity_log WHERE activity_time>=? GROUP BY d', array($from)) as $row) {
		if (isset($daily[$row['d']])) $daily[$row['d']] = (int)$row['n'];
	}
	$usage = biz_q($db, "SELECT SUBSTRING_INDEX(activity,'|',1) name, COUNT(*) n, COUNT(DISTINCT phone) people
		FROM activity_log WHERE activity_time>=? GROUP BY name ORDER BY n DESC LIMIT 10", array($from));

	return array(
		'users' => $users, 'money' => $money, 'registered' => $registered, 'revenue' => $revenue, 'daily' => $daily, 'usage' => $usage,
		'packages' => biz_q($db, 'SELECT COALESCE(p.name_en,u.user_type) name, COUNT(*) n FROM user u LEFT JOIN pkg_package p ON p.code=CONVERT(u.user_type USING utf8mb4) COLLATE utf8mb4_unicode_ci
			GROUP BY name ORDER BY n DESC'),
		'due' => biz_due($db, $today, date('Y-m-d', strtotime("$today +30 days"))),
		'recent' => biz_q($db, 'SELECT * FROM pkg_payment ORDER BY id DESC LIMIT 15'));
}

/*
 * One description of each report, used by the screen, the PDF and the Excel file.
 * Returns sheets: name, columns, rows, sum (column indexes to total).
 */
function biz_report($db, $kind, $year)
{
	$kind = $kind === 'renewal' ? 'renewal' : 'new';
	$year = (int)$year;
	$payments = biz_q($db, 'SELECT * FROM pkg_payment WHERE cancelled=0 AND pay_type=? AND paid_on BETWEEN ? AND ? ORDER BY paid_on, id',
		array($kind, "$year-01-01", "$year-12-31"));
	$day = function ($value) { return $value ? date('d-M-Y', strtotime($value)) : ''; };
	$columns = array('MONTH', 'SL. No.', 'APP ROW ID', 'NAME', 'GENDER', 'PLACE', 'MOBILE NUM', 'CATEGORY', 'PACKAGE', 'ADD-ONS', 'AMOUNT',
		$kind === 'new' ? 'REGISTRATION DATE' : 'RENEWAL DATE', $kind === 'new' ? 'RENEWAL DUE' : 'NEXT RENEWAL DATE',
		'STATUS', 'SOW Share', 'MANI Sir Share', 'PRAVEEN Sir Share', 'W.GROUP');

	$byMonth = array_fill(1, 12, array());
	foreach ($payments as $p) {
		$byMonth[(int)substr($p['paid_on'], 5, 2)][] = array(null, null, (int)$p['user_rowid'], $p['name'], $p['gender'], $p['place'], $p['phone'],
			$p['category_name'], $p['package_name'], $p['addons'], (float)$p['amount'], $day($p['paid_on']), $day($p['valid_until']),
			$kind === 'new' ? 'Activated' : 'Extended', (float)$p['sow_share'], (float)$p['mani_share'], (float)$p['praveen_share'], $p['w_group']);
	}
	// the renewal book also lists who was due and has not paid
	if ($kind === 'renewal') {
		$categories = biz_categories($db);
		$packages = biz_packages($db);
		foreach (biz_due($db, "$year-01-01", "$year-12-31") as $d) {
			$byMonth[(int)substr($d['expiry_date'], 5, 2)][] = array(null, null, (int)$d['rowid'], $d['name'], (string)$d['gender'], (string)$d['place'], $d['phone'],
				$categories[$d['category_code']]['name'] ?? '', $packages[$d['user_type']]['name_en'] ?? $d['user_type'], '', 0.0,
				'Due ' . $day($d['expiry_date']), '', $d['status'], 0.0, 0.0, 0.0, (string)$d['w_group']);
		}
	}

	$money = array(10, 14, 15, 16);
	$summary = array();
	$register = array();
	$sheets = array();
	for ($month = 1; $month <= 12; $month++) {
		$label = strtoupper(date('F', mktime(0, 0, 0, $month, 1, 2000)));
		$rows = $byMonth[$month];
		$totals = array_fill_keys($money, 0.0);
		$paid = 0;
		foreach ($rows as $i => &$row) {
			$row[0] = $label;
			$row[1] = $i + 1;
			foreach ($money as $column) $totals[$column] += $row[$column];
			if (in_array($row[13], array('Activated', 'Extended'), true)) $paid++;
		}
		unset($row);
		$summary[] = array_merge(array($label, $paid), $kind === 'renewal' ? array(count($rows) - $paid) : array(), array_values($totals));
		$register = array_merge($register, $rows);
		if ($kind === 'renewal' && $rows) {
			$sheets[] = array('name' => substr($label, 0, 3) . " $year", 'columns' => $columns, 'rows' => $rows, 'sum' => $money);
		}
	}
	$head = array_merge(array('MONTH', $kind === 'new' ? 'NEW SUBSCRIPTIONS' : 'RENEWED'), $kind === 'renewal' ? array('NOT YET RENEWED') : array(),
		array('AMOUNT', 'SOW Share', 'MANI Sir Share', 'PRAVEEN Sir Share'));
	$first = array('name' => "Summary $year", 'columns' => $head, 'rows' => $summary, 'sum' => range(1, count($head) - 1));
	if ($kind === 'new') $sheets = array(array('name' => "Subscriptions $year", 'columns' => $columns, 'rows' => $register, 'sum' => $money));

	$breakdown = array();
	foreach ($payments as $p) {
		$key = $p['package_name'] . "\0" . $p['category_name'];
		if (!isset($breakdown[$key])) $breakdown[$key] = array($p['package_name'], $p['category_name'], 0, 0.0);
		$breakdown[$key][2]++;
		$breakdown[$key][3] += (float)$p['amount'];
	}
	ksort($breakdown);
	$second = array('name' => 'By package', 'columns' => array('PACKAGE', 'CATEGORY', 'COUNT', 'AMOUNT'), 'rows' => array_values($breakdown), 'sum' => array(2, 3));
	return array_merge(array($first, $second), $sheets);
}
