<?php
/*
 * Shared top and bottom of the package, payment, dashboard and report pages.
 * Include after lib.php. Only admins and super users, past the PIN, get through.
 */
require_once __DIR__ . '/admin_pin.php';
require_once __DIR__ . '/business.php';
require_once __DIR__ . '/upi.php';
admin_require(array('ADMIN', 'SUPER'));

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function rupees($value) { return '₹' . number_format((float)$value, (float)$value == floor((float)$value) ? 0 : 2); }
function biz_actor_phone() { return (string)($_SESSION['userinfo']['phone'] ?? ''); }
function biz_actor_role() { return (string)($_SESSION['userinfo']['user_type'] ?? ''); }

function biz_page_start($title, $active)
{
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
	echo '<title>' . h($title) . ' | PNK Astro Labs</title>';
	echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">';
	// the same styles the Help page uses, so the shared header and theme look as they do there
	foreach (array('main', 'module-landing', 'modules-modern') as $sheet) {
		echo '<link rel="stylesheet" href="css/' . $sheet . '.css?v=' . filemtime(dirname(__DIR__) . "/css/$sheet.css") . '">';
	}
	echo '<link rel="stylesheet" href="css/client_theme_css.php">';
	echo '<link rel="stylesheet" href="css/business.css?v=' . filemtime(dirname(__DIR__) . '/css/business.css') . '">';
	echo '<script src="js/app-ui.js?v=' . filemtime(dirname(__DIR__) . '/js/app-ui.js') . '"></script>';
	echo '</head><body class="module-modern biz-page">';
	displayUserInfo($_SESSION['userinfo']);
	echo '<main class="biz"><nav class="biz-tabs" aria-label="Business pages">';
	$home = biz_actor_role() === 'ADMIN' ? 'admin.php' : 'maintenance.php';
	require_once __DIR__ . '/signup.php';
	$waiting = upi_ready(biz_db()) ? count(upi_pending(biz_db())) + count(signup_pending(biz_db())) : 0;
	foreach (array('dashboard' => array('admin_dashboard.php', 'Dashboard', 'fa-bar-chart'), 'register' => array('admin_register.php', 'Register & pay', 'fa-user-plus'),
		'approvals' => array('admin_approvals.php', 'Approvals' . ($waiting ? " ($waiting)" : ''), 'fa-check-circle'),
		'packages' => array('admin_packages.php', 'Packages', 'fa-cubes'), 'reports' => array('admin_reports.php', 'Reports', 'fa-file-excel-o'),
		'users' => array($home, 'Users', 'fa-users')) as $key => $tab) {
		echo '<a href="' . $tab[0] . '"' . ($key === $active ? ' class="is-active" aria-current="page"' : '') . '><i class="fa ' . $tab[2] . '" aria-hidden="true"></i> ' . h($tab[1]) . '</a>';
	}
	echo '</nav><h1>' . h($title) . '</h1>';
	if (!biz_ready(biz_db())) {
		echo '<p class="biz-alert is-error">The package tables are not set up yet. Import <code>migrations/20261224_packages_payments.sql</code> into the database.</p></main></body></html>';
		exit;
	}
}

function biz_notice($message, $error = false)
{
	if ($message !== '') echo '<p class="biz-alert' . ($error ? ' is-error' : '') . '" role="status">' . h($message) . '</p>';
}

// A one-tap renew button, or a link to the form when the price has to be chosen.
function biz_renew_button($db, $rowid)
{
	$offer = biz_renewal_offer($db, $rowid);
	if (!$offer) return '<a href="admin_register.php?user=' . (int)$rowid . '">Renew…</a>';
	return '<form method="post" action="admin_register.php" class="biz-renew" onsubmit="this.querySelector(\'button\').disabled=true">' . admin_csrf_field()
		. '<input type="hidden" name="action" value="renew"><input type="hidden" name="rowid" value="' . (int)$rowid . '">'
		. '<button title="' . h($offer['name']) . '">Renew ' . rupees($offer['amount']) . '</button></form>';
}

// Opens WhatsApp with the member's own renewal link typed in. Empty until a UPI ID is saved.
function biz_remind_button($db, $rowid)
{
	static $on = null;
	if ($on === null) $on = upi_ready($db) && upi_setting($db, 'upi_id') !== '';
	if (!$on) return '';
	$folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.');
	$scheme = in_array($_SERVER['HTTP_HOST'] ?? '', array('localhost', '127.0.0.1'), true) ? 'http' : 'https';
	$url = upi_remind_url($db, $rowid, $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $folder . '/pay.php');
	return $url ? ' <a class="biz-remind" href="' . h($url) . '"><i class="fa fa-whatsapp" aria-hidden="true"></i> Remind</a>' : '';
}

function biz_page_end()
{
	echo '</main></body></html>';
}
