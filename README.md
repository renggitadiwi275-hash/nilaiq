# NILAIQ — Beyond Grades, Towards Growth.

Sistem Informasi Penilaian Hasil Belajar untuk siswa dan tenaga pendidik SMK.
Dibangun dengan **Laravel 12 · PHP 8.2+ · MySQL**, tampilan mengikuti mockup `references/mockup-nilaiq.png` dengan **Light Mode pink** dan **Dark Mode navy**.

---

## 1. Tujuan dan manfaat

**Masalah.** Di banyak SMK, nilai masih dikumpulkan di lembar-lembar Excel yang terpisah per guru. Siswa baru tahu hasilnya saat rapor dibagikan, wali kelas kesulitan melihat perkembangan satu kelas secara utuh, dan rekap akhir semester dikerjakan manual.

**Tujuan.** NILAIQ menyatukan penilaian satu sekolah dalam satu aplikasi: guru memasukkan nilai per komponen, sistem menghitung nilai akhir, predikat, ketuntasan KKM, dan kebutuhan remedial secara otomatis.

**Manfaat.**

| Pengguna | Manfaat |
|---|---|
| Siswa | Melihat nilai, kompetensi, tugas, remedial, dan rapor kapan saja tanpa menunggu akhir semester |
| Guru mapel | Input nilai sekali, nilai akhir dan rekap PDF terbentuk otomatis |
| Wali kelas | Memantau seluruh siswa kelasnya dan memvalidasi rapor dari satu halaman |
| Admin | Mengelola data master, menyetujui pendaftaran guru, dan melihat ringkasan sekolah |

## 2. Fitur

| Role | Fitur |
|---|---|
| **Admin Sekolah** | Dashboard sekolah, CRUD siswa (foto + akun), guru, kelas, program keahlian, mapel (KKM), tahun ajaran & semester, penugasan guru, akun pengguna, pengaturan, **Tim Pengembang**, laporan PDF |
| **Guru Mapel** | Dashboard, kelas & mapel yang diajar, **komponen & bobot (wajib 100%)**, **input nilai dengan perhitungan otomatis**, tugas + lampiran, penilaian pengumpulan, dokumen (upload/pratinjau/unduh), analisis hasil belajar, remedial, rekap nilai + PDF |
| **Wali Kelas** | Dashboard kelas, data siswa kelas, monitoring nilai (matriks), ketuntasan, catatan perkembangan, pemeriksaan & **validasi rapor**, rapor PDF, rekap kelas PDF (+ menu mengajar bila juga mengajar) |
| **Siswa** | Dashboard sesuai mockup, Nilai Saya, Progress Belajar, Tugas (upload pengumpulan), Evaluasi & Remedial, Rapor (setelah divalidasi), Pencapaian (badge), Profil |

Semua angka (rata-rata, tuntas, remedial, progres, capaian kompetensi, badge, target bulanan) dihitung dari data di database.

Inovasi: grafik SVG animasi, badge pencapaian, target belajar bulanan, notifikasi dari aktivitas nyata (pendaftaran & keputusan akun, tugas baru, pengingat batas pengumpulan, nilai, remedial, rapor), QR Code (akses aplikasi & verifikasi rapor), analisis (mapel dengan ketuntasan terendah, siswa perlu perhatian), pencarian/filter dinamis, pratinjau dokumen & PDF di dalam aplikasi, animasi (floating, glow, counter, progress, toast, modal, konfeti, transisi tema & halaman, loader) yang menghormati `prefers-reduced-motion`.

## 3. Pemetaan persyaratan UAS

| Persyaratan (Panduan UAS) | Implementasi |
|---|---|
| Laravel ≥ 10, PHP, MySQL | `composer.json` (`laravel/framework ^10.10 \|\| ^11.0`), `config/database.php` |
| ≥ 4 tabel berelasi | 20 tabel — lihat [`docs/DATABASE.md`](docs/DATABASE.md) & halaman `/tentang` |
| ≥ 2 modul CRUD lengkap | Siswa, Guru, Kelas, Program Keahlian, Mapel, Tahun Ajaran, Semester, Penugasan, Akun, Tim Pengembang, Tugas, Dokumen, Remedial, Catatan |
| Login & logout | `app/Http/Controllers/Auth/LoginController.php` (username/email, *remember me*, *rate limit*) |
| Autentikasi & middleware | `auth`, `active`, `role:*` (`app/Http/Middleware/RoleMiddleware.php`) + pengecekan kepemilikan data |
| Upload & pengelolaan file | Foto siswa/profil/tim, lampiran tugas, pengumpulan siswa, dokumen guru (`FileController` dengan cek hak akses) |
| Laporan PDF (buat & unduh) | Daftar siswa, rekap nilai kelas, rekap nilai mapel, rapor siswa (DomPDF) |
| Search, filter, pagination | Semua halaman daftar (siswa, guru, kelas, mapel, akun, tugas, dokumen, remedial, catatan, notifikasi, dll.) |
| Hosting online | Lihat bagian 6 (perlu tindakan Anda) |
| Source code di GitHub | Lihat bagian 7 (perlu tindakan Anda) |
| Dokumentasi struktur & relasi DB | `docs/DATABASE.md`, halaman `/tentang` |
| Demo: judul, tema, tujuan, manfaat | Halaman publik `/tentang` |
| Penyajian grafis satu lembar | **Belum dibuat** — infografis/poster terpisah (bukan PowerPoint) |

