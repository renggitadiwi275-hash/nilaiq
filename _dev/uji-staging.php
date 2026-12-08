<?php
/**
 * Uji fungsional otomatis NILAIQ staging (Laragon 3) lewat HTTP sungguhan.
 * - Kata sandi dibaca dari konfigurasi (.env) dan TIDAK pernah dicetak.
 * - Akun uji dibuat dengan awalan "uji_oto" lalu dinonaktifkan di akhir (tidak dihapus).
 * - Tidak ada data demo/pengguna yang dihapus atau diubah nilainya.
 *
 *   php _dev\uji-staging.php http://127.0.0.1:8002
 */
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;

$BASE = rtrim($argv[1] ?? 'http://127.0.0.1:8002', '/');
$DEMO = (string) config('nilaiq.demo_password');
$ADMIN = (array) config('nilaiq.admin_passwords');
$SUFFIX = date('His');
$TESTPW = 'Uji'.bin2hex(random_bytes(4)).'9a';
$pass = 0; $fail = 0; $failures = [];

function check(string $label, bool $ok, string $info = ''): void
{
    global $pass, $fail, $failures;
    $ok ? $pass++ : $fail++;
    if (! $ok) { $failures[] = $label; }
    echo ($ok ? '  [OK]    ' : '  [GAGAL] ').$label.($info !== '' ? ' — '.$info : '').PHP_EOL;
}


/** Semua isian formulir (input/select/textarea) dari HTML: nama => nilai. */
function formFields(string $html, ?string $prefix = null): array
{
    $out = [];
    preg_match_all('/<input\b[^>]*>/i', $html, $inputs);
    foreach ($inputs[0] as $tag) {
        if (! preg_match('/\bname="([^"]+)"/', $tag, $n)) { continue; }
        $type = preg_match('/\btype="([^"]+)"/', $tag, $t) ? strtolower($t[1]) : 'text';
        if (in_array($type, ['file', 'submit', 'button'], true)) { continue; }
        if (in_array($type, ['checkbox', 'radio'], true) && ! preg_match('/\bchecked\b/', $tag)) { continue; }
        $out[html_entity_decode($n[1])] = preg_match('/\bvalue="([^"]*)"/', $tag, $v) ? html_entity_decode($v[1]) : '';
    }
    preg_match_all('/<select\b[^>]*\bname="([^"]+)"[^>]*>(.*?)<\/select>/is', $html, $sels, PREG_SET_ORDER);
    foreach ($sels as $sel) {
        preg_match_all('/<option\b[^>]*\bvalue="([^"]*)"[^>]*>/i', $sel[2], $opts, PREG_SET_ORDER);
        $val = '';
        foreach ($opts as $o) { if (preg_match('/\bselected\b/', $o[0])) { $val = $o[1]; break; } }
        $out[html_entity_decode($sel[1])] = html_entity_decode($val);
    }
    preg_match_all('/<textarea\b[^>]*\bname="([^"]+)"[^>]*>(.*?)<\/textarea>/is', $html, $tas, PREG_SET_ORDER);
    foreach ($tas as $t) { $out[html_entity_decode($t[1])] = html_entity_decode($t[2]); }
    if ($prefix !== null) {
        $out = array_filter($out, fn ($k) => str_starts_with($k, $prefix), ARRAY_FILTER_USE_KEY);
    }

    return $out;
}

class Web
{
    public string $jar;
    public string $last = '';
    public string $path = '';
    public int $code = 0;
    public string $type = '';

