<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AppNotification;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\LearningDocument;
use App\Models\Remedial;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentNote;
use App\Models\StudyProgram;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherApplication;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;

/**
 * Data demo TAMBAHAN yang aman dijalankan berulang (idempoten):
 * - Program & kelas MPLB/AKL (kode awal), lalu
 * - Kelas kejuruan XI TJKT 1, XII AKL 1, X MPLB 1 lengkap: mapel kejuruan, tiga
 *   "guru sekaligus wali kelas" yang mendaftar lalu disetujui Admin Renggita,
 *   siswa, penugasan dengan 6 komponen (Tugas, Kuis, UTS, UAS, Praktik, Proyek),
 *   nilai, tugas + pengumpulan, dokumen, remedial, catatan, rapor (dengan kode QR
 *   verifikasi), riwayat nilai, notifikasi, serta satu pendaftaran guru yang
 *   menunggu dan satu yang ditolak.
 * Baris yang sudah ada TIDAK diubah atau dihapus; data milik pengguna tidak disentuh.
 */
class DemoSupplementSeeder extends DemoSeeder
{
    /** 6 komponen lengkap: [nama, aspek, bobot, offset nilai, posisi tanggal 0–1] — total 100%. */
    protected const LENGKAP = [
        ['Tugas', 'teori', 15, -6, 0.10],
        ['Kuis', 'teori', 10, -3, 0.28],
        ['Praktik', 'praktik', 20, -2, 0.42],
        ['UTS', 'teori', 20, 1, 0.55],
        ['Proyek', 'proyek', 10, 3, 0.80],
        ['UAS', 'teori', 25, 4, 0.97],
    ];

    /** Kelas → [kode program, mapel kejuruan, wali (guru sekaligus wali), siswa]. */
    protected const KELAS = [
        'XI TJKT 1' => [
            'program' => 'TJKT', 'grade' => 11,
            'subject' => ['ASJ', 'Administrasi Sistem Jaringan', 'network'],
            'wali' => ['wali.tono', 'Tono Hartono, S.Kom.', 'L', 'Teknik Jaringan Komputer'],
            'students' => [['Rafi Ardiansyah', 'L', 83], ['Dinda Maharani', 'P', 88], ['Yusuf Hidayat', 'L', 69], ['Tiara Anjani', 'P', 79]],
        ],
        'XII AKL 1' => [
            'program' => 'AKL', 'grade' => 12,
            'subject' => ['KAK', 'Komputer Akuntansi', 'calculator'],
            'wali' => ['wali.lina', 'Lina Kartika, S.E.', 'P', 'Akuntansi'],
            'students' => [['Annisa Rahma', 'P', 90], ['Bima Saputra', 'L', 74], ['Cahya Lestari', 'P', 82], ['Doni Kurniawan', 'L', 68]],
        ],
        'X MPLB 1' => [
            'program' => 'MPLB', 'grade' => 10,
            'subject' => ['OTK', 'Otomatisasi Tata Kelola Perkantoran', 'briefcase'],
            'wali' => ['wali.ratna', 'Ratna Purnamasari, S.Pd.', 'P', 'Manajemen Perkantoran'],
            'students' => [['Eka Putri Wulan', 'P', 85], ['Fikri Haikal', 'L', 77], ['Gina Amelia', 'P', 81], ['Hanif Prakoso', 'L', 72]],
        ],
    ];

    protected ?User $approver = null;

    protected ?User $rejecter = null;

