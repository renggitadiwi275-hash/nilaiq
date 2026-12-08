<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan guru: mengampu mapel di sebuah kelas, atau menjadi wali kelas.
 * Hanya berlaku setelah disetujui admin.
 */
class TeacherApplication extends Model
{
    public const TYPES = [
        'mengajar' => 'Mengajar',
        'wali_kelas' => 'Wali kelas',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    protected $fillable = [
        'teacher_id', 'type', 'subject_id', 'classroom_id', 'status',
        'note', 'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = ['reviewed_at' => 'datetime'];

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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function getLabelAttribute(): string
    {
        return $this->type === 'wali_kelas'
            ? 'Wali kelas '.($this->classroom?->name ?? '-')
            : ($this->subject?->name ?? 'Mapel').' · '.($this->classroom?->name ?? '-');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
