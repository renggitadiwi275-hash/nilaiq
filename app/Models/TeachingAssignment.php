<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeachingAssignment extends Model
{
    /**
     * Template bobot bawaan (total 100%) yang mencakup aspek teori, praktik, dan proyek.
     * Guru bebas mengubah nama, aspek, dan bobot selama totalnya tetap 100%.
     */
    public const DEFAULT_COMPONENTS = [
        ['name' => 'Tugas', 'aspect' => 'teori', 'weight' => 15],
        ['name' => 'Kuis', 'aspect' => 'teori', 'weight' => 10],
        ['name' => 'UTS', 'aspect' => 'teori', 'weight' => 20],
        ['name' => 'UAS', 'aspect' => 'teori', 'weight' => 25],
        ['name' => 'Praktik', 'aspect' => 'praktik', 'weight' => 20],
        ['name' => 'Proyek', 'aspect' => 'proyek', 'weight' => 10],
    ];

    /** Ringkasan template untuk ditampilkan, mis. "Tugas 15% · Kuis 10% · ...". */
    public static function defaultTemplateLabel(): string
    {
        return collect(self::DEFAULT_COMPONENTS)->map(fn ($c) => $c['name'].' '.$c['weight'].'%')->implode(' · ');
    }

    protected $fillable = ['teacher_id', 'subject_id', 'classroom_id', 'semester_id'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(AssessmentComponent::class)->orderBy('sort_order')->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LearningDocument::class);
    }

    public function remedials(): HasMany
    {
        return $this->hasMany(Remedial::class);
    }

    public function getLabelAttribute(): string
    {
        return ($this->subject?->name ?? 'Mapel').' · '.($this->classroom?->name ?? 'Kelas');
    }

    public function totalWeight(): float
    {
        return round((float) $this->components->sum('weight'), 2);
    }

    public function weightsValid(): bool
    {
        return $this->components->isNotEmpty() && abs($this->totalWeight() - 100) < 0.01;
    }

    public function applyDefaultComponents(): void
    {
        foreach (self::DEFAULT_COMPONENTS as $i => $component) {
            $this->components()->create($component + ['sort_order' => $i + 1]);
        }
    }
}
