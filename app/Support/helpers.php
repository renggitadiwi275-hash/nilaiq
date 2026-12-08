<?php

use Carbon\Carbon;

if (! function_exists('setting')) {
    /**
     * Ambil nilai pengaturan aplikasi (tabel settings) dengan cache.
     */
    function setting(string $key, $default = null)
    {
        return \App\Models\Setting::get($key, $default);
    }
}

if (! function_exists('nq_num')) {
    /**
     * Format angka gaya Indonesia: 86.5 -> "86,5", 90.0 -> "90".
     */
    function nq_num($value, int $decimals = 1): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $rounded = round((float) $value, $decimals);
        $useDecimals = (floor($rounded) == $rounded) ? 0 : $decimals;

        return number_format($rounded, $useDecimals, ',', '.');
    }
}

if (! function_exists('nq_date')) {
    function nq_date($date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '-';
        }

        return Carbon::parse($date)->locale('id')->translatedFormat($format);
    }
}

if (! function_exists('nq_asset')) {
    /**
     * URL aset publik dengan versi berbasis waktu ubah berkas (cache busting).
     */
    function nq_asset(string $path): string
    {
        $full = public_path($path);
        $version = is_file($full) ? filemtime($full) : '1';

        return asset($path).'?v='.$version;
    }
}

if (! function_exists('nq_upload_url')) {
    /**
     * URL untuk berkas publik di public/uploads (foto profil, foto tim, logo).
     */
    function nq_upload_url(?string $path): ?string
    {
        return $path ? asset('uploads/'.ltrim($path, '/')) : null;
    }
}

if (! function_exists('nq_filesize')) {
    function nq_filesize(?int $bytes): string
    {
        if (! $bytes) {
            return '-';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return number_format($bytes / (1024 ** $i), $i ? 1 : 0, ',', '.').' '.$units[$i];
    }
}

if (! function_exists('nq_json')) {
    /**
     * JSON untuk atribut HTML. Gunakan dengan {{ }} agar di-escape: data-x="{{ nq_json($data) }}".
     */
    function nq_json($data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?: 'null';
    }
}

if (! function_exists('nq_initials')) {
    function nq_initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters ?: 'N';
    }
}
