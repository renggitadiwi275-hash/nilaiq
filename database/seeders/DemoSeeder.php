<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AppNotification;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\LearningDocument;
use App\Models\Remedial;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentNote;
use App\Models\StudyProgram;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * DATA DEMO untuk pengujian & demonstrasi UAS.
 * - Semua akun demo memakai email berakhiran @demo.nilaiq.test (ditandai label DEMO di aplikasi).
 * - Nama guru/siswa adalah tokoh fiktif; tanggal dibuat relatif terhadap hari seeding
 *   agar dashboard (tugas mendatang, target bulanan) selalu relevan.
 * - Tabel team_members TIDAK diisi: identitas tim diisi sendiri melalui menu Admin.
 */
class DemoSeeder extends Seeder
{
    protected const DOMAIN = '@demo.nilaiq.test';

    protected string $password;

    protected Carbon $now;

    /** Komponen bawaan: [nama, aspek, bobot, offset nilai, posisi tanggal (0–1)] */
    protected const UMUM = [
        ['Tugas', 'praktik', 20, -7, 0.12],
        ['Kuis', 'teori', 20, -3, 0.36],
        ['UTS', 'teori', 25, 2, 0.60],
        ['UAS', 'teori', 35, 4.29, 0.97],
    ];

    protected const KEJURUAN = [
        ['Praktik', 'praktik', 25, -6, 0.15],
        ['Kuis', 'teori', 10, -3, 0.35],
        ['UTS', 'teori', 20, 1, 0.52],
        ['Proyek', 'proyek', 20, 3, 0.78],
        ['UAS', 'teori', 25, 4, 0.98],
    ];

    public function run(): void
    {
        if (User::where('email', 'like', '%'.self::DOMAIN)->exists()) {
            $this->command?->warn('Data demo sudah ada — dilewati agar tidak menggandakan atau menimpa data. Jangan gunakan migrate:fresh pada basis data berisi data.');

            return;
        }

        mt_srand(20261207);
        $this->now = now();
        $demoPassword = (string) config('nilaiq.demo_password', '');
        if (strlen($demoPassword) < 8) {
            $this->command?->error('Isi DEMO_PASSWORD di .env (minimal 8 karakter) sebelum membuat data contoh.');

            return;
        }
        $this->password = Hash::make($demoPassword);

        DB::transaction(function () {
            $this->seedAll();
        });

        Semester::forgetCurrent();
        $this->command?->info('Data demo berhasil dibuat. Kata sandi semua akun demo = DEMO_PASSWORD di .env.');
    }

