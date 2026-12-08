<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah status persetujuan akun (untuk pendaftaran guru) dan penanda
 * "wajib ganti kata sandi". Hanya MENAMBAH kolom: semua akun yang sudah ada
 * otomatis berstatus 'approved' sehingga tetap bisa masuk seperti sebelumnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('password');
            }
            if (! Schema::hasColumn('users', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('is_active')->index();
            }
            if (! Schema::hasColumn('users', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approval_status');
            }
            if (! Schema::hasColumn('users', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'rejection_note')) {
                $table->string('rejection_note', 255)->nullable()->after('approved_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'approved_by')) {
                $table->dropConstrainedForeignId('approved_by');
            }
            foreach (['rejection_note', 'approved_at', 'approval_status', 'must_change_password'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    if ($column === 'approval_status') {
                        $table->dropIndex(['approval_status']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};
