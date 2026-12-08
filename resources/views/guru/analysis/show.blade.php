@extends('layouts.app')
@section('title', 'Analisis '.$ta->subject->name)
@section('page-title', 'Mengajar')

@section('content')
<x-page-head :title="'Analisis · '.$ta->subject->name" :sub="$ta->classroom->name.' · '.$ta->semester->label.' · KKM '.nq_num($ta->subject->kkm)" :crumbs="['Analisis' => route('guru.analysis.index'), $ta->classroom->name => null]">
    <a href="{{ route('guru.remedials.index', ['penugasan' => $ta->id]) }}" class="btn btn-soft"><x-icon name="calendar-check"/> Remedial</a>
</x-page-head>

<div class="stats">
    <x-stat icon="stat-bars" tone="orange" :value="$stats['average']" :decimals="1" label="Rata-rata"/>
    <x-stat icon="stat-rocket" tone="purple" :value="$stats['max']" :decimals="1" label="Nilai tertinggi"/>
    <x-stat icon="stat-warn" tone="red" :value="$stats['min']" :decimals="1" label="Nilai terendah"/>
    <x-stat icon="stat-check" tone="green" :value="$stats['pass_rate']" :decimals="1" suffix="%" label="Ketuntasan"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="bar-chart" title="Distribusi Nilai Akhir" :sub="$stats['graded'].' dari '.$stats['students'].' siswa memiliki nilai lengkap'"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'bar', 'labels' => $distribution['labels'], 'values' => $distribution['values'], 'integer' => true, 'height' => 240]) }}"></div>
    </div>
    <div class="card reveal">
        <x-card-head icon="pie-chart" title="Ketuntasan & Predikat"/>
        <div class="chart" style="min-height:180px" data-chart="{{ nq_json(['type' => 'donut', 'values' => [$stats['passed'], $stats['failed'], $stats['students'] - $stats['graded']], 'labels' => ['Tuntas', 'Remedial', 'Belum lengkap'], 'colors' => ['#22c55e', '#f43f5e', '#94a3b8'], 'centerLabel' => 'tuntas']) }}"></div>
        <div class="flex flex-wrap mt-2">
            @foreach($stats['predicates'] as $p => $n)
                <span class="chip"><x-predicate :value="$p"/> {{ \App\Services\GradeService::PREDICATE_LABELS[$p] }}: <b>{{ $n }}</b></span>
            @endforeach
        </div>
    </div>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="sliders" title="Rata-rata per Komponen"/>
        @foreach($componentAverages as $c)
            <div class="comp" style="grid-template-columns:130px 1fr 52px">
                <span class="comp-label">{{ $c['name'] }} <small class="muted">{{ nq_num($c['weight']) }}%</small></span>
                <div class="progress"><span class="bar-{{ $c['aspect'] }}" data-progress="{{ $c['average'] ?? 0 }}"></span></div>
                <span class="comp-value">{{ nq_num($c['average']) }}</span>
            </div>
        @endforeach
        <h4 class="mt-3 mb-1" style="font-size:14px">Capaian kompetensi kelas</h4>
        @foreach(['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'] as $k => $label)
            <div class="comp"><span class="comp-label">{{ $label }}</span><div class="progress"><span class="bar-{{ $k }}" data-progress="{{ $competencies[$k] ?? 0 }}"></span></div><span class="comp-value">{{ $competencies[$k] !== null ? nq_num($competencies[$k], 0).'%' : '–' }}</span></div>
        @endforeach
    </div>
    <div class="card reveal">
        <x-card-head icon="trending-up" title="Tren Nilai per Bulan"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'height' => 220, 'bubble' => true]) }}"></div>
    </div>
</div>

<div class="dash-row even">
    <div class="card reveal">
        <x-card-head icon="trophy" title="5 Nilai Tertinggi"/>
        @forelse($top as $row)
            <div class="rank"><span class="pos">{{ $loop->iteration }}</span><x-avatar :name="$row['student']->name" :src="$row['student']->photo_url" :size="36"/><strong class="grow">{{ $row['student']->name }}</strong><x-predicate :value="$row['predicate']"/><b>{{ nq_num($row['effective'], 2) }}</b></div>
        @empty
            <x-empty icon="trophy" title="Belum ada nilai lengkap"/>
        @endforelse
    </div>
    <div class="card reveal">
        <x-card-head icon="alert-triangle" title="Perlu Perhatian"/>
        @forelse($bottom as $row)
            <div class="rank"><x-avatar :name="$row['student']->name" :src="$row['student']->photo_url" :size="36"/><strong class="grow">{{ $row['student']->name }}</strong><x-status-chip :passed="$row['passed']"/><b>{{ nq_num($row['effective'], 2) }}</b></div>
        @empty
            <x-empty icon="check-circle" title="Belum ada data"/>
        @endforelse
    </div>
</div>
@endsection
