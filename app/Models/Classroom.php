<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    public const LEVELS = [10 => 'X', 11 => 'XI', 12 => 'XII'];

    protected $fillable = ['name', 'grade_level', 'study_program_id', 'academic_year_id', 'homeroom_teacher_id', 'capacity'];

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->grade_level] ?? (string) $this->grade_level;
    }
}
