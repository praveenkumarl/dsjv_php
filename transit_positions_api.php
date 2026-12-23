<?php
require_once __DIR__ . '/includes/error_guard.php';
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function sendTransitApiError($message, $status)
{
	http_response_code($status);
	echo json_encode(array('status' => 'error', 'message' => $message), JSON_UNESCAPED_UNICODE);
	exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	sendTransitApiError('POST required', 405);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
	$originHost = parse_url($origin, PHP_URL_HOST);
	$requestHost = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
	if (!$originHost || strcasecmp($originHost, $requestHost) !== 0) {
		sendTransitApiError('Cross-origin request rejected', 403);
	}
}

$dateInput = trim((string)($_POST['date'] ?? ''));
$timeInput = trim((string)($_POST['time'] ?? ''));
$latitudeInput = $_POST['latitude'] ?? '';
$longitudeInput = $_POST['longitude'] ?? '';
$timezoneInput = trim((string)($_POST['timezone'] ?? ''));
$language = (($_POST['language'] ?? '') === 'english') ? 'english' : 'tamil';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateInput) ||
	!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $timeInput)) {
	sendTransitApiError('Invalid transit date or time', 400);
}

$date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput);
$time = DateTimeImmutable::createFromFormat('!H:i:s', strlen($timeInput) === 5 ? $timeInput . ':00' : $timeInput);
if (!$date || $date->format('Y-m-d') !== $dateInput || !$time) {
	sendTransitApiError('Invalid transit date or time', 400);
}

if (!is_numeric($latitudeInput) || !is_numeric($longitudeInput)) {
	sendTransitApiError('Location coordinates are required', 400);
}
$latitude = (float)$latitudeInput;
$longitude = (float)$longitudeInput;
if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
	sendTransitApiError('Location coordinates are out of range', 400);
}

try {
	$timezone = new DateTimeZone($timezoneInput);
} catch (Throwable $exception) {
	sendTransitApiError('Invalid timezone', 400);
}

date_default_timezone_set($timezone->getName());
$localDateTime = new DateTimeImmutable($dateInput . ' ' . $time->format('H:i:s'), $timezone);
$utcDateTime = $localDateTime->setTimezone(new DateTimeZone('UTC'));
$ephemerisPath = __DIR__ . DIRECTORY_SEPARATOR . 'sweph';
$executableName = (stripos(PHP_OS, 'WIN') === 0) ? 'swetest64.exe' : 'swetest';
$executable = $ephemerisPath . DIRECTORY_SEPARATOR . $executableName;
if (!is_file($executable)) {
	$executable = __DIR__ . DIRECTORY_SEPARATOR . $executableName;
}
if (!is_file($executable)) {
	sendTransitApiError('Swiss Ephemeris executable is unavailable', 500);
}

$command = escapeshellarg($executable)
	. ' -edir' . escapeshellarg($ephemerisPath)
	. ' -b' . escapeshellarg($utcDateTime->format('d.m.Y'))
	. ' -ut' . escapeshellarg($utcDateTime->format('H:i:s'))
	. ' -p0123456m -n1 -sid1 -eswe -fPls -g, -head -house'
	. escapeshellarg($longitude . ',' . $latitude . ',V')
	. ' 2>&1';
$output = array();
$exitCode = 0;
exec($command, $output, $exitCode);
if ($exitCode !== 0 || !$output) {
	error_log('Live transit calculation failed; swetest exit code ' . $exitCode . ': ' . implode("\n", $output));
	sendTransitApiError('Transit calculation failed', 500);
}

$planetNames = array(
	'Sun' => array('sun', 'சூரி', 'Su'),
	'Moon' => array('moon', 'சந்', 'Mo'),
	'Mars' => array('mars', 'செ', 'Ma'),
	'Mercury' => array('mercury', 'புத', 'Me'),
	'Jupiter' => array('jupiter', 'குரு', 'Ju'),
	'Venus' => array('venus', 'சுக்', 'Ve'),
	'Saturn' => array('saturn', 'சனி', 'Sa'),
	'mean Node' => array('rahu', 'ரா', 'Ra'),
	'true Node' => array('rahu', 'ரா', 'Ra'),
	'Ascendant' => array('lagna', 'லக்', 'Asc'),
);
$positionsByKey = array();
$sunLongitude = null;
$nodeLongitude = null;
foreach ($output as $index => $line) {
	$rowNumber = $index + 1;
	if ($rowNumber > 8 && $rowNumber !== 21) {
		continue;
	}

	$row = str_getcsv($line);
	$name = trim((string)($row[0] ?? ''));
	if (!is_numeric($row[1] ?? null)) {
		continue;
	}

	$matchedName = null;
	foreach ($planetNames as $candidate => $details) {
		if (strpos($name, $candidate) === 0) {
			$matchedName = $candidate;
			break;
		}
	}
	if ($matchedName === null) {
		continue;
	}

	$key = $planetNames[$matchedName][0];
	$label = $planetNames[$matchedName][$language === 'english' ? 2 : 1];
	$planetLongitude = fmod((float)$row[1] + 360.0, 360.0);
	$positionsByKey[$key] = array(
		'key' => $key,
		'label' => $label,
		'longitude' => $planetLongitude,
		'sign_index' => (int)floor($planetLongitude / 30.0),
		'degree' => fmod($planetLongitude, 30.0),
		'retrograde' => (float)($row[2] ?? 0) <= 0 && !in_array($key, array('rahu', 'lagna'), true),
	);
	if ($key === 'sun') {
		$sunLongitude = $planetLongitude;
	}
	if ($key === 'rahu') {
		$nodeLongitude = $planetLongitude;
	}
}

