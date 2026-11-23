<?php

return [
    'kecamatan_kode' => env('BALAI_KECAMATAN_KODE', '63.01.05'),
    'kader_panel_enabled' => env('KADER_PANEL_ENABLED', false),
    'login_throttle' => [
        'identity_attempts' => 5,
        'ip_attempts' => 30,
        'window_seconds' => 900,
        'cooldown_seconds' => 900,
    ],
];
