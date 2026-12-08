<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        // Berkas privat (pengumpulan tugas, dokumen materi). Diakses lewat controller
        // yang memeriksa hak akses, bukan lewat URL langsung.
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'throw' => false,
        ],

        // Berkas publik (foto profil, foto siswa, foto tim pengembang, logo sekolah).
        // Disimpan langsung di public/uploads agar tidak membutuhkan "storage:link"
        // sehingga aman untuk shared hosting.
        'uploads' => [
            'driver' => 'local',
            'root' => public_path('uploads'),
            'url' => env('APP_URL').'/uploads',
            'visibility' => 'public',
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
