<?php
// Admin PIN: the one admin signal a visitor cannot make up. The role held in the session
// can be forged, so every admin page calls admin_require() before it reads or writes.
require_once __DIR__ . '/error_guard.php';

if (!defined('ADMIN_PIN_DIR')) define('ADMIN_PIN_DIR', dirname(__DIR__) . '/config');

const ADMIN_PIN_IDLE_SECONDS = 1800;
const ADMIN_PIN_LOCK_SECONDS = 900;
const ADMIN_PIN_MAX_TRIES = 5;
// Both files start with this, so fetching them over the web shows nothing.
const ADMIN_PIN_GUARD = "<?php exit; ?>\n";

// Where a visitor may be sent after entering the PIN.
const ADMIN_PIN_PAGES = array('admin.php', 'maintenance.php', 'userInfo.php', 'addPlace.php',
	'new_registration_mobile_admin.php', 'admin_dashboard.php', 'admin_register.php', 'admin_packages.php', 'admin_reports.php', 'admin_approvals.php');

function admin_pin_file() { return ADMIN_PIN_DIR . '/admin_pin.secret.php'; }
function admin_pin_attempts_file() { return ADMIN_PIN_DIR . '/admin_pin.attempts.php'; }

// The stored password_hash, or null when no usable PIN has been set.
function admin_pin_hash()
{
	if (!is_file(admin_pin_file())) return null;
	$hash = trim(str_replace(trim(ADMIN_PIN_GUARD), '', (string)file_get_contents(admin_pin_file())));
	$info = password_get_info($hash);
	return empty($info['algo']) ? null : $hash;
}

function admin_pin_valid_format($pin)
{
	return is_string($pin) && preg_match('/^\d{6,12}$/D', $pin) === 1;
}

function admin_pin_save($pin)
{
	if (!admin_pin_valid_format($pin)) return false;
	if (!is_dir(ADMIN_PIN_DIR) && !mkdir(ADMIN_PIN_DIR, 0750, true)) return false;
	if (file_put_contents(admin_pin_file(), ADMIN_PIN_GUARD . password_hash($pin, PASSWORD_DEFAULT) . "\n", LOCK_EX) === false) {
		return false;
	}
	@chmod(admin_pin_file(), 0640);
	return true;
}

// The connecting address. Forwarded-for headers are ignored: the caller writes them.
function admin_pin_address()
{
	$address = (string)($_SERVER['REMOTE_ADDR'] ?? '');
	$packed = @inet_pton($address);
	// one IPv6 user normally holds a whole /64, so count that as one address
	if ($packed !== false && strlen($packed) === 16) return bin2hex(substr($packed, 0, 8));
	return $address;
}

/**
 * Checks one try and records it. Returns 'ok', 'wrong', 'locked' or 'unavailable'.
 * The attempts file stays locked while checking, so parallel tries are counted one by one.
 */
function admin_pin_attempt($pin, $address, $now)
{
	$hash = admin_pin_hash();
	$handle = $hash === null ? false : @fopen(admin_pin_attempts_file(), 'c+');
	// without somewhere to count wrong tries, refuse everything
	if ($handle === false || !flock($handle, LOCK_EX)) {
		error_log('admin PIN: no PIN set, or ' . ADMIN_PIN_DIR . ' is not writable');
		return 'unavailable';
	}

	$stored = json_decode(str_replace(trim(ADMIN_PIN_GUARD), '', (string)stream_get_contents($handle)), true);
	$records = array();
	foreach (is_array($stored) ? $stored : array() as $key => $record) {
		if ($now - $record['last'] < ADMIN_PIN_LOCK_SECONDS) $records[$key] = $record;
	}

	$key = hash('sha256', $address);
	$record = $records[$key] ?? array('tries' => 0, 'last' => $now);
	if ($record['tries'] >= ADMIN_PIN_MAX_TRIES) {
		$result = 'locked';
	} elseif (is_string($pin) && password_verify($pin, $hash)) {
		$result = 'ok';
		unset($records[$key]);
	} else {
		$records[$key] = array('tries' => $record['tries'] + 1, 'last' => $now);
		$result = $records[$key]['tries'] >= ADMIN_PIN_MAX_TRIES ? 'locked' : 'wrong';
	}

	$saved = ftruncate($handle, 0) && rewind($handle)
		&& fwrite($handle, ADMIN_PIN_GUARD . json_encode($records)) !== false && fflush($handle);
	flock($handle, LOCK_UN);
	fclose($handle);
	return $saved ? $result : 'unavailable';
}

