<?php
include 'lib.php';
require_once __DIR__ . '/includes/business_page.php';

$store = biz_db();
$message = '';
$failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && biz_ready($store)) {
	admin_require_csrf();
	$action = (string)($_POST['action'] ?? '');
	if ($action === 'undo') {
		$done = biz_cancel_payment($store, (int)($_POST['id'] ?? 0), biz_actor_role());
		if ($done) upi_payment_cancelled($store, (int)($_POST['id'] ?? 0));
		if ($done) logActivity($store, biz_actor_phone(), 'Payment Cancel|' . (int)$_POST['id']);
		header('Location: admin_register.php?undone=' . ($done ? 1 : 0), true, 303);
		exit;
	}
	$result = $action === 'renew'
		? biz_renew($store, (int)($_POST['rowid'] ?? 0), biz_actor_phone(), biz_actor_role())
		: biz_record_payment($store, $_POST, biz_actor_phone(), biz_actor_role());
	if (isset($result['error'])) {
		$message = $result['error'];
		$failed = true;
	} else {
		logActivity($store, biz_actor_phone(), 'Payment|' . $result['id']);
		// reload as a plain page, so refreshing cannot record the payment twice
		header('Location: admin_register.php?saved=' . (int)$result['id'], true, 303);
		exit;
	}
}

biz_page_start('Register and record payment', 'register');
if (!empty($_GET['saved'])) {
	$saved = biz_q($store, 'SELECT * FROM pkg_payment WHERE id=?', array((int)$_GET['saved']));
	if ($saved && !$saved[0]['cancelled']) {
		biz_notice('Saved: ' . $saved[0]['name'] . ', ' . $saved[0]['package_name'] . ', ' . rupees($saved[0]['amount']) . ', valid until ' . date('d-M-Y', strtotime($saved[0]['valid_until'])) . '.');
		echo '<form method="post" class="biz-undo">' . admin_csrf_field() . '<input type="hidden" name="action" value="undo"><input type="hidden" name="id" value="' . (int)$saved[0]['id'] . '"><button class="biz-danger">Undo this payment</button></form>';
	}
}
if (isset($_GET['undone'])) biz_notice($_GET['undone'] ? 'Payment undone. The package and expiry date are back as they were.' : 'That payment could not be undone.', !$_GET['undone']);
biz_notice($message, $failed);

$term = trim((string)($_GET['q'] ?? ''));
$rowid = (int)($_POST['rowid'] ?? $_GET['user'] ?? 0);
$user = $rowid ? biz_user($store, $rowid) : null;

echo '<form method="get" class="biz-search"><label for="q">Already in the app? Find by name, mobile or App Row ID</label><div><input id="q" name="q" value="' . h($term) . '"><button type="submit">Search</button></div></form>';
if ($term !== '') {
	$found = biz_find_users($store, $term);
	echo '<div class="biz-scroll"><table class="biz-table"><tr><th>Row ID</th><th>Name</th><th>Mobile</th><th>Package</th><th>Expires</th><th></th></tr>';
	foreach ($found as $row) {
		echo '<tr><td>' . (int)$row['rowid'] . '</td><td>' . h($row['name']) . '</td><td>' . h($row['phone']) . '</td><td>' . h($row['user_type']) . '</td><td>' . h($row['expiry_date']) . '</td><td><a href="admin_register.php?user=' . (int)$row['rowid'] . '">Select</a> ' . ($row['user_type'] === 'FREE' ? '' : biz_renew_button($store, $row['rowid'])) . biz_remind_button($store, $row['rowid']) . '</td></tr>';
	}
	if (!$found) echo '<tr><td colspan="6">No user found. Register them below.</td></tr>';
	echo '</table></div>';
}

$allPackages = biz_packages($store);
$packages = array_filter(biz_choices($allPackages), function ($p) { return biz_actor_role() === 'ADMIN' || !in_array($p['code'], BIZ_ROLE_CODES, true); });
$modules = biz_modules($store);
$categories = biz_categories($store);
$old = function ($name, $default = '') { return $_POST[$name] ?? $default; };
$paying = $user && $user['user_type'] !== 'FREE';
$payType = $old('pay_type', $paying ? 'renewal' : 'new');
// an existing user starts with what they already have ticked
$has = $user ? biz_selection($store, $user) : array('packages' => array(), 'addons' => array());
$posted = isset($_POST['amount']);
$ticked = $posted ? (array)$old('packages', array()) : $has['packages'];
$addons = $posted ? (array)$old('addons', array()) : $has['addons'];

