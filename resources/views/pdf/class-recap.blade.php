<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Nilai Kelas {{ $classroom->name }}</title>
    @include('pdf._style')
</head>
<body>
    @include('pdf._kop')

    <h2>REKAP HASIL BELAJAR & KETUNTASAN KELAS {{ mb_strtoupper($classroom->name) }}</h2>
    <div class="meta">
        {{ $classroom->studyProgram->name ?? '' }} · {{ $semester->label }} · Wali kelas: <b>{{ $classroom->homeroomTeacher->name ?? '-' }}</b>
    </div>

    @php($all = collect($result['summaries']))
    <table class="summary">
        <tr>
            <td><b>{{ $result['students']->count() }}</b>Siswa</td>
            <td><b>{{ $result['assignments']->count() }}</b>Mata pelajaran</td>
            <td><b>{{ nq_num($all->pluck('average')->filter(fn ($v) => $v !== null)->avg(), 2) }}</b>Rata-rata kelas</td>
            <td><b>{{ $all->filter(fn ($s) => $s['failed'] === 0 && $s['complete'] > 0)->count() }}</b>Tuntas semua mapel</td>
            <td><b>{{ $all->filter(fn ($s) => $s['failed'] > 0)->count() }}</b>Perlu remedial</td>
        </tr>
    </table>

    <table class="data">
        <thead>
        <tr>
            <th style="width:20px">No</th>
            <th>Nama Siswa</th>
            @foreach($result['assignments'] as $ta)<th>{{ $ta->subject->code }}</th>@endforeach
            <th>Rata-rata</th>
            <th>Tuntas</th>
            <th>Rank</th>
        </tr>
        </thead>
        <tbody>
        @php($ranks = $all->filter(fn ($s) => $s['average'] !== null)->sortByDesc('average')->keys()->flip())
        @foreach($result['students'] as $student)
            @php($sum = $result['summaries'][$student->id])
            <tr>
                <td class="c">{{ $loop->iteration }}</td>
                <td>{{ $student->name }}</td>
                @foreach($result['assignments'] as $ta)
                    @php($cell = $result['cells'][$student->id][$ta->id])
                    <td class="c {{ $cell['passed'] === false ? 'no' : '' }}">{{ nq_num($cell['effective'], 0) }}</td>
                @endforeach
                <td class="c b">{{ nq_num($sum['average'], 2) }}</td>
                <td class="c">{{ $sum['passed'] }}/{{ $sum['total'] }}</td>
                <td class="c">{{ isset($ranks[$student->id]) ? $ranks[$student->id] + 1 : '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <p class="meta" style="margin-top:8px">
        Keterangan kode:
        @foreach($result['assignments'] as $ta){{ $ta->subject->code }} = {{ $ta->subject->name }} (KKM {{ nq_num($ta->subject->kkm) }}){{ $loop->last ? '.' : '; ' }}@endforeach
        Angka merah = di bawah KKM.
    </p>

    <table class="sign">
        <tr>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br><b>{{ setting('principal_name') ?: '..............................' }}</b></td>
            <td>{{ setting('school_city') ?: '..................' }}, {{ nq_date(now(), 'd F Y') }}<br>Wali Kelas<br><br><br><br><b>{{ $classroom->homeroomTeacher->name ?? '..............................' }}</b></td>
        </tr>
    </table>
</body>
</html>
