<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('nilaiq:about', function () {
    $this->info('NILAIQ - Beyond Grades, Towards Growth.');
    $this->line('Sistem Informasi Penilaian Hasil Belajar untuk SMK.');
})->purpose('Menampilkan informasi singkat aplikasi NILAIQ');