    public function __construct(public string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'nqt'); }

    public function req(string $method, string $path, array $fields = [], bool $multipart = false, ?string $referer = null): string
    {
        $c = curl_init($this->base.$path);
        $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Accept: text/html'], CURLOPT_REFERER => $this->base.($referer ?? $this->path ?: '/')];
        if ($method !== 'GET') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $multipart ? $fields : http_build_query($fields);
        }
        curl_setopt_array($c, $opts);
        $body = curl_exec($c);
        $this->code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        $this->type = (string) curl_getinfo($c, CURLINFO_CONTENT_TYPE);
        $url = (string) curl_getinfo($c, CURLINFO_EFFECTIVE_URL);
        curl_close($c);
        $this->path = (string) (parse_url($url, PHP_URL_PATH) ?? '/');
        $this->last = $body === false ? '' : $body;

        return $this->last;
    }

    public function get(string $path): string { return $this->req('GET', $path); }

    public function token(): string
    {
        if (preg_match('/name="csrf-token" content="([^"]+)"/', $this->last, $m) || preg_match('/name="_token" value="([^"]+)"/', $this->last, $m)) {
            return $m[1];
        }

        return '';
    }

    /** Buka halaman formulir lalu kirim dengan token CSRF-nya. */
    public function submit(string $from, string $to, array $fields, string $method = 'POST', bool $multipart = false): string
    {
        $this->get($from);
        $fields['_token'] = $this->token();
        if ($method !== 'POST') { $fields['_method'] = $method; }

        return $this->req('POST', $to, $fields, $multipart, $from);
    }

    public function login(string $user, string $password): string
    {
        $this->get('/login');

        return $this->req('POST', '/login', ['_token' => $this->token(), 'login' => $user, 'password' => $password], false, '/login');
    }

    public function logout(): void
    {
        if ($t = $this->token()) { $this->req('POST', '/logout', ['_token' => $t]); }
        @unlink($this->jar);
        $this->jar = tempnam(sys_get_temp_dir(), 'nqt');
    }

    public function flash(): string
    {
        preg_match_all('/data-toast[^>]*data-message="([^"]*)"|class="toast[^"]*"[^>]*>(.*?)<\/div>|class="alert[^"]*"[^>]*>(.*?)<\/div>/s', $this->last, $m);

        return trim(html_entity_decode(strip_tags(implode(' ', array_filter(array_merge($m[1], $m[2], $m[3]))))));
    }

    public function crawl(int $max = 150): array
    {
        $start = $this->path;
        $seen = []; $queue = [$start]; $bad = []; $shapes = [];
        while ($queue && count($seen) < $max) {
            $p = array_shift($queue);
            if (isset($seen[$p])) { continue; }
            $seen[$p] = true;
            $html = $this->get($p);
            if ($this->code >= 400 || str_contains($html, 'Whoops') || str_contains(substr($html, 0, 4000), 'Exception')) {
                $bad[] = $p.' ('.$this->code.')';
                continue;
            }
            if (! str_contains($this->type, 'text/html')) { continue; }
            preg_match_all('/href="([^"#]+)"/', $html, $m);
            foreach ($m[1] as $href) {
                $href = html_entity_decode($href);
                if (str_starts_with($href, $this->base)) { $href = substr($href, strlen($this->base)); }
                if (! str_starts_with($href, '/')) { continue; }
                $u = parse_url($href);
                $q = isset($u['query']) && str_contains($u['query'], 'page=') ? '?'.$u['query'] : '';
                $np = ($u['path'] ?? '/').$q;
                if (preg_match('#logout|/hapus|download|/pdf|\.svg|/qr/|/berkas/|/notifikasi/\d+$|/build/|/css/|/js/|/images/|/storage/#', $np)) { continue; }
                $shape = preg_replace('/\d+/', 'N', $np);
                if (isset($seen[$np]) || ($shapes[$shape] ?? 0) >= 3) { continue; }
                $shapes[$shape] = ($shapes[$shape] ?? 0) + 1;
                $queue[] = $np;
            }
        }

        return [count($seen), $bad];
    }
}

echo "NILAIQ — uji fungsional staging: {$BASE}".PHP_EOL.'Waktu: '.date('Y-m-d H:i:s').PHP_EOL;

