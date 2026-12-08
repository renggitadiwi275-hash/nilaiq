<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan guru yang menunggu keputusan admin:
 * - type 'mengajar'   : mengampu mata pelajaran (subject_id) di kelas (classroom_id)
 * - type 'wali_kelas' : menjadi wali kelas untuk classroom_id
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('teacher_applications')) {
            return;
        }

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->string('type', 20)->index();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->string('note', 255)->nullable();
            $table->string('admin_note', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_applications');
    }
};
