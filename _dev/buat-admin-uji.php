<?php
// Hanya untuk STAGING: akun admin uji agar alur persetujuan bisa diuji tanpa memakai
// akun admin Renggita/Zahra. Jangan disalin ke proyek utama.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\DB::connection();
if ($db->getDatabaseName() !== 'nilaiq_staging') { fwrite(STDERR, "BUKAN database staging, dibatalkan\n"); exit(1); }
$u = App\Models\User::firstOrNew(['username' => 'uji_admin']);
$u->forceFill([
    'name' => 'Admin Uji Staging', 'email' => null, 'role' => 'admin', 'is_active' => true,
    'approval_status' => 'approved', 'must_change_password' => true,
    'password' => '$2y$12$gibyXdi5KJhaYmOiOGXK8OYqh2h3l.IDf1Rp7XlHh7zJ80LymaWe2',
])->save();
echo "akun uji_admin siap (id {$u->id}), database ".$db->getDatabaseName()."\n";