    protected function seedAll(): void
    {
        Setting::put([
            'school_name' => 'SMK Demo NILAIQ',
            'school_address' => 'Alamat sekolah demo — ubah di menu Pengaturan',
            'school_city' => 'Kota Demo',
            'principal_name' => 'Kepala Sekolah (Demo)',
        ]);

        // ---------------------------------------------------------- Tahun ajaran & semester (relatif hari ini)
        [$year, $semester] = $this->seedCalendar();

        // ---------------------------------------------------------- Program keahlian
        $programs = collect([
            ['PPLG', 'Pengembangan Perangkat Lunak dan Gim', 'Membekali siswa membangun aplikasi web, mobile, dan gim.'],
            ['TJKT', 'Teknik Jaringan Komputer dan Telekomunikasi', 'Instalasi, konfigurasi, dan keamanan jaringan.'],
            ['DKV', 'Desain Komunikasi Visual', 'Desain grafis, fotografi, dan media kreatif.'],
            ['AKL', 'Akuntansi dan Keuangan Lembaga', 'Pengelolaan keuangan dan akuntansi lembaga.'],
            ['MPLB', 'Manajemen Perkantoran dan Layanan Bisnis', 'Mengelola layanan administrasi, komunikasi, dan bisnis perkantoran.'],
        ])->mapWithKeys(fn ($p) => [$p[0] => StudyProgram::create(['code' => $p[0], 'name' => $p[1], 'description' => $p[2]])]);

        // ---------------------------------------------------------- Guru (fiktif)
        $teachers = [];
        $defs = [
            'rina' => ['Rina Marlina, S.Kom.', 'P', 'guru', 'guru.rina', 'Rekayasa Perangkat Lunak'],
            'budi' => ['Budi Santoso, S.Pd.', 'L', 'wali_kelas', 'wali.budi', 'Matematika'],
            'sari' => ['Sari Wulandari, S.Pd.', 'P', 'wali_kelas', 'wali.sari', 'Bahasa Indonesia'],
            'dewi' => ['Dewi Lestari, S.Sn.', 'P', 'wali_kelas', 'wali.dewi', 'Desain Komunikasi Visual'],
            'ahmad' => ['Ahmad Fauzi, S.Pd.I.', 'L', 'guru', 'guru.ahmad', 'Pendidikan Agama Islam'],
            'hendra' => ['Hendra Gunawan, S.Pd.', 'L', 'guru', 'guru.hendra', 'PPKn & PJOK'],
            'maya' => ['Maya Anggraini, S.Pd.', 'P', 'guru', 'guru.maya', 'Bahasa Inggris'],
            'yoga' => ['Yoga Pratama, S.Kom.', 'L', 'guru', 'guru.yoga', 'Pemrograman Berorientasi Objek'],
        ];
        $i = 1;
        foreach ($defs as $key => [$name, $gender, $role, $username, $expertise]) {
            $user = $this->user($name, $username, $role);
            $teachers[$key] = Teacher::create([
                'user_id' => $user->id, 'nip' => sprintf('DEMO-%03d', $i++), 'name' => $name, 'gender' => $gender,
                'phone' => '0812000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'expertise' => $expertise,
            ]);
        }

        // ---------------------------------------------------------- Kelas
        $classes = [
            'XI PPLG 1' => Classroom::create(['name' => 'XI PPLG 1', 'grade_level' => 11, 'study_program_id' => $programs['PPLG']->id, 'academic_year_id' => $year->id, 'homeroom_teacher_id' => $teachers['budi']->id, 'capacity' => 36]),
            'X PPLG 1' => Classroom::create(['name' => 'X PPLG 1', 'grade_level' => 10, 'study_program_id' => $programs['PPLG']->id, 'academic_year_id' => $year->id, 'homeroom_teacher_id' => $teachers['sari']->id, 'capacity' => 36]),
            'XI DKV 1' => Classroom::create(['name' => 'XI DKV 1', 'grade_level' => 11, 'study_program_id' => $programs['DKV']->id, 'academic_year_id' => $year->id, 'homeroom_teacher_id' => $teachers['dewi']->id, 'capacity' => 36]),
        ];

        // ---------------------------------------------------------- Mata pelajaran
        $subjectDefs = [
            ['PAI', 'Pendidikan Agama dan Budi Pekerti', 'umum', null, 'book', 'ahmad'],
            ['PPKN', 'Pendidikan Pancasila', 'umum', null, 'shield', 'hendra'],
            ['BIND', 'Bahasa Indonesia', 'umum', null, 'book', 'sari'],
            ['MTK', 'Matematika', 'umum', null, 'calculator', 'budi'],
            ['BING', 'Bahasa Inggris', 'umum', null, 'globe', 'maya'],
            ['PJOK', 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'umum', null, 'activity', 'hendra'],
            ['PWEB', 'Pemrograman Web', 'kejuruan', 'PPLG', 'code', 'rina'],
            ['BD', 'Basis Data', 'kejuruan', 'PPLG', 'database', 'rina'],
            ['UIUX', 'Desain UI/UX', 'kejuruan', 'PPLG', 'image', 'dewi'],
            ['PBO', 'Pemrograman Berorientasi Objek', 'kejuruan', 'PPLG', 'layers', 'yoga'],
            ['PKK', 'Projek Kreatif dan Kewirausahaan', 'kejuruan', 'PPLG', 'rocket', 'yoga'],
            ['DPPLG', 'Dasar-dasar PPLG', 'kejuruan', 'PPLG', 'code', 'rina'],
            ['DGP', 'Desain Grafis Percetakan', 'kejuruan', 'DKV', 'palette', 'dewi'],
            ['FTG', 'Fotografi', 'kejuruan', 'DKV', 'image', 'dewi'],
        ];
        $subjects = [];
        $subjectTeacher = [];
        foreach ($subjectDefs as [$code, $name, $group, $program, $icon, $teacherKey]) {
            $subjects[$code] = Subject::create([
                'code' => $code, 'name' => $name, 'group' => $group, 'icon' => $icon, 'kkm' => 75,
                'study_program_id' => $program ? $programs[$program]->id : null,
            ]);
            $subjectTeacher[$code] = $teacherKey;
        }

        $classSubjects = [
            'XI PPLG 1' => ['PAI', 'PPKN', 'BIND', 'MTK', 'BING', 'PJOK', 'PWEB', 'BD', 'UIUX', 'PBO', 'PKK'],
            'X PPLG 1' => ['PAI', 'PPKN', 'BIND', 'MTK', 'BING', 'PJOK', 'DPPLG'],
            'XI DKV 1' => ['PAI', 'PPKN', 'BIND', 'MTK', 'BING', 'PJOK', 'DGP', 'FTG'],
        ];

        // ---------------------------------------------------------- Siswa (fiktif)
        $studentDefs = [
            'XI PPLG 1' => [
                ['Aulia Putri', 'P', null, 'aulia'], ['Dimas Saputra', 'L', null, 'dimas'],
                ['Rizky Ramadhan', 'L', 78], ['Nabila Azzahra', 'P', 84], ['Fajar Nugroho', 'L', 70], ['Salsabila Khairunnisa', 'P', 88],
                ['Bagas Prasetyo', 'L', 74], ['Citra Ayu Lestari', 'P', 81], ['Galih Permana', 'L', 68], ['Intan Permatasari', 'P', 92],
                ['Kevin Aditya', 'L', 76], ['Putri Maharani', 'P', 83],
            ],
            'X PPLG 1' => [
                ['Arya Wijaya', 'L', 80], ['Bella Safitri', 'P', 75], ['Daffa Alfarizi', 'L', 86], ['Elsa Oktaviani', 'P', 71],
                ['Farhan Maulana', 'L', 90], ['Gita Puspita', 'P', 77], ['Hafiz Ramadhan', 'L', 67], ['Indah Sari', 'P', 83],
            ],
            'XI DKV 1' => [
                ['Jihan Aulia', 'P', 82], ['Kirana Dewi', 'P', 79], ['Lutfi Hakim', 'L', 73], ['Mila Rahmawati', 'P', 88],
                ['Naufal Akbar', 'L', 70], ['Olivia Kusuma', 'P', 85], ['Raka Pradana', 'L', 76], ['Syifa Nuraini', 'P', 91],
            ],
        ];

        // Nilai akhir yang dirancang untuk dua akun demo utama (sesuai cerita mockup).
        $fixed = [
            'aulia' => ['PAI' => 90, 'PPKN' => 88, 'BIND' => 89, 'MTK' => 72, 'BING' => 87, 'PJOK' => 85, 'PWEB' => 92, 'BD' => 88, 'UIUX' => 91, 'PBO' => 86, 'PKK' => 83.5],
            'dimas' => ['PAI' => 86, 'PPKN' => 84, 'BIND' => 82, 'MTK' => 80, 'BING' => 85, 'PJOK' => 90, 'PWEB' => 94, 'BD' => 89, 'UIUX' => 84, 'PBO' => 91, 'PKK' => 88],
        ];

        $students = [];
        $ability = [];
        $nis = 26001;
        foreach ($studentDefs as $className => $list) {
            foreach ($list as $def) {
                [$name, $gender] = $def;
                $username = $def[3] ?? (string) $nis;
                $user = $this->user($name, $username, 'siswa', $username === (string) $nis ? $nis.self::DOMAIN : null);
                $student = Student::create([
                    'user_id' => $user->id, 'classroom_id' => $classes[$className]->id,
                    'nis' => (string) $nis, 'nisn' => '00'.(80000000 + $nis), 'name' => $name, 'gender' => $gender,
                    'birth_place' => 'Kota Demo', 'birth_date' => Carbon::create(2009 + ($classes[$className]->grade_level === 10 ? 1 : 0), mt_rand(1, 12), mt_rand(1, 28)),
                    'address' => 'Alamat demo No. '.mt_rand(1, 99), 'parent_name' => 'Orang Tua '.explode(' ', $name)[0],
                    'parent_phone' => '0813'.mt_rand(10000000, 99999999), 'status' => 'aktif',
                ]);
                $students[$className][] = ['model' => $student, 'key' => $def[3] ?? null];
                $ability[$student->id] = $def[2] ?? null;
                $nis++;
            }
        }

        // Foto avatar demo untuk Aulia & Dimas (dipotong dari mockup).
        foreach (['aulia', 'dimas'] as $who) {
            $src = public_path("images/illustrations/avatar-{$who}.png");
            if (is_file($src)) {
                Storage::disk('uploads')->put("avatars/demo-{$who}.png", file_get_contents($src));
                User::where('username', $who)->update(['avatar_path' => "avatars/demo-{$who}.png"]);
            }
        }

        // ---------------------------------------------------------- Penugasan, komponen, nilai
        $semStart = $semester->start_date->copy();
        $span = max(30, $semStart->diffInDays($this->now) - 3);
        $tas = [];
        $gradeRows = [];
        $finals = []; // [student_id][subject_code] = nilai akhir rancangan
        foreach ($classSubjects as $className => $codes) {
            foreach ($codes as $code) {
                $subject = $subjects[$code];
                $ta = TeachingAssignment::create([
                    'teacher_id' => $teachers[$subjectTeacher[$code]]->id, 'subject_id' => $subject->id,
                    'classroom_id' => $classes[$className]->id, 'semester_id' => $semester->id,
                ]);
                $tas[$className][$code] = $ta;

                $template = $subject->group === 'kejuruan' ? self::KEJURUAN : self::UMUM;
                $components = [];
                foreach ($template as $order => [$cname, $aspect, $weight, $offset, $pos]) {
                    $components[] = [
                        'model' => $ta->components()->create([
                            'name' => $cname, 'aspect' => $aspect, 'weight' => $weight, 'sort_order' => $order + 1,
                            'assessed_on' => $semStart->copy()->addDays((int) round($span * $pos)),
                        ]),
                        'offset' => $offset,
                    ];
                }

                $subjectOffset = mt_rand(-7, 7);
                foreach ($students[$className] as $entry) {
                    $student = $entry['model'];
                    $exact = $entry['key'] && isset($fixed[$entry['key']]);
                    $final = $exact
                        ? $fixed[$entry['key']][$code]
                        : max(55, min(97, $ability[$student->id] + $subjectOffset + mt_rand(-5, 5) + mt_rand(0, 9) / 10));
                    $finals[$student->id][$code] = $final;

                    foreach ($components as $c) {
                        $noise = $exact ? 0 : mt_rand(-15, 15) / 10;
                        $gradeRows[] = [
                            'student_id' => $student->id,
                            'assessment_component_id' => $c['model']->id,
                            'score' => round(max(0, min(100, $final + $c['offset'] + $noise)), 2),
                            'graded_by' => $teachers[$subjectTeacher[$code]]->user_id,
                            'created_at' => $this->now, 'updated_at' => $this->now,
                        ];
                    }
                }
            }
        }
        foreach (array_chunk($gradeRows, 500) as $chunk) {
            DB::table('grades')->insert($chunk);
        }

        // ---------------------------------------------------------- Remedial
        $aulia = Student::whereHas('user', fn ($q) => $q->where('username', 'aulia'))->first();
        $dimas = Student::whereHas('user', fn ($q) => $q->where('username', 'dimas'))->first();
        $counter = 0;
        foreach ($students['XI PPLG 1'] as $entry) {
            $student = $entry['model'];
            foreach (['MTK', 'PWEB', 'BD'] as $code) {
                $final = $finals[$student->id][$code] ?? null;
                if ($final === null || $final >= 75) {
                    continue;
                }
                $isAulia = $student->id === $aulia?->id;
                $done = ! $isAulia && ($counter++ % 2 === 0);
                Remedial::create([
                    'student_id' => $student->id, 'teaching_assignment_id' => $tas['XI PPLG 1'][$code]->id,
                    'original_score' => $this->weighted($tas['XI PPLG 1'][$code], $student->id),
                    'remedial_score' => $done ? 80 : null,
                    'status' => $done ? 'selesai' : 'dijadwalkan',
                    'method' => $isAulia ? 'Tes ulang materi barisan & deret' : 'Tugas perbaikan',
                    'scheduled_at' => $done ? $this->now->copy()->subDays(4)->setTime(9, 0) : $this->now->copy()->addDays(3)->setTime(9, 0),
                    'completed_at' => $done ? $this->now->copy()->subDays(4)->setTime(11, 0) : null,
                    'notes' => $isAulia ? 'Pelajari kembali latihan deret geometri sebelum tes.' : null,
                    'created_by' => $tas['XI PPLG 1'][$code]->teacher->user_id,
                ]);
            }
        }

        // ---------------------------------------------------------- Tugas & pengumpulan (XI PPLG 1)
        $this->seedAssignments($tas['XI PPLG 1'], $students['XI PPLG 1'], $ability, $aulia, $dimas);
        foreach (['X PPLG 1' => ['DPPLG', 'BIND', 'MTK'], 'XI DKV 1' => ['DGP', 'FTG', 'BING']] as $className => $codes) {
            $this->seedSimpleAssignments($tas[$className], $codes, $students[$className], $ability);
        }

        // ---------------------------------------------------------- Dokumen (berkas PDF kecil asli)
        $docs = [
            ['PWEB', 'Modul Ajar Layout Responsif', 'modul', ['Modul Ajar - Layout Responsif', 'Mata pelajaran: Pemrograman Web', 'Topik: Flexbox, Grid, Media Query', 'Dokumen DEMO NILAIQ']],
            ['PWEB', 'Rubrik Penilaian Proyek Web', 'rubrik', ['Rubrik Penilaian Proyek Web', 'Kriteria: struktur, tampilan, responsif, kerapian kode', 'Dokumen DEMO NILAIQ']],
            ['BD', 'Materi Normalisasi Database', 'materi', ['Materi Normalisasi Database', '1NF, 2NF, 3NF dan contoh kasus', 'Dokumen DEMO NILAIQ']],
            ['UIUX', 'Panduan Prototype Figma', 'materi', ['Panduan Prototype', 'Alur: wireframe -> mockup -> prototype', 'Dokumen DEMO NILAIQ']],
        ];
        foreach ($docs as [$code, $title, $category, $lines]) {
            $ta = $tas['XI PPLG 1'][$code];
            $path = 'private/documents/demo-'.\Illuminate\Support\Str::slug($title).'.pdf';
            $pdf = $this->miniPdf($lines);
            Storage::disk('local')->put($path, $pdf);
            LearningDocument::create([
                'teaching_assignment_id' => $ta->id, 'title' => $title, 'category' => $category,
                'description' => 'Berkas contoh untuk demonstrasi.', 'file_path' => $path, 'file_name' => \Illuminate\Support\Str::slug($title).'.pdf',
                'mime' => 'application/pdf', 'size' => strlen($pdf), 'uploaded_by' => $ta->teacher->user_id,
            ]);
        }

        // ---------------------------------------------------------- Rapor & catatan wali kelas
        $budiUser = $teachers['budi']->user_id;
        foreach ($students['XI PPLG 1'] as $idx => $entry) {
            $student = $entry['model'];
            $status = $student->id === $dimas?->id ? 'divalidasi' : ($student->id === $aulia?->id || $idx % 4 === 1 ? 'diperiksa' : null);
            if (! $status) {
                continue;
            }
            ReportCard::create([
                'student_id' => $student->id, 'semester_id' => $semester->id, 'classroom_id' => $student->classroom_id,
                'sick' => mt_rand(0, 3), 'permit' => mt_rand(0, 2), 'absent' => mt_rand(0, 1),
                'homeroom_note' => $student->id === $dimas?->id
                    ? 'Prestasi kejuruan sangat baik. Pertahankan semangat dan bantu teman yang membutuhkan.'
                    : 'Terus tingkatkan konsistensi belajar dan manfaatkan waktu remedial dengan baik.',
                'status' => $status,
                'checked_at' => $this->now->copy()->subDay(),
                'validated_at' => $status === 'divalidasi' ? $this->now->copy()->subHours(3) : null,
                'validated_by' => $status === 'divalidasi' ? $budiUser : null,
            ]);
        }

        $notes = [
            ['aulia', 'akademik', 'Aktif bertanya saat pelajaran kejuruan. Perlu pendampingan tambahan pada Matematika.'],
            ['aulia', 'prestasi', 'Menjadi perwakilan kelas pada lomba desain UI tingkat sekolah.'],
            ['dimas', 'karakter', 'Sering membantu teman memahami materi pemrograman.'],
            [null, 'kehadiran', 'Dua kali terlambat masuk kelas bulan ini, sudah diberi pembinaan.'],
            [null, 'akademik', 'Progres praktik meningkat setelah mengikuti kelas tambahan.'],
        ];
        foreach ($notes as $n => [$who, $category, $text]) {
            $student = $who === 'aulia' ? $aulia : ($who === 'dimas' ? $dimas : $students['XI PPLG 1'][2 + $n]['model']);
            StudentNote::create([
                'student_id' => $student->id, 'semester_id' => $semester->id, 'author_id' => $budiUser,
                'category' => $category, 'note' => $text, 'noted_on' => $this->now->copy()->subDays(3 * ($n + 1)),
            ]);
        }

        // ---------------------------------------------------------- Notifikasi
        $layout = Assignment::where('title', 'Layout Responsif')->first();
        $this->notify($aulia->user_id, 'Nilai UAS Pemrograman Web diperbarui', 'Guru telah memperbarui nilai Pemrograman Web.', 'nilai', '/siswa/nilai', true);
        $this->notify($aulia->user_id, 'Tugas baru: Layout Responsif', 'Pemrograman Web · kumpulkan sebelum '.nq_date($layout?->due_at, 'd M Y'), 'tugas', '/siswa/tugas/'.$layout?->id, true);
        $this->notify($aulia->user_id, 'Jadwal remedial Matematika', 'Remedial dijadwalkan '.nq_date($this->now->copy()->addDays(3), 'd M Y').' pukul 09.00. Semangat!', 'remedial', '/siswa/evaluasi', false);
        $this->notify($dimas->user_id, 'Rapor '.$semester->name.' tersedia', 'Rapor digitalmu sudah divalidasi wali kelas dan dapat diunduh.', 'rapor', '/siswa/rapor', false);
        $this->notify($teachers['rina']->user_id, 'Pengumpulan baru: Normalisasi Database', 'Beberapa siswa XI PPLG 1 telah mengumpulkan tugas.', 'tugas', '/guru/tugas', false);
        $this->notify($budiUser, 'Rapor siap divalidasi', 'Periksa dan validasi rapor siswa XI PPLG 1.', 'rapor', '/wali/rapor', false);
    }