    public function run(): void
    {
        $this->now = now();
        $this->baseFixtures();

        $password = (string) config('nilaiq.demo_password');
        if (strlen($password) < 8) {
            $this->command?->warn('DEMO_PASSWORD belum diisi (min. 8 karakter): data kelas kejuruan tambahan dilewati.');

            return;
        }
        $semester = Semester::where('is_active', true)->orderByDesc('id')->first();
        if (! $semester) {
            $this->command?->warn('Belum ada semester aktif: data kelas kejuruan tambahan dilewati.');

            return;
        }

        $this->password = Hash::make($password);
        $this->approver = User::where('username', 'renggita_admin')->first();
        $this->rejecter = User::where('username', 'zahra_admin')->first() ?? $this->approver;

        mt_srand(20261208); // data acak yang sama setiap kali dijalankan
        DB::transaction(fn () => $this->seedVocational($semester));
        DB::transaction(fn () => $this->seedRegistrations());
        $this->backfillVerificationCodes();

        $this->command?->info('Data demo kelas TJKT/AKL/MPLB, pendaftaran guru, dan kode verifikasi rapor sudah lengkap.');
    }

    /** Program MPLB/AKL serta kelas X MPLB 1 & XII AKL 1 (perilaku awal seeder ini). */
    protected function baseFixtures(): void
    {
        DB::transaction(function () {
            $year = AcademicYear::where('is_active', true)->orderByDesc('id')->first();
            if (! $year) {
                throw new LogicException('Demo fixtures require an active academic year.');
            }

            $mplb = $this->ensureProgram(
                'MPLB',
                'Manajemen Perkantoran dan Layanan Bisnis',
                'Mengelola layanan administrasi, komunikasi, dan bisnis perkantoran.'
            );
            $akl = $this->ensureProgram(
                'AKL',
                'Akuntansi dan Keuangan Lembaga',
                'Pengelolaan keuangan dan akuntansi lembaga.'
            );

            $this->ensureClassroom('X MPLB 1', 10, $mplb, $year);
            $this->ensureClassroom('XII AKL 1', 12, $akl, $year);
        });
    }

    // ================================================================== Kelas kejuruan

    protected function seedVocational(Semester $semester): void
    {
        $year = AcademicYear::find($semester->academic_year_id);
        $tjkt = StudyProgram::firstOrCreate(['code' => 'TJKT'], ['name' => 'Teknik Jaringan Komputer dan Telekomunikasi', 'description' => 'Instalasi, konfigurasi, dan keamanan jaringan.']);
        $this->ensureClassroom('XI TJKT 1', 11, $tjkt, $year);

        $general = $this->generalTeachers();
        $semStart = Carbon::parse($semester->start_date);
        $span = max(30, $semStart->diffInDays($this->now) - 3);
        $nis = 26101;

        foreach (self::KELAS as $className => $def) {
            $classroom = Classroom::where('name', $className)->where('academic_year_id', $year->id)->first();
            $program = StudyProgram::where('code', $def['program'])->first();
            if (! $classroom || ! $program) {
                $this->command?->warn("Kelas {$className} tidak ditemukan: dilewati.");
                $nis += count($def['students']);

                continue;
            }

            [$code, $subjectName, $icon] = $def['subject'];
            $subject = Subject::firstOrCreate(['code' => $code], [
                'name' => $subjectName, 'group' => 'kejuruan', 'icon' => $icon, 'kkm' => 75, 'study_program_id' => $program->id,
            ]);

            $wali = $this->ensureHomeroomTeacher($def['wali'], $classroom, $subject);

            // Siswa
            $students = [];
            foreach ($def['students'] as [$name, $gender, $ability]) {
                $students[] = ['model' => $this->ensureStudent($name, $gender, (string) $nis, $classroom), 'ability' => $ability];
                $nis++;
            }

            // Penugasan: mapel kejuruan (6 komponen, wali kelas) + 3 mapel umum.
            $plan = [[$subject, $wali, self::LENGKAP]];
            foreach (['BIND' => 'sari', 'BING' => 'maya', 'MTK' => 'budi'] as $c => $who) {
                $s = Subject::where('code', $c)->first();
                if ($s && isset($general[$who])) {
                    $plan[] = [$s, $general[$who], self::UMUM];
                }
            }

            $finals = [];
            $tas = [];
            foreach ($plan as [$s, $teacher, $template]) {
                $ta = TeachingAssignment::firstOrCreate(
                    ['subject_id' => $s->id, 'classroom_id' => $classroom->id, 'semester_id' => $semester->id],
                    ['teacher_id' => $teacher->id]
                );
                $tas[$s->code] = $ta;
                if ($ta->components()->doesntExist()) {
                    foreach ($template as $order => [$cname, $aspect, $weight, , $pos]) {
                        $ta->components()->create([
                            'name' => $cname, 'aspect' => $aspect, 'weight' => $weight, 'sort_order' => $order + 1,
                            'assessed_on' => $semStart->copy()->addDays((int) round($span * $pos)),
                        ]);
                    }
                }
                $offsets = collect($template)->mapWithKeys(fn ($t) => [$t[0] => $t[3]]);
                $subjectOffset = mt_rand(-6, 5);
                foreach ($ta->components()->get() as $component) {
                    foreach ($students as $entry) {
                        $student = $entry['model'];
                        $finals[$student->id][$s->code] ??= max(55, min(97, $entry['ability'] + $subjectOffset + mt_rand(-4, 4)));
                        $score = round(max(0, min(100, $finals[$student->id][$s->code] + ($offsets[$component->name] ?? 0) + mt_rand(-12, 12) / 10)), 2);
                        Grade::firstOrCreate(
                            ['student_id' => $student->id, 'assessment_component_id' => $component->id],
                            ['score' => $score, 'graded_by' => $ta->teacher->user_id]
                        );
                    }
                }
            }

            $kejuruan = $tas[$code];
            $this->seedClassActivities($classroom, $kejuruan, $tas, $students, $wali, $semester);
        }
    }