function admin_session_start()
{
	if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

function admin_pin_open_session($now)
{
	admin_session_start();
	if (!headers_sent()) session_regenerate_id(true);
	// tied to the stored hash, so changing the PIN signs everyone out
	$_SESSION['admin_pin'] = array('seen' => $now, 'stamp' => hash('sha256', (string)admin_pin_hash()));
}

function admin_pin_session_ok($now)
{
	$state = $_SESSION['admin_pin'] ?? null;
	$hash = admin_pin_hash();
	if ($hash === null || !is_array($state) || $now - $state['seen'] >= ADMIN_PIN_IDLE_SECONDS
		|| !hash_equals(hash('sha256', $hash), $state['stamp'])) {
		unset($_SESSION['admin_pin']);
		return false;
	}
	$_SESSION['admin_pin']['seen'] = $now;
	return true;
}

function admin_csrf_token()
{
	admin_session_start();
	if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
	return $_SESSION['admin_csrf'];
}

function admin_csrf_field()
{
	return '<input type="hidden" name="admin_csrf" value="' . admin_csrf_token() . '">';
}

function admin_csrf_ok()
{
	$sent = $_POST['admin_csrf'] ?? null;
	return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && is_string($sent)
		&& !empty($_SESSION['admin_csrf']) && hash_equals($_SESSION['admin_csrf'], $sent);
}

// Stops any admin action that did not come from one of our own forms.
function admin_require_csrf()
{
	if (admin_csrf_ok()) return;
	$english = app_error_language() === 'english';
	admin_pin_stop(403, $english
		? 'This request could not be verified. Go back, reload the page and try again.'
		: 'இந்தக் கோரிக்கையைச் சரிபார்க்க முடியவில்லை. பின் சென்று, பக்கத்தை மீண்டும் ஏற்றி முயலவும்.');
}

function admin_pin_stop($status, $message)
{
	if (!headers_sent()) {
		http_response_code($status);
		header('Content-Type: text/html; charset=utf-8');
		header('Cache-Control: no-store');
	}
	echo admin_pin_page('<p class="pin-note">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>');
	exit;
}

/**
 * Call first on every admin page. $roles is who the page was already meant for;
 * the PIN is what proves it. Does not return unless both pass.
 */
function admin_require(array $roles = array('ADMIN'))
{
	admin_session_start();
	$english = app_error_language() === 'english';

	$role = $_SESSION['userinfo']['user_type'] ?? '';
	if (!in_array($role, $roles, true)) {
		admin_pin_stop(403, $english ? 'You are not authorised to access this page.'
			: 'இந்தப் பக்கத்தைப் பார்க்க உங்களுக்கு அனுமதி இல்லை.');
	}
	if (admin_pin_hash() === null) {
		admin_pin_stop(503, ($english
			? 'Admin pages are closed until an admin PIN is set on the server. Run: '
			: 'சர்வரில் அட்மின் PIN அமைக்கும் வரை அட்மின் பக்கங்கள் மூடப்பட்டிருக்கும். இயக்கவும்: ')
			. 'php scripts/set_admin_pin.php');
	}
	if (admin_pin_session_ok(time())) return;

	// only a plain page view can be resumed; a form post starts again from the admin page
	$next = 'admin.php';
	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
		$next = admin_pin_next(basename((string)($_SERVER['SCRIPT_NAME'] ?? ''))
			. (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']));
	}
	if (!headers_sent()) {
		http_response_code(403);
		header('Cache-Control: no-store');
	}
	echo admin_pin_page(admin_pin_form($next));
	exit;
}

// Keeps the return address on this site and on the list above.
function admin_pin_next($next)
{
	if (is_string($next) && preg_match('/^([A-Za-z_]+\.php)(\?[A-Za-z0-9_=&%+.-]*)?$/D', $next, $parts)
		&& in_array($parts[1], ADMIN_PIN_PAGES, true)) {
		return $next;
	}
	return 'admin.php';
}

function admin_pin_form($next, $error = '')
{
	$english = app_error_language() === 'english';
	$escape = function ($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); };
	return '<form method="post" action="admin_pin.php">'
		. ($error === '' ? '' : '<p class="pin-error" role="alert">' . $escape($error) . '</p>')
		. '<label for="pin">' . ($english ? 'Enter the admin PIN' : 'அட்மின் PIN-ஐ உள்ளிடவும்') . '</label>'
		. '<input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6,12}" maxlength="12" autocomplete="off" required autofocus>'
		. '<input type="hidden" name="next" value="' . $escape($next) . '">'
		. admin_csrf_field()
		. '<button type="submit">' . ($english ? 'Unlock' : 'திற') . '</button>'
		. '</form>';
}

function admin_pin_page($body)
{
	$english = app_error_language() === 'english';
	$title = $english ? 'Admin PIN' : 'அட்மின் PIN';
	return '<!doctype html><html lang="' . ($english ? 'en' : 'ta') . '"><head><meta charset="utf-8">'
		. '<meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . ' | PNK Astro</title>'
		. '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;padding:16px;box-sizing:border-box;'
		. 'background:linear-gradient(135deg,#f3f6fa,#e8eef5);color:#1d2b40;font:16px/1.5 system-ui,sans-serif}'
		. 'main{width:100%;max-width:360px;background:#fff;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(23,42,61,.12)}'
		. 'h1{margin:0 0 16px;font-size:20px;color:#172a3d}label{display:block;margin-bottom:8px;font-weight:600}'
		. 'input[type=password]{width:100%;box-sizing:border-box;padding:12px;font-size:22px;letter-spacing:6px;text-align:center;'
		. 'border:1px solid #c5d0dd;border-radius:10px;background:#edf2f7;color:#1d2b40}'
		. 'button{width:100%;margin-top:14px;padding:12px;border:0;border-radius:10px;background:#315b91;color:#fff;font-size:16px;font-weight:600;cursor:pointer}'
		. 'a{display:block;margin-top:14px;text-align:center;color:#315b91}.pin-error{color:#a33845;font-weight:600}.pin-note{margin:0;overflow-wrap:anywhere}</style>'
		. '</head><body><main><h1>' . $title . '</h1>' . $body
		. '<a href="index.php">' . ($english ? 'Home' : 'முகப்பு') . '</a></main></body></html>';
}