// ------------------------------------------------------------------ 1. Login & jelajah semua halaman per role
echo PHP_EOL.'== 1. Login & semua halaman per role'.PHP_EOL;
$accounts = [
    ['renggita_admin', $ADMIN['renggita_admin'] ?? '', '/admin'],
    ['zahra_admin', $ADMIN['zahra_admin'] ?? '', '/admin'],
    ['guru.rina', $DEMO, '/guru'],
    ['wali.budi', $DEMO, '/guru'],
    ['wali.tono', $DEMO, '/guru'],
    ['aulia', $DEMO, '/siswa'],
    ['dimas', $DEMO, '/siswa'],
    ['26102', $DEMO, '/siswa'],
];
foreach ($accounts as [$user, $pw, $home]) {
    $w = new Web($BASE);
    $w->login($user, $pw);
    check("login {$user}", $w->path === $home, 'halaman '.$w->path);
    if ($w->path !== $home) { continue; }
    [$n, $bad] = $w->crawl();
    check("semua halaman {$user} terbuka tanpa error", ! $bad, "{$n} halaman".($bad ? '; bermasalah: '.implode(', ', array_slice($bad, 0, 5)) : ''));
    $w->logout();
}

// ------------------------------------------------------------------ 2. Pembatasan akses
echo PHP_EOL.'== 2. Pembatasan akses'.PHP_EOL;
$s = new Web($BASE); $s->login('aulia', $DEMO);
$s->get('/admin'); check('siswa tidak bisa membuka /admin', in_array($s->code, [403, 404], true) || $s->path !== '/admin', 'status '.$s->code);
$s->get('/guru'); check('siswa tidak bisa membuka /guru', in_array($s->code, [403, 404], true) || $s->path !== '/guru', 'status '.$s->code);
$other = AssignmentSubmission::whereHas('student', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('username', '!=', 'aulia')))->whereNotNull('file_path')->first();
if ($other) { $s->get('/berkas/pengumpulan/'.$other->id); check('siswa tidak bisa membuka berkas siswa lain', $s->code === 403, 'status '.$s->code); }
$s->logout();
$g = new Web($BASE); $g->login('guru.rina', $DEMO);
$g->get('/wali'); check('guru (bukan wali) tidak bisa membuka /wali', in_array($g->code, [403, 404], true) || ! str_starts_with($g->path, '/wali'), 'status '.$g->code);
$g->get('/admin'); check('guru tidak bisa membuka /admin', in_array($g->code, [403, 404], true) || $g->path !== '/admin', 'status '.$g->code);
$g->logout();
$anon = new Web($BASE); $anon->get('/siswa'); check('tamu diarahkan ke /login', $anon->path === '/login');

// ------------------------------------------------------------------ 3. Pendaftaran, persetujuan, penolakan
echo PHP_EOL.'== 3. Pendaftaran & persetujuan'.PHP_EOL;
$classForStudent = Classroom::where('name', 'XI TJKT 1')->first() ?? Classroom::first();
$r = new Web($BASE);
$r->submit('/daftar/siswa', '/daftar/siswa', ['name' => 'Uji Otomatis Siswa', 'username' => "uji_oto_s{$SUFFIX}", 'password' => $TESTPW, 'password_confirmation' => $TESTPW, 'classroom_id' => $classForStudent->id]);
check('siswa mendaftar & langsung aktif', $r->path === '/siswa', 'halaman '.$r->path);
$r->logout();

$freeClass = Classroom::whereNull('homeroom_teacher_id')->where('name', 'XII TJKT 2')->first() ?? Classroom::whereNull('homeroom_teacher_id')->orderByDesc('id')->first();
$usedSubjects = TeachingAssignment::where('classroom_id', $freeClass?->id)->pluck('subject_id');
$subject = Subject::where('group', 'umum')->whereNotIn('id', $usedSubjects)->orderBy('id')->first();
$subject2 = Subject::where('group', 'umum')->whereNotIn('id', $usedSubjects)->where('id', '!=', $subject?->id)->orderBy('id')->first();