    /** Guru umum dari data demo utama (dipakai untuk mapel BIND/BING/MTK). */
    protected function generalTeachers(): array
    {
        $map = [];
        foreach (['sari' => 'wali.sari', 'maya' => 'guru.maya', 'budi' => 'wali.budi'] as $key => $username) {
            $teacher = Teacher::whereHas('user', fn ($q) => $q->where('username', $username))->first();
            if ($teacher) {
                $map[$key] = $teacher;
            }
        }

        return $map;
    }

    /**
     * Guru sekaligus wali kelas: dibuat seperti alur pendaftaran (pengajuan mengajar +
     * wali kelas) lalu disetujui Admin Renggita. Wali kelas hanya dipasang bila kelas
     * belum memiliki wali (tidak menggeser wali yang sudah ada).
     */
    protected function ensureHomeroomTeacher(array $def, Classroom $classroom, Subject $subject): Teacher
    {
        [$username, $name, $gender, $expertise] = $def;
        $decidedAt = $this->now->copy()->subDays(20)->setTime(9, 15);

        $user = User::firstOrCreate(['username' => $username], [
            'name' => $name, 'email' => str_replace('wali.', '', $username).self::DOMAIN,
            'password' => $this->password, 'role' => 'guru', 'is_active' => true, 'theme' => 'light',
            'approval_status' => 'approved', 'approved_by' => $this->approver?->id, 'approved_at' => $decidedAt,
        ]);
        $teacher = Teacher::firstOrCreate(['user_id' => $user->id], [
            'nip' => 'DEMO-'.strtoupper(substr(Str::slug(str_replace('wali.', '', $username)), 0, 6)),
            'name' => $name, 'gender' => $gender, 'expertise' => $expertise,
        ]);

        $applications = [['mengajar', $subject->id, 'Saya mengampu '.$subject->name.' sesuai keahlian.']];
        if (! $classroom->homeroom_teacher_id || $classroom->homeroom_teacher_id === $teacher->id) {
            $applications[] = ['wali_kelas', null, 'Mendaftar sebagai guru sekaligus wali kelas '.$classroom->name.'.'];
            if (! $classroom->homeroom_teacher_id) {
                $classroom->forceFill(['homeroom_teacher_id' => $teacher->id])->save();
            }
        }
        foreach ($applications as [$type, $subjectId, $note]) {
            $application = TeacherApplication::firstOrCreate(
                ['teacher_id' => $teacher->id, 'type' => $type, 'subject_id' => $subjectId, 'classroom_id' => $classroom->id],
                ['status' => 'approved', 'note' => $note, 'reviewed_by' => $this->approver?->id, 'reviewed_at' => $decidedAt]
            );
            if ($application->wasRecentlyCreated) {
                $application->forceFill(['created_at' => $decidedAt->copy()->subDay(), 'updated_at' => $decidedAt])->save();
            }
        }
        $teacher->syncRole();

        return $teacher;
    }

