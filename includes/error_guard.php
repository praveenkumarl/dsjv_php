<?php
/**
 * Keeps technical detail off the screen.
 *
 * PHP errors, uncaught exceptions and database messages go to the server log.
 * The person using the app only sees a generic message with recovery steps,
 * in Tamil or English.
 */
if (defined('APP_ERROR_GUARD')) {
	return;
}
define('APP_ERROR_GUARD', true);

if (PHP_SAPI !== 'cli') {
	ini_set('display_errors', '0');
	ini_set('display_startup_errors', '0');
	ini_set('html_errors', '0');
	ini_set('log_errors', '1');
}

function app_error_language()
{
	$language = isset($_COOKIE['language']) && is_string($_COOKIE['language']) ? strtolower($_COOKIE['language']) : '';
	return $language === 'english' ? 'english' : 'tamil';
}

function app_error_text()
{
	if (app_error_language() === 'english') {
		return array(
			'lang' => 'en',
			'title' => 'Something went wrong',
			'body' => 'We could not complete this just now.',
			'steps' => array('Check your internet connection.', 'Tap Try again.', 'If it still happens, go to Home and start again.'),
			'retry' => 'Try again',
			'home' => 'Home',
			'short' => 'Something went wrong. Check your internet connection and try again.'
		);
	}

	return array(
		'lang' => 'ta',
		'title' => 'ஏதோ தவறு நடந்துவிட்டது',
		'body' => 'இப்போது இதை முடிக்க முடியவில்லை.',
		'steps' => array('இணைய இணைப்பைச் சரிபார்க்கவும்.', '"மீண்டும் முயற்சி" என்பதைத் தொடவும்.', 'மீண்டும் நடந்தால், முகப்புக்குச் சென்று புதிதாகத் தொடங்கவும்.'),
		'retry' => 'மீண்டும் முயற்சி',
		'home' => 'முகப்பு',
		'short' => 'ஏதோ தவறு நடந்துவிட்டது. இணைய இணைப்பைச் சரிபார்த்து மீண்டும் முயற்சிக்கவும்.'
	);
}

/** Relative link back to the start page, also from api/v1/ and migrate/. */
function app_home_href()
{
	$script = isset($_SERVER['SCRIPT_FILENAME']) ? str_replace('\\', '/', (string)$_SERVER['SCRIPT_FILENAME']) : '';
	$root = str_replace('\\', '/', dirname(__DIR__)) . '/';
	$depth = stripos($script, $root) === 0 ? substr_count(substr($script, strlen($root)), '/') : 0;
	return str_repeat('../', $depth) . 'index.php';
}

function app_response_type()
{
	foreach (headers_list() as $header) {
		if (stripos($header, 'Content-Type:') === 0) {
			return strtolower(trim(substr($header, 13)));
		}
	}
	return '';
}

function app_wants_json()
{
	if (strpos(app_response_type(), 'json') !== false) {
		return true;
	}
	$requestedWith = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) : '';
	$accept = isset($_SERVER['HTTP_ACCEPT']) ? strtolower($_SERVER['HTTP_ACCEPT']) : '';
	$script = isset($_SERVER['SCRIPT_NAME']) ? strtolower(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'])) : '';
	if (isset($_GET['format']) && $_GET['format'] !== 'json') {
		return false;
	}
	return $requestedWith === 'xmlhttprequest'
		|| (strpos($accept, 'application/json') !== false && strpos($accept, 'text/html') === false)
		|| (isset($_GET['format']) && $_GET['format'] === 'json')
		|| preg_match('~(_api\.php$|/api/)~', $script) === 1;
}

