<?php

require_once __DIR__ . '/includes/pancha_pakshi_service.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

function pp_send_json($payload, $statusCode)
{
	http_response_code($statusCode);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
	exit;
}

function pp_saved_settings()
{
	if (isset($_SESSION['pancha_pakshi_settings']) && is_array($_SESSION['pancha_pakshi_settings'])) {
		return $_SESSION['pancha_pakshi_settings'];
	}

	return array(
		'timeMode' => isset($_COOKIE['pp_time_mode']) ? $_COOKIE['pp_time_mode'] : null,
		'pakshaAt' => isset($_COOKIE['pp_paksha_at']) ? $_COOKIE['pp_paksha_at'] : null,
		'durationProfile' => isset($_COOKIE['pp_duration_profile']) ? $_COOKIE['pp_duration_profile'] : null,
		'locale' => isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'en' : 'ta'
	);
}

$action = isset($_GET['action']) ? trim((string)$_GET['action']) : '';
if ($action === 'evaluate') {
	// The Panchang's own functions; loaded at top level so its settings stay global.
	ob_start();
	require_once __DIR__ . '/lib.php';
	ob_end_clean();
}
if ($action === '') {
	$pathParts = explode('/', trim(parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/'));
	$action = end($pathParts);
}

try {
	list($config, $checksum) = pp_load_config();
	$savedSettings = pp_saved_settings();

	if ($action === 'reference') {
		if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
			pp_send_json(array('error' => 'Use GET to load Pancha Pakshi reference data.'), 405);
		}
		pp_send_json(array(
			'configVersion' => array('version' => $config['version'], 'checksum' => $checksum),
			'birds' => $config['birds'],
			'birdLabels' => $config['birdLabels'],
			'letterBirds' => $config['letterBirds'],
			'activities' => $config['activities'],
			'activityLabels' => $config['activityLabels'],
			'activityStrengthPercent' => $config['activityStrengthPercent'],
			'cycle' => $config['cycle'],
			'activitySequence' => $config['activitySequence'],
			'defaultDurationProfile' => $config['defaultDurationProfile'],
			'durationMinutes' => $config['durationMinutes'],
			'rulingBird' => $config['rulingBird'],
			'dyingBird' => $config['dyingBird'],
			'birthBirdByNakshatra' => $config['birthBirdByNakshatra'],
			'relations' => $config['relations'],
			'book' => json_decode((string)file_get_contents(__DIR__ . '/includes/pancha_pakshi_book.json'), true)
		), 200);
	}

	if ($action === 'evaluate') {
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			pp_send_json(array('error' => 'Use POST to evaluate a Pancha Pakshi moment.'), 405);
		}
		$rawBody = file_get_contents('php://input');
		$request = json_decode($rawBody, true);
		if (!is_array($request) || json_last_error() !== JSON_ERROR_NONE) {
			pp_send_json(array('error' => 'Send a valid JSON Pancha Pakshi request.'), 400);
		}
		$computed = pp_calculate_request($request, $savedSettings);
		// One response for the whole screen: the moment, both timetables and the daily extras.
		$response = $computed['result'];
		$response['dayPlan'] = array(
			'vedicDate' => $computed['result']['vedicDate'],
			'weekday' => $computed['result']['weekday'],
			'paksha' => $computed['paksha'],
			'day' => $computed['day'],
			'night' => $computed['night']
		);
		$response['daily'] = pp_daily_extras($computed, pp_panchang_day(
			$computed['result']['vedicDate'], $computed['coordinates'], $computed['result']['timezone']
		));
		pp_send_json($response, 200);
	}

	if ($action === 'settings') {
		if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
			pp_send_json(array('error' => 'Use POST to save Pancha Pakshi settings.'), 405);
		}
		$rawBody = file_get_contents('php://input');
		$request = json_decode($rawBody, true);
		if (!is_array($request) || json_last_error() !== JSON_ERROR_NONE) {
			pp_send_json(array('error' => 'Send valid JSON Pancha Pakshi settings.'), 400);
		}
		$settings = pp_normalize_options(
			isset($request['options']) ? $request['options'] : array(),
			$savedSettings
		);
		$_SESSION['pancha_pakshi_settings'] = $settings;
		$secureCookie = isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
		setcookie('pp_time_mode', $settings['timeMode'], time() + (86400 * 365), '/', '', $secureCookie, true);
		setcookie('pp_paksha_at', $settings['pakshaAt'], time() + (86400 * 365), '/', '', $secureCookie, true);
		setcookie('pp_duration_profile', $settings['durationProfile'], time() + (86400 * 365), '/', '', $secureCookie, true);
		pp_send_json(array('settings' => $_SESSION['pancha_pakshi_settings']), 200);
	}

	if ($action === 'day') {
		if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
			pp_send_json(array('error' => 'Use GET to load a Pancha Pakshi day timeline.'), 405);
		}
		$request = array(
			'date' => isset($_GET['date']) ? $_GET['date'] : '',
			'latitude' => isset($_GET['lat']) ? $_GET['lat'] : null,
			'longitude' => isset($_GET['lon']) ? $_GET['lon'] : null,
			'timezone' => isset($_GET['timezone']) ? $_GET['timezone'] : '',
			'birthBird' => isset($_GET['bird']) ? $_GET['bird'] : '',
			'options' => array(
				'timeMode' => isset($_GET['timeMode']) ? $_GET['timeMode'] : null,
				'pakshaAt' => isset($_GET['pakshaAt']) ? $_GET['pakshaAt'] : null,
				'durationProfile' => isset($_GET['durationProfile']) ? $_GET['durationProfile'] : null,
				'locale' => isset($_GET['locale']) ? $_GET['locale'] : null
			)
		);
		$request['options'] = array_filter($request['options'], function($value) {
			return $value !== null;
		});
		pp_send_json(pp_calculate_day_request($request, $savedSettings), 200);
	}

	pp_send_json(array('error' => 'Unknown Pancha Pakshi API action.'), 404);
} catch (InvalidArgumentException $exception) {
	pp_send_json(array('error' => $exception->getMessage()), 422);
} catch (RuntimeException $exception) {
	error_log('Pancha Pakshi API calculation failed: ' . $exception->getMessage());
	pp_send_json(array('error' => 'Pancha Pakshi is temporarily unavailable.'), 500);
}
