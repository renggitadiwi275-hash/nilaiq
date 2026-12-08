@extends('layouts.app')
@section('title', 'Monitoring Nilai')
@section('page-title', 'Wali Kelas')

@section('content')
<x-page-head title="Monitoring Perkembangan Nilai" :sub="'Kelas '.$classroom->name.' · '.($semester?->label ?? '')">
    <a href="{{ route('wali.recap.pdf') }}" class="btn btn-ghost" data-preview="Rekap hasil belajar kelas" data-no-transition><x-icon name="eye"/> Pratinjau</a>
    <a href="{{ route('wali.recap.pdf') }}" class="btn btn-primary" data-no-transition><x-icon name="download"/> Rekap PDF</a>
</x-page-head>

<div class="card reveal mb-3">
    <x-card-head icon="trending-up" title="Tren Rata-rata Kelas per Bulan"/>
    <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'height' => 210, 'bubble' => true]) }}"></div>
</div>

<div class="card reveal">
    <x-card-head icon="grid" title="Matriks Nilai Akhir" sub="Sel merah = di bawah KKM; nilai sudah memperhitungkan remedial">
        <form method="GET" class="flex"><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari siswa…" style="max-width:200px"><button class="btn btn-soft btn-icon" type="submit"><x-icon name="search"/></button></form>
    </x-card-head>
    <div class="table-wrap" style="max-height:70vh">
        <table class="table matrix">
            <thead>
            <tr>
                <th>Siswa</th>
                @foreach($result['assignments'] as $ta)<th class="num" title="{{ $ta->subject->name }} (KKM {{ nq_num($ta->subject->kkm) }})">{{ $ta->subject->code }}</th>@endforeach
                <th class="num">Rata-rata</th><th class="num">Tuntas</th>
            </tr>
            </thead>
            <tbody>
            @forelse($students as $s)
                <tr>
                    <td><a href="{{ route('wali.students.show', $s) }}" class="strong">{{ $s->name }}</a></td>
                    @foreach($result['assignments'] as $ta)
                        @php($cell = $result['cells'][$s->id][$ta->id])
                        <td class="mcell {{ $cell['passed'] === true ? 'ok' : ($cell['passed'] === false ? 'no' : '') }}">{{ nq_num($cell['effective']) }}</td>
                    @endforeach
                    <td class="num final-cell">{{ nq_num($result['summaries'][$s->id]['average']) }}</td>
                    <td class="num">{{ $result['summaries'][$s->id]['passed'] }}/{{ $result['summaries'][$s->id]['total'] }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $result['assignments']->count() + 3 }}"><x-empty icon="users" title="Tidak ada siswa"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="legend">
        @foreach($result['assignments'] as $ta)<span><b>{{ $ta->subject->code }}</b> {{ $ta->subject->name }}</span>@endforeach
    </div>
</div>
@endsection
