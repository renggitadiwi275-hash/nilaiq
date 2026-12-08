@extends('layouts.app')
@section('title', 'Ketuntasan')
@section('page-title', 'Wali Kelas')

@section('content')
<x-page-head title="Analisis Ketuntasan Belajar" :sub="'Kelas '.$classroom->name">
    <a href="{{ route('wali.recap.pdf') }}" class="btn btn-ghost" data-preview="Rekap hasil belajar kelas" data-no-transition><x-icon name="eye"/> Pratinjau</a>
    <a href="{{ route('wali.recap.pdf') }}" class="btn btn-primary" data-no-transition><x-icon name="download"/> Rekap PDF</a>
</x-page-head>

<div class="stats cols-3">
    <x-stat icon="stat-check" tone="green" :value="$overall['tuntas']" label="Siswa tuntas semua mapel"/>
    <x-stat icon="stat-warn" tone="red" :value="$overall['remedial']" label="Siswa perlu remedial"/>
    <x-stat icon="stat-file" tone="purple" :value="$overall['belum']" label="Nilai belum lengkap"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="bar-chart" title="Ketuntasan per Mata Pelajaran"/>
        @forelse($subjects as $s)
            <div class="comp" style="grid-template-columns:minmax(120px,210px) 1fr 110px">
                <span class="comp-label" title="{{ $s['ta']->subject->name }}" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $s['ta']->subject->name }}</span>
                <div class="progress"><span class="{{ ($s['rate'] ?? 0) >= 75 ? 'bar-green' : 'bar-red' }}" data-progress="{{ $s['rate'] ?? 0 }}"></span></div>
                <span class="comp-value">{{ $s['rate'] !== null ? nq_num($s['rate']).'%' : '–' }} <small class="muted">({{ $s['passed'] }}/{{ $s['graded'] }})</small></span>
            </div>
        @empty
            <x-empty icon="bar-chart" title="Belum ada mapel"/>
        @endforelse
    </div>
    <div class="card reveal">
        <x-card-head icon="pie-chart" title="Komposisi Siswa"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'donut', 'values' => [$overall['tuntas'], $overall['remedial'], $overall['belum']], 'labels' => ['Tuntas semua', 'Perlu remedial', 'Belum lengkap'], 'colors' => ['#22c55e', '#f43f5e', '#94a3b8'], 'centerLabel' => 'tuntas']) }}"></div>
    </div>
</div>

<div class="card reveal">
    <x-card-head icon="users" title="Status Ketuntasan Siswa">
        <div class="tabs">
            <a href="{{ route('wali.completeness') }}" class="tab {{ request('status') ? '' : 'active' }}">Semua</a>
            <a href="{{ route('wali.completeness', ['status' => 'tuntas']) }}" class="tab {{ request('status') === 'tuntas' ? 'active' : '' }}">Tuntas</a>
            <a href="{{ route('wali.completeness', ['status' => 'remedial']) }}" class="tab {{ request('status') === 'remedial' ? 'active' : '' }}">Remedial</a>
        </div>
    </x-card-head>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Siswa</th><th class="num">Rata-rata</th><th class="num">Tuntas</th><th class="num">Remedial</th><th>Mapel di bawah KKM</th></tr></thead>
            <tbody>
            @forelse($students as $st)
                @php($sum = $result['summaries'][$st->id])
                <tr>
                    <td><a href="{{ route('wali.students.show', $st) }}" class="strong">{{ $st->name }}</a></td>
                    <td class="num strong">{{ nq_num($sum['average']) }}</td>
                    <td class="num cell-pass">{{ $sum['passed'] }}</td>
                    <td class="num {{ $sum['failed'] ? 'cell-fail' : '' }}">{{ $sum['failed'] }}</td>
                    <td>
                        @foreach($result['cells'][$st->id] as $cell)
                            @if($cell['passed'] === false)<span class="chip chip-danger">{{ $cell['subject']->code }} {{ nq_num($cell['effective']) }}</span>@endif
                        @endforeach
                        @if($sum['failed'] === 0)<span class="chip chip-success"><x-icon name="check"/> Tuntas</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="users" title="Tidak ada siswa pada filter ini"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
