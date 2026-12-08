<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('username', 60)->unique();
            $table->string('email', 150)->nullable()->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'guru', 'wali_kelas', 'siswa'])->index();
            $table->string('avatar_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->enum('theme', ['light', 'dark'])->default('light');
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
