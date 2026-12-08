<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model
{
    public const STATUSES = ['draft' => 'Draf', 'diperiksa' => 'Sudah Diperiksa', 'divalidasi' => 'Tervalidasi'];

    protected $fillable = [
        'student_id', 'semester_id', 'classroom_id', 'sick', 'permit', 'absent', 'homeroom_note',
        'status', 'checked_at', 'validated_at', 'validated_by', 'verification_code',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /** Kode acak untuk QR verifikasi; dibuat saat rapor pertama kali divalidasi. */
    public function ensureVerificationCode(): ?string
    {
        if ($this->status !== 'divalidasi') {
            return null;
        }
        if (! $this->verification_code) {
            do {
                $code = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(32));
            } while (self::where('verification_code', $code)->exists());
            $this->forceFill(['verification_code' => $code])->save();
        }

        return $this->verification_code;
    }

    public function getVerificationUrlAttribute(): ?string
    {
        return $this->verification_code ? route('report-card.verify', $this->verification_code) : null;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
