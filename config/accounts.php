<?php

// Akun login diatur lewat .env. Jalankan `php artisan app:setup --akun` setelah mengubahnya.
return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin RT'),
        'username' => env('ADMIN_USERNAME', 'admin'),
        'password' => env('ADMIN_PASSWORD'),
    ],
    'staf' => [
        'name' => env('STAF_NAME', 'Staf RT'),
        'username' => env('STAF_USERNAME'),
        'password' => env('STAF_PASSWORD'),
    ],
];
