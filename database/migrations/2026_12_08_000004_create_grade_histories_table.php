<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat perubahan nilai: setiap input, perubahan, penghapusan nilai komponen
 * dan pencatatan nilai remedial disimpan beserta pelaku dan waktunya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('grade_histories')) {
            return;
        }

        Schema::create('grade_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('assessment_component_id')->nullable()->constrained('assessment_components')->nullOnDelete();
            $table->string('component_name', 80);
            $table->decimal('old_score', 5, 2)->nullable();
            $table->decimal('new_score', 5, 2)->nullable();
            $table->string('action', 20);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['teaching_assignment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_histories');
    }
};
