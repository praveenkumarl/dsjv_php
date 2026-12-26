<?php
/*
 * Answers a question about the page the member has open.
 *
 * The web pages (js/assistant.js) send JSON: page, question, history, facts, text, fields.
 *   Answer: {ok, reply, left, open} or {ok: false, code, message}.
 * The Android app's own voice sheet sends a form: query, locale, key, current_url, screen_context.
 *   It has no session, so the member is found by the device key, as in athenticate_mobile.php.
 *   Answer: {reply, navigate_to, action}, always with status 200 so the app reads it out.
 */
ob_start(); // lib.php prints a stray <head> fragment
require_once __DIR__ . '/lib.php';
ob_end_clean();
require_once __DIR__ . '/includes/business.php';
require_once __DIR__ . '/includes/assistant.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$native = isset($_POST['query']);
$language = $native
	? (stripos((string)($_POST['locale'] ?? ''), 'ta') === 0 ? 'tamil' : 'english')
	: app_error_language();

function asst_finish($status, array $answer)
{
	global $native;
	http_response_code($native ? 200 : $status);
	echo json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
}

function asst_refuse($status, $code)
{
	global $native, $language;
	$message = asst_message($code, $language);
	asst_finish($status, $native
		? array('reply' => $message, 'navigate_to' => null, 'action' => 'none')
		: array('ok' => false, 'code' => $code, 'message' => $message));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	http_response_code(405);
	exit('{"ok":false}');
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > ASST_MAX_BODY) asst_refuse(413, 'busy');

// ---- what was asked, about which page
if ($native) {
	$in = array('page' => asst_page($_POST['current_url'] ?? ''), 'question' => $_POST['query'], 'text' => $_POST['screen_context'] ?? '');
} else {
	// a form on another site cannot send this header, so it cannot spend a member's questions
	if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') asst_refuse(403, 'busy');
	$in = json_decode((string)file_get_contents('php://input'), true);
	if (!is_array($in)) asst_refuse(400, 'busy');
	// the language of the open page, also when its session has ended
	if (in_array($in['lang'] ?? '', array('ta', 'en'), true)) $language = $in['lang'] === 'en' ? 'english' : 'tamil';
}
$string = function ($key) use ($in) { return is_string($in[$key] ?? null) ? $in[$key] : ''; };

// ---- who is asking
$phone = $userType = '';
$known = array();
if ($native) {
	$key = (string)($_POST['key'] ?? '');
	if (isInternalServerRequest() && preg_match('/^[A-Za-z0-9_\-]{8,64}$/', $key)) {
		$found = biz_q(biz_db(), 'SELECT name, phone, user_type FROM user WHERE imei=?', array($key));
		if (count($found) === 1) list($known[], $phone, $userType) = array_values($found[0]);
	}
} elseif (isLogged()) {
	$phone = (string)($_SESSION['userinfo']['phone'] ?? $_SESSION['phone'] ?? '');
	$userType = (string)($_SESSION['user_type'] ?? '');
	foreach (array('name', 'office_name', 'office_contact') as $field) $known[] = trim((string)($_SESSION['userinfo'][$field] ?? ''));
	$born = is_array($_SESSION['birth_chart_input'] ?? null) ? $_SESSION['birth_chart_input'] : array();
	foreach (array($born, $_SESSION['guide_birth']['chart'] ?? array()) as $person) {
		$known[] = trim((string)($person['name'] ?? $person['nName'] ?? ''));
		$known = array_merge($known, asst_date_forms($person['nDate'] ?? $person['in_date'] ?? $person['date'] ?? ''));
	}
}
if ($phone === '') asst_refuse(401, 'login');
if ($native) {
	// appVisibleModules() looks up add-ons for the signed-in member
	$_SESSION['userinfo'] = array('phone' => $phone, 'user_type' => $userType);
}
$page = asst_page($string('page'));
$modules = appVisibleModules($userType);
$native ? session_abort() : session_write_close(); // the answer takes seconds; other pages must not wait for it
if (!asst_page_allowed($page, $userType, $modules)) asst_refuse(403, 'package');

$question = asst_clean($string('question'), ASST_MAX_QUESTION + 1);
if ($question === '') asst_refuse(400, 'empty');
if (mb_strlen($question) > ASST_MAX_QUESTION) asst_refuse(400, 'long');

// ---- "open Panchang" needs no AI
if (preg_match('/^\s*(please |open|go|launch|navigate|switch)|(திற|செல்)\S*\s*$/iu', $question)) {
	ob_start();
	include __DIR__ . '/app_ui_config.php';
	ob_end_clean();
	$route = asst_route($question, $appUiConfig['voice_routes']);
	if ($route !== null && $route !== 'new_logout.php' && is_file(__DIR__ . "/$route")) {
		$message = asst_message('open', $language);
		asst_finish(200, $native
			? array('reply' => $message, 'navigate_to' => $route, 'action' => 'navigate')
			: array('ok' => true, 'reply' => $message, 'open' => $route));
	}
}

// ---- only what an answer needs leaves this server
$private = asst_private_values(is_array($in['fields'] ?? null) ? $in['fields'] : array(), ASST_PAGES[$page], $known);
$text = asst_clean($string('text'), ASST_MAX_PAGE + 1);
$cut = !empty($in['cut']) || mb_strlen($text) > ASST_MAX_PAGE;
$text = asst_redact(mb_substr($text, 0, ASST_MAX_PAGE), $private);
$facts = asst_clean($string('facts'), ASST_MAX_FACTS); // printed by our own page without names or birth details
if (mb_strlen($text) + mb_strlen($facts) < 40) asst_refuse(422, 'nopage');
$history = asst_history($in['history'] ?? null);
foreach ($history as &$turn) $turn['content'] = asst_redact($turn['content'], $private);
unset($turn);

$apiKey = asst_api_key();
if ($apiKey === '') {
	error_log('voice_assistant: no API key. Put it in deepinfra_api_key.txt or DEEPINFRA_API_KEY.');
	asst_refuse(503, 'busy');
}

$now = time();
try {
	list($allowed, $reason, $left) = asst_use(biz_db(), $phone, $now);
} catch (mysqli_sql_exception $error) {
	// without the counter there is no limit on cost, so do not ask
	error_log('voice_assistant: usage table unavailable, run migrations/20261226_assistant_usage.sql: ' . $error->getMessage());
	asst_refuse(503, 'busy');
}
if (!$allowed) asst_refuse(429, $reason);

$reply = '';
try {
	$today = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('j F Y');
	$messages = asst_messages($language, $page, $facts, $text, $cut, $history, asst_redact($question, $private), $today);
	$reply = asst_reply(asst_ask($apiKey, $messages, $native ? 13 : 30)); // the app itself gives up after 15 seconds
	if ($reply === '') error_log('voice_assistant: empty answer');
} catch (RuntimeException $error) {
	error_log('voice_assistant: ' . $error->getMessage());
}
if ($reply === '') {
	asst_give_back(biz_db(), $phone, $now);
	asst_refuse(502, 'busy');
}

asst_finish(200, $native
	? array('reply' => $reply, 'navigate_to' => null, 'action' => 'answer')
	: array('ok' => true, 'reply' => $reply, 'left' => $left));