    protected function ensureStudent(string $name, string $gender, string $nis, Classroom $classroom): Student
    {
        $user = User::firstOrCreate(['username' => $nis], [
            'name' => $name, 'email' => $nis.self::DOMAIN, 'password' => $this->password,
            'role' => 'siswa', 'is_active' => true, 'theme' => 'light', 'approval_status' => 'approved',
        ]);

        return Student::firstOrCreate(['user_id' => $user->id], [
            'classroom_id' => $classroom->id, 'nis' => $nis, 'nisn' => '00'.(80000000 + (int) $nis),
            'name' => $name, 'gender' => $gender, 'birth_place' => 'Kota Demo',
            'birth_date' => Carbon::create(2008 + (12 - $classroom->grade_level), mt_rand(1, 12), mt_rand(1, 28)),
            'address' => 'Alamat demo No. '.mt_rand(1, 99), 'parent_name' => 'Orang Tua '.explode(' ', $name)[0],
            'parent_phone' => '0813'.mt_rand(10000000, 99999999), 'status' => 'aktif',
        ]);
    }

    /** Tugas, pengumpulan, dokumen, remedial, catatan, rapor, riwayat nilai, notifikasi. */
    protected function seedClassActivities(Classroom $classroom, TeachingAssignment $ta, array $tas, array $students, Teacher $wali, Semester $semester): void
    {
        $subjectName = $ta->subject->name;
        $tag = Str::slug($classroom->name);

        // Tugas: satu sudah lewat (dinilai), satu tenggat ±30 jam lagi, satu minggu depan.
        $defs = [
            ['Laporan Praktikum '.$subjectName, 'praktik', $this->now->copy()->subDays(12)->setTime(23, 59), 'past'],
            ['Studi Kasus '.$subjectName, 'teori', $this->now->copy()->addHours(30)->setMinute(0), 'soon'],
            ['Proyek Akhir '.$subjectName, 'proyek', $this->now->copy()->addDays(7)->setTime(23, 59), 'future'],
        ];
        foreach ($defs as [$title, $aspect, $due, $phase]) {
            $assignment = Assignment::where('teaching_assignment_id', $ta->id)->where('title', $title)->first();
            if (! $assignment) {
                $assignment = new Assignment([
                    'teaching_assignment_id' => $ta->id, 'title' => $title, 'aspect' => $aspect, 'due_at' => $due,
                    'description' => 'Kerjakan sesuai instruksi pada lampiran dan kumpulkan sebelum tenggat.',
                    'created_by' => $wali->user_id,
                ]);
                if ($phase === 'soon') {
                    $path = "private/assignments/demo-{$tag}-studi-kasus.pdf";
                    Storage::disk('local')->put($path, $this->miniPdf(['Instruksi: Studi Kasus '.$subjectName, $classroom->name.' - Lampiran DEMO NILAIQ', 'Analisis kasus dan tuliskan solusi Anda.']));
                    $assignment->attachment_path = $path;
                    $assignment->attachment_name = 'instruksi-studi-kasus.pdf';
                }
                $created = $due->copy()->subDays(9)->min($this->now->copy()->subHours(5));
                $assignment->created_at = $created;
                $assignment->updated_at = $created;
                $assignment->save();

                foreach ($students as $entry) {
                    $this->notifyOnce($entry['model']->user_id, 'Tugas baru: '.$title, $subjectName.' · kumpulkan sebelum '.nq_date($due, 'd M Y H:i'), 'tugas', '/siswa/tugas/'.$assignment->id, $phase === 'past', $created);
                }
            }

            foreach ($students as $i => $entry) {
                $submit = $phase === 'past' ? $i !== 3 : ($phase === 'soon' ? $i === 1 : false);
                if (! $submit || AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $entry['model']->id)->exists()) {
                    continue;
                }
                $at = $phase === 'past' ? $due->copy()->subHours(6 + 10 * $i) : $this->now->copy()->subHours(3);
                $graded = $phase === 'past';
                $path = "private/submissions/demo-{$tag}-{$assignment->id}-{$entry['model']->nis}.pdf";
                Storage::disk('local')->put($path, $this->miniPdf(['Jawaban: '.$title, $entry['model']->name.' - '.$classroom->name, 'Berkas pengumpulan DEMO NILAIQ']));
                $sub = AssignmentSubmission::create([
                    'assignment_id' => $assignment->id, 'student_id' => $entry['model']->id,
                    'file_path' => $path, 'file_name' => 'jawaban-'.Str::slug($entry['model']->name).'.pdf', 'file_size' => Storage::disk('local')->size($path),
                    'submitted_at' => $at,
                    'score' => $graded ? max(60, min(98, $entry['ability'] + mt_rand(-5, 7))) : null,
                    'feedback' => $graded ? 'Laporan rapi. Tambahkan analisis hasil pada bagian akhir.' : null,
                    'graded_at' => $graded ? $due->copy()->addDays(2) : null,
                ]);
                $sub->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
                if ($graded) {
                    $this->notifyOnce($entry['model']->user_id, 'Nilai tugas: '.$title, 'Tugasmu telah dinilai guru. Nilai: '.(int) round((float) $sub->score).'.', 'nilai', '/siswa/tugas/'.$assignment->id, true, $due->copy()->addDays(2));
                }
            }
        }

