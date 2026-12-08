<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    protected $fillable = ['name', 'nim', 'responsibility', 'photo_path', 'sort_order'];

    public function getPhotoUrlAttribute(): ?string
    {
        return nq_upload_url($this->photo_path);
    }

    public function getInitialsAttribute(): string
    {
        return nq_initials($this->name);
    }

    /** Tanggung jawab ditulis satu butir per baris; tampil sebagai daftar. */
    public function getResponsibilitiesAttribute(): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $this->responsibility))
            ->map(fn ($line) => trim(ltrim(trim($line), "-•*")))
            ->filter()
            ->values()
            ->all();
    }
}
