<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendaftaran mandiri siswa tidak meminta NIS/NISN dan jenis kelamin,
 * dan pendaftaran guru tidak meminta jenis kelamin. Kolom-kolom ini dibuat
 * boleh kosong (nullable). Data yang sudah ada tidak berubah sama sekali;
 * indeks unik NIS/NISN tetap berlaku untuk nilai yang diisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('nis', 20)->nullable()->change();
            $table->enum('gender', ['L', 'P'])->nullable()->change();
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->enum('gender', ['L', 'P'])->nullable()->change();
        });
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan menjadi NOT NULL: akun hasil pendaftaran
        // mandiri bisa tidak memiliki NIS/jenis kelamin, dan memaksanya kembali
        // akan menggagalkan rollback atau merusak data.
    }
};
