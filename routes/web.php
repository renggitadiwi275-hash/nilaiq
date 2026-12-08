<?php

use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\Guru;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Siswa;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\Wali;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));
Route::get('/tentang', [PublicController::class, 'about'])->name('about');
Route::get('/tim-pengembang', [PublicController::class, 'team'])->name('team');
Route::get('/verifikasi-rapor/{code}', [PublicController::class, 'verifyReport'])->where('code', '[a-z0-9]{16,40}')->name('report-card.verify');
Route::get('/qr/{target}.svg', [PublicController::class, 'qr'])->where('target', 'masuk|tentang')->name('qr.download');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.attempt');

    // Pendaftaran mandiri: siswa langsung aktif, guru menunggu persetujuan admin.
    Route::get('/daftar/siswa', [RegisterController::class, 'showStudent'])->name('register.student');
    Route::post('/daftar/siswa', [RegisterController::class, 'storeStudent'])->middleware('throttle:register')->name('register.student.store');
    Route::get('/daftar/guru', [RegisterController::class, 'showTeacher'])->name('register.teacher');
    Route::post('/daftar/guru', [RegisterController::class, 'storeTeacher'])->middleware('throttle:register')->name('register.teacher.store');
});

/*
|--------------------------------------------------------------------------
| Area yang membutuhkan login (semua role)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'password.fresh', 'approved'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/status-akun', [AccountStatusController::class, 'show'])->name('account.status');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/tema', [ThemeController::class, 'update'])->name('theme.update');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{notification}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'password'])->name('profile.password');

    // Unduh/pratinjau berkas privat dengan pemeriksaan hak akses
    Route::get('/berkas/{type}/{id}', [FileController::class, 'show'])
        ->whereIn('type', ['lampiran', 'pengumpulan', 'dokumen'])->whereNumber('id')->name('files.show');

    /*
    |----------------------------------------------------------------------
    | ADMIN SEKOLAH
    |----------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('siswa', Admin\StudentController::class)->parameters(['siswa' => 'student'])->except('show');
        Route::resource('guru', Admin\TeacherController::class)->parameters(['guru' => 'teacher'])->except('show');
        Route::resource('kelas', Admin\ClassroomController::class)->parameters(['kelas' => 'classroom'])->except('show');
        Route::resource('program-keahlian', Admin\StudyProgramController::class)->parameters(['program-keahlian' => 'studyProgram'])->except('show');
        Route::resource('mapel', Admin\SubjectController::class)->parameters(['mapel' => 'subject'])->except('show');

        Route::resource('tahun-ajaran', Admin\AcademicYearController::class)->parameters(['tahun-ajaran' => 'academicYear'])->except('show');
        Route::post('tahun-ajaran/{academicYear}/aktifkan', [Admin\AcademicYearController::class, 'activate'])->name('tahun-ajaran.activate');
        Route::resource('semester', Admin\SemesterController::class)->except(['index', 'show']);
        Route::post('semester/{semester}/aktifkan', [Admin\SemesterController::class, 'activate'])->name('semester.activate');

        Route::resource('penugasan', Admin\TeachingAssignmentController::class)->parameters(['penugasan' => 'teachingAssignment'])->except('show');

        Route::get('persetujuan', [Admin\ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('persetujuan/{teacher}', [Admin\ApprovalController::class, 'show'])->name('approvals.show');
        Route::post('persetujuan/{teacher}', [Admin\ApprovalController::class, 'decide'])->name('approvals.decide');

        Route::post('kelas-massal', [Admin\ClassroomController::class, 'bulk'])->name('kelas.bulk');

        Route::resource('pengguna', Admin\UserController::class)->parameters(['pengguna' => 'user'])->except(['show', 'create', 'store']);
        Route::post('pengguna/{user}/status', [Admin\UserController::class, 'toggle'])->name('pengguna.toggle');

        Route::get('pengaturan', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('pengaturan/data-contoh', [Admin\SettingController::class, 'demoToggle'])->name('settings.demo.toggle');
        Route::delete('pengaturan/data-contoh', [Admin\SettingController::class, 'demoPurge'])->name('settings.demo.purge');

        Route::resource('tim-pengembang', Admin\TeamMemberController::class)->parameters(['tim-pengembang' => 'teamMember'])->except('show');

        Route::get('laporan', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/daftar-siswa', [Admin\ReportController::class, 'students'])->name('reports.students');
        Route::get('laporan/rekap-kelas', [Admin\ReportController::class, 'classroom'])->name('reports.classroom');
    });

    /*
    |----------------------------------------------------------------------
    | GURU MATA PELAJARAN (satu akun: guru yang juga wali kelas tetap memakai menu ini)
    |----------------------------------------------------------------------
    */
    Route::prefix('guru')->name('guru.')->middleware('role:guru,wali_kelas')->group(function () {
        Route::get('/', [Guru\DashboardController::class, 'index'])->name('dashboard');

        Route::get('pengajuan', [Guru\ApplicationController::class, 'index'])->name('applications.index');
        Route::post('pengajuan', [Guru\ApplicationController::class, 'store'])->name('applications.store');
        Route::delete('pengajuan/{application}', [Guru\ApplicationController::class, 'destroy'])->name('applications.destroy');

        Route::get('mengajar', [Guru\TeachingController::class, 'index'])->name('teaching.index');
        Route::get('mengajar/{teachingAssignment}', [Guru\TeachingController::class, 'show'])->name('teaching.show');

        Route::get('nilai', [Guru\TeachingController::class, 'choose'])->defaults('target', 'grades')->name('grades.choose');
        Route::get('nilai/{teachingAssignment}', [Guru\GradeController::class, 'edit'])->name('grades.edit');
        Route::put('nilai/{teachingAssignment}', [Guru\GradeController::class, 'update'])->name('grades.update');

        Route::get('komponen', [Guru\TeachingController::class, 'choose'])->defaults('target', 'components')->name('components.choose');
        Route::get('komponen/{teachingAssignment}', [Guru\ComponentController::class, 'index'])->name('components.index');
        Route::put('komponen/{teachingAssignment}', [Guru\ComponentController::class, 'sync'])->name('components.sync');
        Route::post('komponen/{teachingAssignment}/template', [Guru\ComponentController::class, 'template'])->name('components.template');

        Route::resource('tugas', Guru\AssignmentController::class)->parameters(['tugas' => 'assignment'])->names('assignments');
        Route::put('tugas/{assignment}/pengumpulan/{submission}', [Guru\AssignmentController::class, 'grade'])->name('assignments.grade');

        Route::get('dokumen', [Guru\DocumentController::class, 'index'])->name('documents.index');
        Route::post('dokumen', [Guru\DocumentController::class, 'store'])->name('documents.store');
        Route::put('dokumen/{document}', [Guru\DocumentController::class, 'update'])->name('documents.update');
        Route::delete('dokumen/{document}', [Guru\DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('analisis', [Guru\AnalysisController::class, 'index'])->name('analysis.index');
        Route::get('analisis/{teachingAssignment}', [Guru\AnalysisController::class, 'show'])->name('analysis.show');

        Route::get('remedial', [Guru\RemedialController::class, 'index'])->name('remedials.index');
        Route::post('remedial', [Guru\RemedialController::class, 'store'])->name('remedials.store');
        Route::put('remedial/{remedial}', [Guru\RemedialController::class, 'update'])->name('remedials.update');
        Route::delete('remedial/{remedial}', [Guru\RemedialController::class, 'destroy'])->name('remedials.destroy');

        Route::get('rekap', [Guru\RecapController::class, 'index'])->name('recap.index');
        Route::get('rekap/{teachingAssignment}', [Guru\RecapController::class, 'show'])->name('recap.show');
        Route::get('rekap/{teachingAssignment}/pdf', [Guru\RecapController::class, 'pdf'])->name('recap.pdf');
    });

    /*
    |----------------------------------------------------------------------
    | WALI KELAS
    |----------------------------------------------------------------------
    */
    Route::prefix('wali')->name('wali.')->middleware('role:wali_kelas')->group(function () {
        Route::get('/', [Wali\DashboardController::class, 'index'])->name('dashboard');

        Route::get('siswa', [Wali\StudentController::class, 'index'])->name('students.index');
        Route::get('siswa/{student}', [Wali\StudentController::class, 'show'])->name('students.show');

        Route::get('monitoring', [Wali\MonitoringController::class, 'monitoring'])->name('monitoring');
        Route::get('ketuntasan', [Wali\MonitoringController::class, 'completeness'])->name('completeness');
        Route::get('rekap/pdf', [Wali\MonitoringController::class, 'pdf'])->name('recap.pdf');

        Route::get('catatan', [Wali\NoteController::class, 'index'])->name('notes.index');
        Route::post('catatan', [Wali\NoteController::class, 'store'])->name('notes.store');
        Route::put('catatan/{note}', [Wali\NoteController::class, 'update'])->name('notes.update');
        Route::delete('catatan/{note}', [Wali\NoteController::class, 'destroy'])->name('notes.destroy');

        Route::get('rapor', [Wali\ReportCardController::class, 'index'])->name('report-cards.index');
        Route::get('rapor/{student}', [Wali\ReportCardController::class, 'edit'])->name('report-cards.edit');
        Route::put('rapor/{student}', [Wali\ReportCardController::class, 'update'])->name('report-cards.update');
        Route::post('rapor/{student}/status', [Wali\ReportCardController::class, 'status'])->name('report-cards.status');
        Route::get('rapor/{student}/pratinjau', [Wali\ReportCardController::class, 'preview'])->name('report-cards.preview');
        Route::get('rapor/{student}/pdf', [Wali\ReportCardController::class, 'pdf'])->name('report-cards.pdf');
    });

    /*
    |----------------------------------------------------------------------
    | SISWA (hanya data miliknya sendiri)
    |----------------------------------------------------------------------
    */
    Route::prefix('siswa')->name('siswa.')->middleware('role:siswa')->group(function () {
        Route::get('/', [Siswa\DashboardController::class, 'index'])->name('dashboard');
        Route::get('nilai', [Siswa\LearningController::class, 'grades'])->name('grades');
        Route::get('progress', [Siswa\LearningController::class, 'progress'])->name('progress');
        Route::get('evaluasi', [Siswa\LearningController::class, 'evaluation'])->name('evaluation');
        Route::get('rapor', [Siswa\LearningController::class, 'reportCard'])->name('report-card');
        Route::get('rapor/pdf', [Siswa\LearningController::class, 'reportCardPdf'])->name('report-card.pdf');
        Route::get('pencapaian', [Siswa\LearningController::class, 'achievements'])->name('achievements');

        Route::get('tugas', [Siswa\AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('tugas/{assignment}', [Siswa\AssignmentController::class, 'show'])->name('assignments.show');
        Route::post('tugas/{assignment}/kumpul', [Siswa\AssignmentController::class, 'submit'])->name('assignments.submit');
        Route::delete('tugas/{assignment}/kumpul', [Siswa\AssignmentController::class, 'cancel'])->name('assignments.cancel');
    });
});
