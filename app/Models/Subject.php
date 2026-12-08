<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    public const GROUPS = ['umum' => 'Umum', 'kejuruan' => 'Kejuruan', 'muatan_lokal' => 'Muatan Lokal'];

    /** Ikon yang bisa dipilih admin untuk mata pelajaran. */
    public const ICONS = [
        'book' => 'Buku', 'code' => 'Kode', 'database' => 'Database', 'image' => 'Desain', 'layers' => 'Lapisan',
        'calculator' => 'Kalkulator', 'globe' => 'Bahasa', 'flask' => 'Sains', 'activity' => 'Olahraga',
        'shield' => 'Kewarganegaraan', 'rocket' => 'Proyek', 'palette' => 'Seni', 'network' => 'Jaringan',
    ];

    protected $fillable = ['code', 'name', 'group', 'study_program_id', 'kkm', 'icon', 'description'];

    protected $casts = ['kkm' => 'float'];

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function getGroupLabelAttribute(): string
    {
        return self::GROUPS[$this->group] ?? $this->group;
    }
}
