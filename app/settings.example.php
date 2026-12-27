<?php
/**
 * MediQuick - local settings. Keep this file out of Git and out of public/.
 * Copy settings.example.php to settings.php on a new machine.
 */
return [
    'app_name'  => 'MediQuick Pharmacy',
    'base_path' => '',                       // '' when the site is the web root
    'currency'  => 'LKR',

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3307,                  // XAMPP MariaDB started on 3307
        'name'     => 'mediquick',
        'user'     => 'mediquick_app',
        'password' => 'your-database-password',
    ],

    'storage'  => __DIR__ . '/../storage',
    'uploads'  => [
        'max_bytes'  => 5 * 1024 * 1024,     // 5 MB
        'mime_types' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
    ],

    'orders' => [
        'unpaid_hours'   => 24,              // unpaid orders are cancelled after this
        'delivery_fee'   => 350.00,
        'free_delivery_over' => 5000.00,
    ],

    'payments' => [
        // 'simulated' = local test gateway (no internet needed).
        // 'payhere'   = PayHere sandbox; needs ngrok so the notice can reach this PC.
        'mode'            => 'simulated',
        'payhere_url'     => 'https://sandbox.payhere.lk/pay/checkout',
        'merchant_id'     => '1211149',
        'merchant_secret' => 'your-payhere-sandbox-secret',
        'public_base'     => 'http://localhost:8000',  // ngrok https URL when mode = payhere
    ],

    'display_errors' => false,               // true only while debugging
];