if (!isset($positionsByKey['rahu']) || $sunLongitude === null || !isset($positionsByKey['lagna'])) {
	error_log('Live transit calculation returned incomplete planetary data');
	sendTransitApiError('Transit calculation returned incomplete data', 500);
}

$ketuLongitude = fmod($nodeLongitude + 180.0, 360.0);
$positionsByKey['ketu'] = array(
	'key' => 'ketu',
	'label' => $language === 'english' ? 'Ke' : 'கே',
	'longitude' => $ketuLongitude,
	'sign_index' => (int)floor($ketuLongitude / 30.0),
	'degree' => fmod($ketuLongitude, 30.0),
	'retrograde' => false,
);

$sunSign = (int)floor($sunLongitude / 30.0);
$sunDegree = round(fmod($sunLongitude, 30.0), 2);
$weekday = (int)$localDateTime->format('w');
$sunInfo = date_sun_info($localDateTime->setTime(0, 0)->getTimestamp(), $latitude, $longitude);
$sunrise = $sunInfo['sunrise'] ?? false;
$sunset = $sunInfo['sunset'] ?? false;
$isDaytime = $sunrise !== false && $sunset !== false
	? $localDateTime->getTimestamp() >= $sunrise && $localDateTime->getTimestamp() <= $sunset
	: ((int)$localDateTime->format('G') >= 6 && (int)$localDateTime->format('G') < 18);
if ($sunrise !== false && $localDateTime->getTimestamp() < $sunrise) {
	$weekday = ($weekday + 6) % 7;
}

$mandhiOffsets = array(
	0 => array(156, 240),
	1 => array(132, 216),
	2 => array(108, 192),
	3 => array(84, 336),
	4 => array(60, 312),
	5 => array(36, 288),
	6 => array(12, 264),
);
$mandhiDegrees = $sunDegree + $mandhiOffsets[$weekday][$isDaytime ? 0 : 1];
$mandhiSign = ($sunSign + (int)floor(fmod($mandhiDegrees, 360.0) / 30.0)) % 12;
$mandhiPosition = fmod($mandhiDegrees, 30.0);
$mandhiLongitude = $mandhiSign * 30 + $mandhiPosition;
$positionsByKey['mandhi'] = array(
	'key' => 'mandhi',
	'label' => $language === 'english' ? 'md' : 'மா',
	'longitude' => $mandhiLongitude,
	'sign_index' => $mandhiSign,
	'degree' => $mandhiPosition,
	'retrograde' => false,
);

usort($positionsByKey, static function ($left, $right) {
	return ($left['degree'] <=> $right['degree']) ?: strcmp($left['key'], $right['key']);
});

$rasiNamesTransit = array('மேஷம்','ரிஷபம்','மிதுனம்','கடகம்','சிம்மம்','கன்னி','துலாம்','விருச்சிகம்','தனுசு','மகரம்','கும்பம்','மீனம்');
$lagnaSignIndexTransit = null;
if (isset($_SESSION['last_chart_summary']['lagna_sign_index'])) {
	$lagnaSignIndexTransit = (int)$_SESSION['last_chart_summary']['lagna_sign_index'];
}
$transitCompact = [];
foreach ($positionsByKey as $position) {
	$signIndex = (int)$position['sign_index'];
	$transitCompact[] = array(
		'p' => $position['key'],
		'si' => $signIndex,
		'r' => $rasiNamesTransit[$signIndex],
		'h' => $lagnaSignIndexTransit !== null
			? ((($signIndex - $lagnaSignIndexTransit + 12) % 12) + 1)
			: null,
		'd' => round((float)$position['degree'], 2),
		'lon' => round((float)$position['longitude'], 4),
		'retro' => (bool)$position['retrograde'],
	);
}
$_SESSION['last_chart_summary'] = is_array($_SESSION['last_chart_summary'] ?? null)
	? $_SESSION['last_chart_summary']
	: array();
$_SESSION['last_chart_summary']['transit'] = array(
	'date' => $dateInput,
	'time' => $time->format('H:i:s'),
	'planets' => $transitCompact,
);

echo json_encode(array(
	'status' => 'success',
	'date' => $dateInput,
	'time' => $time->format('H:i:s'),
	'positions' => array_values($positionsByKey),
), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
