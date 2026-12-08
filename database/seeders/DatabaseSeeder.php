<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed  → data inti: pengaturan, akun admin Renggita & Zahra (sandi sementara),
     *                               dan Tim Pengembang. Tanpa data contoh.
     * SEED_DEMO=true di .env      → ikut membuat data contoh (akun @demo.nilaiq.test) untuk latihan.
     */
    public function run(): void
    {
        $this->call(CoreSeeder::class);

        if (filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DemoSeeder::class);
            $this->call(DemoSupplementSeeder::class);
        }
    }
}
