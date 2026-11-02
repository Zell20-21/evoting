<?php

return [
    'provider' => env('MAP_PROVIDER', 'osm'),
    'tile_url' => env('MAP_TILE_URL', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'api_key' => env('MAP_API_KEY', null),
    'default_lat' => (float) env('MAP_DEFAULT_LAT', -6.5500),
    'default_lng' => (float) env('MAP_DEFAULT_LNG', 106.8000),
    'default_zoom' => (int) env('MAP_DEFAULT_ZOOM', 10),
    'bounds' => [
        [-6.80, 106.45], // Southwest bound
        [-6.30, 107.15], // Northeast bound
    ],
];
