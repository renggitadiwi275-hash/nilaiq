<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentNote extends Model
{
    public const CATEGORIES = [
        'akademik' => 'Akademik', 'karakter' => 'Karakter', 'prestasi' => 'Prestasi', 'kehadiran' => 'Kehadiran', 'lainnya' => 'Lainnya',
    ];

    protected $fillable = ['student_id', 'semester_id', 'author_id', 'category', 'note', 'noted_on'];

    protected $casts = ['noted_on' => 'date'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
