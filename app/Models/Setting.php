<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CACHE_KEY = 'nilaiq.settings';

    /** Daftar pengaturan aplikasi dan nilai bawaannya. */
    public const DEFAULTS = [
        'school_name' => 'Nama Sekolah',
        'school_npsn' => '',
        'school_address' => '',
        'school_city' => '',
        'principal_name' => '',
        'principal_nip' => '',
        'default_kkm' => '75',
        'school_logo' => '',
        'app_tagline' => 'Beyond Grades, Towards Growth.',
    ];

    protected $fillable = ['key', 'value'];

    public static function get(string $key, $default = null)
    {
        try {
            $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
        } catch (\Throwable $e) {
            $all = [];
        }

        $value = $all[$key] ?? null;

        if ($value === null || $value === '') {
            return $default ?? (self::DEFAULTS[$key] ?? null);
        }

        return $value;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }
}
