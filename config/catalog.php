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
        [
            'name' => 'Buket Pita Kotak Pink',
            'slug' => 'buket-pita-kotak-pink',
            'price' => 190000,
            'description' => 'Buket bernuansa pink dengan pembungkus motif kotak dan pita merah.',
            'image_path' => 'bloome/buket-pita-kotak-pink.jpeg',
            'is_available' => true,
        ],
        [
            'name' => 'Buket Lily Burgundy',
            'slug' => 'buket-lily-burgundy',
            'price' => 275000,
            'description' => 'Rangkaian bunga pink dan burgundy dengan lily sebagai bunga utama.',
            'image_path' => 'bloome/buket-lily-burgundy.jpeg',
            'is_available' => true,
        ],
        [
            'name' => 'Buket Lily Pink',
            'slug' => 'buket-lily-pink',
            'price' => 215000,
            'description' => 'Buket lily dan mawar pink dengan pembungkus kotak-kotak.',
            'image_path' => 'bloome/buket-lily-pink.jpeg',
            'is_available' => true,
        ],
        [
            'name' => 'Buket Bunga Stand',
            'slug' => 'buket-bunga-stand',
            'price' => 300000,
            'description' => 'Rangkaian bunga pink pada stand berwarna emas.',
            'image_path' => 'bloome/buket-bunga-stand.jpeg',
            'is_available' => true,
        ],
        [
            'name' => 'Buket Baby Breath Pink',
            'slug' => 'buket-baby-breath-pink',
            'price' => 150000,
            'description' => 'Buket bunga kecil bernuansa pink dengan pita satin.',
            'image_path' => 'bloome/buket-baby-breath-pink.jpeg',
            'is_available' => true,
        ],
        [
            'name' => 'Buket Bunga Pita',
            'slug' => 'buket-bunga-pita',
            'price' => 165000,
            'description' => 'Kreasi bunga dari pita warna pink dengan hiasan pita burgundy.',
            'image_path' => 'bloome/buket-bunga-pita.jpeg',
            'is_available' => true,
        ],
        [
            'name' => 'Buket Hadiah Kecantikan',
            'slug' => 'buket-hadiah-kecantikan',
            'price' => 245000,
            'description' => 'Buket hadiah berisi produk kecantikan dengan pembungkus merah dan putih.',
            'image_path' => 'bloome/buket-hadiah-kecantikan.jpeg',
            'is_available' => true,
        ],
    ],

    'hero_slides' => [
        ['path' => 'demo/flowers/buket-pastel.webp', 'alt' => 'Buket mawar pink dalam pembungkus transparan'],
        ['path' => 'demo/flowers/mawar-merah.webp', 'alt' => 'Buket mawar merah'],
        ['path' => 'demo/flowers/tulip-bouquet.webp', 'alt' => 'Buket tulip aneka warna'],
        ['path' => 'demo/flowers/tulip-closeup.webp', 'alt' => 'Buket mawar pink dan merah dengan bunga ungu kecil'],
        ['path' => 'demo/flowers/mixed-rose-bouquet.webp', 'alt' => 'Rangkaian tulip pink, putih, dan kuning'],
    ],

    'visual_gallery' => [
        'bouquets' => [
            ['path' => 'bloome/buket-uang-mawar-pink.jpeg', 'alt' => 'Rangkaian mawar pink dengan detail uang'],
            ['path' => 'bloome/buket-uang-daisy-pink.jpeg', 'alt' => 'Buket bunga daisy pink dengan lembaran uang'],
            ['path' => 'bloome/buket-snack-pink.jpeg', 'alt' => 'Buket snack dengan aksen pink'],
            ['path' => 'bloome/buket-snack-lavender.jpeg', 'alt' => 'Buket snack bernuansa lavender'],
            ['path' => 'bloome/buket-mawar-pink.jpeg', 'alt' => 'Buket mawar pink dengan wrapping lembut'],
            ['path' => 'bloome/buket-mawar-lavender.jpeg', 'alt' => 'Buket mawar bernuansa lavender'],
            ['path' => 'bloome/buket-boneka-mawar-butterfly.jpeg', 'alt' => 'Rangkaian bunga pink dengan boneka kecil'],
            ['path' => 'bloome/buket-boneka-hias-box.jpeg', 'alt' => 'Rangkaian bunga dan boneka dalam kotak'],
            ['path' => 'bloome/buket-boneka-beruang-pink.jpeg', 'alt' => 'Buket bunga pink dengan boneka beruang'],
            ['path' => 'bloome/buket-beruang-bunga-cokelat.jpeg', 'alt' => 'Rangkaian bunga dengan boneka beruang dan cokelat'],
        ],
        'inspiration' => [
            ['path' => 'demo/flowers/buket-pastel.webp', 'alt' => 'Buket mawar bernuansa pastel'],
            ['path' => 'demo/flowers/mawar-merah.webp', 'alt' => 'Buket mawar merah'],
            ['path' => 'demo/flowers/tulip-bouquet.webp', 'alt' => 'Rangkaian tulip warna pastel'],
            ['path' => 'demo/flowers/tulip-closeup.webp', 'alt' => 'Buket mawar pink dan merah dengan bunga ungu kecil'],
            ['path' => 'demo/flowers/mixed-rose-bouquet.webp', 'alt' => 'Rangkaian tulip pink, putih, dan kuning'],
        ],
    ],
];
