<?php
/*
 * A member's own renewal page, opened from the link in a WhatsApp reminder. It does not use
 * lib.php: it must work in any browser and without signing in. The signed link is the key.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/upi.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer'); // the link is personal: never pass it on
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

$store = biz_db();
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$user = upi_ready($store) ? upi_link_user($store, $input['r'] ?? 0, $input['e'] ?? '', $input['s'] ?? '') : null;
$error = '';
if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$result = upi_submit($store, $user['rowid'], $_POST['utr'] ?? '');
	if (!isset($result['error'])) {
		header('Location: ?' . upi_link_query($store, $user, $input['e']), true, 303);
		exit;
	}
	$messages = array(
		'utr' => 'UPI transaction ID 12 இலக்கங்கள். / Enter the 12-digit UPI transaction ID.',
		'used' => 'இந்த ID ஏற்கனவே அனுப்பப்பட்டுள்ளது. / This transaction ID has already been sent.',
		'waiting' => 'உங்கள் முந்தைய பதிவு சரிபார்ப்பில் உள்ளது. / Your earlier payment is still being checked.',
		'price' => 'நிர்வாகியைத் தொடர்பு கொள்ளவும். / Please contact the administrator.');
	$error = $messages[$result['error']];
}
$offer = $user ? biz_renewal_offer($store, $user['rowid']) : null;
$last = $user ? upi_last_request($store, $user['rowid']) : null;
$waiting = $last && in_array($last['status'], array('sent', 'working'), true);
$payee = $user ? upi_setting($store, 'upi_id') : '';
$date = function ($value) { return $value ? date('d-M-Y', strtotime($value)) : '—'; };
?>
<!doctype html>
<html lang="ta">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Renewal | PNK Astro Labs</title>
<style>
body { margin: 0; padding: 16px; background: #f7f2f8; color: #2a1f2d; font: 16px/1.5 system-ui, "Noto Sans Tamil", sans-serif; }
main { max-width: 420px; margin: 0 auto; }
h1 { font-size: 19px; color: #7a2f55; text-align: center; margin: 0 0 14px; }
.card { background: #fff; border: 1px solid #e3d8e6; border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.amount { font-size: 34px; font-weight: 700; margin: 6px 0; }
.muted { color: #6d6270; font-size: 13px; }
.button { display: block; box-sizing: border-box; width: 100%; padding: 13px; border: 0; border-radius: 10px; background: #7a2f55; color: #fff; font: 700 16px system-ui, sans-serif; text-align: center; text-decoration: none; }
input { box-sizing: border-box; width: 100%; padding: 12px; margin: 8px 0 12px; border: 1px solid #c9bccd; border-radius: 10px; font-size: 18px; letter-spacing: 1px; }
#qr { display: flex; justify-content: center; margin: 14px 0 6px; }
.alert { background: #fdecec; border-color: #e7b4b4; }
.done { background: #eaf6ec; border-color: #b9dcc0; }
.center { text-align: center; }
code { font-size: 15px; user-select: all; }
</style>
</head>
<body>
<main>
<h1>தர்ம சாஸ்தா ஜோதிட வித்யாலயா &amp; PNK Astro Labs</h1>
<?php if (!$user): ?>
<div class="card alert">இந்த இணைப்பு காலாவதியானது அல்லது தவறானது. நிர்வாகியிடம் புதிய இணைப்பைக் கேட்கவும்.<br>This link has expired or is not valid. Ask the administrator for a new one.</div>
<?php else: ?>
<?php if ($error): ?><div class="card alert" role="alert"><?= h($error) ?></div><?php endif; ?>
<div class="card">
	<strong><?= h($user['name']) ?></strong> <span class="muted">••••<?= h(substr($user['phone'], -4)) ?></span><br>
	<span class="muted">சந்தா முடிவு / Valid until: <?= h($date($user['expiry_date'])) ?></span>
</div>
<?php if ($waiting): ?>
<div class="card done">₹<?= h(number_format((float)$last['amount'])) ?> · UPI ID <?= h($last['utr']) ?><br>பெறப்பட்டது. நிர்வாகி சரிபார்த்தவுடன் சந்தா நீட்டிக்கப்படும்.<br>Received. Your subscription is extended once the administrator has checked it.</div>
<?php elseif (!$offer || $payee === ''): ?>
<div class="card alert">புதுப்பிக்க நிர்வாகியைத் தொடர்பு கொள்ளவும்.<br>Please contact the administrator to renew.</div>
<?php else: $pay = upi_pay_url($store, $offer['amount'], $user['rowid']); ?>
<?php if ($last && $last['status'] === 'approved'): ?><div class="card done">✓ <?= h($date($last['decided_at'])) ?> அன்று உறுதி செய்யப்பட்டது. / Your last payment was confirmed.</div><?php endif; ?>
<?php if ($last && $last['status'] === 'rejected'): ?><div class="card alert">முந்தைய பதிவு ஏற்கப்படவில்லை. / Your earlier entry was not accepted. <?= h($last['reason']) ?></div><?php endif; ?>
<div class="card center">
	<div class="muted"><?= h($offer['name']) ?> · 1 ஆண்டு / year</div>
	<div class="amount">₹<?= h(number_format($offer['amount'])) ?></div>
	<strong class="muted">1. பணம் செலுத்தவும் / Pay</strong>
	<p><a class="button" href="<?= h($pay) ?>">GPay / UPI மூலம் செலுத்து</a></p>
	<div id="qr" data-pay="<?= h($pay) ?>"></div>
	<div class="muted">அல்லது இந்த UPI ID-க்கு / or pay to<br><code><?= h($payee) ?></code><br><?= h(upi_setting($store, 'upi_name')) ?></div>
</div>
<form method="post" class="card" onsubmit="this.querySelector('button').disabled=true">
	<strong>2. UPI transaction ID</strong>
	<div class="muted">GPay-ல் பணம் செலுத்திய விவரத்தில் உள்ள 12 இலக்க எண். / The 12-digit number in the payment's details.</div>
	<input type="hidden" name="r" value="<?= (int)$input['r'] ?>"><input type="hidden" name="e" value="<?= h($input['e']) ?>"><input type="hidden" name="s" value="<?= h($input['s']) ?>">
	<input name="utr" inputmode="numeric" autocomplete="off" maxlength="16" required aria-label="UPI transaction ID">
	<button class="button">அனுப்பு / Send</button>
</form>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" referrerpolicy="no-referrer"></script>
<script>
var box = document.getElementById('qr');
if (window.QRCode) new QRCode(box, { text: box.getAttribute('data-pay'), width: 200, height: 200 });
</script>
<?php endif; endif; ?>
</main>
</body>
</html>
