<?php
// Configuración simple (sin Composer, todo en /public)
return [
    'app' => [
        'url' => 'http://localhost/mapextractor/public',
        'debug' => true
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'map_extractor',
        'user' => 'root',
        'pass' => ''
    ],
    'auth' => [
        'hash_algo' => 'SHA1',
        'allow_registration' => false
    ],
    'google' => [
        'api_key' => 'ACÁ TU API_KEY DE GOOGLE MAPS',
        'language' => 'es',
        'region' => 'AR',
        'text_search_max_pages' => 3,
        'text_search_delay_ms' => 2200,
        'grid_enabled' => true,
        'grid_radius_m' => 4000,
        'grid_step_m' => 6000,
        'grid_max_cells' => 25,
        'max_pages_per_cell' => 3,
        'max_total_results' => 10,
        'curl_verify_ssl' => false
    ]
];
