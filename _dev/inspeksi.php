<?php
// Inspeksi data staging (hanya membaca). Tidak menampilkan kata sandi.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

echo "DB: ".DB::connection()->getDatabaseName()."\n";
echo "\n== Program keahlian\n";
foreach (DB::table('study_programs')->get() as $p) echo "  {$p->id} {$p->code} - {$p->name}\n";
echo "\n== Kelas (siswa, wali)\n";
foreach (DB::select("SELECT c.id, c.name, c.grade_level, sp.code, c.homeroom_teacher_id, t.name AS wali, (SELECT COUNT(*) FROM students s WHERE s.classroom_id=c.id) AS jml FROM classrooms c LEFT JOIN study_programs sp ON sp.id=c.study_program_id LEFT JOIN teachers t ON t.id=c.homeroom_teacher_id ORDER BY c.grade_level, c.name") as $c)
    echo "  {$c->id} {$c->name} [{$c->code}] siswa={$c->jml} wali=".($c->wali ?? '-')."\n";
echo "\n== Pengguna per role\n";
foreach (DB::select("SELECT role, approval_status, is_active, COUNT(*) n FROM users GROUP BY role, approval_status, is_active") as $r) echo "  {$r->role} {$r->approval_status} aktif={$r->is_active}: {$r->n}\n";
echo "\n== Guru\n";
foreach (DB::select("SELECT t.id, t.name, u.username, u.role, u.approval_status, u.email, (SELECT COUNT(*) FROM teaching_assignments ta WHERE ta.teacher_id=t.id) AS ta FROM teachers t JOIN users u ON u.id=t.user_id ORDER BY t.id") as $t)
    echo "  {$t->id} {$t->name} | {$t->username} | {$t->role} | {$t->approval_status} | TA={$t->ta}\n";
echo "\n== Admin\n";
foreach (DB::select("SELECT id, name, username, nim, is_active, must_change_password FROM users WHERE role='admin'") as $a) echo "  {$a->id} {$a->name} | {$a->username} | nim={$a->nim} | aktif={$a->is_active} | wajib_ganti={$a->must_change_password}\n";
echo "\n== Mapel\n";
foreach (DB::select("SELECT s.id, s.code, s.name, s.`group`, sp.code AS prog, s.kkm FROM subjects s LEFT JOIN study_programs sp ON sp.id=s.study_program_id ORDER BY s.`group`, s.name") as $s) echo "  {$s->id} {$s->code} {$s->name} [{$s->group}/".($s->prog ?? '-')."] KKM {$s->kkm}\n";
echo "\n== Penugasan (komponen)\n";
foreach (DB::select("SELECT ta.id, t.name AS guru, s.name AS mapel, c.name AS kelas, (SELECT GROUP_CONCAT(CONCAT(ac.name,':',ac.aspect,':',ac.weight) ORDER BY ac.sort_order SEPARATOR ', ') FROM assessment_components ac WHERE ac.teaching_assignment_id=ta.id) AS komp, (SELECT COUNT(*) FROM grades g JOIN assessment_components ac2 ON ac2.id=g.assessment_component_id WHERE ac2.teaching_assignment_id=ta.id) AS nilai FROM teaching_assignments ta JOIN teachers t ON t.id=ta.teacher_id JOIN subjects s ON s.id=ta.subject_id JOIN classrooms c ON c.id=ta.classroom_id ORDER BY c.name, s.name") as $x)
    echo "  {$x->id} {$x->kelas} | {$x->mapel} | {$x->guru} | nilai={$x->nilai} | {$x->komp}\n";
echo "\n== Siswa contoh (username)\n";
foreach (DB::select("SELECT s.name, u.username, c.name AS kelas FROM students s LEFT JOIN users u ON u.id=s.user_id LEFT JOIN classrooms c ON c.id=s.classroom_id ORDER BY c.name, s.name LIMIT 40") as $s) echo "  {$s->kelas} | {$s->name} | ".($s->username ?? '-')."\n";
echo "\n== Lain-lain\n";
foreach (['assignments','assignment_submissions','learning_documents','remedials','report_cards','student_notes','notifications','teacher_applications','grade_histories','team_members'] as $t) echo "  $t: ".DB::table($t)->count()."\n";
foreach (DB::select("SELECT status, COUNT(*) n FROM report_cards GROUP BY status") as $r) echo "  rapor {$r->status}: {$r->n}\n";
foreach (DB::select("SELECT type, status, COUNT(*) n FROM teacher_applications GROUP BY type, status") as $r) echo "  pengajuan {$r->type} {$r->status}: {$r->n}\n";
echo "\n== Semester\n";
foreach (DB::table('semesters')->get() as $s) echo "  ".json_encode($s)."\n";
echo "\n== Pengaturan\n";
foreach (DB::table('settings')->get() as $s) echo "  {$s->key} = {$s->value}\n";
