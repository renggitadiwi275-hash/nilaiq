<?php
// Uji login kedua admin tanpa menampilkan kata sandi.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$base = $argv[1] ?? 'http://127.0.0.1:8001';
foreach ((array) config('nilaiq.admin_passwords') as $username => $password) {
    $u = App\Models\User::where('username', $username)->first();
    $hash = $u && $password && Illuminate\Support\Facades\Hash::check($password, $u->password);
    printf("%s: ada=%s role=%s aktif=%s status=%s nim=%s wajib_ganti=%s sandi_env_cocok=%s\n",
        $username, $u ? 'ya' : 'tidak', $u->role ?? '-', $u && $u->is_active ? 'ya' : 'tidak',
        $u->approval_status ?? '-', $u->nim ?? '-', $u && $u->must_change_password ? 'ya' : 'tidak', $hash ? 'YA' : 'TIDAK');

    if (! function_exists('curl_init') || ! $password) { echo "  (uji HTTP dilewati)\n"; continue; }
    $jar = tempnam(sys_get_temp_dir(), 'nq');
    $c = curl_init($base.'/login');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 5]);
    $html = curl_exec($c);
    if ($html === false) { echo "  HTTP: server $base tidak dapat dihubungi\n"; continue; }
    preg_match('/name="_token" value="([^"]+)"/', $html, $m);
    curl_setopt_array($c, [CURLOPT_URL => $base.'/login', CURLOPT_POST => true, CURLOPT_REFERER => $base.'/login',
        CURLOPT_POSTFIELDS => http_build_query(['_token' => $m[1] ?? '', 'login' => $username, 'password' => $password]),
        CURLOPT_FOLLOWLOCATION => true]);
    $page = curl_exec($c);
    $final = curl_getinfo($c, CURLINFO_EFFECTIVE_URL);
    $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
    $ok = str_contains($final, '/admin') || str_contains($final, '/profil') || str_contains($final, '/ganti-sandi');
    printf("  HTTP login: %s (status %d, halaman %s)\n", $ok ? 'BERHASIL' : 'GAGAL', $code, parse_url($final, PHP_URL_PATH));
    // keluar lagi
    if (preg_match('/name="_token" value="([^"]+)"/', (string) $page, $t)) {
        curl_setopt_array($c, [CURLOPT_URL => $base.'/logout', CURLOPT_POSTFIELDS => http_build_query(['_token' => $t[1]])]);
        curl_exec($c);
    }
    curl_close($c);
    @unlink($jar);
}
