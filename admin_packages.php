<?php
include 'lib.php';
require_once __DIR__ . '/includes/business_page.php';

$store = biz_db();
$message = '';
$failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && biz_ready($store)) {
	admin_require_csrf();
	$action = (string)($_POST['action'] ?? '');
	$code = strtoupper(trim((string)($_POST['code'] ?? '')));
	if ($action === 'save') {
		$error = biz_save_package($store, $_POST, !empty($_POST['is_new']));
	} elseif ($action === 'delete') {
		$error = biz_delete_package($store, $code);
	} else {
		$error = 'Unknown action.';
		if ($action === 'addons') {
			$error = '';
			foreach (biz_modules($store) as $module => $unused) {
				$error = $error ?: biz_save_prices($store, 'module', $module, (array)($_POST['price'][$module] ?? array()));
			}
		}
	}
	$failed = $error !== '';
	$message = $failed ? $error : ($action === 'delete' ? "Package $code deleted." : 'Saved.');
	if (!$failed) logActivity($store, biz_actor_phone(), "Package|$action|$code");
}

biz_page_start('Packages and prices', 'packages');
biz_notice($message, $failed);

$packages = biz_packages($store);
$modules = biz_modules($store);
$categories = biz_categories($store);
$prices = biz_prices($store);

// one New / Renewal pair per member category
$grid = function ($prefix, array $values) use ($categories) {
	echo '<table class="biz-prices"><tr><th>Category</th><th>New (₹)</th><th>Renewal (₹)</th></tr>';
	foreach ($categories as $code => $category) {
		echo '<tr><th>' . h($category['name']) . '</th>';
		foreach (array('new', 'renewal') as $kind) {
			echo '<td><input type="number" min="0" step="0.01" inputmode="decimal" aria-label="' . h($category['name'] . ' ' . $kind) . '" name="' . $prefix . '[' . $code . '][' . $kind . ']" value="' . h($values[$code][$kind] ?? '') . '" placeholder="not set"></td>';
		}
		echo '</tr>';
	}
	echo '</table>';
};

// "₹1600–4200" across the categories, for showing beside a name
$range = function (array $values, $kind) {
	$list = array_filter(array_column($values, $kind), function ($v) { return $v !== null; });
	if (!$list) return 'no price';
	return rupees(min($list)) . (max($list) > min($list) ? '–' . number_format(max($list)) : '');
};
$both = function ($type, $code) use ($prices, $range) {
	return 'New ' . $range($prices[$type][$code] ?? array(), 'new') . ' · Renewal ' . $range($prices[$type][$code] ?? array(), 'renewal');
};

$form = function ($package, $isNew) use ($modules, $prices, $grid, $range) {
	echo '<form method="post" class="biz-form">' . admin_csrf_field() . '<input type="hidden" name="action" value="save"><input type="hidden" name="is_new" value="' . ($isNew ? 1 : '') . '">';
	echo '<div class="biz-fields">';
	echo '<label>Code<input name="code" required maxlength="20" pattern="[A-Za-z][A-Za-z0-9_]{1,19}" value="' . h($package['code']) . '"' . ($isNew ? '' : ' readonly') . '></label>';
	echo '<label>Name<input name="name_en" required maxlength="60" value="' . h($package['name_en']) . '"></label>';
	echo '<label>Tamil name<input name="name_ta" maxlength="80" value="' . h($package['name_ta']) . '"></label>';
	echo '<label>Valid for (days)<input type="number" name="duration_days" min="1" max="3660" value="' . h($package['duration_days']) . '"></label>';
	echo '</div><label class="biz-check"><input type="checkbox" name="active" value="1"' . ($package['active'] ? ' checked' : '') . '> Offered (shown when registering)</label>';
	echo '<fieldset><legend>Modules</legend>';
	if ($package['all_modules']) echo '<p>Includes every module.</p>';
	else foreach ($modules as $code => $module) {
		echo '<label class="biz-check"><input type="checkbox" name="modules[]" value="' . h($code) . '"' . (in_array($code, $package['modules'], true) ? ' checked' : '') . '> ' . h($module['name_en']) . ' <small class="biz-price">' . $range($prices['module'][$code] ?? array(), 'new') . '</small></label>';
	}
	echo '</fieldset>';
	$grid('price', $prices['package'][$package['code']] ?? array());
	echo '<button type="submit" class="biz-primary">' . ($isNew ? 'Create package' : 'Save') . '</button></form>';
};

echo '<p class="biz-hint">Premium includes every module; Admin and Super user add their own screens to Premium. An empty price means you type the amount at registration.</p>';
$card = function ($code, $package) use ($modules, $form, $both) {
	$names = $package['all_modules'] ? 'All modules' : implode(', ', array_map(function ($m) use ($modules) { return $modules[$m]['name_en'] ?? $m; }, $package['modules']));
	echo '<details class="biz-card"><summary><strong>' . h($package['name_en']) . '</strong> <span class="biz-price">' . h($both('package', $code)) . '</span>'
		. ($package['active'] ? '' : ' <span class="biz-code is-off">not offered</span>') . '<small>' . h($names) . '</small></summary>';
	$form($package, false);
	if (!$package['is_builtin']) {
		echo '<form method="post" onsubmit="return confirm(\'Delete this package?\')">' . admin_csrf_field() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="code" value="' . h($code) . '"><button class="biz-danger">Delete package</button></form>';
	}
	echo '</details>';
};
$old = array();
foreach ($packages as $code => $package) {
	if (in_array($code, BIZ_COMBO_CODES, true)) $old[$code] = $package;
	elseif ($code !== BIZ_CUSTOM) $card($code, $package);
}

echo '<details class="biz-card"><summary><strong>＋ New package</strong></summary>';
$form(array('code' => '', 'name_en' => '', 'name_ta' => '', 'duration_days' => 365, 'active' => 1, 'all_modules' => 0, 'modules' => array()), true);
echo '</details>';

if ($old) {
	echo '<details class="biz-card"><summary><strong>Old combined packages</strong><small>Kept for users who already have one. Not offered: tick the single packages instead.</small></summary>';
	foreach ($old as $code => $package) $card($code, $package);
	echo '</details>';
}

echo '<h2>Add-on prices (one module)</h2><p class="biz-hint">Used when a single module is added on top of a package.</p>';
echo '<form method="post" class="biz-form">' . admin_csrf_field() . '<input type="hidden" name="action" value="addons">';
foreach ($modules as $code => $module) {
	echo '<details class="biz-card"><summary><strong>' . h($module['name_en']) . '</strong> <span class="biz-price">' . h($both('module', $code)) . '</span></summary>';
	$grid("price[$code]", $prices['module'][$code] ?? array());
	echo '</details>';
}
echo '<button type="submit" class="biz-primary">Save add-on prices</button></form>';
biz_page_end();
