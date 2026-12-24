<?php
// Admin PIN rules. Works in a temporary directory and never touches the database or a real PIN.
define('ADMIN_PIN_DIR', sys_get_temp_dir() . '/admin-pin-test-' . bin2hex(random_bytes(6)));
require_once __DIR__ . '/../includes/admin_pin.php';

register_shutdown_function(function () {
	@unlink(admin_pin_file());
	@unlink(admin_pin_attempts_file());
	@rmdir(ADMIN_PIN_DIR);
});

function check($condition, $message)
{
	if (!$condition) {
		fwrite(STDERR, "FAIL: $message\n");
		exit(1);
	}
}

session_save_path(sys_get_temp_dir());
ob_start(); // keeps headers unsent so the session id can be renewed
session_start();
$now = 1000000;
$pin = (string)random_int(100000, 999999);
$wrong = $pin === '111111' ? '222222' : '111111';

check(admin_pin_hash() === null, 'no default PIN');
check(admin_pin_attempt($pin, '10.0.0.1', $now) === 'unavailable', 'closed while unset');
foreach (array('12345', '1234567890123', 'abcdef', "123456\n", '', null) as $bad) {
	check(admin_pin_save($bad) === false, 'rejects ' . json_encode($bad));
}
check(admin_pin_save($pin), 'saves a six digit PIN');
$stored = file_get_contents(admin_pin_file());
check(strpos($stored, $pin) === false && strpos($stored, '<?php exit; ?>') === 0, 'only a guarded hash is stored');

for ($i = 1; $i <= 4; $i++) check(admin_pin_attempt($wrong, '10.0.0.1', $now) === 'wrong', "wrong try $i");
check(admin_pin_attempt($wrong, '10.0.0.1', $now) === 'locked', 'fifth wrong try locks');
check(admin_pin_attempt($pin, '10.0.0.1', $now + 899) === 'locked', 'right PIN refused while locked');
check(admin_pin_attempt($pin, '10.0.0.2', $now) === 'ok', 'other address not locked');
check(admin_pin_attempt($pin, '10.0.0.1', $now + 900) === 'ok', 'lock ends after 15 minutes');
check(admin_pin_attempt(array($pin), '10.0.0.3', $now) === 'wrong', 'array is not a PIN');

$before = session_id();
admin_pin_open_session($now);
check(session_id() !== $before, 'session id renewed');
check(admin_pin_session_ok($now + 1799), 'open within 30 minutes');
check(admin_pin_session_ok($now + 3500), 'use keeps it open');
check(!admin_pin_session_ok($now + 3500 + 1800), 'closes after 30 idle minutes');
check(!admin_pin_session_ok($now), 'stays closed once expired');
admin_pin_open_session($now);
admin_pin_save($pin);
check(!admin_pin_session_ok($now + 1), 'changing the PIN signs out');

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = array('admin_csrf' => admin_csrf_token());
check(admin_csrf_ok(), 'own token accepted');
foreach (array(array(), array('admin_csrf' => 'x'), array('admin_csrf' => array())) as $post) {
	$_POST = $post;
	check(!admin_csrf_ok(), 'missing or wrong token refused');
}
$_POST = array('admin_csrf' => admin_csrf_token());
$_SERVER['REQUEST_METHOD'] = 'GET';
check(!admin_csrf_ok(), 'GET is never an action');

check(admin_pin_next('userInfo.php?rowid=5') === 'userInfo.php?rowid=5', 'keeps an admin page');
foreach (array('https://evil.example/', '//evil.example', 'index.php', "admin.php\r\nX: y", '../admin.php', null) as $bad) {
	check(admin_pin_next($bad) === 'admin.php', 'refuses return to ' . json_encode($bad));
}

// every admin page calls the gate
foreach (array('admin', 'maintenance', 'userInfo', 'userUpdate', 'userDelete', 'actAs', 'backend-search_admin',
	'AppInfoUpdate', 'addPlace', 'new_registration_mobile_admin', 'savePlanetKaaragamToDB', 'expire_user',
	'Expiry_alert', 'seed_image_remedy_text', 'client_theme_admin_controller') as $page) {
	check(strpos(file_get_contents(__DIR__ . "/../$page.php"), 'admin_require(') !== false, "$page.php is gated");
}

session_destroy();
ob_end_clean();
echo "admin PIN tests passed\n";
