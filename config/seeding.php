<?php

/*
|--------------------------------------------------------------------------
| Akun awal untuk seeder
|--------------------------------------------------------------------------
|
| Dibaca DatabaseSeeder. Nilai bawaan hanya untuk pengembangan; ganti lewat
| SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD di .env sebelum dipakai produksi.
|
*/

return [
    'admin_email' => env('SEED_ADMIN_EMAIL', 'admin@gmail.com'),
    'admin_password' => env('SEED_ADMIN_PASSWORD', 'admin123'),
    // Hanya untuk DemoUserSeeder (lingkungan local/staging).
    'demo_password' => env('SEED_DEMO_PASSWORD', 'demo12345'),
];