$t1 = new Web($BASE);
$t1->submit('/daftar/guru', '/daftar/guru', ['name' => 'Uji Otomatis Wali', 'username' => "uji_oto_w{$SUFFIX}", 'password' => $TESTPW, 'password_confirmation' => $TESTPW,
    'role_choice' => 'guru_wali', 'homeroom_classroom_id' => $freeClass->id, 'subjects[]' => $subject->id, 'classrooms[]' => $freeClass->id]);
$waliUser = User::where('username', "uji_oto_w{$SUFFIX}")->first();
check('guru mendaftar sebagai "Guru sekaligus Wali Kelas" → menunggu', $waliUser && $waliUser->approval_status === 'pending', 'kelas '.$freeClass->name);
$t1->logout();

$t2 = new Web($BASE);
$t2->submit('/daftar/guru', '/daftar/guru', ['name' => 'Uji Otomatis Guru', 'username' => "uji_oto_g{$SUFFIX}", 'password' => $TESTPW, 'password_confirmation' => $TESTPW,
    'role_choice' => 'guru', 'subjects[]' => $subject2->id, 'classrooms[]' => $freeClass->id]);
$guruUser = User::where('username', "uji_oto_g{$SUFFIX}")->first();
check('guru mendaftar sebagai "Guru" → menunggu', $guruUser && $guruUser->approval_status === 'pending');
$t2->logout();

$p = new Web($BASE); $p->login("uji_oto_w{$SUFFIX}", $TESTPW);
check('akun menunggu hanya melihat halaman status', $p->path === '/status-akun', 'halaman '.$p->path);
$p->logout();

$a = new Web($BASE); $a->login('zahra_admin', $ADMIN['zahra_admin'] ?? '');
$a->get('/admin'); check('dashboard admin menampilkan pendaftar baru', str_contains($a->last, 'Uji Otomatis Wali'));
$a->get('/admin/persetujuan?q=Uji+Otomatis'); check('menu Persetujuan: pencarian pendaftar', str_contains($a->last, 'Uji Otomatis Wali') && str_contains($a->last, 'Uji Otomatis Guru'));
$tw = Teacher::where('user_id', $waliUser->id)->first();
$tg = Teacher::where('user_id', $guruUser->id)->first();
$a->submit('/admin/persetujuan/'.$tg->id, '/admin/persetujuan/'.$tg->id, ['action' => 'reject', 'reason' => '']);
check('penolakan tanpa alasan ditolak validasi', User::find($guruUser->id)->approval_status === 'pending');
$a->submit('/admin/persetujuan/'.$tg->id, '/admin/persetujuan/'.$tg->id, ['action' => 'reject', 'reason' => 'Uji otomatis: data mapel tidak sesuai jadwal.']);
$gu = User::find($guruUser->id);
check('admin menolak dengan alasan → status ditolak + tercatat admin', $gu->approval_status === 'rejected' && $gu->approved_by === User::where('username', 'zahra_admin')->value('id'));
$a->submit('/admin/persetujuan/'.$tw->id, '/admin/persetujuan/'.$tw->id, ['action' => 'approve']);
$wu = User::find($waliUser->id);
check('admin menyetujui → akun aktif, peran wali_kelas sesuai pilihan pendaftar', $wu->approval_status === 'approved' && $wu->role === 'wali_kelas', 'role '.$wu->role);
check('kelas mendapat wali dari pendaftaran', Classroom::find($freeClass->id)->homeroom_teacher_id === $tw->id);
check('notifikasi keputusan terkirim ke pendaftar', App\Models\AppNotification::where('user_id', $waliUser->id)->exists() && App\Models\AppNotification::where('user_id', $guruUser->id)->exists());
$a->get('/admin/persetujuan?status=ditolak'); check('filter riwayat "ditolak" menampilkan alasan/admin', str_contains($a->last, 'Uji Otomatis Guru'));
$a->logout();

