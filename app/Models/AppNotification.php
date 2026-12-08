<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi dalam aplikasi (tabel "notifications").
 */
class AppNotification extends Model
{
    protected $table = 'notifications';

    public const ICONS = [
        'nilai' => 'clipboard', 'tugas' => 'check-square', 'remedial' => 'calendar-check',
        'rapor' => 'file-text', 'sistem' => 'user-check', 'info' => 'bell',
    ];

    protected $fillable = ['user_id', 'title', 'message', 'type', 'link', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getIconAttribute(): string
    {
        return self::ICONS[$this->type] ?? 'bell';
    }

    /**
     * Kirim notifikasi ke satu atau banyak pengguna.
     *
     * @param  iterable<int>|int  $userIds
     */
    public static function send($userIds, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        $ids = is_iterable($userIds) ? collect($userIds) : collect([$userIds]);
        $now = now();

        $rows = $ids->filter()->unique()->map(fn ($id) => [
            'user_id' => $id,
            'title' => mb_substr($title, 0, 150),
            'message' => mb_substr($message, 0, 255),
            'type' => $type,
            'link' => $link,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all();

        if ($rows) {
            static::insert($rows);
        }
    }
}
