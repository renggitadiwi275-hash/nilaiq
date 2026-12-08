<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * Data inti yang dibutuhkan aplikasi: pengaturan bawaan, akun admin untuk
 * Renggita Diwi Rahmanda & Zahra Julianti (kata sandi sementara acak, wajib
 * diganti saat login pertama), dan data Tim Pengembang. Tidak berisi data karangan.
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(Setting::CACHE_KEY);

        Artisan::call('nilaiq:admin-awal');
        $this->command?->getOutput()->write(Artisan::output());

        $this->call(TeamSeeder::class);
    }
}