$ok = new Web($BASE); $ok->login("uji_oto_w{$SUFFIX}", $TESTPW);
check('guru+wali yang disetujui dapat login', $ok->path === '/guru', 'halaman '.$ok->path);
$ok->get('/wali'); check('guru+wali dapat membuka menu wali kelas', $ok->code === 200 && str_starts_with($ok->path, '/wali'), 'status '.$ok->code);
$ok->get('/profil'); check('pengguna tidak dapat mengubah perannya sendiri (tidak ada isian peran di profil)', ! preg_match('/name="role"|name="role_choice"/', $ok->last));
$ok->logout();
$rj = new Web($BASE); $rj->login("uji_oto_g{$SUFFIX}", $TESTPW);
check('akun ditolak melihat status + alasan', $rj->path === '/status-akun' && str_contains($rj->last, 'data mapel tidak sesuai'), 'halaman '.$rj->path);
$rj->logout();

// ------------------------------------------------------------------ 4. Nilai, komponen, rekap
echo PHP_EOL.'== 4. Komponen & nilai'.PHP_EOL;
$rina = Teacher::whereHas('user', fn ($q) => $q->where('username', 'guru.rina'))->first();
$ta = TeachingAssignment::where('teacher_id', $rina->id)->whereHas('classroom', fn ($q) => $q->where('name', 'XI PPLG 1'))->first();
$g = new Web($BASE); $g->login('guru.rina', $DEMO);
$g->get('/guru/komponen/'.$ta->id);
$comps = formFields($g->last, 'components[');
$before = $ta->components()->orderBy('id')->get(['id', 'weight'])->toArray();
if ($comps) {
    $bad = $comps;
    $wkey = array_key_first(array_filter($bad, fn ($k) => str_ends_with($k, '[weight]'), ARRAY_FILTER_USE_KEY));
    $bad[$wkey] = (string) ((float) $bad[$wkey] + 7);
    $g->submit('/guru/komponen/'.$ta->id, '/guru/komponen/'.$ta->id, $bad, 'PUT');
    $after = $ta->components()->orderBy('id')->get(['id', 'weight'])->toArray();
    check('total bobot ≠ 100% ditolak dengan pesan', $after == $before && str_contains($g->last, '100'), count($comps).' isian komponen');
    $g->submit('/guru/komponen/'.$ta->id, '/guru/komponen/'.$ta->id, $comps, 'PUT');
    $after = $ta->components()->orderBy('id')->get(['id', 'weight'])->toArray();
    check('bobot = 100% diterima (data tetap sama)', $after == $before && ! str_contains($g->flash(), 'harus'), mb_substr($g->flash(), 0, 80));
} else {
    check('form komponen terbaca', false);
}
$g->get('/guru/nilai/'.$ta->id);
$fields = formFields($g->last, 'scores[');
$sm = $fields;
$gradeCount = App\Models\Grade::count();
$histCount = App\Models\GradeHistory::count();
$g->submit('/guru/nilai/'.$ta->id, '/guru/nilai/'.$ta->id, $fields, 'PUT');
check('simpan nilai (nilai sama) berhasil tanpa mengubah data', $g->code === 200 && App\Models\Grade::count() === $gradeCount, count($sm).' isian');
$g->get('/guru/nilai/'.$ta->id);
check('halaman nilai menampilkan nilai akhir, predikat & status KKM', (bool) preg_match('/Tuntas|Remedial|Belum tuntas/i', $g->last));
$g->get('/guru/rekap/'.$ta->id.'/pdf');
check('rekap nilai PDF dapat diunduh', str_contains($g->type, 'pdf') && str_starts_with($g->last, '%PDF'), $g->type);
$g->get('/guru/rekap/'.$ta->id.'/pdf?preview=1');
check('pratinjau PDF tampil inline', str_contains($g->type, 'pdf'));
$g->get('/guru/dokumen'); preg_match('/\/berkas\/dokumen\/(\d+)/', $g->last, $dm);
if ($dm) {
    $g->get('/berkas/dokumen/'.$dm[1].'?preview=1'); check('pratinjau dokumen guru', $g->code === 200, $g->type);
    $g->get('/berkas/dokumen/'.$dm[1].'?download=1'); check('unduh dokumen guru', $g->code === 200);
}
$g->get('/admin/siswa'); check('guru tetap tidak bisa membuka data admin', $g->code === 403 || $g->path !== '/admin/siswa');
$g->logout();