    // ================================================================== Helpers

    protected function seedCalendar(): array
    {
        $y = $this->now->month >= 7 ? $this->now->year : $this->now->year - 1;
        $year = AcademicYear::create([
            'name' => $y.'/'.($y + 1), 'start_date' => Carbon::create($y, 7, 13), 'end_date' => Carbon::create($y + 1, 6, 20), 'is_active' => true,
        ]);
        $ganjil = $year->semesters()->create(['name' => 'Ganjil', 'start_date' => Carbon::create($y, 7, 13), 'end_date' => Carbon::create($y, 12, 19), 'is_active' => $this->now->month >= 7]);
        $genap = $year->semesters()->create(['name' => 'Genap', 'start_date' => Carbon::create($y + 1, 1, 5), 'end_date' => Carbon::create($y + 1, 6, 20), 'is_active' => $this->now->month < 7]);

        return [$year, $this->now->month >= 7 ? $ganjil : $genap];
    }

    protected function user(string $name, string $username, string $role, ?string $email = null): User
    {
        return User::create([
            'name' => $name, 'username' => $username,
            'email' => $email ?? str_replace(['guru.', 'wali.'], '', $username).self::DOMAIN,
            'password' => $this->password, 'role' => $role, 'is_active' => true,
            'theme' => $username === 'dimas' ? 'dark' : 'light',
        ]);
    }

