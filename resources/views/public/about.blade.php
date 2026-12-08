@extends('layouts.guest')
@section('title', 'Tentang NILAIQ')

@section('content')
<div class="public-shell page-enter">
    @include('public.nav')

    @include('partials.hero', [
        'title' => 'NILAIQ',
        'subtitle' => 'Beyond Grades, Towards Growth. — Sistem Informasi Penilaian Hasil Belajar untuk siswa dan tenaga pendidik SMK.',
        'chips' => [
            ['text' => 'Tema: Sistem Informasi Penilaian Hasil Belajar', 'icon' => 'clipboard'],
            ['text' => 'Laravel · PHP · MySQL', 'icon' => 'code', 'class' => 'chip-violet'],
        ],
    ])

    <div class="dash-row even">
        <div class="card reveal">
            <x-card-head icon="info" title="Latar Belakang"/>
            <p class="muted" style="font-weight:600">
                Penilaian di SMK melibatkan banyak komponen — tugas, kuis, UTS, UAS, praktik, dan proyek — dengan bobot yang berbeda pada setiap mata pelajaran.
                Bila dicatat manual, perhitungan nilai akhir, predikat, ketuntasan KKM, dan remedial mudah keliru serta sulit dipantau oleh siswa, guru, maupun wali kelas.
            </p>
        </div>
        <div class="card reveal">
            <x-card-head icon="target" title="Tujuan"/>
            <ul class="muted" style="font-weight:600;margin:0;padding-left:18px">
                <li>Mengintegrasikan pengelolaan nilai, komponen & bobot, dan rekap hasil belajar.</li>
                <li>Menghitung nilai akhir, predikat, dan status ketuntasan secara otomatis berdasarkan KKM.</li>
                <li>Memantau perkembangan kompetensi teori, praktik, dan proyek setiap siswa.</li>
                <li>Mendukung remedial, pengelolaan tugas, dan rapor digital yang dapat diunduh dalam PDF.</li>
            </ul>
        </div>
    </div>

    <div class="card reveal mb-3">
        <x-card-head icon="heart" title="Manfaat"/>
        <div class="feature-grid">
            <div class="feature"><span class="task-icon tone-pink"><x-icon name="user"/></span><div><strong>Siswa</strong><p>Melihat nilai, progres, tugas, remedial, rapor, dan pencapaian miliknya sendiri secara transparan.</p></div></div>
            <div class="feature"><span class="task-icon tone-purple"><x-icon name="clipboard"/></span><div><strong>Guru Mapel</strong><p>Input nilai cepat dengan perhitungan otomatis, analisis hasil belajar, dan pengelolaan remedial.</p></div></div>
            <div class="feature"><span class="task-icon tone-teal"><x-icon name="users"/></span><div><strong>Wali Kelas</strong><p>Memakai akun guru yang sama: memonitor ketuntasan kelas, mencatat perkembangan, serta memeriksa dan memvalidasi rapor.</p></div></div>
            <div class="feature"><span class="task-icon tone-orange"><x-icon name="settings"/></span><div><strong>Admin Sekolah</strong><p>Menyetujui pendaftaran guru dan pengajuan wali kelas, mengelola data master, tahun ajaran, penugasan, dan laporan PDF.</p></div></div>
        </div>
    </div>

    <div class="card reveal mb-3">
        <x-card-head icon="sparkles" title="Fitur Utama & Inovasi"/>
        <div class="feature-grid">
            @foreach([
                ['clipboard', 'pink', 'Perhitungan nilai otomatis', 'Bobot wajib 100%, nilai akhir, predikat A–D berbasis KKM, dan status tuntas/remedial.'],
                ['trending-up', 'purple', 'Dashboard & grafik', 'Grafik perkembangan nilai, distribusi nilai, ketuntasan, dan capaian kompetensi.'],
                ['calendar-check', 'orange', 'Remedial terkelola', 'Siswa di bawah KKM terdeteksi otomatis; nilai remedial maksimal setara KKM.'],
                ['clock', 'teal', 'Riwayat perubahan nilai', 'Setiap input, perubahan, dan penghapusan nilai tercatat beserta pelaku dan waktunya.'],
                ['user-check', 'pink', 'Pendaftaran & persetujuan', 'Siswa mendaftar sendiri; guru mengajukan mapel, kelas, dan wali kelas untuk disetujui admin.'],
                ['upload', 'teal', 'Upload & kelola berkas', 'Lampiran tugas, pengumpulan siswa, dan dokumen guru dengan kontrol hak akses.'],
                ['file-text', 'blue', 'Rapor digital & PDF', 'Pratinjau rapor, validasi wali kelas, rekap kelas, dan unduh PDF.'],
                ['award', 'red', 'Gamifikasi', 'Badge pencapaian dan target belajar bulanan dari data nyata.'],
                ['bell', 'green', 'Notifikasi', 'Pemberitahuan nilai, tugas baru, remedial, dan rapor.'],
                ['moon', 'purple', 'Light & Dark Mode', 'Tema pink dan navy dengan animasi, tersimpan per pengguna.'],
            ] as [$icon, $tone, $name, $desc])
                <div class="feature"><span class="task-icon tone-{{ $tone }}"><x-icon :name="$icon"/></span><div><strong>{{ $name }}</strong><p>{{ $desc }}</p></div></div>
            @endforeach
        </div>
    </div>

    <div class="card reveal mb-3">
        <x-card-head icon="database" title="Struktur Database & Relasi" :sub="count($tables).' tabel MySQL yang saling berelasi'"/>
        <div class="erd">
            @foreach($tables as $name => $table)
                <div class="erd-table erd-{{ $table['group'] }}">
                    <header>{{ $name }}<small>{{ $table['desc'] }}</small></header>
                    <ul>
                        @foreach($table['fields'] as $field)
                            @php([$col, $tag] = array_pad(explode(' ', $field, 2), 2, null))
                            <li><span>{{ $col }}</span>@if($tag)<b>{{ $tag }}</b>@endif</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        <h3 class="mt-3 mb-1" style="font-size:16px">Relasi antartabel</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tabel induk</th><th class="num">Kardinalitas</th><th>Tabel anak</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @foreach($relations as [$parent, $card, $child, $note])
                        <tr><td class="strong">{{ $parent }}</td><td class="num"><span class="chip chip-primary">{{ $card }}</span></td><td class="strong">{{ $child }}</td><td class="muted">{{ $note }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card reveal">
        <x-card-head icon="code" title="Teknologi"/>
        <div class="flex flex-wrap">
            @foreach(['Laravel '.app()->version(), 'PHP '.PHP_VERSION, 'MySQL / MariaDB', 'Eloquent ORM & Migration', 'Blade Components', 'DomPDF (laporan PDF)', 'CSS & JavaScript murni (animasi, grafik SVG)', 'Git & GitHub'] as $tech)
                <span class="chip chip-violet">{{ $tech }}</span>
            @endforeach
        </div>
    </div>
</div>
@endsection
