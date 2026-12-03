<?php

return [
    'demo_enabled' => env(
        'CATALOG_DEMO_ENABLED',
        in_array(env('APP_ENV', 'production'), ['local', 'development'], true)
    ),

    'demo_category' => [
        'name' => 'Buket Bunga',
        'slug' => 'buket-bunga',
    ],

    'demo_products' => [
        [
            'name' => 'Mawar Merona Elegance',
            'slug' => 'mawar-merona-elegance',
            'price' => 185000,
            'description' => 'Rangkaian 8 tangkai mawar merah semi-holland segar berpadu dengan wrapping hitam pekat bergaya rustic elegan.',
            'image_path' => 'demo/flowers/mawar-merah.webp',
            'is_available' => true,
        ],
        [
            'name' => 'Pastel Dream Bouquet',
            'slug' => 'pastel-dream-bouquet',
            'price' => 220000,
            'description' => 'Kombinasi 10 tangkai mawar pastel blush pink, bunga baby\'s breath segar, dan pembungkus kertas Korean cellophane bernuansa lembut.',
            'image_path' => 'demo/flowers/buket-pastel.webp',
            'is_available' => true,
        ],
    ],
];
