<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentComponent extends Model
{
    public const ASPECTS = ['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'];

    protected $fillable = ['teaching_assignment_id', 'name', 'aspect', 'weight', 'assessed_on', 'sort_order'];

    protected $casts = [
        'weight' => 'float',
        'assessed_on' => 'date',
    ];

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