    protected function weighted(TeachingAssignment $ta, int $studentId): float
    {
        $ta->load('components');
        $scores = DB::table('grades')->where('student_id', $studentId)->whereIn('assessment_component_id', $ta->components->pluck('id'))->pluck('score', 'assessment_component_id');
        $sum = 0;
        foreach ($ta->components as $c) {
            $sum += (float) ($scores[$c->id] ?? 0) * $c->weight;
        }

        return round($sum / 100, 2);
    }

    /** 25 tugas XI PPLG 1: 15 di bulan-bulan sebelumnya + 10 di bulan ini (3 lewat, 7 mendatang). */
    protected function seedAssignments(array $tas, array $entries, array $ability, ?Student $aulia, ?Student $dimas): void
    {
        $past = [
            ['PWEB', 'Struktur HTML Dasar', 'praktik'], ['BD', 'ERD Perpustakaan', 'teori'], ['BIND', 'Teks Laporan Observasi', 'teori'],
            ['UIUX', 'Analisis Persona Pengguna', 'teori'], ['PBO', 'Class & Object', 'praktik'], ['MTK', 'Latihan Barisan Aritmetika', 'teori'],
            ['BING', 'Descriptive Text', 'teori'], ['PWEB', 'Styling dengan CSS', 'praktik'], ['BD', 'Query SELECT & JOIN', 'praktik'],
            ['PKK', 'Ide Bisnis Digital', 'proyek'], ['PPKN', 'Esai Nilai Pancasila', 'teori'], ['UIUX', 'Wireframe Aplikasi', 'praktik'],
            ['PBO', 'Inheritance & Polymorphism', 'praktik'], ['PJOK', 'Jurnal Kebugaran', 'praktik'], ['PAI', 'Rangkuman Akhlak Mulia', 'teori'],
        ];
        $monthStart = $this->now->copy()->startOfMonth();
        $monthEnd = $this->now->copy()->endOfMonth()->setTime(23, 59);
        $items = [];
        foreach ($past as $i => [$code, $title, $aspect]) {
            $due = $this->now->copy()->subDays(100 - 6 * $i)->setTime(23, 59);
            if ($due->gte($monthStart)) {
                $due = $monthStart->copy()->subDays(2 + $i)->setTime(23, 59);
            }
            $items[] = [$code, $title, $aspect, $due, 'past'];
        }
        $current = [
            ['MTK', 'Latihan Deret Geometri', 'teori', -6], ['BIND', 'Teks Negosiasi', 'teori', -4], ['PKK', 'Business Model Canvas', 'proyek', -2],
            ['BD', 'Normalisasi Database', 'praktik', 2], ['BING', 'Report Text', 'teori', 3], ['PWEB', 'Layout Responsif', 'praktik', 5],
            ['PBO', 'Mini Project OOP', 'proyek', 8], ['PPKN', 'Studi Kasus Demokrasi', 'teori', 9], ['UIUX', 'Prototype Aplikasi', 'proyek', 11],
            ['PJOK', 'Refleksi Kegiatan Olahraga', 'teori', 12],
        ];
        foreach ($current as [$code, $title, $aspect, $days]) {
            $due = $this->now->copy()->addDays($days)->setTime(23, 59);
            $due = $days < 0 ? $due->max($monthStart) : $due->min($monthEnd);
            $items[] = [$code, $title, $aspect, $due, $days < 0 ? 'past' : 'future'];
        }

        $descriptions = [
            'Layout Responsif' => "Buat halaman profil sekolah yang responsif untuk ponsel, tablet, dan desktop.\n1. Gunakan Flexbox/Grid.\n2. Minimal 2 breakpoint media query.\n3. Kumpulkan dalam bentuk ZIP berisi HTML & CSS.",
            'Prototype Aplikasi' => "Rancang prototype interaktif aplikasi mobile sederhana (min. 5 layar) lalu ekspor tautan/berkas PDF hasil rancangan.",
        ];

        foreach ($items as [$code, $title, $aspect, $due, $phase]) {
            $ta = $tas[$code];
            $assignment = new Assignment([
                'teaching_assignment_id' => $ta->id, 'title' => $title, 'aspect' => $aspect, 'due_at' => $due,
                'description' => $descriptions[$title] ?? 'Kerjakan sesuai instruksi di kelas dan kumpulkan sebelum tenggat.',
                'created_by' => $ta->teacher->user_id,
            ]);
            if ($title === 'Layout Responsif') {
                $pdf = $this->miniPdf(['Instruksi Tugas: Layout Responsif', 'Pemrograman Web - XI PPLG 1', 'Lampiran DEMO NILAIQ']);
                Storage::disk('local')->put('private/assignments/demo-layout-responsif.pdf', $pdf);
                $assignment->attachment_path = 'private/assignments/demo-layout-responsif.pdf';
                $assignment->attachment_name = 'instruksi-layout-responsif.pdf';
            }
            $created = $due->copy()->subDays(10)->min($this->now->copy()->subHours(6));
            $assignment->created_at = $created;
            $assignment->updated_at = $created;
            $assignment->save();

            foreach ($entries as $entry) {
                $student = $entry['model'];
                $isAulia = $student->id === $aulia?->id;
                $isDimas = $student->id === $dimas?->id;
                $skill = $ability[$student->id] ?? ($isAulia ? 87 : 88);

                if ($isAulia) {
                    $submit = ! in_array($title, ['Layout Responsif', 'Prototype Aplikasi'], true);
                } elseif ($isDimas) {
                    $submit = $phase === 'past' || in_array($title, ['Normalisasi Database', 'Layout Responsif', 'Report Text'], true);
                } else {
                    $chance = max(40, min(97, ($skill - 55) * 2.6));
                    $submit = mt_rand(1, 100) <= ($phase === 'past' ? $chance : $chance * 0.45);
                }
                if (! $submit) {
                    continue;
                }

                $late = $phase === 'past' && ! $isAulia && ! $isDimas && mt_rand(1, 100) <= 12;
                $submittedAt = $phase === 'past'
                    ? ($late ? $due->copy()->addHours(mt_rand(3, 30)) : $due->copy()->subHours(mt_rand(2, 72)))
                    : $this->now->copy()->subHours(mt_rand(1, 40));
                if ($submittedAt->gt($this->now)) {
                    $submittedAt = $this->now->copy()->subHour();
                }
                $graded = $phase === 'past' && $due->lt($this->now->copy()->subDay());

                DB::table('assignment_submissions')->insert([
                    'assignment_id' => $assignment->id, 'student_id' => $student->id,
                    'file_path' => null, 'file_name' => null, 'note' => null,
                    'submitted_at' => $submittedAt,
                    'score' => $graded ? max(55, min(100, $skill + mt_rand(-6, 8))) : null,
                    'feedback' => $graded && mt_rand(1, 3) === 1 ? 'Bagus, pertahankan!' : null,
                    'graded_at' => $graded ? $due->copy()->addDays(2)->min($this->now) : null,
                    'created_at' => $submittedAt, 'updated_at' => $submittedAt,
                ]);
            }
        }
    }

