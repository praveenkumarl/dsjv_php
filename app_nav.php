<?php
/*
 * The one bottom bar every page shares: Home, Panchang, New, Saved, More.
 * Printed by displayUserInfo() in lib.php. To add a module, add it to
 * getApplicationFavoriteModules() (lib.php), appVisibleModules() and the groups below.
 */

/** The package and add-ons saved in the database, or null when it has no answer. */
function appPackageModules($userType)
{
	static $cache = array();
	$info = $_SESSION['userinfo'] ?? array();
	// add-ons belong to the signed-in user, not to whoever else has the same package
	$phone = strtoupper((string)($info['user_type'] ?? '')) === $userType ? (string)($info['phone'] ?? '') : '';
	$key = "$userType|$phone";
	if (!array_key_exists($key, $cache)) {
		try {
			require_once __DIR__ . '/includes/business.php';
			$cache[$key] = biz_modules_for(biz_db(), $userType, $phone);
		} catch (Throwable $error) {
			error_log('database: package modules unavailable: ' . $error->getMessage());
			$cache[$key] = null;
		}
	}
	return $cache[$key];
}

/** Modules a package includes. Home's thumbnails and the bottom bar both use this list. */
function appVisibleModules($userType)
{
	// keys are the package constants from lib.php: their stored values differ (MATCHING is 'MATCH')
	$packages = array(
		FREE => array(),
		BIRTH => array('birth'),
		MATCHING => array('matching', 'planet'),
		BIRTHMATCH => array('birth', 'matching', 'pancha_pakshi'),
		BIRTHPANCH => array('birth', 'panchang', 'pancha_pakshi', 'tara', 'hora'),
		BIRTHPANCHMATCH => array('birth', 'matching', 'panchang', 'pancha_pakshi', 'tara', 'hora', 'planet'),
		BIRTHTHARA => array('birth', 'pancha_pakshi', 'tara', 'planet'),
		PANCHANG => array('panchang', 'pancha_pakshi', 'tara', 'hora', 'planet'),
		JAMAKOL => array('jamakol', 'planet'),
		JAMA_MATCH => array('jamakol', 'matching', 'planet'),
		JAMA_BIRTH => array('jamakol', 'birth', 'pancha_pakshi', 'planet'),
		PRASANNAM => array('prasannam'),
		NUMEROLOGY => array('numerology'),
	);
	$userType = strtoupper(trim((string)$userType));
	if ($userType === FREE) return array();
	$saved = appPackageModules($userType);
	if ($saved !== null) return $saved;
	// only until the package tables exist: every paid package then has the guide, as before
	return isset($packages[$userType])
		? array_merge(array('guide'), $packages[$userType])
		: array('guide', 'jamakol', 'panchang', 'pancha_pakshi', 'numerology', 'matching', 'birth', 'tara', 'hora', 'prasannam', 'planet', 'rasi');
}

