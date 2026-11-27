<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Store Administrator
    |--------------------------------------------------------------------------
    |
    | The admin account is pre-configured (there is no public registration
    | form). The admin signs in at /adminlogin with this email.
    | These values are only consumed by Database\Seeders\AdminSeeder, so set
    | them in the environment before seeding a new deployment.
    |
    */

    'admin' => [
        'username' => env('ADMIN_USERNAME', 'palugada.admin'),
        'email' => env('ADMIN_EMAIL', 'admin@palugada.test'),
        'name' => env('ADMIN_NAME', 'Super Admin Palugada'),
        'password' => env('ADMIN_PASSWORD', 'PalugadaAdmin#2026'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Store Profile
    |--------------------------------------------------------------------------
    |
    | Shown on the home page, the footer and the WhatsApp links. Buyers
    | arrange everything over WhatsApp, so keep that number correct. Empty optional
    | entries are not shown.
    |
    */

    'store' => [
        'name' => env('STORE_NAME', 'PALUGADA Gadget Store'),
        'tagline' => env('STORE_TAGLINE', 'Buy, Sell & Exchange'),
        'whatsapp' => env('STORE_WHATSAPP', '6281234567890'),
        'instagram' => env('STORE_INSTAGRAM', 'https://www.instagram.com/'),
        'youtube' => env('STORE_YOUTUBE'),
        'tiktok' => env('STORE_TIKTOK'),
        'email' => env('STORE_EMAIL'),
        'address' => env('STORE_ADDRESS', 'Jl. Monumen Emmy Saelan No.21, Gn. Sari, Kec. Rappocini, Kota Makassar, Sulawesi Selatan 90221'),
        'maps_embed_url' => env('STORE_MAPS_EMBED_URL', 'https://maps.google.com/maps?q=-5.1753864,119.440733&z=17&hl=id&output=embed'),
        'maps_url' => env('STORE_MAPS_URL', 'https://share.google/vm1eVBuIBLlbnQ8N7'),
        'opening_hours' => env('STORE_OPENING_HOURS', 'Senin - Sabtu, 09.00 - 20.00 WITA'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Product Image Storage
    |--------------------------------------------------------------------------
    |
    | Where unit photos are stored. Each unit gets its own folder
    | "{images_base_path}/{product_id}/"; paths are tracked in MySQL.
    |
    */

    'products' => [
        'images_disk' => env('PRODUCT_IMAGES_DISK', 'public'),
        'images_base_path' => 'products',
        'max_images' => 8,
    ],

];
