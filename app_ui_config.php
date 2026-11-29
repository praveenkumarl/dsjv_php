<?php
header('Content-Type: application/json');
echo json_encode([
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
]);