if ($paying && biz_renewal_offer($store, $user['rowid'])) {
	echo '<div class="biz-card"><strong>One-tap renewal</strong> for ' . h($user['name']) . ' ' . biz_renew_button($store, $user['rowid']) . biz_remind_button($store, $user['rowid']) . '<small class="biz-hint"> Same package and add-ons, paid today.</small></div>';
}

echo '<form method="post" class="biz-form" id="payForm">' . admin_csrf_field() . '<input type="hidden" name="rowid" value="' . ($user ? (int)$user['rowid'] : 0) . '">';
echo '<h2>' . ($user ? 'Payment for ' . h($user['name']) . ' (Row ID ' . (int)$user['rowid'] . ') <a class="biz-link" href="admin_register.php">new user instead</a>' : 'New user') . '</h2>';
echo '<div class="biz-fields">';
if (!$user) {
	echo '<label>Name<input name="name" required maxlength="48" value="' . h($old('name')) . '"></label>';
	echo '<label>Mobile number<input name="phone" required inputmode="tel" maxlength="16" value="' . h($old('phone')) . '"></label>';
	echo '<label>Device key (from their Help screen)<input name="device_key" required maxlength="48" value="' . h($old('device_key')) . '"></label>';
	echo '<label>Time zone<select name="tz">';
	foreach (DateTimeZone::listIdentifiers() as $zone) echo '<option' . ($zone === $old('tz', 'Asia/Kolkata') ? ' selected' : '') . '>' . h($zone) . '</option>';
	echo '</select></label>';
}
echo '<label>Place<input name="place" maxlength="20" value="' . h($old('place', $user['place'] ?? '')) . '"></label>';
echo '<label>Gender<select name="gender"><option value="">—</option>';
foreach (array('Male', 'Female') as $gender) echo '<option' . ($old('gender', $user['gender'] ?? '') === $gender ? ' selected' : '') . ">$gender</option>";
echo '</select></label><label>Category<select name="category" required><option value="">Choose…</option>';
foreach ($categories as $code => $category) echo '<option value="' . h($code) . '"' . ($old('category', $user['category_code'] ?? '') === $code ? ' selected' : '') . '>' . h($category['name']) . '</option>';
echo '</select></label>';
// new members default to the newest group; existing members keep theirs
$groups = biz_groups($store);
$group = (string)$old('w_group', $user ? (string)$user['w_group'] : (string)end($groups));
if ($group !== '' && !in_array($group, $groups, true)) $groups[] = $group;
echo '<div class="biz-group"><label for="wGroup">WhatsApp group</label><div><select id="wGroup" name="w_group"><option value="">—</option>';
foreach ($groups as $name) echo '<option' . ($name === $group ? ' selected' : '') . '>' . h($name) . '</option>';
echo '</select><button type="button" id="addGroup" aria-label="Add a new group" title="Add a new group">＋</button></div>';
// an in-page box, since the app's web view does not show browser prompts
echo '<div id="newGroup" hidden><input id="newGroupName" maxlength="30" placeholder="New group name" aria-label="New group name"><button type="button" id="newGroupOk">Add</button></div></div></div>';

echo '<div class="biz-fields"><label>Payment for<select name="pay_type"><option value="new"' . ($payType === 'new' ? ' selected' : '') . '>New subscription</option><option value="renewal"' . ($payType === 'renewal' ? ' selected' : '') . '>Renewal</option></select></label>';
echo '</div><fieldset><legend>Packages (tick one or more)</legend>';
foreach ($packages as $code => $package) {
	echo '<label class="biz-pick"><input type="checkbox" name="packages[]" value="' . h($code) . '"' . (in_array($code, $ticked, true) ? ' checked' : '') . '><span>' . h($package['name_en']) . '</span><em data-price="package:' . h($code) . '"></em></label>';
}
echo '</fieldset><fieldset id="addons"><legend>Add-ons (single modules)</legend>';
foreach ($modules as $code => $module) echo '<label class="biz-pick"><input type="checkbox" name="addons[]" value="' . h($code) . '"' . (in_array($code, $addons, true) ? ' checked' : '') . '><span>' . h($module['name_en']) . '</span><em data-price="module:' . h($code) . '"></em></label>';
echo '</fieldset>';