/** The error card. $overlay covers a page that was already partly sent. */
function app_error_markup($overlay, $body = null)
{
	$text = app_error_text();
	if ($body !== null) {
		$text['body'] = $body;
	}
	$escape = function ($value) {
		return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
	};
	$steps = '';
	foreach ($text['steps'] as $step) {
		$steps .= '<li style="margin:0 0 6px">' . $escape($step) . '</li>';
	}
	$button = 'display:block;box-sizing:border-box;width:100%;min-height:48px;margin:10px 0 0;padding:12px 16px;border-radius:12px;font:700 16px/1.4 system-ui,sans-serif;text-align:center;text-decoration:none;cursor:pointer;';

	return '<div role="alert" lang="' . $text['lang'] . '" style="' . ($overlay ? 'position:fixed;top:0;right:0;bottom:0;left:0;z-index:2147483647;' : 'min-height:100vh;')
		. 'display:flex;align-items:center;justify-content:center;box-sizing:border-box;margin:0;padding:20px;overflow:auto;background:#141428;">'
		. '<div style="box-sizing:border-box;width:100%;max-width:420px;padding:28px 22px;border-radius:18px;background:#ffffff;color:#1d1b33;font:400 16px/1.6 system-ui,sans-serif;text-align:left;">'
		. '<h1 style="margin:0 0 10px;color:#1d1b33;font:800 21px/1.4 system-ui,sans-serif;text-align:center">' . $escape($text['title']) . '</h1>'
		. '<p style="margin:0 0 14px;color:#1d1b33;text-align:center">' . $escape($text['body']) . '</p>'
		. '<ol style="margin:0 0 8px;padding-left:22px;color:#3b3954">' . $steps . '</ol>'
		. '<button type="button" onclick="window.location.reload()" style="' . $button . 'border:0;background:#4b2a8a;color:#ffffff;">' . $escape($text['retry']) . '</button>'
		. '<a href="' . $escape(app_home_href()) . '" target="_top" style="' . $button . 'border:2px solid #4b2a8a;background:#ffffff;color:#4b2a8a;">' . $escape($text['home']) . '</a>'
		. '</div></div>';
}

/** Show the generic failure in whatever form this response takes. */
function app_show_failure($status = 500, $body = null)
{
	static $shown = false;
	if ($shown || PHP_SAPI === 'cli') {
		return;
	}
	$shown = true;

	$json = app_wants_json();
	$type = app_response_type();

	// Drop any half-built page that has not left the server yet.
	while (ob_get_level() > 0) {
		if (!@ob_end_clean()) {
			break;
		}
	}

	$sent = headers_sent();
	if (!$sent) {
		http_response_code($status);
		header_remove('Content-Disposition');
		header_remove('Content-Length');
		header_remove('Content-Encoding');
		header('Cache-Control: no-store');
	}

	if ($json) {
		if (!$sent) {
			header('Content-Type: application/json; charset=utf-8');
		}
		$text = app_error_text();
		$message = $body !== null ? $body : $text['short'];
		echo json_encode(array('ok' => false, 'error' => $message, 'message' => $message), JSON_UNESCAPED_UNICODE);
		return;
	}

	// Stylesheets, scripts, images and PDFs are not screens: send nothing readable.
	if ($type !== '' && strpos($type, 'text/html') === false && strpos($type, 'text/plain') === false) {
		return;
	}

	if (!$sent) {
		header('Content-Type: text/html; charset=utf-8');
		$text = app_error_text();
		echo '<!DOCTYPE html><html lang="' . $text['lang'] . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
			. '<title>' . htmlspecialchars($text['title'], ENT_QUOTES, 'UTF-8') . '</title></head><body style="margin:0">'
			. app_error_markup(false, $body) . '</body></html>';
		return;
	}

	// Close whatever element the page stopped in, then cover it.
	echo '"\'></script></style></textarea></select></table>' . app_error_markup(true, $body);
}

/**
 * Log the real reason, show the error screen and stop.
 * $advice may give a plain explanation for the person, as
 * array('english' => '...', 'tamil' => '...'). Never put technical detail in it.
 */
function app_fail($detail, $status = 500, $advice = null)
{
	error_log('app_fail: ' . $detail);
	app_show_failure($status, is_array($advice) ? $advice[app_error_language()] : null);
	exit;
}

/** A failed query inside a page that can carry on: log it and show a short note. */
function app_db_failure($detail)
{
	error_log('database: ' . $detail);
	if (PHP_SAPI === 'cli') {
		return;
	}
	$text = app_error_text();
	echo '<div role="alert" style="box-sizing:border-box;max-width:420px;margin:12px auto;padding:12px 14px;border-radius:10px;border:2px solid #b3261e;background:#ffffff;color:#1d1b33;font:600 15px/1.5 system-ui,sans-serif">'
		. htmlspecialchars($text['short'], ENT_QUOTES, 'UTF-8') . '</div>';
}

if (PHP_SAPI !== 'cli') {
	set_exception_handler(function ($exception) {
		error_log(sprintf(
			'Uncaught %s: %s in %s:%d%s%s',
			get_class($exception),
			$exception->getMessage(),
			$exception->getFile(),
			$exception->getLine(),
			PHP_EOL,
			$exception->getTraceAsString()
		));
		app_show_failure(500);
	});

	register_shutdown_function(function () {
		$error = error_get_last();
		if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR), true)) {
			// PHP has already written the detail to the log.
			app_show_failure(500);
		}
	});
}
