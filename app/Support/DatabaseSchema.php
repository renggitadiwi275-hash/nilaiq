<?php

namespace App\Support;

/**
 * Ringkasan struktur & relasi database untuk halaman "Tentang" (bahan demo UAS).
 * Sumber kebenaran tetap berada di folder database/migrations.
 */
class DatabaseSchema
{
    public static function tables(): array
    {
        return [
            'users' => ['group' => 'auth', 'desc' => 'Akun login 4 role', 'fields' => ['id PK', 'name', 'username UQ', 'email UQ', 'password', 'role', 'avatar_path', 'is_active', 'theme']],
            'study_programs' => ['group' => 'master', 'desc' => 'Program keahlian', 'fields' => ['id PK', 'code UQ', 'name', 'head_name']],
            'academic_years' => ['group' => 'master', 'desc' => 'Tahun ajaran', 'fields' => ['id PK', 'name UQ', 'start_date', 'end_date', 'is_active']],
            'semesters' => ['group' => 'master', 'desc' => 'Semester ganjil/genap', 'fields' => ['id PK', 'academic_year_id FK', 'name', 'is_active']],
            'teachers' => ['group' => 'master', 'desc' => 'Data guru', 'fields' => ['id PK', 'user_id FK', 'nip UQ', 'name', 'gender', 'expertise']],
            'classrooms' => ['group' => 'master', 'desc' => 'Data kelas', 'fields' => ['id PK', 'name', 'grade_level', 'study_program_id FK', 'academic_year_id FK', 'homeroom_teacher_id FK']],
            'students' => ['group' => 'master', 'desc' => 'Data siswa', 'fields' => ['id PK', 'user_id FK', 'classroom_id FK', 'nis UQ', 'nisn UQ', 'name', 'photo_path', 'status']],
            'subjects' => ['group' => 'master', 'desc' => 'Mata pelajaran & KKM', 'fields' => ['id PK', 'code UQ', 'name', 'group', 'study_program_id FK', 'kkm']],
            'teaching_assignments' => ['group' => 'nilai', 'desc' => 'Guru–Mapel–Kelas–Semester', 'fields' => ['id PK', 'teacher_id FK', 'subject_id FK', 'classroom_id FK', 'semester_id FK']],
            'assessment_components' => ['group' => 'nilai', 'desc' => 'Komponen & bobot', 'fields' => ['id PK', 'teaching_assignment_id FK', 'name', 'aspect', 'weight', 'assessed_on']],
            'grades' => ['group' => 'nilai', 'desc' => 'Nilai per komponen', 'fields' => ['id PK', 'student_id FK', 'assessment_component_id FK', 'score', 'graded_by FK']],
            'remedials' => ['group' => 'nilai', 'desc' => 'Remedial', 'fields' => ['id PK', 'student_id FK', 'teaching_assignment_id FK', 'original_score', 'remedial_score', 'status']],
            'assignments' => ['group' => 'tugas', 'desc' => 'Tugas dari guru', 'fields' => ['id PK', 'teaching_assignment_id FK', 'title', 'aspect', 'due_at', 'attachment_path']],
            'assignment_submissions' => ['group' => 'tugas', 'desc' => 'Pengumpulan tugas', 'fields' => ['id PK', 'assignment_id FK', 'student_id FK', 'file_path', 'submitted_at', 'score']],
            'learning_documents' => ['group' => 'tugas', 'desc' => 'Dokumen/materi', 'fields' => ['id PK', 'teaching_assignment_id FK', 'title', 'category', 'file_path', 'uploaded_by FK']],
            'report_cards' => ['group' => 'rapor', 'desc' => 'Rapor digital', 'fields' => ['id PK', 'student_id FK', 'semester_id FK', 'classroom_id FK', 'sick', 'permit', 'absent', 'status', 'validated_by FK', 'verification_code UQ']],
            'student_notes' => ['group' => 'rapor', 'desc' => 'Catatan perkembangan', 'fields' => ['id PK', 'student_id FK', 'semester_id FK', 'author_id FK', 'category', 'note']],
            'notifications' => ['group' => 'sistem', 'desc' => 'Notifikasi', 'fields' => ['id PK', 'user_id FK', 'title', 'message', 'type', 'read_at']],
            'team_members' => ['group' => 'sistem', 'desc' => 'Tim pengembang', 'fields' => ['id PK', 'name', 'nim', 'responsibility', 'photo_path']],
            'settings' => ['group' => 'sistem', 'desc' => 'Pengaturan aplikasi', 'fields' => ['id PK', 'key UQ', 'value']],
        ];
    }

    /** [tabel induk, kardinalitas, tabel anak, keterangan] */
    public static function relations(): array
    {
        return [
            ['users', '1 : 1', 'teachers', 'akun guru / wali kelas'],
            ['users', '1 : 1', 'students', 'akun siswa'],
            ['users', '1 : N', 'notifications', 'notifikasi pengguna'],
            ['academic_years', '1 : N', 'semesters', 'semester dalam tahun ajaran'],
            ['academic_years', '1 : N', 'classrooms', 'kelas per tahun ajaran'],
            ['study_programs', '1 : N', 'classrooms', 'kelas per program keahlian'],
            ['study_programs', '1 : N', 'subjects', 'mapel kejuruan'],
            ['teachers', '1 : N', 'classrooms', 'wali kelas (homeroom_teacher_id)'],
            ['classrooms', '1 : N', 'students', 'anggota kelas'],
            ['teachers', '1 : N', 'teaching_assignments', 'guru mengajar'],
            ['subjects', '1 : N', 'teaching_assignments', 'mapel diajarkan'],
            ['classrooms', '1 : N', 'teaching_assignments', 'kelas diajar'],
            ['semesters', '1 : N', 'teaching_assignments', 'periode mengajar'],
            ['teaching_assignments', '1 : N', 'assessment_components', 'komponen & bobot'],
            ['assessment_components', '1 : N', 'grades', 'nilai komponen'],
            ['students', '1 : N', 'grades', 'nilai siswa'],
            ['teaching_assignments', '1 : N', 'remedials', 'remedial mapel'],
            ['students', '1 : N', 'remedials', 'remedial siswa'],
            ['teaching_assignments', '1 : N', 'assignments', 'tugas'],
            ['assignments', '1 : N', 'assignment_submissions', 'pengumpulan'],
            ['students', '1 : N', 'assignment_submissions', 'tugas siswa'],
            ['teaching_assignments', '1 : N', 'learning_documents', 'dokumen guru'],
            ['students', '1 : N', 'report_cards', 'rapor per semester'],
            ['semesters', '1 : N', 'report_cards', 'periode rapor'],
            ['students', '1 : N', 'student_notes', 'catatan wali kelas'],
        ];
    }
}
