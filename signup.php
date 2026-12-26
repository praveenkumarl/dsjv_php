<?php
/*
 * Sign-up for a new member, opened inside the app with the device key. Like pay.php it does
 * not use lib.php: the person has no account yet.
 */
require_once __DIR__ . '/webview_only.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/signup.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

$store = biz_db();
$key = (string)($_POST['key'] ?? $_GET['key'] ?? '');
if (!signup_valid_key($key) || !signup_open($store)) {
	header('Location: new_registration_mobile.php?closed=1&key=' . rawurlencode($key), true, 303);
	exit;
}
if (signup_registered($store, $key)) {
	header('Location: index.php?key=' . rawurlencode($key), true, 303);
	exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$result = signup_submit($store, $key, $_POST);
	if (!isset($result['error'])) {
		header('Location: signup.php?key=' . rawurlencode($key), true, 303);
		exit;
	}
	$messages = array(
		'name' => 'பெயரை உள்ளிடவும். / Enter your name.',
		'phone' => '10 இலக்க கைபேசி எண்ணை உள்ளிடவும். / Enter your 10-digit mobile number.',
		'category' => 'வகையைத் தேர்ந்தெடுக்கவும். / Choose who you are.',
		'package' => 'ஒரு தொகுப்பையாவது தேர்ந்தெடுக்கவும். / Tick at least one package.',
		'utr' => 'UPI transaction ID 12 இலக்கங்கள். / Enter the 12-digit UPI transaction ID.',
		'registered' => 'இந்த எண் ஏற்கனவே பதிவில் உள்ளது; நிர்வாகியைத் தொடர்பு கொள்ளவும். / This number is already registered. Contact the administrator to move it to this phone.',
		'used' => 'இந்த ID ஏற்கனவே அனுப்பப்பட்டுள்ளது. / This transaction ID has already been sent.',
		'waiting' => 'இந்த எண்ணின் பதிவு சரிபார்ப்பில் உள்ளது. / A registration for this number is already being checked.',
		'busy' => 'நிர்வாகியைத் தொடர்பு கொள்ளவும். / Please contact the administrator.',
		'device' => 'நிர்வாகியைத் தொடர்பு கொள்ளவும். / Please contact the administrator.');
	$error = $messages[$result['error']];
}
$last = signup_last($store, $key);
$waiting = $last && in_array($last['status'], array('sent', 'working'), true);
$offers = signup_offers($store);
$old = function ($name) { return h($_POST[$name] ?? ''); };
$chosen = array_map('strval', (array)($_POST['packages'] ?? array()));
?>
<!doctype html>
<html lang="ta">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Register | PNK Astro Labs</title>
<style>
body { margin: 0; padding: 16px; background: #f7f2f8; color: #2a1f2d; font: 16px/1.5 system-ui, "Noto Sans Tamil", sans-serif; }
main { max-width: 420px; margin: 0 auto; }
h1 { font-size: 19px; color: #7a2f55; text-align: center; margin: 0 0 14px; }
h2 { font-size: 15px; margin: 0 0 8px; }
.card { background: #fff; border: 1px solid #e3d8e6; border-radius: 14px; padding: 16px; margin-bottom: 14px; }
.muted { color: #6d6270; font-size: 13px; }
.amount { font-size: 34px; font-weight: 700; margin: 6px 0; }
input:not([type=radio]):not([type=checkbox]) { box-sizing: border-box; width: 100%; padding: 12px; margin: 4px 0 10px; border: 1px solid #c9bccd; border-radius: 10px; font-size: 17px; }
.choice { display: flex; gap: 10px; align-items: center; padding: 8px 0; }
.choice input { width: 20px; height: 20px; flex: none; }
.choice span { flex: 1; }
.button { display: block; box-sizing: border-box; width: 100%; padding: 13px; border: 0; border-radius: 10px; background: #7a2f55; color: #fff; font: 700 16px system-ui, sans-serif; text-align: center; text-decoration: none; }
.button[aria-disabled=true] { opacity: .45; }
.alert { background: #fdecec; border-color: #e7b4b4; }
.done { background: #eaf6ec; border-color: #b9dcc0; }
code { font-size: 15px; user-select: all; }
</style>
</head>
<body>
<main>
<h1>தர்ம சாஸ்தா ஜோதிட வித்யாலயா &amp; PNK Astro Labs</h1>
<?php if ($error): ?><div class="card alert" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($waiting): ?>
<div class="card done">
	<strong><?= h($last['name']) ?></strong><br>₹<?= h(number_format((float)$last['amount'])) ?> · UPI ID <?= h($last['utr']) ?><br>
	பெறப்பட்டது. நிர்வாகி சரிபார்த்த பிறகு செயலியை மீண்டும் திறக்கவும்.<br>Received. Open the app again after the administrator has checked it.
</div>
<a class="button" href="index.php?key=<?= h(rawurlencode($key)) ?>">சரிபார் / Check now</a>
<?php elseif (!$offers): ?>
<div class="card alert">பதிவு செய்ய நிர்வாகியைத் தொடர்பு கொள்ளவும்.<br>Please contact the administrator to register.</div>
<?php else: ?>
<?php if ($last && $last['status'] === 'rejected'): ?><div class="card alert">முந்தைய பதிவு ஏற்கப்படவில்லை. / Your earlier registration was not accepted.<br><?= h($last['reason']) ?></div><?php endif; ?>
<form method="post" id="signup">
<input type="hidden" name="key" value="<?= h($key) ?>">
<div class="card">
	<h2>1. உங்கள் விவரம் / Your details</h2>
	<label>பெயர் / Name<input name="name" maxlength="48" required value="<?= $old('name') ?>"></label>
	<label>கைபேசி எண் / Mobile number<input name="phone" type="tel" inputmode="numeric" maxlength="10" pattern="\d{10}" required value="<?= $old('phone') ?>"></label>
	<label>ஊர் / Place<input name="place" maxlength="20" value="<?= $old('place') ?>"></label>
	<?php foreach (SIGNUP_CATEGORIES as $code => $label): ?>
	<label class="choice"><input type="radio" name="category" value="<?= h($code) ?>" required <?= ($_POST['category'] ?? 'OUTSIDER') === $code ? 'checked' : '' ?>><span><?= h($label) ?></span></label>
	<?php endforeach; ?>
</div>
<div class="card">
	<h2>2. தொகுப்பு / Package</h2>
	<?php foreach ($offers as $code => $offer): ?>
	<label class="choice"><input type="checkbox" name="packages[]" value="<?= h($code) ?>" data-all="<?= $offer['all'] ?>" data-price="<?= h(json_encode($offer['price'])) ?>" <?= in_array($code, $chosen, true) ? 'checked' : '' ?>><span><?= h($offer['name']) ?></span><b></b></label>
	<?php endforeach; ?>
	<div class="muted">ஓராண்டு கட்டணம் / Price for one year</div>
	<div class="amount" id="total" aria-live="polite">₹0</div>
</div>
<div class="card">
	<h2>3. பணம் செலுத்தவும் / Pay</h2>
	<p><a class="button" id="pay" aria-disabled="true">GPay / UPI மூலம் செலுத்து</a></p>
	<div class="muted">அல்லது இந்த UPI ID-க்கு / or pay to<br><code><?= h(upi_setting($store, 'upi_id')) ?></code><br><?= h(upi_setting($store, 'upi_name')) ?></div>
</div>
<div class="card">
	<h2>4. UPI transaction ID</h2>
	<div class="muted">GPay-ல் பணம் செலுத்திய விவரத்தில் உள்ள 12 இலக்க எண். / The 12-digit number in the payment's details.</div>
	<input name="utr" inputmode="numeric" autocomplete="off" maxlength="16" required aria-label="UPI transaction ID" value="<?= $old('utr') ?>">
	<button class="button">பதிவு செய் / Register</button>
</div>
</form>
<script>
(function () {
	var form = document.getElementById('signup'), pay = document.getElementById('pay');
	var account = <?= json_encode(array('pa' => upi_setting($store, 'upi_id'), 'pn' => upi_setting($store, 'upi_name')), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
	var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="packages[]"]'));
	function update(event) {
		var box = event && event.target;
		// the package with everything replaces the single ones
		if (box && box.name === 'packages[]' && box.checked) boxes.forEach(function (other) {
			if (other !== box && (box.dataset.all === '1' || other.dataset.all === '1')) other.checked = false;
		});
		var category = form.querySelector('input[name=category]:checked'), total = 0;
		boxes.forEach(function (item) {
			var price = category && JSON.parse(item.dataset.price)[category.value];
			item.disabled = !price;
			item.parentNode.querySelector('b').textContent = price ? '₹' + price.toLocaleString('en-IN') : '';
			if (price && item.checked) total += price;
		});
		document.getElementById('total').textContent = '₹' + total.toLocaleString('en-IN');
		if (total) {
			pay.href = 'upi://pay?pa=' + encodeURIComponent(account.pa).replace('%40', '@') + '&pn=' + encodeURIComponent(account.pn)
				+ '&am=' + total.toFixed(2) + '&cu=INR&tn=' + encodeURIComponent('DSJV new ' + form.phone.value.slice(-4));
		} else pay.removeAttribute('href');
		pay.setAttribute('aria-disabled', total ? 'false' : 'true');
	}
	form.addEventListener('change', update);
	form.addEventListener('submit', function () { form.querySelector('button').disabled = true; });
	update();
})();
</script>
<?php endif; ?>
</main>
</body>
</html>
