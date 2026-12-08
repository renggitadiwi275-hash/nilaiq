<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Remedial extends Model
{
    public const STATUSES = ['dijadwalkan' => 'Dijadwalkan', 'selesai' => 'Selesai'];

    protected $fillable = [
        'student_id', 'teaching_assignment_id', 'original_score', 'remedial_score', 'status',
        'method', 'scheduled_at', 'completed_at', 'notes', 'created_by',
    ];

    protected $casts = [
        'original_score' => 'float',
        'remedial_score' => 'float',
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }
}
