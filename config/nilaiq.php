<?php

/*
| Konfigurasi khusus NILAIQ. Nilai rahasia diambil dari .env (tidak ditulis di kode).
*/
return [
    // Kata sandi awal dua akun admin tim pengembang. Kosong = dibuat acak oleh
    // `php artisan nilaiq:admin-awal` dan wajib diganti saat login pertama.
    'admin_passwords' => [
        'renggita_admin' => env('ADMIN_RENGGITA_PASSWORD'),
        'zahra_admin' => env('ADMIN_ZAHRA_PASSWORD'),
    ],

    // Kata sandi bersama seluruh akun data contoh (hanya untuk staging/demonstrasi).
    'demo_password' => env('DEMO_PASSWORD'),

    // Dokumentasi akun lokal (tidak ikut Git, lihat .gitignore).
    'accounts_doc' => 'docs/testing-accounts.local.md',
];
