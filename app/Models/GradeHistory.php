<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jejak setiap perubahan nilai (input, ubah, hapus, remedial). */
class GradeHistory extends Model
{
    public const ACTIONS = [
        'input' => 'Input',
        'ubah' => 'Diubah',
        'hapus' => 'Dihapus',
        'remedial' => 'Remedial',
    ];

    protected $fillable = [
        'teaching_assignment_id', 'student_id', 'assessment_component_id', 'component_name',
        'old_score', 'new_score', 'action', 'changed_by',
    ];

    protected $casts = ['old_score' => 'float', 'new_score' => 'float'];

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(AssessmentComponent::class, 'assessment_component_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