## 4. Kebutuhan

- PHP **8.2+** dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `dom`
- Composer 2
- MySQL 8.0+ melalui Laragon
- **Tidak perlu Node.js/npm** — CSS & JS sudah siap pakai di folder `public/`

## 5. Menjalankan staging lokal (Laragon 3, Windows)

Folder proyek: `D:\laragon3\www\nilaiq-staging` · database: `nilaiq_staging` (MySQL 8.4 milik Laragon 3) · PHP 8.3 (`D:\laragon3\bin\php\php-8.3.37-Win32-vs16-x64`).

1. Jalankan MySQL dari Laragon 3 (tombol **Start All**, atau **MySQL** saja).
2. Pastikan `.env` staging berisi `DB_DATABASE=nilaiq_staging`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`. Jangan memakai `.env` atau database `nilaiq` milik proyek utama.
3. Isi tiga kata sandi awal di `.env` staging (jangan pernah ditulis di kode):

```ini
ADMIN_RENGGITA_PASSWORD=...   # sandi awal renggita_admin (min. 8 karakter)
ADMIN_ZAHRA_PASSWORD=...      # sandi awal zahra_admin
DEMO_PASSWORD=...             # sandi semua akun demo @demo.nilaiq.test
```

4. Jalankan dari PowerShell (atau klik dua kali `_dev\server-staging-8002.bat` untuk server saja):

```powershell
Set-Location 'D:\laragon3\www\nilaiq-staging'
$php = 'D:\laragon3\bin\php\php-8.3.37-Win32-vs16-x64\php.exe'
& $php artisan migrate                        # hanya menambah tabel/kolom baru; data lama tetap
& $php artisan nilaiq:admin-awal --terapkan-sandi-env   # pasang sandi admin dari .env
& $php artisan db:seed --class=DemoSupplementSeeder     # data demo tambahan (aman diulang)
& $php artisan serve --host=127.0.0.1 --port=8002
```

5. Buka `http://127.0.0.1:8002`.

> Port 8002 dipakai karena port 8001 di komputer ini sedang dipakai server proyek lain (`D:\laragon3\www\nilaiq_lama`). Bila 8001 kosong, `_dev\server-staging-8001.bat` juga bisa dipakai.

> `nilaiq:admin-awal` membuat/memeriksa akun **Renggita** (`renggita_admin`, NIM 2524119) dan **Zahra** (`zahra_admin`, NIM 2524139). Tanpa `--terapkan-sandi-env` sandi akun yang sudah ada tidak diubah. Sandi tidak pernah dicetak ke layar; ringkasannya ditulis ke `docs/testing-accounts.local.md` (diabaikan Git, jangan dipublikasikan). Ganti sandi setelah login pertama melalui menu Profil.

> `migrate:fresh`, `db:wipe`, dan `migrate:reset` **menghapus seluruh data**. Jangan jalankan pada staging.

| Nama | Username | NIM | Hak akses |
|---|---|---|---|
| Renggita Diwi Rahmanda | `renggita_admin` | `2524119` | Admin penuh |
| Zahra Julianti | `zahra_admin` | `2524139` | Admin penuh |

### Akun demo (hanya untuk uji coba)

Kata sandi semua akun demo = `DEMO_PASSWORD` di `.env`. Daftar lengkapnya ada di `docs/testing-accounts.local.md`.

| Role | Username | Catatan |
|---|---|---|
| Siswa | `aulia` | Dashboard sesuai mockup (Light Mode), ada remedial Matematika |
| Siswa | `dimas` | Dark Mode, rapor tervalidasi + QR verifikasi |
| Siswa | `26102` | XI TJKT 1, rapor tervalidasi |
| Guru Mapel | `guru.rina` | Pemrograman Web, Basis Data, Dasar PPLG |
| Guru sekaligus Wali Kelas | `wali.budi` | Wali XI PPLG 1, mengajar Matematika |
| Guru sekaligus Wali Kelas | `wali.tono` / `wali.lina` / `wali.ratna` | Wali XI TJKT 1 / XII AKL 1 / X MPLB 1 (mendaftar lalu disetujui Admin Renggita) |
| Pendaftar guru | `calon.andi` | Menunggu persetujuan (Guru sekaligus Wali Kelas) |
| Pendaftar guru | `calon.bayu` | Ditolak oleh Admin Zahra beserta alasannya |