echo '<div class="biz-fields">';
echo '<label>Amount received (₹)<input type="number" name="amount" min="0" step="0.01" required value="' . h($old('amount')) . '"></label>';
echo '<label>SOW share (₹)<input type="number" name="sow" min="0" step="0.01" value="' . h($old('sow')) . '"></label>';
echo '<label>Payment date<input type="date" name="paid_on" required value="' . h($old('paid_on', date('Y-m-d'))) . '"></label>';
echo '<label>Valid until (blank = automatic)<input type="date" name="valid_until" value="' . h($old('valid_until')) . '"></label>';
echo '<label class="biz-wide">Note<input name="note" maxlength="200" value="' . h($old('note')) . '"></label></div>';
echo '<p class="biz-summary" id="summary" aria-live="polite"></p>';
// collect the money first: a QR for the total, and the same request by WhatsApp
$upiId = upi_ready($store) ? upi_setting($store, 'upi_id') : '';
if ($upiId === '') {
	echo '<p class="biz-hint">To show a GPay QR and send payment links here, <a href="admin_approvals.php">save the UPI ID</a> that receives the money.</p>';
} else {
	echo '<div class="biz-upi" id="upi" data-id="' . h($upiId) . '" data-name="' . h(upi_setting($store, 'upi_name')) . '" data-phone="' . h($user['phone'] ?? '') . '" hidden>';
	echo '<strong>Collect by GPay: <span id="upiAmount"></span></strong><div id="upiQr"></div><p class="biz-hint">' . h($upiId) . '. Check the money has arrived before you save.</p>';
	echo '<a class="biz-remind" id="upiSend" href="#"><i class="fa fa-whatsapp" aria-hidden="true"></i> Send amount and UPI ID</a>';
	if ($user) echo biz_remind_button($store, $user['rowid']);
	echo '</div><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" referrerpolicy="no-referrer"></script>';
}
echo '<button type="submit" class="biz-primary">Save payment and activate</button></form>';

$data = array('prices' => biz_prices($store), 'modules' => array_map(function ($m) { return $m['name_en']; }, $modules),
	'packages' => array_map(function ($p) { return array('name' => $p['name_en'], 'all' => (int)$p['all_modules'], 'modules' => $p['modules']); }, $packages),
	'categories' => array_keys($categories), 'sow' => BIZ_SOW_DEFAULT, 'typed' => $failed && isset($_POST['amount']));
