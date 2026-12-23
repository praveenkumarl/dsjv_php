<?php
require_once __DIR__ . '/includes/error_guard.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
require_once __DIR__ . '/client_theme_config.php';

// The app's native colours follow the theme selected on the server.
$themeConfig = clientThemeDefaultConfig();
try {
    $themeConn = clientThemeConnect();
    $themeConfig = clientThemeLoadConfig($themeConn);
    $themeConn->close();
} catch (mysqli_sql_exception $exception) {
    error_log('App UI config could not read the theme (MySQL error ' . (int)$exception->getCode() . ').');
}
$colors = $themeConfig['colors'];

function appUiShade($hex, $keep) {
    $rgb = sscanf($hex, '#%02x%02x%02x');
    return sprintf('#%02x%02x%02x', (int)($rgb[0] * $keep), (int)($rgb[1] * $keep), (int)($rgb[2] * $keep));
}

// The app always draws white text on its own bars and dialogs, so a light theme
// gives the app its deep accent colour as the background instead of its white cards.
if (clientThemeContrastRatio($colors['page'], '#000000') > 8) {
    $appTheme = [
        'primary'     => $colors['primary'],
        'accent'      => '#ffffff',
        'secondary'   => '#ffffff',
        'on_accent'   => '#ffffff',
        'surface'     => $colors['accent'],
        'surface_alt' => appUiShade($colors['accent'], 0.7),
        'text'        => '#ffffff',
        'muted'       => $colors['surface_alt'],
    ];
} else {
    $appTheme = [
        'primary'     => $colors['primary'],
        'accent'      => $colors['accent'],
        'secondary'   => $colors['accent'],
        'on_accent'   => clientThemeContrastTextColor([$colors['primary']]),
        'surface'     => $colors['surface'],
        'surface_alt' => $colors['page'],
        'text'        => $colors['text'],
        'muted'       => $colors['muted'],
    ];
}

$appUiConfig = [
    // false: the colours below are final; reading the page's own colours would undo them
    'sync_server_theme'      => false,
    'show_native_appbar'     => false, // the menu is in the page header's profile panel
    'show_floating_menu'     => false,
    'status_bar_color'       => $appTheme['surface'],
    'status_bar_light_icons' => true,
    'theme'                  => $appTheme,
    'voice_routes' => [
        'home' => 'index.php',
        'main page' => 'index.php',
        'முகப்பு' => 'index.php',
        

        'birth chart' => 'Birth_input.php',
        'new birth chart' => 'Birth_input.php',
        'birth horoscope' => 'Birth_input.php',
        'பிறப்பு ஜாதகம்' => 'Birth_input.php',
        'saved birth charts' => 'birthChartDisplay.php',
        'saved birth charts list' => 'birthChartDisplay.php',
        'saved birth chart' => 'birthChartDisplay.php',
        'சேமித்த ஜாதகங்கள்' => 'birthChartDisplay.php',

        'marriage matching' => 'Matching_input.php',
        'matching chart' => 'Matching_input.php',
        'matching horoscope' => 'Matching_input.php',
        'திருமண பொருத்தம்' => 'Matching_input.php',
        'saved matching charts' => 'matchingChartDisplay.php',
        'saved matching chart' => 'matchingChartDisplay.php',
        'சேமித்த திருமண பொருத்தங்கள்' => 'matchingChartDisplay.php',

        'jamakol' => 'Jamakol_input.php',
        'jamma kol' => 'Jamakol_input.php',
        'ஜாமக்கோள்' => 'Jamakol_input.php',
        'saved jamakol' => 'jamaChartDisplay.php',
        'saved jamakkol' => 'jamaChartDisplay.php',
        'சேமித்த ஜாமக்கோள்' => 'jamaChartDisplay.php',

        'panchang' => 'new_panchang.php',
        'panchangam' => 'new_panchang.php',
        'பஞ்சாங்கம்' => 'new_panchang.php',
        'search panchang' => 'search_panchang.php',
        'panchang search' => 'search_panchang.php',
        'பஞ்சாங்கம் தேடல்' => 'search_panchang.php',
        'pancha pakshi' => 'pancha_pakshi.php',
        'pancha pakshi bird' => 'pancha_pakshi.php',
        'பஞ்ச பட்சி' => 'pancha_pakshi.php',

        'numerology' => 'numerology.php',
        'number astrology' => 'numerology.php',
        'எண் கணிதம்' => 'numerology.php',

        'hora' => 'hora.php',
        'horai' => 'hora.php',
        'ஓரை' => 'hora.php',

        'tara palan' => 'star_thaara_palan.php',
        'thara palan' => 'star_thaara_palan.php',
        'star tara palan' => 'star_thaara_palan.php',
        'தாரா பலன்' => 'star_thaara_palan.php',

        'planet karagam' => 'planet_kaaragam.php',
        'planet karaka' => 'planet_kaaragam.php',
        'planet indicators' => 'planet_kaaragam.php',
        'கிரக காரகம்' => 'planet_kaaragam.php',

        'rasi karagam' => 'raasi_kaaragam.php',
        'rasi karaka' => 'raasi_kaaragam.php',
        'zodiac karagam' => 'raasi_kaaragam.php',
        'ராசி காரகம்' => 'raasi_kaaragam.php',

        'prasannam' => 'prasannam_home.php',
        'prasanam' => 'prasannam_home.php',
        'பிரசன்னம்' => 'prasannam_home.php',

        'profile' => 'index.php',
        'user profile' => 'index.php',
        'சுயவிவரம்' => 'index.php',
        'settings' => 'admin.php',
        'app settings' => 'admin.php',
        'அமைப்புகள்' => 'admin.php',
        'maintenance' => 'maintenance.php',
        'manage app' => 'maintenance.php',

        'logout' => 'new_logout.php',
        'sign out' => 'new_logout.php',
        'வெளியேறு' => 'new_logout.php',
    ],
];
echo json_encode($appUiConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);