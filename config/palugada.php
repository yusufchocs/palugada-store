<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Store Owner
    |--------------------------------------------------------------------------
    |
    | The owner account is pre-configured; the public sign-up form only makes
    | buyers. The owner signs in at /login with this email.
    | These values are only consumed by Database\Seeders\AdminSeeder, so set
    | them in the environment before seeding a new deployment.
    |
    */

    'admin' => [
        'username' => env('ADMIN_USERNAME', 'palugada.admin'),
        'email' => env('ADMIN_EMAIL', 'admin@palugada.test'),
        'name' => env('ADMIN_NAME', 'Super Admin Palugada'),
        // No default on purpose: a password in the code is known to everyone.
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Store Profile
    |--------------------------------------------------------------------------
    |
    | Shown on the home page, the footer and the WhatsApp links. Buyers chat
    | with the cashier on this number about their payment, so keep it correct.
    | Empty optional entries are not shown.
    |
    */

    'store' => [
        'name' => env('STORE_NAME', 'PALUGADA Gadget Store'),
        // The store's own clock, used to decide which day a sale belongs to.
        'timezone' => env('STORE_TIMEZONE', 'Asia/Makassar'),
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
    | Orders
    |--------------------------------------------------------------------------
    |
    | An unpaid order holds its units. It is cancelled once the payment hours
    | pass, and a buyer may only have a few unpaid orders, so one person
    | cannot book the whole stock.
    |
    */

    'orders' => [
        'payment_hours' => 24,
        // Time left to upload a new proof after one is rejected.
        'retry_hours' => 6,
        'max_unpaid' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment
    |--------------------------------------------------------------------------
    |
    | Buyers pay by QRIS or bank transfer and the cashier checks the money by
    | hand. Leave these empty to show clearly marked example details. The QRIS
    | image is a path inside the "public" folder, such as "images/qris.png".
    |
    | Up to three bank accounts can be listed. Only an account with its bank,
    | number and holder all filled in is shown. The older single-account
    | entries (PAYMENT_BANK_NAME and so on) still fill the first one.
    |
    */

    'payment' => [
        'banks' => [
            [
                'name' => env('PAYMENT_BANK_1_NAME', env('PAYMENT_BANK_NAME')),
                'account_number' => env('PAYMENT_BANK_1_ACCOUNT_NUMBER', env('PAYMENT_ACCOUNT_NUMBER')),
                'account_name' => env('PAYMENT_BANK_1_ACCOUNT_NAME', env('PAYMENT_ACCOUNT_NAME')),
            ],
            [
                'name' => env('PAYMENT_BANK_2_NAME'),
                'account_number' => env('PAYMENT_BANK_2_ACCOUNT_NUMBER'),
                'account_name' => env('PAYMENT_BANK_2_ACCOUNT_NAME'),
            ],
            [
                'name' => env('PAYMENT_BANK_3_NAME'),
                'account_number' => env('PAYMENT_BANK_3_ACCOUNT_NUMBER'),
                'account_name' => env('PAYMENT_BANK_3_ACCOUNT_NAME'),
            ],
        ],
        'qris_image' => env('PAYMENT_QRIS_IMAGE'),
        // Private: a proof of payment shows bank details. On the hosting this
        // is the private Supabase bucket ("supabase_private").
        'proof_disk' => env('PAYMENT_PROOF_DISK', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Product Image Storage
    |--------------------------------------------------------------------------
    |
    | Where unit photos are stored. Each unit gets its own folder
    | "{images_base_path}/{product_id}/"; paths are tracked in the database.
    | On the hosting this is the public Supabase bucket ("supabase").
    |
    */

    'products' => [
        'images_disk' => env('PRODUCT_IMAGES_DISK', 'public'),
        'images_base_path' => 'products',
        'max_images' => 8,
    ],

];
