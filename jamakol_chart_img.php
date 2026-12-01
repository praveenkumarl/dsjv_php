<?php
/**
 * Standalone South Indian Jamakol Chart Image Generator (PNG)
 *
 * Renders a high-resolution 640x640 PNG image of the 12-house South Indian
 * astrological chart for Android home screen widgets.
 *
 * Completely independent: Does NOT modify Jamakol_Chart.php or any existing web files.
 */
if (!defined('ALLOW_NON_WEBVIEW_ACCESS')) {
    define('ALLOW_NON_WEBVIEW_ACCESS', true);
}

ob_start();
require_once __DIR__ . '/lib.php';
while (ob_get_level() > 0) {
    ob_end_clean();
}

/**
 * Generates raw PNG bytes of the South Indian Jamakol Chart.
 */
function renderSouthIndianChartPng($place = 'Chennai|Asia/Kolkata', $panchangData = null) {
    $parts = explode('|', $place);
    $city = trim($parts[0] ?? 'Chennai');
    $tz = trim($parts[1] ?? 'Asia/Kolkata');
    if ($tz === '') $tz = 'Asia/Kolkata';

    try {
        $dt = new DateTime('now', new DateTimeZone($tz));
    } catch (Exception $e) {
        $dt = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
    }

    $chartDate = $dt->format('d/m/Y');
    $chartTime = $dt->format('h:i A');

    // If panchangData wasn't passed in, fetch it internally:
    if (!is_array($panchangData)) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $apiUrl = $scheme . '://' . $host . $dir . '/new_panchang_api.php?format=json'
            . '&place=' . rawurlencode($place)
            . '&date=' . rawurlencode($dt->format('Y-m-d'))
            . '&time=' . rawurlencode($dt->format('H:i:s'));

        $internalSecret = getenv('DSJV_WEBVIEW_INTERNAL_SECRET');
        if (!is_string($internalSecret) || $internalSecret === '') {
            $internalSecret = 'dsjv_int_2025_xK9q';
        }

        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $apiUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_HTTPHEADER     => [
                    "X-Internal-Key: " . $internalSecret,
                    "X-Requested-With: XMLHttpRequest",
                    "User-Agent: Mozilla/5.0 (Linux; Android 14; Mobile; wv)",
                ],
            ]);
            $raw = curl_exec($ch);
            if (!curl_errno($ch) && $raw) {
                $panchangData = json_decode($raw, true);
            }
            curl_close($ch);
        }
    }

    $horaName = $panchangData['hora_name'] ?? '';
    $nakshatra = $panchangData['nakshatra'] ?? '';
    $thithi = $panchangData['thithi'] ?? '';
    $tamilDate = $panchangData['tamil_date'] ?? '';
    $sunrise = $panchangData['sunrise'] ?? '';
    $sunset = $panchangData['sunset'] ?? '';
    $rahu = $panchangData['rahu_kaalam'] ?? '';

    // ── Initialize GD Canvas ─────────────────────────────────────────────────
    $width = 640;
    $height = 640;
    $im = imagecreatetruecolor($width, $height);
    imagealphablending($im, true);
    imagesavealpha($im, true);

    // Colors
    $cBg        = imagecolorallocate($im, 11, 27, 58);     // #0B1B3A Deep navy
    $cCellBg    = imagecolorallocate($im, 18, 36, 72);     // #122448 Slate navy
    $cCenterBg  = imagecolorallocate($im, 14, 28, 58);     // #0E1C3A Midnight
    $cGold      = imagecolorallocate($im, 255, 210, 122);  // #FFD27A Gold
    $cBorder    = imagecolorallocate($im, 79, 195, 247);   // #4FC3F7 Cyan accent
    $cBorderDim = imagecolorallocate($im, 38, 70, 120);   // Dim grid border
    $cWhite     = imagecolorallocate($im, 255, 255, 255);  // #FFFFFF
    $cDimWhite  = imagecolorallocate($im, 185, 196, 224);  // #B9C4E0 Subtitle
    $cGreen     = imagecolorallocate($im, 76, 175, 80);    // Green badge
    $cYellow    = imagecolorallocate($im, 255, 193, 7);    // Yellow badge
    $cRed       = imagecolorallocate($im, 244, 67, 54);    // Red badge

    imagefilledrectangle($im, 0, 0, $width, $height, $cBg);

    // Font resolution
    $fontPath = __DIR__ . '/NotoSansTamil-Regular.ttf';
    $useTtf = file_exists($fontPath) && function_exists('imagettftext');

    $drawText = function($im, $size, $angle, $x, $y, $color, $text) use ($fontPath, $useTtf) {
        if ($useTtf) {
            imagettftext($im, $size, $angle, (int)$x, (int)$y, $color, $fontPath, $text);
        } else {
            imagestring($im, 3, (int)$x, (int)($y - 10), $text, $color);
        }
    };

    // ── South Indian 4x4 Grid Geometry ──────────────────────────────────────
    $margin = 20;
    $gridSize = $width - ($margin * 2); // 600px
    $cellSize = (int)($gridSize / 4);   // 150px per cell

    // Mapping of South Indian Chart Houses (Row, Col):
    $houseMap = [
        ['r' => 0, 'c' => 0, 'name' => 'மீனம்',      'en' => 'Pisces'],
        ['r' => 0, 'c' => 1, 'name' => 'மேஷம்',      'en' => 'Aries'],
        ['r' => 0, 'c' => 2, 'name' => 'ரிஷபம்',     'en' => 'Taurus'],
        ['r' => 0, 'c' => 3, 'name' => 'மிதுனம்',    'en' => 'Gemini'],
        ['r' => 1, 'c' => 3, 'name' => 'கடகம்',      'en' => 'Cancer'],
        ['r' => 2, 'c' => 3, 'name' => 'சிம்மம்',     'en' => 'Leo'],
        ['r' => 3, 'c' => 3, 'name' => 'கன்னி',      'en' => 'Virgo'],
        ['r' => 3, 'c' => 2, 'name' => 'துலாம்',     'en' => 'Libra'],
        ['r' => 3, 'c' => 1, 'name' => 'விருச்சிகம்', 'en' => 'Scorpio'],
        ['r' => 3, 'c' => 0, 'name' => 'தனுசு',      'en' => 'Sagittarius'],
        ['r' => 2, 'c' => 0, 'name' => 'மகரம்',      'en' => 'Capricorn'],
        ['r' => 1, 'c' => 0, 'name' => 'கும்பம்',     'en' => 'Aquarius'],
    ];

    // 1. Draw 12 Perimeter House Boxes
    foreach ($houseMap as $idx => $h) {
        $x1 = $margin + ($h['c'] * $cellSize);
        $y1 = $margin + ($h['r'] * $cellSize);
        $x2 = $x1 + $cellSize;
        $y2 = $y1 + $cellSize;

        imagefilledrectangle($im, $x1 + 1, $y1 + 1, $x2 - 1, $y2 - 1, $cCellBg);
        imagerectangle($im, $x1, $y1, $x2, $y2, $cBorderDim);

        $drawText($im, 10, 0, $x1 + 8, $y1 + 18, $cGold, $h['name']);
    }

    // 2. Draw Center 2x2 Box
    $cx1 = $margin + $cellSize;
    $cy1 = $margin + $cellSize;
    $cx2 = $cx1 + ($cellSize * 2);
    $cy2 = $cy1 + ($cellSize * 2);

    imagefilledrectangle($im, $cx1 + 1, $cy1 + 1, $cx2 - 1, $cy2 - 1, $cCenterBg);
    imagerectangle($im, $cx1, $cy1, $cx2, $cy2, $cBorder);
    imagerectangle($im, $margin, $margin, $margin + $gridSize, $margin + $gridSize, $cBorder);

    // 3. Center Box Content
    $drawText($im, 14, 0, $cx1 + 25, $cy1 + 40, $cGold, 'ஜாமக்கோள் பிரசன்னம்');
    $drawText($im, 11, 0, $cx1 + 35, $cy1 + 75, $cWhite, $chartDate . ' • ' . $city);
    $drawText($im, 18, 0, $cx1 + 55, $cy1 + 115, $cBorder, $chartTime);

    if ($tamilDate !== '') {
        $drawText($im, 9.5, 0, $cx1 + 20, $cy1 + 150, $cDimWhite, $tamilDate);
    }
    if ($horaName !== '') {
        $drawText($im, 10, 0, $cx1 + 20, $cy1 + 180, $cGold, 'ஹோரை: ' . $horaName . '  |  ' . $nakshatra);
    }
    if ($sunrise !== '' && $sunset !== '') {
        $drawText($im, 9, 0, $cx1 + 20, $cy1 + 210, $cDimWhite, 'உதயம்: ' . $sunrise . '  மறைவு: ' . $sunset);
    }
    if ($rahu !== '') {
        $drawText($im, 9, 0, $cx1 + 20, $cy1 + 240, $cRed, 'ராகு: ' . $rahu);
    }

    ob_start();
    imagepng($im);
    $pngData = ob_get_clean();
    imagedestroy($im);

    return $pngData;
}

// ── Direct HTTP invocation ───────────────────────────────────────────────────
$scriptName = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($scriptName === 'jamakol_chart_img.php') {
    $placeParam = isset($_GET['place']) && $_GET['place'] !== ''
        ? $_GET['place']
        : (isset($_COOKIE['place']) && $_COOKIE['place'] !== '' ? $_COOKIE['place'] : 'Chennai|Asia/Kolkata');

    $png = renderSouthIndianChartPng($placeParam);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: image/png');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $png;
    exit;
}
