<?php
/**
 * Server-Driven Home Screen Widget Endpoint (Slots 1, 2, 3)
 *
 * Called by Android widgets as:
 *   app_home_widget.php?slot=1&key=<deviceId>   (Widget 1: DSJV Panchang)
 *   app_home_widget.php?slot=2&key=<deviceId>   (Widget 2: DSJV Hora & Timings)
 *   app_home_widget.php?slot=3&key=<deviceId>   (Widget 3: DSJV Custom / Highlights)
 *
 * Full Server-Controlled JSON Schema:
 *   visible          (bool)   true/false — show or collapse body
 *   layout_mode      (string) "auto" | "rows" | "html" | "compact"
 *   title            (string) Header title
 *   subtitle         (string) Secondary line (hidden in "compact" mode)
 *   badge            (string) Top-right pill badge
 *   html             (string) Rich HTML snippet (<b>, <i>, <br>, <font color="...">)
 *   items            (array)  Up to 6 rows: [{label, value, label_color?, value_color?, tap_url?}]
 *   footer           (string) Bottom-left status text
 *   cta_text         (string) Bottom-right pill button text (optional)
 *   cta_url          (string) URL opened when tapping CTA button (defaults to tap_url)
 *   tap_url          (string) URL opened when tapping widget body (relative or full URL)
 *   show_refresh     (bool)   Show/hide refresh icon (default true)
 *   bg_color         (string) Hex color (#0B1B3A)
 *   title_color      (string) Hex color
 *   subtitle_color   (string) Hex color
 *   text_color       (string) Hex color
 *   label_color      (string) Hex color
 *   accent_color     (string) Hex color
 *   badge_bg_color   (string) Hex color (defaults to accent_color)
 *   badge_text_color (string) Hex color (defaults to #FFFFFF)
 *   title_size       (float)  sp (e.g. 15)
 *   body_size        (float)  sp (e.g. 12)
 *   max_lines_html   (int)    Max lines for HTML block
 */

header('Content-Type: application/json; charset=utf-8');
define('ALLOW_NON_WEBVIEW_ACCESS', true);
ob_start();
require_once __DIR__ . '/lib.php';
ob_end_clean();

$slot = isset($_GET['slot']) ? max(1, min(3, (int)$_GET['slot'])) : 1;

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
$isEng = (strtolower($lang) === 'english');

$dt = new DateTime('now', new DateTimeZone($tz));
$date = $dt->format('Y-m-d');
$time = $dt->format('H:i:s');

// Fetch Panchang JSON internally from new_panchang_api.php
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$apiUrl = $scheme . '://' . $host . $dir . '/new_panchang_api.php?format=json'
    . '&place=' . rawurlencode($place)
    . '&date=' . rawurlencode($date)
    . '&time=' . rawurlencode($time);

// Configure the same high-entropy secret in the PHP environment as webview_only.php.
$internalSecret = getenv('DSJV_WEBVIEW_INTERNAL_SECRET');
$requestHeaders = "Cookie: language=" . $lang . "; place=" . rawurlencode($place) . "\r\n"
    . "X-Requested-With: XMLHttpRequest\r\n";
if (is_string($internalSecret) && $internalSecret !== '' && !preg_match('/[\r\n]/', $internalSecret)) {
    $requestHeaders .= "X-Internal-Key: " . $internalSecret . "\r\n";
}

$ctx = stream_context_create([
    'http' => [
        'method'  => 'GET',
        'timeout' => 5,
        'header'  => $requestHeaders,
    ],
    'ssl' => [
        'verify_peer'      => false,
        'verify_peer_name' => false,
    ],
]);

$raw = @file_get_contents($apiUrl, false, $ctx);
$data = $raw ? json_decode($raw, true) : null;

$baseTheme = [
    'visible'          => true,
    'show_refresh'     => true,
    'bg_color'         => '#0B1B3A',
    'title_color'      => '#FFD27A',
    'subtitle_color'   => '#B9C4E0',
    'label_color'      => '#B9C4E0',
    'text_color'       => '#FFFFFF',
    'accent_color'     => '#4FC3F7',
    'badge_text_color' => '#050B1E',
];

if (!is_array($data) || isset($data['error'])) {
    echo json_encode(array_merge($baseTheme, [
        'layout_mode' => 'html',
        'title'       => 'DSJV • ' . $city,
        'subtitle'    => $dt->format('j M Y • l'),
        'badge'       => 'OFFLINE',
        'html'        => 'Tap <b>↻</b> to reload.',
        'footer'      => 'Tap to open app',
        'tap_url'     => 'index.php',
    ]), JSON_UNESCAPED_UNICODE);
    exit;
}

$horaName     = $data['hora_name'] ?? '';
$periodStatus = $data['period_status'] ?? '';
$sunrise      = $data['sunrise'] ?? '';
$sunset       = $data['sunset'] ?? '';

