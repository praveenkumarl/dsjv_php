<?php
require_once __DIR__ . '/includes/error_guard.php';
header('Content-Type: application/json');
$appUiConfig = [
    'sync_server_theme'      => false,
    'show_native_appbar'     => true,
    'show_floating_menu'     => false,
    'status_bar_color'       => '#0B1B3A',
    'status_bar_light_icons' => true,
    'theme' => [
        'primary'     => '#FF4FA3',
        'accent'      => '#FFD27A',
        'secondary'   => '#4FC3F7',
        'on_accent'   => '#FFFFFF',
        'surface'     => '#0B1B3A',
        'surface_alt' => '#050B1E',
        'text'        => '#FFFFFF',
        'muted'       => '#4FC3F7',
    ],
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