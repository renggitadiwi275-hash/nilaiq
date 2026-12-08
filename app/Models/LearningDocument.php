<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningDocument extends Model
{
    public const CATEGORIES = [
        'materi' => 'Materi', 'modul' => 'Modul Ajar', 'rubrik' => 'Rubrik Penilaian', 'soal' => 'Soal', 'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'teaching_assignment_id', 'title', 'category', 'description', 'file_path', 'file_name', 'mime', 'size', 'uploaded_by',
    ];

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPreviewable(): bool
    {
        return in_array($this->mime, ['application/pdf', 'image/png', 'image/jpeg', 'image/webp', 'image/gif', 'text/plain'], true);
    }

    public function getExtensionAttribute(): string
    {
        return strtoupper(pathinfo($this->file_name, PATHINFO_EXTENSION) ?: 'FILE');
    }
}
