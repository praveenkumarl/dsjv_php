<?php
/*
 * Renewal by UPI without a payment gateway: a signed link for the member, the request they
 * send after paying, and the admin's approval. Nothing is activated until an admin approves.
 */
require_once __DIR__ . '/business.php';

const UPI_LINK_DAYS = 45;

function upi_now() { return (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s'); }

function upi_ready($db)
{
	return biz_ready($db) && (bool)$db->query("SHOW TABLES LIKE 'pkg\\_request'")->num_rows;
}

function upi_setting($db, $name)
{
	return biz_q($db, 'SELECT value FROM pkg_setting WHERE name=?', array($name))[0]['value'] ?? '';
}

// Where the money goes. Only an admin reaches this.
function upi_save_account($db, $upiId, $payee)
{
	$upiId = trim((string)$upiId);
	$payee = mb_substr(trim((string)$payee), 0, 50);
	if (!preg_match('/^[A-Za-z0-9._\-]{2,}@[A-Za-z][A-Za-z0-9.\-]+$/', $upiId)) return 'Enter the UPI ID as it appears in GPay, such as name@okbank.';
	if ($payee === '') return 'Enter the name that shows when someone pays.';
	biz_q($db, "REPLACE INTO pkg_setting (name, value) VALUES ('upi_id', ?), ('upi_name', ?)", array($upiId, $payee));
	return '';
}

function upi_secret($db)
{
	$secret = upi_setting($db, 'link_secret');
	if ($secret === '') {
		biz_q($db, "INSERT IGNORE INTO pkg_setting (name, value) VALUES ('link_secret', ?)", array(bin2hex(random_bytes(32))));
		$secret = upi_setting($db, 'link_secret');
	}
	return $secret;
}

function upi_sign($db, array $user, $expires)
{
	return substr(hash_hmac('sha256', $user['rowid'] . '|' . $expires . '|' . $user['imei'], upi_secret($db)), 0, 32);
}

// The query part of a member's own renewal link.
function upi_link_query($db, array $user, $expires = null)
{
	$expires = $expires ?: date('Ymd', strtotime('+' . UPI_LINK_DAYS . ' days'));
	return 'r=' . (int)$user['rowid'] . '&e=' . $expires . '&s=' . upi_sign($db, $user, $expires);
}

// The member a link belongs to, or null when it was altered or is too old.
function upi_link_user($db, $rowid, $expires, $sign)
{
	if (!preg_match('/^\d{8}$/', (string)$expires) || $expires < date('Ymd') || !is_string($sign)) return null;
	$user = biz_user($db, (int)$rowid);
	return $user && hash_equals(upi_sign($db, $user, $expires), $sign) ? $user : null;
}

// What an app on the phone opens: the payee and amount already filled in.
function upi_pay_url($db, $amount, $rowid)
{
	$parts = array('pa' => upi_setting($db, 'upi_id'), 'pn' => upi_setting($db, 'upi_name'), 'am' => number_format($amount, 2, '.', ''),
		'cu' => 'INR', 'tn' => 'DSJV renewal ' . (int)$rowid);
	$pairs = array();
	foreach ($parts as $key => $value) $pairs[] = $key . '=' . str_replace('%40', '@', rawurlencode($value));
	return 'upi://pay?' . implode('&', $pairs);
}

function upi_last_request($db, $rowid)
{
	return biz_q($db, 'SELECT * FROM pkg_request WHERE user_rowid=? ORDER BY id DESC LIMIT 1', array((int)$rowid))[0] ?? null;
}

// The member says they have paid. The price is worked out here, never taken from the page.
function upi_submit($db, $rowid, $utr)
{
	$fail = function ($code) { return array('error' => $code); };
	$utr = preg_replace('/\s+/', '', (string)$utr);
	if (!preg_match('/^\d{12}$/', $utr)) return $fail('utr');
	$offer = biz_renewal_offer($db, $rowid);
	if (!$offer) return $fail('price');
	$last = upi_last_request($db, $rowid);
	if ($last && in_array($last['status'], array('sent', 'working'), true)) return $fail('waiting');
	if (biz_q($db, 'SELECT 1 FROM pkg_request WHERE utr_live=?', array($utr))) return $fail('used');
	// a new member may already have sent the same payment
	if ($db->query("SHOW TABLES LIKE 'pkg\\_signup'")->num_rows && biz_q($db, 'SELECT 1 FROM pkg_signup WHERE utr_live=?', array($utr))) return $fail('used');
	$user = $offer['user'];
	try {
		biz_q($db, 'INSERT INTO pkg_request (user_rowid, phone, name, packages, addons, package_name, category_code, amount, utr, utr_live, created_at)
			VALUES (?,?,?,?,?,?,?,?,?,?,?)', array((int)$rowid, $user['phone'], $user['name'], implode(',', $offer['packages']), implode(',', $offer['addons']),
			$offer['name'] ?: 'Modules only', (string)$user['category_code'], $offer['amount'], $utr, $utr, upi_now()));
	} catch (mysqli_sql_exception $error) {
		if ($error->getCode() === 1062) return $fail('used');
		throw $error;
	}
	return array('id' => $db->insert_id);
}

function upi_pending($db)
{
	return biz_q($db, "SELECT r.*, t.expiry_date,
			(SELECT COUNT(*) FROM pkg_payment x WHERE x.user_rowid=r.user_rowid AND x.cancelled=0 AND x.paid_on>=DATE(r.created_at) - INTERVAL 3 DAY) recent
		FROM pkg_request r LEFT JOIN user u ON u.rowid=r.user_rowid LEFT JOIN user_trial t ON t.imei=u.imei
		WHERE r.status='sent' ORDER BY r.id");
}

// Records the payment and extends the member. Claimed first, so two taps cannot pay twice.
function upi_approve($db, $id, $actorPhone, $actorRole)
{
	$claimed = biz_q($db, "UPDATE pkg_request SET status='working' WHERE id=? AND status='sent'", array((int)$id));
	if (!$claimed) return array('error' => 'This request has already been dealt with.');
	$release = function () use ($db, $id) { biz_q($db, "UPDATE pkg_request SET status='sent' WHERE id=? AND status='working'", array((int)$id)); };
	try {
		$request = biz_q($db, 'SELECT * FROM pkg_request WHERE id=?', array((int)$id))[0];
		$user = biz_user($db, $request['user_rowid']);
		if (!$user) {
			$release();
			return array('error' => 'That user no longer exists. Reject the request.');
		}
		$result = biz_record_payment($db, array('rowid' => $request['user_rowid'], 'packages' => array_filter(explode(',', $request['packages'])),
			'addons' => array_filter(explode(',', $request['addons'])), 'pay_type' => 'renewal', 'category' => $request['category_code'],
			'amount' => (string)(float)$request['amount'], 'sow' => '', 'paid_on' => substr($request['created_at'], 0, 10),
			'gender' => (string)$user['gender'], 'w_group' => (string)$user['w_group'], 'note' => 'UPI ref ' . $request['utr'], 'quick' => 1), $actorPhone, $actorRole);
	} catch (Exception $error) {
		$release();
		throw $error;
	}
	if (isset($result['error'])) {
		$release();
		return $result;
	}
	biz_q($db, "UPDATE pkg_request SET status='approved', payment_id=?, decided_at=?, decided_by=? WHERE id=?", array($result['id'], upi_now(), $actorPhone, (int)$id));
	return $result;
}

function upi_reject($db, $id, $reason, $actorPhone)
{
	return (bool)biz_q($db, "UPDATE pkg_request SET status='rejected', utr_live=NULL, reason=?, decided_at=?, decided_by=? WHERE id=? AND status='sent'",
		array(mb_substr(trim((string)$reason), 0, 200), upi_now(), $actorPhone, (int)$id));
}

// An approved payment that is later cancelled frees its reference again.
function upi_payment_cancelled($db, $paymentId)
{
	if ($db->query("SHOW TABLES LIKE 'pkg\\_signup'")->num_rows) {
		biz_q($db, "UPDATE pkg_signup SET status='rejected', utr_live=NULL, reason='Payment entry cancelled' WHERE payment_id=?", array((int)$paymentId));
	}
	if (upi_ready($db)) {
		biz_q($db, "UPDATE pkg_request SET status='rejected', utr_live=NULL, reason='Payment entry cancelled' WHERE payment_id=?", array((int)$paymentId));
	}
}

// A WhatsApp chat with the reminder typed in, or null when the member has no fixed price.
function upi_remind_url($db, $rowid, $pageUrl)
{
	$offer = biz_renewal_offer($db, $rowid);
	if (!$offer) return null;
	$user = $offer['user'];
	$digits = preg_replace('/\D/', '', $user['phone']);
	if (strlen($digits) === 10) $digits = '91' . $digits;
	if (strlen($digits) < 11) return null;
	$date = $user['expiry_date'] ? date('d-M-Y', strtotime($user['expiry_date'])) : '';
	$past = $user['expiry_date'] && $user['expiry_date'] < date('Y-m-d');
	$link = $pageUrl . '?' . upi_link_query($db, $user);
	$text = "வணக்கம் {$user['name']},\nஉங்கள் ஆப் சந்தா $date அன்று " . ($past ? 'முடிந்தது' : 'முடிகிறது') . '. புதுப்பிக்க:'
		. "\nYour app subscription " . ($past ? 'ended' : 'ends') . " on $date. Renew here:\n$link";
	return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
}

// The account to pay, with a copy button. GPay refuses payments opened from a link to a personal
// UPI ID (a false "limit" error), so the person pays from inside GPay.
function upi_copy_block($db)
{
	$h = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
	return '<p class="muted">GPay-ஐத் திறந்து இந்த UPI ID-க்கு மேலே உள்ள தொகையைச் செலுத்தவும்.<br>Open GPay and pay the amount above to this UPI ID.</p>'
		. '<p><code id="upiId">' . $h(upi_setting($db, 'upi_id')) . '</code><br><span class="muted">' . $h(upi_setting($db, 'upi_name')) . '</span></p>'
		. '<button type="button" class="button" id="copyUpi">UPI ID நகலெடு / Copy UPI ID</button>'
		. <<<'HTML'
<script>
document.getElementById('copyUpi').addEventListener('click', function () {
	var button = this, id = document.getElementById('upiId').textContent;
	function done() { button.textContent = '✓ நகலெடுக்கப்பட்டது / Copied'; }
	function fallback() {
		var box = document.createElement('textarea');
		box.value = id;
		document.body.appendChild(box);
		box.select();
		if (document.execCommand('copy')) done();
		box.remove();
	}
	if (navigator.clipboard) navigator.clipboard.writeText(id).then(done, fallback);
	else fallback();
});
</script>
HTML;
}
