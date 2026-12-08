<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tanggung jawab anggota tim kini berupa beberapa butir (satu butir per baris),
 * sehingga kolomnya diperlebar dari VARCHAR(255) menjadi TEXT. Isi lama tetap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->text('responsibility')->change();
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan ke VARCHAR(255) agar teks yang lebih panjang tidak terpotong.
    }
};
