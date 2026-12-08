<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Komponen penilaian + bobot (Tugas 20%, Kuis 20%, UTS 25%, UAS 35%, ...)
        Schema::create('assessment_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->string('name', 60);
            $table->enum('aspect', ['teori', 'praktik', 'proyek'])->default('teori');
            $table->decimal('weight', 5, 2);
            $table->date('assessed_on')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_components');
    }
};
