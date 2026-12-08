<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode verifikasi rapor untuk QR Code: rapor yang sudah divalidasi dapat dicek
 * keasliannya lewat /verifikasi-rapor/{kode}. Hanya MENAMBAH kolom.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('report_cards', 'verification_code')) {
            Schema::table('report_cards', function (Blueprint $table) {
                $table->string('verification_code', 40)->nullable()->unique()->after('validated_by');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('report_cards', 'verification_code')) {
            Schema::table('report_cards', function (Blueprint $table) {
                $table->dropUnique(['verification_code']);
                $table->dropColumn('verification_code');
            });
        }
    }
};