        // Dokumen materi (berkas PDF asli)
        $docTitle = 'Modul '.$subjectName;
        if (LearningDocument::where('teaching_assignment_id', $ta->id)->where('title', $docTitle)->doesntExist()) {
            $path = "private/documents/demo-{$tag}-modul.pdf";
            $pdf = $this->miniPdf(['Modul Ajar - '.$subjectName, 'Kelas: '.$classroom->name, 'Dokumen DEMO NILAIQ']);
            Storage::disk('local')->put($path, $pdf);
            LearningDocument::create([
                'teaching_assignment_id' => $ta->id, 'title' => $docTitle, 'category' => 'modul',
                'description' => 'Modul ajar semester ini.', 'file_path' => $path, 'file_name' => Str::slug($docTitle).'.pdf',
                'mime' => 'application/pdf', 'size' => strlen($pdf), 'uploaded_by' => $wali->user_id,
            ]);
        }

        // Remedial untuk siswa dengan nilai akhir di bawah KKM pada mapel kejuruan
        foreach ($students as $entry) {
            $final = $this->weighted($ta, $entry['model']->id);
            if ($final >= (float) $ta->subject->kkm || Remedial::where('student_id', $entry['model']->id)->where('teaching_assignment_id', $ta->id)->exists()) {
                continue;
            }
            Remedial::create([
                'student_id' => $entry['model']->id, 'teaching_assignment_id' => $ta->id,
                'original_score' => $final, 'status' => 'dijadwalkan', 'method' => 'Praktik ulang dan tes tertulis',
                'scheduled_at' => $this->now->copy()->addDays(4)->setTime(9, 0), 'created_by' => $wali->user_id,
                'notes' => 'Pelajari kembali modul bab 2 sebelum remedial.',
            ]);
            $this->notifyOnce($entry['model']->user_id, 'Jadwal remedial '.$subjectName, 'Remedial dijadwalkan '.nq_date($this->now->copy()->addDays(4), 'd M Y').' pukul 09.00.', 'remedial', '/siswa/evaluasi', false, $this->now->copy()->subHours(20));
        }