function renderApplicationNavigation($currentLanguage, $scriptName, $userType)
{
	static $printed = false;
	if ($printed) return;
	$printed = true;

	$isEnglish = ($currentLanguage === 'english');
	$t = function ($english, $tamil) use ($isEnglish) { return $isEnglish ? $english : $tamil; };
	$e = function ($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); };
	$userType = strtoupper(trim((string)$userType));
	$visible = appVisibleModules($userType);
	$modules = getApplicationFavoriteModules($currentLanguage);
	$pictures = array('guide' => 'personal_guide', 'tara' => 'thaara_palan', 'planet' => 'planet_kaaragam');
	$can = function ($id) use ($visible) { return in_array($id, $visible, true); };

	$link = function ($href, $icon, $label) use ($e) {
		return "<a class='app-nav-row' href='" . $e($href) . "'><i class='fa " . $e($icon) . "' aria-hidden='true'></i><span>" . $e($label) . '</span></a>';
	};

	$new = array();
	foreach (array('birth', 'matching', 'jamakol', 'prasannam') as $id) {
		if ($can($id)) $new[] = array($modules[$id]['href'], $modules[$id]['icon'], $modules[$id]['label']);
	}
	$saved = array();
	foreach (array('birth' => 'birthChartDisplay.php', 'matching' => 'matchingChartDisplay.php', 'jamakol' => 'jamaChartDisplay.php') as $id => $href) {
		if ($can($id)) $saved[] = array($href, $modules[$id]['icon'], $modules[$id]['label']);
	}

	$groups = array(
		array($t('Today', 'இன்று'), array('guide', 'panchang', 'hora', 'pancha_pakshi', 'tara')),
		array($t('Charts', 'ஜாதகங்கள்'), array('birth', 'matching', 'jamakol')),
		array($t('Prediction', 'கணிப்பு'), array('prasannam', 'numerology')),
		array($t('Reference', 'குறிப்பு'), array('planet')),
	);
	$more = '';
	foreach ($groups as $group) {
		$tiles = '';
		foreach ($group[1] as $id) {
			if (!$can($id)) continue;
			$picture = 'images/' . (isset($pictures[$id]) ? $pictures[$id] : $id) . '.jpg';
			$tiles .= "<a class='app-nav-tile' href='" . $e($modules[$id]['href']) . "'><img src='" . $e($picture) . "' alt='' loading='lazy' decoding='async'><span>" . $e($modules[$id]['label']) . '</span></a>';
		}
		if ($tiles !== '') $more .= '<h3>' . $e($group[0]) . "</h3><div class='app-nav-tiles'>$tiles</div>";
	}
	$more .= "<div class='app-nav-rows'>" . $link('help.php', 'fa-question-circle-o', $t('Help', 'உதவி'));
	if (in_array($userType, array('ADMIN', 'SUPER'), true)) {
		$more .= $link($userType === 'SUPER' ? 'maintenance.php' : 'admin.php', 'fa-cog', $t('Settings', 'அமைப்புகள்'));
	}
	$more .= '</div>';

	$rows = function ($items) use ($link) {
		$html = '';
		foreach ($items as $item) $html .= $link($item[0], $item[1], $item[2]);
		return "<div class='app-nav-rows'>$html</div>";
	};

	// which key is lit
	$otherPages = array('personal_guide.php' => 'guide', 'pancha_pakshi.php' => 'pancha_pakshi', 'hora.php' => 'hora', 'star_thaara_palan.php' => 'tara', 'planet_kaaragam.php' => 'planet', 'numerology.php' => 'numerology', 'numerologyCalc.php' => 'numerology');
	$active = (in_array($scriptName, array('help.php', 'admin.php', 'maintenance.php', 'userInfo.php', 'addPlace.php', 'new_registration_mobile_admin.php', 'admin_dashboard.php', 'admin_register.php', 'admin_packages.php', 'admin_reports.php', 'admin_approvals.php'), true)
		|| (isset($otherPages[$scriptName]) && $can($otherPages[$scriptName]))) ? 'more' : '';
	if (in_array($scriptName, array('index.php', 'homepage.php', 'freeuser.php'), true)) $active = 'home';
	elseif (in_array($scriptName, array('new_panchang.php', 'gen_panchang_form.php'), true) && $can('panchang')) $active = 'panchang';
	elseif (in_array($scriptName, array('birthChartDisplay.php', 'matchingChartDisplay.php', 'jamaChartDisplay.php', 'matchBirthChart.php'), true) && $saved) $active = 'saved';
	elseif (in_array($scriptName, array('Birth_input.php', 'Birth_Chart.php', 'Matching_input.php', 'Matching_Chart.php', 'Jamakol_input.php', 'Jamakol_Chart.php', 'current_jamakol_chart.php', 'prasannam_home.php', 'prasannams.php'), true) && $new) $active = 'new';

	$key = function ($id, $icon, $label, $href = '') use ($active, $e) {
		$class = "app-nav-key app-nav-key-$id" . ($active === $id ? ' is-active' : '');
		$inside = "<i class='fa $icon' aria-hidden='true'></i><span>" . $e($label) . '</span>';
		return $href !== ''
			? "<a class='$class' href='" . $e($href) . "'" . ($active === $id ? " aria-current='page'" : '') . ">$inside</a>"
			: "<button type='button' class='$class' data-app-sheet='$id' aria-haspopup='dialog' aria-expanded='false' aria-controls='appSheet-$id'>$inside</button>";
	};
	$sheets = array();

	echo "<link rel='stylesheet' href='css/app-nav.css?v=" . filemtime(__DIR__ . '/css/app-nav.css') . "'>";
	echo "<div class='app-nav-root' data-html2canvas-ignore='true'>";
	echo "<nav class='app-nav' aria-label='" . $e($t('Main navigation', 'முதன்மை வழிசெலுத்தல்')) . "'>";
	echo $key('home', 'fa-home', $t('Home', 'முகப்பு'), 'index.php');
	if ($can('panchang')) echo $key('panchang', 'fa-calendar', $t('Panchang', 'பஞ்சாங்கம்'), 'new_panchang.php');
	if ($new) {
		echo $key('new', 'fa-plus', $t('New', 'புதிய'), count($new) === 1 ? $new[0][0] : '');
		if (count($new) > 1) $sheets['new'] = array($t('New chart', 'புதிய ஜாதகம்'), $rows($new));
	}
	if ($saved) {
		echo $key('saved', 'fa-history', $t('Saved', 'சேமிப்பு'), count($saved) === 1 ? $saved[0][0] : '');
		if (count($saved) > 1) $sheets['saved'] = array($t('Saved charts', 'சேமித்த ஜாதகங்கள்'), $rows($saved));
	}
	echo $key('more', 'fa-th-large', $t('More', 'மேலும்'));
	$sheets['more'] = array($t('All modules', 'அனைத்து பகுதிகள்'), $more);
	echo '</nav>';

	echo "<div class='app-sheet-backdrop' hidden></div>";
	foreach ($sheets as $id => $sheet) {
		echo "<section class='app-sheet' id='appSheet-$id' role='dialog' aria-modal='true' aria-label='" . $e($sheet[0]) . "' tabindex='-1' hidden>"
			. "<header><h2>" . $e($sheet[0]) . "</h2><button type='button' class='app-sheet-close' aria-label='" . $e($t('Close', 'மூடு')) . "'><i class='fa fa-times' aria-hidden='true'></i></button></header>"
			. "<div class='app-sheet-body'>" . $sheet[1] . '</div></section>';
	}
	echo '</div>';
	echo "<script src='js/app-nav.js?v=" . filemtime(__DIR__ . '/js/app-nav.js') . "'></script>";
	require_once __DIR__ . '/includes/assistant.php';
	asst_render($currentLanguage, $scriptName, $userType, $visible);
}
