<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Siswa</title>
    @include('pdf._style')
</head>
<body>
    @include('pdf._kop')

    <h2>DAFTAR SISWA {{ $classroom ? 'KELAS '.mb_strtoupper($classroom->name) : 'SELURUH KELAS' }}</h2>
    <div class="meta">
        @if($classroom)
            {{ $classroom->studyProgram->name ?? '' }} · Wali kelas: <b>{{ $classroom->homeroomTeacher->name ?? '-' }}</b> ·
        @endif
        Jumlah: <b>{{ $students->count() }}</b> siswa
        (L: {{ $students->where('gender', 'L')->count() }}, P: {{ $students->where('gender', 'P')->count() }})
    </div>

    <table class="data">
        <thead>
        <tr><th style="width:22px">No</th><th>NIS</th><th>NISN</th><th>Nama Siswa</th><th>L/P</th><th>Kelas</th><th>Tempat, Tgl Lahir</th><th>Orang Tua</th><th>Status</th></tr>
        </thead>
        <tbody>
        @forelse($students as $s)
            <tr>
                <td class="c">{{ $loop->iteration }}</td>
                <td class="c">{{ $s->nis }}</td>
                <td class="c">{{ $s->nisn ?? '-' }}</td>
                <td>{{ $s->name }}</td>
                <td class="c">{{ $s->gender }}</td>
                <td class="c">{{ $s->classroom->name ?? '-' }}</td>
                <td>{{ $s->birth_place ?? '-' }}{{ $s->birth_date ? ', '.nq_date($s->birth_date, 'd-m-Y') : '' }}</td>
                <td>{{ $s->parent_name ?? '-' }}</td>
                <td class="c">{{ \App\Models\Student::STATUSES[$s->status] }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="c">Tidak ada data siswa.</td></tr>
        @endforelse
        </tbody>
    </table>

    <table class="sign">
        <tr>
            <td></td>
            <td>{{ setting('school_city') ?: '..................' }}, {{ nq_date(now(), 'd F Y') }}<br>Kepala Sekolah<br><br><br><br><b>{{ setting('principal_name') ?: '..............................' }}</b></td>
        </tr>
    </table>
</body>
</html>
