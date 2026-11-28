<?php
header('Content-Type: application/json');
echo json_encode([
    'sync_server_theme'      => true,
    'show_native_appbar'     => false,
    'show_floating_menu'     => false, // set true if not wired into PHP menu yet
    'status_bar_color'       => '#1e163a',
    'status_bar_light_icons' => true,
    'theme' => [
        'primary'     => '#5b2be0',
        'accent'      => '#f5c542',
        'secondary'   => '#8b1e4b',
        'on_accent'   => '#2a1640',
        'surface'     => '#1e163a',
        'surface_alt' => '#14142e',
        'text'        => '#f2eeff',
        'muted'       => '#dcd5f2',
    ],
]);