    protected function seedSimpleAssignments(array $tas, array $codes, array $entries, array $ability): void
    {
        foreach ($codes as $n => $code) {
            $ta = $tas[$code];
            foreach ([[-20, 'Latihan '.($n + 1)], [6 + $n, 'Proyek Mini '.($n + 1)]] as [$days, $title]) {
                $due = $this->now->copy()->addDays($days)->setTime(23, 59);
                $assignment = Assignment::create([
                    'teaching_assignment_id' => $ta->id, 'title' => $title.' '.$ta->subject->name, 'aspect' => $days < 0 ? 'teori' : 'proyek',
                    'due_at' => $due, 'description' => 'Tugas demo.', 'created_by' => $ta->teacher->user_id,
                ]);
                foreach ($entries as $entry) {
                    $skill = $ability[$entry['model']->id] ?? 80;
                    if (mt_rand(1, 100) > ($days < 0 ? 85 : 35)) {
                        continue;
                    }
                    $at = $days < 0 ? $due->copy()->subHours(mt_rand(2, 48)) : $this->now->copy()->subHours(mt_rand(1, 30));
                    DB::table('assignment_submissions')->insert([
                        'assignment_id' => $assignment->id, 'student_id' => $entry['model']->id, 'submitted_at' => $at,
                        'score' => $days < 0 ? max(55, min(100, $skill + mt_rand(-6, 8))) : null,
                        'graded_at' => $days < 0 ? $due->copy()->addDay() : null,
                        'created_at' => $at, 'updated_at' => $at,
                    ]);
                }
            }
        }
    }

    protected function notify(?int $userId, string $title, string $message, string $type, string $link, bool $read): void
    {
        if (! $userId) {
            return;
        }
        $created = $this->now->copy()->subHours(mt_rand(2, 30));
        AppNotification::create([
            'user_id' => $userId, 'title' => $title, 'message' => $message, 'type' => $type, 'link' => $link,
            'read_at' => $read ? $created->copy()->addHour() : null,
        ])->forceFill(['created_at' => $created, 'updated_at' => $created])->save();
    }

    /** Membuat PDF satu halaman yang valid (tanpa pustaka) untuk berkas contoh. */
    protected function miniPdf(array $lines): string
    {
        $text = "BT /F1 20 Tf 60 770 Td 26 TL\n";
        foreach ($lines as $i => $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $text .= ($i === 1 ? "/F1 13 Tf\n" : '')."({$safe}) Tj T*\n";
        }
        $text .= 'ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length ".strlen($text)." >>\nstream\n{$text}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }
}
