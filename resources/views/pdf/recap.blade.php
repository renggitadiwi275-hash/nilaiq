<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Nilai {{ $ta->subject->name }}</title>
    @include('pdf._style')
</head>
<body>
    @include('pdf._kop')

    <h2>REKAP NILAI {{ mb_strtoupper($ta->subject->name) }}</h2>
    <div class="meta">
        Kelas <b>{{ $ta->classroom->name }}</b> · {{ $ta->semester->label }} · Guru: <b>{{ $ta->teacher->name }}</b> · KKM <b>{{ nq_num($ta->subject->kkm) }}</b>
    </div>

    <table class="summary">
        <tr>
            <td><b>{{ $stats['students'] }}</b>Siswa</td>
            <td><b>{{ nq_num($stats['average'], 2) }}</b>Rata-rata</td>
            <td><b>{{ nq_num($stats['max'], 2) }} / {{ nq_num($stats['min'], 2) }}</b>Tertinggi / Terendah</td>
            <td><b>{{ $stats['passed'] }}</b>Tuntas</td>
            <td><b>{{ $stats['failed'] }}</b>Di bawah KKM</td>
        </tr>
    </table>

    <table class="data">
        <thead>
        <tr>
            <th style="width:22px">No</th>
            <th>Nama Siswa</th>
            <th>NIS</th>
            @foreach($ta->components as $c)<th>{{ $c->name }}<br>({{ nq_num($c->weight) }}%)</th>@endforeach
            <th>Nilai Akhir</th>
            <th>Pred.</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        @foreach($matrix as $row)
            <tr>
                <td class="c">{{ $loop->iteration }}</td>
                <td>{{ $row['student']->name }}</td>
                <td class="c">{{ $row['student']->nis }}</td>
                @foreach($ta->components as $c)<td class="c">{{ nq_num($row['scores'][$c->id] ?? null, 2) }}</td>@endforeach
                <td class="c b">{{ nq_num($row['effective'], 2) }}</td>
                <td class="c">{{ $row['predicate'] ?? '-' }}</td>
                <td class="c {{ $row['passed'] === true ? 'ok' : ($row['passed'] === false ? 'no' : '') }}">{{ $row['passed'] === true ? 'Tuntas' : ($row['passed'] === false ? 'Remedial' : 'Belum lengkap') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <p class="meta" style="margin-top:8px">Nilai akhir = Σ(nilai komponen × bobot) ÷ 100; nilai remedial maksimal setara KKM. Predikat: A Sangat Baik, B Baik, C Cukup, D Perlu Bimbingan.</p>

    <table class="sign">
        <tr>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br><b>{{ setting('principal_name') ?: '..............................' }}</b><br>{{ setting('principal_nip') ? 'NIP '.setting('principal_nip') : '' }}</td>
            <td>{{ setting('school_city') ?: '..................' }}, {{ nq_date(now(), 'd F Y') }}<br>Guru Mata Pelajaran<br><br><br><br><b>{{ $ta->teacher->name }}</b><br>{{ $ta->teacher->nip ? 'NIP '.$ta->teacher->nip : '' }}</td>
        </tr>
    </table>
</body>
</html>
