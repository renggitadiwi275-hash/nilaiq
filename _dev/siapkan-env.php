<?php
// Menambahkan sandi awal kedua admin ke .env staging bila belum ada.
// Nilai sandi TIDAK dicetak ke layar; lihat docs/testing-accounts.local.md.
$path = __DIR__.'/../.env';
$env = file_get_contents($path);
if ($env === false) { echo "GAGAL membaca .env\n"; exit(1); }
$nl = str_contains($env, "\r\n") ? "\r\n" : "\n";

function nq_gen(): string {
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $parts = [];
    for ($p = 0; $p < 3; $p++) {
        $s = '';
        for ($i = 0; $i < 4; $i++) { $s .= $a[random_int(0, strlen($a) - 1)]; }
        $parts[] = $s;
    }
    return implode('-', $parts).random_int(10, 99);
}

$changed = false;
$header = false;
foreach (['ADMIN_RENGGITA_PASSWORD', 'ADMIN_ZAHRA_PASSWORD', 'DEMO_PASSWORD'] as $key) {
    if (preg_match('/^'.$key.'=(.*)$/m', $env, $m)) {
        $val = trim($m[1], " \t\r\"'");
        if (strlen($val) >= 8) { echo "$key: sudah terisi (tidak diubah)\n"; continue; }
        $env = preg_replace('/^'.$key.'=.*$/m', $key.'='.nq_gen(), $env);
        echo "$key: diisi nilai acak baru\n";
        $changed = true;
        continue;
    }
    if (! $header) {
        $env = rtrim($env).$nl.$nl.'# Sandi awal admin NILAIQ (dipakai: php artisan nilaiq:admin-awal --terapkan-sandi-env)'.$nl;
        $header = true;
    }
    $env .= $key.'='.nq_gen().$nl;
    echo "$key: ditambahkan dengan nilai acak\n";
    $changed = true;
}
if ($changed && file_put_contents($path, $env) === false) { echo "GAGAL menulis .env\n"; exit(1); }
echo $changed ? ".env diperbarui\n" : ".env tidak berubah\n";
