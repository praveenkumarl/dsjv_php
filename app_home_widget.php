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

// Configure internal secret: env var first, falling back to the standard internal secret.
$internalSecret = getenv('DSJV_WEBVIEW_INTERNAL_SECRET');
if (!is_string($internalSecret) || $internalSecret === '' || preg_match('/[\r\n]/', $internalSecret)) {
    $internalSecret = 'dsjv_int_2025_xK9q'; // Matches webview_only.php fallback
}

$requestHeadersArray = [
    "Cookie: language=" . $lang . "; place=" . rawurlencode($place),
    "X-Requested-With: XMLHttpRequest",
    "X-Internal-Key: " . $internalSecret,
    "User-Agent: Mozilla/5.0 (Linux; Android 14; Mobile; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/120.0.0.0 Mobile Safari/537.36",
];

$raw = null;
$data = null;

// Primary: try cURL if available (handles SSL and redirects cleanly).
if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER     => $requestHeadersArray,
    ]);
    $curlRes = curl_exec($ch);
    $curlCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (!curl_errno($ch) && $curlCode === 200 && is_string($curlRes) && $curlRes !== '') {
        $raw = $curlRes;
        $data = json_decode($raw, true);
    }
    curl_close($ch);
}

// Fallback: file_get_contents with stream context
if (!is_array($data) || isset($data['error'])) {
    $ctxHeaders = implode("\r\n", $requestHeadersArray) . "\r\n";
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => 6,
            'header'  => $ctxHeaders,
        ],
        'ssl' => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
        ],
    ]);
    $fgcRes = @file_get_contents($apiUrl, false, $ctx);
    if ($fgcRes) {
        $parsed = json_decode($fgcRes, true);
        if (is_array($parsed) && !isset($parsed['error'])) {
            $data = $parsed;
        }
    }
}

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
    // ── SLOT 3: Jamakol South Indian Visual Chart Widget ─────────────────────
    // Displays the full 12-house South Indian chart image directly on the home screen.
    $jamakolTitle = $isEng ? 'Jamakol Chart' : 'ஜாமக்கோள் சார்ட்';
    $chartTimeDisp = $dt->format('h:i A');

    $jamaStatus = $periodStatus;
    if (!$isEng && $periodStatus !== '') {
        $jamaStatus = preg_replace('/^(.+?) நேரம் [·•] முடியும் நேரம் (.+)$/u', '$1: $2 வரை', $periodStatus);
    }

    require_once __DIR__ . '/jamakol_chart_img.php';
    $chartPngBytes = renderSouthIndianChartPng($place, $data);
    $chartBase64 = !empty($chartPngBytes) ? base64_encode($chartPngBytes) : null;
    $chartImgUrl = 'jamakol_chart_img.php?place=' . rawurlencode($place) . '&t=' . time();

    $payload = array_merge($baseTheme, [
        'layout_mode'     => 'chart',
        'title'           => $jamakolTitle . ' • ' . ($data['place'] ?? $city),
        'subtitle'        => ($data['tamil_date'] ?? '') . ' • ' . $chartTimeDisp,
        'badge'           => $isEng ? 'LIVE' : 'நேரலை',
        'badge_bg_color'  => '#6366F1',
        'chart_image_url' => $chartImgUrl,
        'items'           => [
            [
                'label'   => $isEng ? 'Current Hora' : 'தற்போதைய ஹோரை',
                'value'   => $horaName . ' (' . ($data['hora_time'] ?? $chartTimeDisp) . ')',
                'tap_url' => 'current_jamakol_chart.php',
            ],
            [
                'label'   => $isEng ? 'Sun Rise / Set' : 'சூரிய உதயம் / மறைவு',
                'value'   => '☀ ' . $sunrise . '  ☾ ' . $sunset,
                'tap_url' => 'current_jamakol_chart.php',
            ],
        ],
        'footer'          => $isEng ? 'Tap chart to open in app' : 'சார்ட்டைத் தட்டினால் முழு விபரம் திறக்கும்',
        'cta_text'        => $isEng ? 'Full View' : 'முழு திரை',
        'cta_url'         => 'current_jamakol_chart.php',
        'tap_url'         => 'current_jamakol_chart.php',
        'title_size'      => 13.5,
        'body_size'       => 11,
    ]);

    if ($chartBase64) {
        $payload['chart_image_base64'] = $chartBase64;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── SLOT 1 (Default): Full Daily Panchang Widget ────────────────────────────
// Clean, non-truncated formatting optimized for 4x2 Android widget screen:
$title = ($data['gregorian_day'] ?? '') . ' ' . ($data['gregorian_month_year'] ?? '')
    . ' • ' . ($data['weekday'] ?? '');

$placeName = $data['place'] ?? $city;
$subtitle = ($data['tamil_date'] ?? '') . ($placeName !== '' ? ' • ' . $placeName : '');

$items = [
    ['label' => $isEng ? 'Nakshatra'  : 'நட்சத்திரம்', 'value' => $data['nakshatra'] ?? ''],
    ['label' => $isEng ? 'Thithi'     : 'திதி',        'value' => $data['thithi'] ?? ''],
    ['label' => $isEng ? 'Yoga'       : 'யோகம்',      'value' => $data['yoga'] ?? ''],
    ['label' => $isEng ? 'Rahu Kalam' : 'ராகு காலம்',  'value' => $data['rahu_kaalam'] ?? ''],
    ['label' => $isEng ? 'Sun'        : 'சூரிய உதயம்', 'value' => '☀ ' . $sunrise . '  ☾ ' . $sunset],
];

// Shorten period status to avoid footer overflow next to CTA button:
$shortStatus = $periodStatus;
if (!$isEng && $periodStatus !== '') {
    // E.g. "குளிகை நேரம் · முடியும் நேரம் 04:13 PM" -> "குளிகை: 04:13 PM வரை"
    $shortStatus = preg_replace('/^(.+?) நேரம் [·•] முடியும் நேரம் (.+)$/u', '$1: $2 வரை', $periodStatus);
}
$footer = $shortStatus !== '' ? $shortStatus : ($data['tamil_date'] ?? '');

echo json_encode(array_merge($baseTheme, [
    'layout_mode' => 'rows',
    'title'       => $title,
    'subtitle'    => $subtitle,
    'badge'       => $horaName,
    'items'       => $items,
    'footer'      => $footer,
    'cta_text'    => $isEng ? 'View' : 'விவரம்',
    'cta_url'     => 'new_panchang.php',
    'tap_url'     => 'new_panchang.php',
    'title_size'  => 14,
    'body_size'   => 11.5,
]), JSON_UNESCAPED_UNICODE);