if ($slot === 2) {
    // ── SLOT 2: Compact Hora & Timings Widget ───────────────────────────────
    $horaTitle = ($isEng ? 'Hora: ' : 'ஹோரை: ') . $horaName;
    $statusBadge = ($data['period_status_type'] ?? '') === 'active'
        ? ($isEng ? 'ALERT' : 'கவனம்')
        : ($isEng ? 'LIVE' : 'நேரலை');

    echo json_encode(array_merge($baseTheme, [
        'layout_mode'    => 'compact',
        'title'          => $horaTitle . ' • ' . ($data['place'] ?? $city),
        'badge'          => $statusBadge,
        'badge_bg_color' => ($data['period_status_type'] ?? '') === 'active' ? '#FF4FA3' : '#4FC3F7',
        'items'          => [
            [
                'label' => $isEng ? 'Rahu Kalam' : 'ராகு காலம்',
                'value' => $data['rahu_kaalam'] ?? '',
            ],
            [
                'label' => $isEng ? 'Sun' : 'சூரியன்',
                'value' => '☀ ' . $sunrise . '  ☾ ' . $sunset,
            ],
        ],
        'footer'         => $periodStatus !== '' ? $periodStatus : ($data['tamil_date'] ?? ''),
        'cta_text'       => $isEng ? 'Panchang' : 'பஞ்சாங்கம்',
        'cta_url'        => 'new_panchang.php',
        'tap_url'        => 'new_panchang.php',
        'title_size'     => 14,
        'body_size'      => 12,
    ]), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($slot === 3) {
    // ── SLOT 3: Custom Highlights & Quick Links Widget ──────────────────────
    echo json_encode(array_merge($baseTheme, [
        'layout_mode' => 'rows',
        'title'       => $isEng ? 'DSJV Quick Access' : 'விரைவு இணைப்புகள்',
        'subtitle'    => ($data['tamil_date'] ?? '') . ' • ' . ($data['weekday'] ?? ''),
        'badge'       => $horaName,
        'items'       => [
            [
                'label'   => $isEng ? 'Today Star' : 'நட்சத்திரம்',
                'value'   => ($data['nakshatra'] ?? '') . ' >',
                'tap_url' => 'new_panchang.php',
            ],
            [
                'label'   => $isEng ? 'Thara Balam' : 'தாரா பலன்',
                'value'   => ($isEng ? 'Check Now' : 'பார்க்க') . ' >',
                'tap_url' => 'thaaraa_balam.php',
            ],
            [
                'label'   => $isEng ? 'Jamakol' : 'ஜாமக்கோள்',
                'value'   => ($isEng ? 'Ask Question' : 'பிரசன்னம்') . ' >',
                'tap_url' => 'Jamakol_input.php',
            ],
            [
                'label'   => $isEng ? 'Birth Chart' : 'ஜாதகம்',
                'value'   => ($isEng ? 'Open' : 'திறக்க') . ' >',
                'tap_url' => 'Birth_input.php',
            ],
            [
                'label'   => $isEng ? 'Matching' : 'திருமண பொருத்தம்',
                'value'   => ($isEng ? 'Compare' : 'பார்க்க') . ' >',
                'tap_url' => 'Matching_input.php',
            ],
        ],
        'footer'      => $isEng ? 'Tap any row to open' : 'திறக்க வரிசையைத் தட்டவும்',
        'cta_text'    => $isEng ? 'Home' : 'முகப்பு',
        'cta_url'     => 'index.php',
        'tap_url'     => 'index.php',
    ]), JSON_UNESCAPED_UNICODE);
    exit;
}

// ── SLOT 1 (Default): Full Daily Panchang Widget ────────────────────────────
$title = ($data['gregorian_day'] ?? '') . ' ' . ($data['gregorian_month_year'] ?? '')
    . ' • ' . ($data['weekday'] ?? '') . ' (' . ($data['place'] ?? $city) . ')';
$subtitle = ($data['tamil_date'] ?? '') . '  |  ☀ ' . $sunrise . '  ☾ ' . $sunset;

$items = [
    ['label' => $isEng ? 'Nakshatra'  : 'நட்சத்திரம்', 'value' => $data['nakshatra'] ?? ''],
    ['label' => $isEng ? 'Thithi'     : 'திதி',        'value' => $data['thithi'] ?? ''],
    ['label' => $isEng ? 'Yoga'       : 'யோகம்',      'value' => $data['yoga'] ?? ''],
    ['label' => $isEng ? 'Rahu Kalam' : 'ராகு காலம்',  'value' => $data['rahu_kaalam'] ?? ''],
];

$horaLabel = $isEng ? 'Hora' : 'ஹோரை';
$footer = trim($periodStatus . ' • ' . $horaLabel . ': ' . $horaName);

echo json_encode(array_merge($baseTheme, [
    'layout_mode' => 'rows',
    'title'       => $title,
    'subtitle'    => $subtitle,
    'badge'       => $horaName,
    'items'       => $items,
    'footer'      => $footer,
    'cta_text'    => $isEng ? 'Full' : 'முழு விவரம்',
    'cta_url'     => 'new_panchang.php',
    'tap_url'     => 'new_panchang.php',
]), JSON_UNESCAPED_UNICODE);