Data demo ditandai email `@demo.nilaiq.test` dan label **DEMO**.

### Alur pendaftaran & persetujuan

- **Siswa** mendaftar sendiri (nama, username/email, kata sandi, kelas) dan langsung aktif.
- **Guru** memilih **Guru** atau **Guru sekaligus Wali Kelas** (beserta kelas perwalian yang masih kosong), mapel, dan kelas. Akun menunggu keputusan Admin di menu **Persetujuan**; Admin hanya menyetujui atau menolak (dengan alasan) dan tidak dapat mengubah pilihan peran. Keputusan tercatat beserta nama admin, dan pendaftar mendapat notifikasi.

### QR Code

- Beranda Admin: QR menuju halaman masuk NILAIQ (dapat diunduh sebagai SVG).
- Rapor PDF yang sudah divalidasi memuat QR menuju `/verifikasi-rapor/{kode}` untuk memeriksa keaslian (identitas & status validasi, tanpa nilai). Kode tidak berlaku lagi bila validasi dibatalkan.
- QR berisi alamat yang dipakai saat membuka aplikasi. Agar dapat dipindai dari ponsel, buka aplikasi melalui alamat yang bisa dijangkau ponsel (IP jaringan lokal atau hosting), bukan `127.0.0.1`.

### Konfigurasi database

Salin `.env.example` menjadi `.env`, lalu sesuaikan baris berikut:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nilaiq_staging
DB_USERNAME=root
DB_PASSWORD=
```

Buat database kosong dengan nama yang sama (`utf8mb4` / `utf8mb4_unicode_ci`), lalu jalankan `php artisan key:generate` sekali untuk mengisi `APP_KEY`.

### Instalasi dari nol (misalnya setelah clone dari GitHub)

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed            # membuat tabel + dua akun Admin
php artisan db:seed --class=DemoSeeder            # opsional: data contoh
php artisan db:seed --class=DemoSupplementSeeder  # opsional: data contoh tambahan
php artisan serve --host=127.0.0.1 --port=8002
```

Folder `vendor/` tidak ikut di repository, jadi `composer install` wajib dijalankan setelah clone.

## 6. Struktur proyek singkat

```
app/Http/Controllers/{Admin,Guru,Wali,Siswa}   controller per role
app/Http/Middleware/RoleMiddleware.php        pembatasan akses role
app/Services/GradeService.php                 perhitungan nilai, predikat, ketuntasan, analisis
app/Services/StudentInsightService.php        data dashboard siswa
app/Services/AchievementService.php           badge pencapaian
app/Services/TeacherApplicationService.php    pendaftaran & persetujuan guru/wali kelas
app/Services/DeadlineReminderService.php      pengingat batas pengumpulan tugas
app/Support/QrCode.php                        pembuat QR Code (tanpa paket tambahan)
database/migrations                           20 tabel
database/seeders/{CoreSeeder,DemoSeeder,DemoSupplementSeeder}  data inti, data demo, data demo tambahan (idempoten)
resources/views                               Blade (layout, komponen, halaman per role, PDF)
public/css/nilaiq.css, public/js/nilaiq.js    tema, animasi, grafik
references/                                   mockup & Panduan UAS
```

## 7. Publikasi online

Publikasi produksi berada di luar proses staging ini. Jangan gunakan `.env`, kredensial, atau perintah staging untuk menyiapkan database produksi.

## 8. GitHub

Klik dua kali `1-siapkan-github.bat` di folder proyek. Skrip itu membuat repository lokal, memeriksa agar berkas rahasia tidak ikut, lalu menyimpan commit pertama. Setelah repository GitHub dibuat:

```bash
git remote add origin https://github.com/<akun-anda>/nilaiq.git
git push -u origin main
```

`.gitignore` sudah mengecualikan `vendor/`, `.env`, `docs/testing-accounts.local.md`, `_backups/`, isi `storage/`, dan berkas unggahan. Jangan pernah menghapus baris-baris itu.

## 9. Hal yang perlu diisi sendiri

- **Tim Pengembang**: dua anggota pendiri, NIM, tanggung jawab, dan foto yang diberikan sudah disiapkan melalui seeder; detail dapat dikelola di menu Admin → Tim Pengembang.
- **Identitas sekolah** untuk kop PDF & rapor: menu Admin → Pengaturan.
- **Penyajian grafis satu lembar** (infografis/poster, bukan PowerPoint) belum dibuat: berisi judul & identitas anggota, latar belakang & tujuan, fitur & inovasi, gambaran relasi database, teknologi, dokumentasi tampilan, dan tautan/QR Code aplikasi.
- Panduan UAS menyebut anggota kelompok **minimal 1 dan maksimal 2 orang**.
- Ilustrasi karakter, trofi, target, dan dekorasi sidebar diambil langsung dari mockup milik Anda (`public/images/illustrations/*.webp`).
- **Hosting & GitHub** belum dilakukan (butuh akun Anda).
