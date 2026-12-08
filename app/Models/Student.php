<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    public const STATUSES = ['aktif' => 'Aktif', 'lulus' => 'Lulus', 'pindah' => 'Pindah', 'nonaktif' => 'Nonaktif'];

    protected $fillable = [
        'user_id', 'classroom_id', 'nis', 'nisn', 'name', 'gender', 'birth_place', 'birth_date',
        'address', 'parent_name', 'parent_phone', 'photo_path', 'status',
    ];

    protected $casts = ['birth_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function remedials(): HasMany
    {
        return $this->hasMany(Remedial::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(StudentNote::class)->latest('noted_on');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('nis', 'like', "%{$term}%")
                ->orWhere('nisn', 'like', "%{$term}%");
        });
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return nq_upload_url($this->photo_path) ?? ($this->user?->avatar_path ? nq_upload_url($this->user->avatar_path) : null);
    }

    public function getInitialsAttribute(): string
    {
        return nq_initials($this->name);
    }
}