// ------------------------------------------------------------------ 5. Siswa: tugas, unggah, notifikasi, rapor, QR
echo PHP_EOL.'== 5. Siswa: tugas, unggahan, notifikasi, rapor & QR'.PHP_EOL;
$aulia = Student::whereHas('user', fn ($q) => $q->where('username', 'aulia'))->first();
$target = Assignment::whereHas('teachingAssignment', fn ($q) => $q->where('classroom_id', $aulia->classroom_id))
    ->where('due_at', '>', now())->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $aulia->id))->orderBy('due_at')->first();
$s = new Web($BASE); $s->login('aulia', $DEMO);
$s->get('/notifikasi'); check('notifikasi siswa tampil', $s->code === 200 && str_contains($s->last, 'notif'));
if ($target) {
    $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'uji-nilaiq.pdf';
    file_put_contents($tmp, "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");
    $s->get('/siswa/tugas/'.$target->id);
    $s->req('POST', '/siswa/tugas/'.$target->id.'/kumpul', ['_token' => $s->token(), 'note' => 'Uji otomatis', 'file' => new CURLFile($tmp, 'application/pdf', 'uji-otomatis.pdf')], true, '/siswa/tugas/'.$target->id);
    $sub = AssignmentSubmission::where('assignment_id', $target->id)->where('student_id', $aulia->id)->first();
    check('siswa mengunggah pengumpulan tugas', $sub && $sub->file_path, $target->title);
    $bad = sys_get_temp_dir().DIRECTORY_SEPARATOR.'uji-nilaiq.exe';
    file_put_contents($bad, 'MZ');
    $s->get('/siswa/tugas/'.$target->id);
    $s->req('POST', '/siswa/tugas/'.$target->id.'/kumpul', ['_token' => $s->token(), 'file' => new CURLFile($bad, 'application/octet-stream', 'virus.exe')], true, '/siswa/tugas/'.$target->id);
    check('unggahan berekstensi .exe ditolak', AssignmentSubmission::where('assignment_id', $target->id)->where('student_id', $aulia->id)->value('file_name') !== 'virus.exe');
    if ($sub) {
        $s->get('/berkas/pengumpulan/'.$sub->id.'?preview=1'); check('pratinjau berkas pengumpulan sendiri', $s->code === 200);
        // kembalikan keadaan: batalkan pengumpulan uji
        $s->get('/siswa/tugas/'.$target->id);
        $s->req('POST', '/siswa/tugas/'.$target->id.'/kumpul', ['_token' => $s->token(), '_method' => 'DELETE'], false, '/siswa/tugas/'.$target->id);
        check('pembatalan pengumpulan uji (kembali seperti semula)', ! AssignmentSubmission::whereKey($sub->id)->exists());
    }
    @unlink($tmp); @unlink($bad);
}
$s->get('/siswa/nilai?q=Matematika'); check('pencarian/filter nilai siswa', $s->code === 200);
$s->logout();

