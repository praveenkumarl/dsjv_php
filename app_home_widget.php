<?php
header('Content-Type: application/json; charset=utf-8');
ob_start();
require_once __DIR__ . '/lib.php';
ob_end_clean();

$place = isset($_GET['place']) && $_GET['place'] !== ''
    ? $_GET['place']
    : (isset($_COOKIE['place']) && $_COOKIE['place'] !== '' ? $_COOKIE['place'] : 'Chennai|Asia/Kolkata');

$parts = explode('|', $place);
$city = trim($parts[0] ?? 'Chennai');
$tz = trim($parts[1] ?? 'Asia/Kolkata');
if ($tz === '') {
    $tz = 'Asia/Kolkata';
}
$place = $city . '|' . $tz;

// Optional: resolve user's saved language from device key
$lang = $_COOKIE['language'] ?? 'english';
$key = isset($_GET['key']) ? trim($_GET['key']) : '';
if ($key !== '') {
    $conn = '';
    $conn = dbConnect($conn);
    $safeKey = sanitiseInput($conn, $key);
    $res = mysqli_query($conn, "SELECT lang FROM user WHERE imei='$safeKey' LIMIT 1");
    if ($res && ($row = mysqli_fetch_assoc($res)) && !empty($row['lang'])) {
        $lang = $row['lang'];
    }
    dbDisconnect($conn);
}

$dt = new DateTime('now', new DateTimeZone($tz));
$date = $dt->format('Y-m-d');
$time = $dt->format('H:i:s');

// Build URL to new_panchang_api.php on the same host
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$apiUrl = $scheme . '://' . $host . $dir . '/new_panchang_api.php?format=json'
    . '&place=' . rawurlencode($place)
    . '&date=' . rawurlencode($date)
    . '&time=' . rawurlencode($time);

$ctx = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 5,
        'header' => "Cookie: language=" . $lang . "; place=" . rawurlencode($place) . "\r\n"
            . "X-Requested-With: XMLHttpRequest\r\n",
    ],
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
    ],
]);

$raw = @file_get_contents($apiUrl, false, $ctx);
$data = $raw ? json_decode($raw, true) : null;

if (!is_array($data) || isset($data['error'])) {
    echo json_encode([
        'title'        => 'Panchang • ' . $city,
        'subtitle'     => $dt->format('j M Y • l'),
        'badge'        => 'OFFLINE',
        'html'         => 'Tap <b>↻</b> to reload today\'s Panchang.',
        'footer'       => 'Tap to open app',
        'tap_url'      => 'index.php',
        'bg_color'     => '#0B1B3A',
        'title_color'  => '#FFD27A',
        'text_color'   => '#FFFFFF',
        'accent_color' => '#4FC3F7',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$isEng = (strtolower($lang) === 'english');
$title = ($data['gregorian_day'] ?? '') . ' ' . ($data['gregorian_month_year'] ?? '')
    . ' • ' . ($data['weekday'] ?? '') . ' (' . ($data['place'] ?? $city) . ')';
$subtitle = ($data['tamil_date'] ?? '') . '  |  ☀ ' . ($data['sunrise'] ?? '') . '  ☾ ' . ($data['sunset'] ?? '');

$items = [
    ['label' => $isEng ? 'Nakshatra'  : 'நட்சத்திரம்', 'value' => $data['nakshatra'] ?? ''],
    ['label' => $isEng ? 'Thithi'     : 'திதி',        'value' => $data['thithi'] ?? ''],
    ['label' => $isEng ? 'Yoga'       : 'யோகம்',      'value' => $data['yoga'] ?? ''],
    ['label' => $isEng ? 'Rahu Kalam' : 'ராகு காலம்',  'value' => $data['rahu_kaalam'] ?? ''],
];

$horaLabel = $isEng ? 'Hora' : 'ஹோரை';
$footer = trim(($data['period_status'] ?? '') . ' • ' . $horaLabel . ': ' . ($data['hora_name'] ?? ''));

echo json_encode([
    'title'        => $title,
    'subtitle'     => $subtitle,
    'badge'        => $data['hora_name'] ?? '',
    'items'        => $items,
    'footer'       => $footer,
    'tap_url'      => 'index.php',
    'bg_color'     => '#0B1B3A',
    'title_color'  => '#FFD27A',
    'text_color'   => '#FFFFFF',
    'accent_color' => '#4FC3F7',
], JSON_UNESCAPED_UNICODE);
