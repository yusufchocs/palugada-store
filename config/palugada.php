<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Store Administrator
    |--------------------------------------------------------------------------
    |
    | The admin account is pre-configured (there is no public registration
    | form). The admin signs in on the shared login page with this email.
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
    | Shown on the home page hero, the location section and the WhatsApp
    | confirmation link. Override per environment through the .env file.
    |
    */

    'store' => [
        'name' => env('STORE_NAME', 'PALUGADA Gadget Store'),
        'tagline' => env('STORE_TAGLINE', 'Buy, Sell & Exchange'),
        'whatsapp' => env('STORE_WHATSAPP', '6281234567890'),
        'instagram' => env('STORE_INSTAGRAM', 'https://www.instagram.com/'),
        'address' => env('STORE_ADDRESS', 'Alamat toko belum diisi.'),
        'maps_embed_url' => env('STORE_MAPS_EMBED_URL'),
        'opening_hours' => env('STORE_OPENING_HOURS', 'Senin - Sabtu, 09.00 - 20.00 WIB'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Orders
    |--------------------------------------------------------------------------
    |
    | How long a unit stays held for an unpaid order. Keep this in step with the
    | Midtrans Snap expiry so both sides release the unit at the same time.
    |
    */

    'orders' => [
        'hold_minutes' => (int) env('ORDER_HOLD_MINUTES', 15),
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
