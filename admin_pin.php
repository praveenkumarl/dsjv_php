<?php
// The PIN entry form. Admin pages show the same form; this receives it.
require_once __DIR__ . '/webview_only.php';
require_once __DIR__ . '/includes/admin_pin.php';

admin_session_start();
$next = admin_pin_next($_POST['next'] ?? $_GET['next'] ?? 'admin.php');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
	header('Cache-Control: no-store');
	echo admin_pin_page(admin_pin_form($next));
	exit;
}

admin_require_csrf();

$english = app_error_language() === 'english';
$result = admin_pin_attempt($_POST['pin'] ?? '', admin_pin_address(), time());
if ($result === 'ok') {
	admin_pin_open_session(time());
	header('Location: ' . $next, true, 303);
	exit;
}

$messages = array(
	'wrong' => array(403, $english ? 'Wrong PIN.' : 'தவறான PIN.'),
	'locked' => array(429, $english ? 'Too many wrong tries. Try again after 15 minutes.'
		: 'பல முறை தவறாக உள்ளிடப்பட்டது. 15 நிமிடங்களுக்குப் பிறகு முயலவும்.'),
	'unavailable' => array(503, $english ? 'The admin PIN is not set up on the server.'
		: 'சர்வரில் அட்மின் PIN அமைக்கப்படவில்லை.'),
);
http_response_code($messages[$result][0]);
header('Cache-Control: no-store');
echo admin_pin_page(admin_pin_form($next, $messages[$result][1]));
