# Struktur & Relasi Database NILAIQ

Database: **MySQL / MariaDB** (charset `utf8mb4`). Seluruh struktur dibuat melalui migration Laravel di `database/migrations` (20 tabel).
Untuk lampiran UAS berupa *file database*, setelah `php artisan migrate --seed` Anda dapat mengekspor `nilaiq.sql` dari phpMyAdmin (menu **Export**).

## Diagram relasi (ERD)

```mermaid
erDiagram
    users ||--o| teachers : "akun guru/wali"
    users ||--o| students : "akun siswa"
    users ||--o{ notifications : menerima
    academic_years ||--o{ semesters : memiliki
    academic_years ||--o{ classrooms : memiliki
    study_programs ||--o{ classrooms : menaungi
    study_programs ||--o{ subjects : "mapel kejuruan"
    teachers ||--o{ classrooms : "wali kelas"
    classrooms ||--o{ students : berisi
    teachers ||--o{ teaching_assignments : mengajar
    subjects ||--o{ teaching_assignments : diajarkan
    classrooms ||--o{ teaching_assignments : diajar
    semesters ||--o{ teaching_assignments : periode
    teaching_assignments ||--o{ assessment_components : "komponen & bobot"
    assessment_components ||--o{ grades : dinilai
    students ||--o{ grades : memperoleh
    teaching_assignments ||--o{ remedials : ""
    students ||--o{ remedials : mengikuti
    teaching_assignments ||--o{ assignments : memberi
    assignments ||--o{ assignment_submissions : dikumpulkan
    students ||--o{ assignment_submissions : mengumpulkan
    teaching_assignments ||--o{ learning_documents : "dokumen guru"
    students ||--o{ report_cards : "rapor per semester"
    semesters ||--o{ report_cards : periode
    students ||--o{ student_notes : "catatan wali kelas"
```

> Diagram di atas otomatis tampil di GitHub. Versi visual juga tersedia di aplikasi pada halaman **/tentang**.

## Daftar tabel

| No | Tabel | Fungsi | Relasi utama (FK) |
|---|---|---|---|
| 1 | `users` | Akun login 4 role (admin, guru, wali_kelas, siswa), preferensi tema | – |
| 2 | `study_programs` | Program keahlian SMK | – |
| 3 | `academic_years` | Tahun ajaran | – |
| 4 | `semesters` | Semester Ganjil/Genap, satu yang aktif | `academic_year_id` → academic_years |
| 5 | `teachers` | Profil guru | `user_id` → users |
| 6 | `classrooms` | Kelas / rombel | `study_program_id`, `academic_year_id`, `homeroom_teacher_id` → teachers |
| 7 | `students` | Profil siswa | `user_id` → users, `classroom_id` → classrooms |
| 8 | `subjects` | Mata pelajaran + KKM + ikon | `study_program_id` → study_programs (nullable) |
| 9 | `teaching_assignments` | Penugasan guru–mapel–kelas–semester (dasar hak akses guru) | `teacher_id`, `subject_id`, `classroom_id`, `semester_id` |
| 10 | `assessment_components` | Komponen penilaian, aspek, bobot, tanggal | `teaching_assignment_id` |
| 11 | `grades` | Nilai siswa per komponen (unik per siswa+komponen) | `student_id`, `assessment_component_id`, `graded_by` → users |
| 12 | `remedials` | Jadwal & nilai remedial | `student_id`, `teaching_assignment_id`, `created_by` → users |
| 13 | `assignments` | Tugas dari guru + lampiran | `teaching_assignment_id`, `created_by` → users |
| 14 | `assignment_submissions` | Pengumpulan tugas siswa (berkas) + nilai tugas | `assignment_id`, `student_id` |
| 15 | `learning_documents` | Dokumen/materi guru (berkas) | `teaching_assignment_id`, `uploaded_by` → users |
| 16 | `report_cards` | Rapor: kehadiran, catatan, status draf/diperiksa/divalidasi, `verification_code` (unik, untuk QR verifikasi rapor) | `student_id`, `semester_id`, `classroom_id`, `validated_by` → users |
| 17 | `student_notes` | Catatan perkembangan dari wali kelas | `student_id`, `semester_id`, `author_id` → users |
| 18 | `notifications` | Notifikasi dalam aplikasi | `user_id` → users |
| 19 | `team_members` | Profil Tim Pengembang (diisi lewat menu Admin) | – |
| 20 | `settings` | Pengaturan aplikasi (identitas sekolah, KKM bawaan) | – |

## Aturan integritas penting

- `grades (student_id, assessment_component_id)` unik → satu nilai per komponen per siswa.
- `teaching_assignments (subject_id, classroom_id, semester_id)` unik → satu guru per mapel per kelas per semester.
- `report_cards (student_id, semester_id)` unik → satu rapor per siswa per semester.
- `report_cards.verification_code` unik → kode di QR rapor; dibuat saat rapor divalidasi dan dikosongkan bila validasi dibatalkan (migration `2026_12_08_000007`, hanya menambah kolom).
- Hapus penugasan → komponen, nilai, tugas, dokumen, dan remedial terkait ikut terhapus (cascade).
- Guru/mapel/program yang masih dipakai tidak dapat dihapus (restrict / dicek di controller).

## Logika perhitungan (di `app/Services/GradeService.php`)

- **Nilai akhir** = Σ (nilai komponen × bobot) ÷ 100. Dihitung hanya bila total bobot = 100% dan semua komponen terisi.
- **Nilai setelah remedial** = max(nilai awal, min(nilai remedial, KKM)).
- **Predikat** (interval = (100 − KKM) ÷ 3): D < KKM ≤ C < KKM+i ≤ B < KKM+2i ≤ A.
- **Status ketuntasan**: Tuntas bila nilai efektif ≥ KKM mapel.
- **Capaian kompetensi** teori/praktik/proyek = rata-rata berbobot nilai komponen per aspek.