$d = new Web($BASE); $d->login('dimas', $DEMO);
$d->get('/siswa/rapor'); check('rapor tervalidasi tampil untuk siswa', str_contains($d->last, 'verifikasi-rapor'));
$d->get('/siswa/rapor/pdf'); check('rapor PDF dapat diunduh', str_starts_with($d->last, '%PDF'), $d->type);
$card = ReportCard::whereHas('student', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('username', 'dimas')))->where('status', 'divalidasi')->first();
$d->logout();
$v = new Web($BASE);
if ($card?->verification_code) {
    $v->get('/verifikasi-rapor/'.$card->verification_code); check('QR verifikasi rapor membuka halaman "Rapor Asli"', $v->code === 200 && str_contains($v->last, 'Rapor Asli'));
}
$v->get('/verifikasi-rapor/'.str_repeat('a', 32)); check('kode verifikasi palsu → tidak ditemukan', $v->code === 404);
$v->get('/qr/masuk.svg'); check('QR menuju halaman masuk dapat diunduh (SVG)', str_contains($v->last, '<svg') && str_contains($v->type, 'svg'));

$s2 = new Web($BASE); $s2->login('26101', $DEMO);
$s2->get('/siswa');
$student = Student::whereHas('user', fn ($q) => $q->where('username', '26101'))->first();
check('pengingat batas pengumpulan dibuat otomatis', App\Models\AppNotification::where('user_id', $student->user_id)->where('title', 'like', 'Batas pengumpulan%')->exists());
$s2->get('/siswa/nilai'); check('siswa hanya melihat nilainya sendiri', ! str_contains($s2->last, 'Dinda Maharani'));
$s2->logout();

// ------------------------------------------------------------------ 6. Admin: CRUD/search/pagination, laporan, tema
echo PHP_EOL.'== 6. Admin: pencarian, paginasi, laporan, tema'.PHP_EOL;
$a = new Web($BASE); $a->login('renggita_admin', $ADMIN['renggita_admin'] ?? '');
$a->get('/admin/siswa?q=Aulia'); check('pencarian siswa', str_contains($a->last, 'Aulia Putri'));
$a->get('/admin/siswa?page=2'); check('paginasi siswa', $a->code === 200);
$a->get('/admin/kelas?q=TJKT'); check('filter/pencarian kelas', str_contains($a->last, 'XI TJKT 1'));
$a->get('/admin/laporan/daftar-siswa?preview=1'); check('laporan daftar siswa (PDF)', str_contains($a->type, 'pdf'), $a->type);
$a->get('/admin'); $isDark = str_contains($a->last, 'data-theme="dark"');
$a->req('POST', '/tema', ['_token' => $a->token(), 'theme' => $isDark ? 'light' : 'dark']);
$a->get('/admin'); check('ganti tema terang/gelap tersimpan', str_contains($a->last, 'data-theme="'.($isDark ? 'light' : 'dark').'"'));
$a->req('POST', '/tema', ['_token' => $a->token(), 'theme' => $isDark ? 'dark' : 'light']);

// Rapikan: lepaskan wali kelas uji & nonaktifkan akun uji (tidak dihapus)
$a->get('/admin/kelas/'.$freeClass->id.'/edit');
$fields = formFields($a->last);
unset($fields['_token'], $fields['_method'], $fields['release_homeroom']);
$fields['release_homeroom'] = 1;
$a->submit('/admin/kelas/'.$freeClass->id.'/edit', '/admin/kelas/'.$freeClass->id, $fields, 'PUT');
check('admin melepas wali kelas uji (kelas kembali kosong)', Classroom::find($freeClass->id)->homeroom_teacher_id === null);
foreach ([$waliUser->id, $guruUser->id, User::where('username', "uji_oto_s{$SUFFIX}")->value('id')] as $uid) {
    if (! $uid) { continue; }
    $a->get('/admin/pengguna?q=uji_oto');
    $a->req('POST', '/admin/pengguna/'.$uid.'/status', ['_token' => $a->token()], false, '/admin/pengguna');
}
check('akun uji dinonaktifkan (tidak dihapus)', User::where('username', 'like', "uji_oto_%{$SUFFIX}")->where('is_active', true)->doesntExist());
$a->logout();

echo PHP_EOL."HASIL: {$pass} lulus, {$fail} gagal".PHP_EOL;
if ($failures) { echo 'Gagal: '.implode('; ', $failures).PHP_EOL; }
