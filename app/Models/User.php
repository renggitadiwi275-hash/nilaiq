<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLES = [
        'admin' => 'Admin Sekolah',
        'guru' => 'Guru Mata Pelajaran',
        'wali_kelas' => 'Wali Kelas',
        'siswa' => 'Siswa',
    ];

    /** Status persetujuan akun (pendaftaran guru menunggu keputusan admin). */
    public const APPROVAL = [
        'pending' => 'Menunggu persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    /** Domain email khusus akun data demo, agar mudah dibedakan dari data asli. */
    public const DEMO_DOMAIN = '@demo.nilaiq.test';

    protected $fillable = [
        'name', 'username', 'nim', 'email', 'password', 'role',
        'avatar_path', 'is_active', 'theme', 'last_login_at',
        'must_change_password', 'approval_status', 'approved_at', 'approved_by', 'rejection_note',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
        'last_login_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    // ---------------------------------------------------------------- Relasi

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    // ---------------------------------------------------------------- Helper

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Admin yang menyetujui/menolak pendaftaran akun ini. */
    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Guru dan wali kelas memakai satu akun yang sama (role guru / wali_kelas). */
    public function isTeacher(): bool
    {
        return in_array($this->role, ['guru', 'wali_kelas'], true);
    }

    /** Guru yang disetujui sebagai wali kelas untuk sebuah kelas. */
    public function isHomeroom(): bool
    {
        return $this->isTeacher() && $this->isApproved() && $this->teacher?->homeroomClassroom !== null;
    }

    public function isApproved(): bool
    {
        return ($this->approval_status ?? 'approved') === 'approved';
    }

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    public function getApprovalLabelAttribute(): string
    {
        return self::APPROVAL[$this->approval_status ?? 'approved'] ?? $this->approval_status;
    }

    public function isDemo(): bool
    {
        return $this->email !== null && str_ends_with($this->email, self::DEMO_DOMAIN);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    public function getFirstNameAttribute(): string
    {
        return explode(' ', trim($this->name))[0] ?? $this->name;
    }

    public function getInitialsAttribute(): string
    {
        return nq_initials($this->name);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar_path) {
            return nq_upload_url($this->avatar_path);
        }

        if ($this->role === 'siswa' && $this->relationLoaded('student') && $this->student?->photo_path) {
            return nq_upload_url($this->student->photo_path);
        }

        return null;
    }

    /** Teks kecil di bawah nama pada sidebar (mis. "XI PPLG 1"). */
    public function getSubtitleAttribute(): string
    {
        return match ($this->role) {
            'siswa' => $this->student?->classroom?->name ?? 'Siswa',
            'wali_kelas' => ($c = $this->teacher?->homeroomClassroom) ? 'Guru · Wali Kelas '.$c->name : 'Guru Mata Pelajaran',
            'guru' => $this->isPending() ? 'Guru · menunggu persetujuan' : 'Guru Mata Pelajaran',
            default => 'Admin Sekolah',
        };
    }
}