        // Riwayat perubahan nilai (contoh koreksi nilai Praktik)
        $praktik = $ta->components()->where('name', 'Praktik')->first();
        $first = $students[0]['model'] ?? null;
        if ($praktik && $first && GradeHistory::where('assessment_component_id', $praktik->id)->doesntExist()) {
            $grade = Grade::where('student_id', $first->id)->where('assessment_component_id', $praktik->id)->first();
            if ($grade) {
                GradeHistory::create([
                    'teaching_assignment_id' => $ta->id, 'student_id' => $first->id, 'assessment_component_id' => $praktik->id,
                    'component_name' => 'Praktik', 'old_score' => max(0, (float) $grade->score - 4), 'new_score' => (float) $grade->score,
                    'action' => 'ubah', 'changed_by' => $wali->user_id,
                ]);
            }
        }

        // Catatan wali kelas & rapor: satu divalidasi (punya QR verifikasi), satu sudah diperiksa
        $best = collect($students)->sortByDesc('ability')->values();
        if ($best->isNotEmpty() && StudentNote::where('student_id', $best[0]['model']->id)->doesntExist()) {
            StudentNote::create([
                'student_id' => $best[0]['model']->id, 'semester_id' => $semester->id, 'author_id' => $wali->user_id,
                'category' => 'prestasi', 'note' => 'Konsisten mengumpulkan tugas tepat waktu dan aktif membantu teman.', 'noted_on' => $this->now->copy()->subDays(5),
            ]);
        }
        foreach ($best->take(2) as $rank => $entry) {
            $student = $entry['model'];
            if (ReportCard::where('student_id', $student->id)->where('semester_id', $semester->id)->exists()) {
                continue;
            }
            $validated = $rank === 0;
            $card = ReportCard::create([
                'student_id' => $student->id, 'semester_id' => $semester->id, 'classroom_id' => $classroom->id,
                'sick' => 0, 'permit' => 1, 'absent' => 0,
                'homeroom_note' => 'Pertahankan semangat belajar dan kembangkan keterampilan kejuruanmu.',
                'status' => $validated ? 'divalidasi' : 'diperiksa',
                'checked_at' => $this->now->copy()->subDays(2),
                'validated_at' => $validated ? $this->now->copy()->subDay() : null,
                'validated_by' => $validated ? $wali->user_id : null,
            ]);
            if ($validated) {
                $card->ensureVerificationCode();
                $this->notifyOnce($student->user_id, 'Rapor '.$semester->name.' tersedia', 'Rapor digitalmu sudah divalidasi wali kelas dan dapat diunduh.', 'rapor', '/siswa/rapor', false, $this->now->copy()->subDay());
            }
        }
    }

    // ================================================================== Pendaftaran guru (menunggu & ditolak)

    protected function seedRegistrations(): void
    {
        $year = AcademicYear::where('is_active', true)->orderByDesc('id')->first();
        $class = Classroom::where('name', 'XII TJKT 1')->where('academic_year_id', $year?->id)->first()
            ?? Classroom::whereNull('homeroom_teacher_id')->orderBy('id')->first();
        $mtk = Subject::where('code', 'MTK')->first();
        if (! $class || ! $mtk) {
            return;
        }

        // 1) Menunggu persetujuan: memilih "Guru sekaligus Wali Kelas".
        if (! User::where('username', 'calon.andi')->exists()) {
            $user = User::create([
                'name' => 'Andi Setiawan, S.Pd.', 'username' => 'calon.andi', 'email' => 'andi'.self::DOMAIN,
                'password' => $this->password, 'role' => 'guru', 'is_active' => true, 'approval_status' => 'pending',
            ]);
            $teacher = Teacher::create(['user_id' => $user->id, 'name' => $user->name, 'gender' => 'L', 'expertise' => 'Matematika']);
            TeacherApplication::create(['teacher_id' => $teacher->id, 'type' => 'mengajar', 'subject_id' => $mtk->id, 'classroom_id' => $class->id, 'status' => 'pending', 'note' => 'Siap mengajar Matematika.']);
            if (! $class->homeroom_teacher_id) {
                TeacherApplication::create(['teacher_id' => $teacher->id, 'type' => 'wali_kelas', 'classroom_id' => $class->id, 'status' => 'pending', 'note' => 'Mendaftar sebagai guru sekaligus wali kelas '.$class->name.'.']);
            }
            AppNotification::send(
                User::where('role', 'admin')->where('is_active', true)->pluck('id'),
                'Pendaftaran guru baru: '.$user->name,
                'Mendaftar sebagai guru sekaligus wali kelas. Tinjau di menu Persetujuan.',
                'sistem',
                '/admin/persetujuan'
            );
        }

        // 2) Ditolak oleh Admin Zahra beserta alasannya.
        if (! User::where('username', 'calon.bayu')->exists()) {
            $decided = $this->now->copy()->subDays(3)->setTime(13, 40);
            $reason = 'Mapel yang diajukan sudah memiliki pengajar. Silakan hubungi bagian kurikulum.';
            $user = User::create([
                'name' => 'Bayu Firmansyah', 'username' => 'calon.bayu', 'email' => 'bayu'.self::DOMAIN,
                'password' => $this->password, 'role' => 'guru', 'is_active' => true, 'approval_status' => 'rejected',
                'rejection_note' => $reason, 'approved_by' => $this->rejecter?->id, 'approved_at' => $decided,
            ]);
            $teacher = Teacher::create(['user_id' => $user->id, 'name' => $user->name, 'gender' => 'L', 'expertise' => 'Bahasa Inggris']);
            $bing = Subject::where('code', 'BING')->first();
            TeacherApplication::create([
                'teacher_id' => $teacher->id, 'type' => 'mengajar', 'subject_id' => $bing?->id ?? $mtk->id, 'classroom_id' => $class->id,
                'status' => 'rejected', 'note' => 'Ingin mengajar Bahasa Inggris.', 'admin_note' => $reason,
                'reviewed_by' => $this->rejecter?->id, 'reviewed_at' => $decided,
            ]);
            $this->notifyOnce($user->id, 'Pendaftaran Anda ditolak', 'Alasan: '.$reason, 'sistem', '/status-akun', false, $decided);
        }
    }

    /** Rapor yang sudah divalidasi sebelum fitur QR ada ikut diberi kode verifikasi. */
    protected function backfillVerificationCodes(): void
    {
        ReportCard::where('status', 'divalidasi')->whereNull('verification_code')->get()->each->ensureVerificationCode();
    }

    protected function notifyOnce(?int $userId, string $title, string $message, string $type, string $link, bool $read, Carbon $at): void
    {
        if (! $userId || AppNotification::where('user_id', $userId)->where('title', $title)->where('link', $link)->exists()) {
            return;
        }
        $at = $at->copy()->min($this->now);
        AppNotification::create([
            'user_id' => $userId, 'title' => $title, 'message' => $message, 'type' => $type, 'link' => $link,
            'read_at' => $read ? $at->copy()->addHour()->min($this->now) : null,
        ])->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
    }

    private function ensureProgram(string $code, string $name, string $description): StudyProgram
    {
        $program = StudyProgram::firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'description' => $description]
        );

        if ($program->name !== $name) {
            throw new LogicException("Study program {$code} exists with a different name; it was left unchanged.");
        }

        return $program;
    }

    private function ensureClassroom(string $name, int $gradeLevel, StudyProgram $program, AcademicYear $year): void
    {
        $classroom = Classroom::where('name', $name)->where('academic_year_id', $year->id)->first();

        if ($classroom) {
            if ((int) $classroom->grade_level !== $gradeLevel || (int) $classroom->study_program_id !== (int) $program->id) {
                throw new LogicException("Class {$name} already exists with different program or grade data; it was left unchanged.");
            }

            return;
        }

        Classroom::create([
            'name' => $name,
            'grade_level' => $gradeLevel,
            'study_program_id' => $program->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => null,
            'capacity' => 36,
        ]);
    }
}
