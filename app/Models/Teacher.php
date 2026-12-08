<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Teacher extends Model
{
    protected $fillable = ['user_id', 'nip', 'name', 'gender', 'phone', 'expertise', 'address'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /** Kelas yang menjadi tanggung jawabnya sebagai wali kelas (tahun ajaran terbaru). */
    public function homeroomClassroom(): HasOne
    {
        return $this->hasOne(Classroom::class, 'homeroom_teacher_id')->latestOfMany('academic_year_id');
    }

    public function homeroomClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(TeacherApplication::class)->latest();
    }

    /**
     * Role akun mengikuti tugas nyata: guru yang memegang kelas sebagai wali
     * ber-role 'wali_kelas', selain itu 'guru'. Keduanya tetap satu akun yang sama.
     */
    public function syncRole(): void
    {
        $user = $this->user;
        if (! $user || ! $user->isTeacher()) {
            return;
        }

        $role = $this->homeroomClassrooms()->exists() ? 'wali_kelas' : 'guru';
        if ($user->role !== $role) {
            $user->update(['role' => $role]);
        }
    }
}