?>
<script>
(function () {
	var data = <?php echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
	var form = document.getElementById('payForm'), typed = { amount: data.typed, sow: data.typed };
	function field(name) { return form.elements[name]; }
	// same rules as biz_resolve and biz_shares; the server works them out again
	function priceOf(kind, code, category, type) {
		var table = (data.prices[kind] || {})[code] || {};
		var list = (category ? [category] : data.categories).map(function (c) { return (table[c] || {})[type]; })
			.filter(function (v) { return v !== undefined && v !== null; });
		if (!list.length) return { text: 'no price', value: null };
		var low = Math.min.apply(null, list), high = Math.max.apply(null, list);
		return { text: '₹' + low + (high > low ? '–' + high : ''), value: category ? low : null };
	}
	// GPay QR and WhatsApp request for whatever amount the form shows
	var upi = document.getElementById('upi'), qr, shown;
	function collect(amount) {
		if (!upi) return;
		upi.hidden = !(amount > 0);
		if (upi.hidden) return;
		var id = upi.getAttribute('data-id'), name = upi.getAttribute('data-name');
		var link = 'upi://pay?pa=' + id + '&pn=' + encodeURIComponent(name) + '&am=' + amount.toFixed(2) + '&cu=INR&tn=DSJV%20subscription';
		document.getElementById('upiAmount').textContent = '₹' + amount;
		if (window.QRCode && link !== shown) {
			if (qr) qr.makeCode(link);
			else qr = new QRCode(document.getElementById('upiQr'), { text: link, width: 180, height: 180 });
			shown = link;
		}
		var phone = (upi.getAttribute('data-phone') || (field('phone') ? field('phone').value : '')).replace(/\D/g, '');
		if (phone.length === 10) phone = '91' + phone;
		var text = 'தர்ம சாஸ்தா ஜோதிட வித்யாலயா & PNK Astro Labs\nPlease pay ₹' + amount + ' by GPay / UPI to ' + id + ' (' + name + ') and send us the UPI transaction ID.';
		document.getElementById('upiSend').href = 'https://wa.me/' + (phone.length >= 11 ? phone : '') + '?text=' + encodeURIComponent(text);
	}
	function update() {
		var type = field('pay_type').value, category = field('category').value;
		var packs = Array.prototype.slice.call(form.querySelectorAll('input[name="packages[]"]'));
		var whole = packs.filter(function (b) { return b.checked && data.packages[b.value].all; })[0];
		var covered = [], items = [];
		packs.forEach(function (box) {
			var pack = data.packages[box.value], off = !!whole && box !== whole;
			box.disabled = off;
			box.parentNode.classList.toggle('is-included', off);
			if (box.checked && !off) {
				items.push(['package', box.value, pack.name]);
				covered = covered.concat(pack.modules);
			}
		});
		form.querySelectorAll('input[name="addons[]"]').forEach(function (box) {
			var included = !!whole || covered.indexOf(box.value) >= 0;
			box.disabled = included;
			box.parentNode.classList.toggle('is-included', included);
			if (box.checked && !included) items.push(['module', box.value, data.modules[box.value]]);
		});
		form.querySelectorAll('[data-price]').forEach(function (label) {
			var key = label.getAttribute('data-price').split(':');
			label.textContent = priceOf(key[0], key[1], category, type).text;
		});
		var total = 0, missing = [];
		items.forEach(function (item) {
			var price = priceOf(item[0], item[1], category, type).value;
			if (price === null) missing.push(item[2]); else total += price;
		});
		if (!typed.amount) field('amount').value = category && items.length && !missing.length ? total : '';
		var amount = parseFloat(field('amount').value) || 0;
		if (!typed.sow) field('sow').value = Math.min(amount, data.sow[type]);
		var sow = Math.min(amount, parseFloat(field('sow').value) || 0), half = Math.round((amount - sow) * 50) / 100;
		var text = !items.length ? 'Tick at least one package.' : !category ? 'Choose a category to see the total.'
			: missing.length ? 'No price set for ' + missing.join(', ') + ': type the amount. ' : 'Total ₹' + total + '. ';
		document.getElementById('summary').textContent = text + (amount ? ' Shares: SOW ₹' + sow + ', Mani Sir ₹' + half + ', Praveen Sir ₹' + half + '.' : '');
		collect(amount);
	}
	form.addEventListener('input', function (event) {
		if (event.target.name === 'amount' || event.target.name === 'sow') typed[event.target.name] = event.target.value !== '';
		else if (['packages[]', 'pay_type', 'category', 'addons[]'].indexOf(event.target.name) >= 0) typed.amount = typed.sow = false;
		update();
	});
	var box = document.getElementById('newGroup'), name = document.getElementById('newGroupName'), list = document.getElementById('wGroup');
	function addGroup() {
		var value = name.value.trim();
		if (value) {
			var found = Array.prototype.filter.call(list.options, function (o) { return o.value.toLowerCase() === value.toLowerCase(); })[0];
			if (found) list.value = found.value; else list.add(new Option(value, value, true, true));
		}
		name.value = '';
		box.hidden = true;
	}
	document.getElementById('addGroup').addEventListener('click', function () { box.hidden = false; name.focus(); });
	document.getElementById('newGroupOk').addEventListener('click', addGroup);
	name.addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); addGroup(); } });
	form.addEventListener('submit', function () { form.querySelector('button[type=submit]').disabled = true; });
	update();
})();
</script>
<?php
biz_page_end();
