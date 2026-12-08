<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Semester extends Model
{
    protected $fillable = ['academic_year_id', 'name', 'start_date', 'end_date', 'is_active'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    /** Cache per-request untuk semester aktif. */
    protected static ?Semester $currentCache = null;

    protected static bool $currentLoaded = false;

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    /** Label lengkap, mis. "Ganjil 2026/2027". */
    public function getLabelAttribute(): string
    {
        return $this->name.' '.($this->academicYear?->name ?? '');
    }

    /** Semester yang sedang aktif (atau terbaru bila belum ada yang diaktifkan). */
    public static function current(): ?self
    {
        if (static::$currentLoaded) {
            return static::$currentCache;
        }

        try {
            static::$currentCache = static::with('academicYear')->where('is_active', true)->first()
                ?? static::with('academicYear')->orderByDesc('start_date')->first();
        } catch (\Throwable $e) {
            static::$currentCache = null; // tabel belum dimigrasi
        }
        static::$currentLoaded = true;

        return static::$currentCache;
    }

    public static function forgetCurrent(): void
    {
        static::$currentLoaded = false;
        static::$currentCache = null;
    }
}
