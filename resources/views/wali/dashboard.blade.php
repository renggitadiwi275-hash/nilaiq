@extends('layouts.app')
@section('title', 'Beranda Wali Kelas')

@section('content')
@include('partials.hero', [
    'title' => 'Halo, '.auth()->user()->first_name.'!',
    'subtitle' => 'Pantau perkembangan kelas '.$classroom->name.' dan dampingi setiap siswa menuju ketuntasan.',
    'chips' => array_values(array_filter([
        ['text' => 'Wali Kelas '.$classroom->name, 'icon' => 'users'],
        $semester ? ['text' => $semester->label, 'icon' => 'calendar', 'class' => 'chip-violet'] : null,
    ])),
])

<div class="stats">
    <x-stat icon="stat-users" tone="purple" :value="$stats['students']" label="Siswa Kelas"/>
    <x-stat icon="stat-bars" tone="orange" :value="$stats['average']" :decimals="1" label="Rata-rata Kelas"/>
    <x-stat icon="stat-check" tone="green" :value="$stats['pass_rate']" :decimals="1" suffix="%" label="Ketuntasan"/>
    <x-stat icon="stat-warn" tone="red" :value="$stats['need_remedial']" label="Siswa Perlu Remedial"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="bar-chart" title="Rata-rata per Mata Pelajaran">
            <a href="{{ route('wali.monitoring') }}" class="card-link">Monitoring <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="chart" data-chart="{{ nq_json(['type' => 'bar', 'labels' => $subjectChart['labels'], 'names' => $subjectChart['names'], 'values' => $subjectChart['values'], 'max' => 100, 'height' => 250, 'rotate' => count($subjectChart['labels']) > 7]) }}"></div>
    </div>
    <div class="card reveal">
        <x-card-head icon="star" title="Capaian Kompetensi Kelas"/>
        @foreach(['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'] as $key => $label)
            <div class="comp"><span class="comp-label">{{ $label }}</span><div class="progress"><span class="bar-{{ $key }}" data-progress="{{ $competencies[$key] ?? 0 }}"></span></div><span class="comp-value">{{ $competencies[$key] !== null ? nq_num($competencies[$key], 0).'%' : '–' }}</span></div>
        @endforeach
        <h4 class="mt-2 mb-1" style="font-size:14px">Status rapor</h4>
        <div class="mini-stats">
            <div class="mini-stat"><strong>{{ $stats['students'] - ($reportCounts['diperiksa'] ?? 0) - ($reportCounts['divalidasi'] ?? 0) }}</strong><span>Draf</span></div>
            <div class="mini-stat"><strong>{{ $reportCounts['diperiksa'] ?? 0 }}</strong><span>Diperiksa</span></div>
            <div class="mini-stat"><strong>{{ $reportCounts['divalidasi'] ?? 0 }}</strong><span>Tervalidasi</span></div>
        </div>
    </div>
</div>

<div class="dash-row even">
    <div class="card reveal">
        <x-card-head icon="trophy" title="Peringkat Rata-rata"/>
        @forelse($ranking as $item)
            <a href="{{ route('wali.students.show', $item['student']) }}" class="rank">
                <span class="pos">{{ $loop->iteration }}</span>
                <x-avatar :name="$item['student']->name" :src="$item['student']->photo_url" :size="38"/>
                <strong class="grow">{{ $item['student']->name }}</strong>
                <b>{{ nq_num($item['summary']['average']) }}</b>
            </a>
        @empty
            <x-empty icon="trophy" title="Belum ada nilai"/>
        @endforelse
    </div>
    <div class="card reveal">
        <x-card-head icon="alert-triangle" title="Perlu Perhatian" sub="Siswa dengan mapel di bawah KKM">
            <a href="{{ route('wali.completeness', ['status' => 'remedial']) }}" class="card-link">Detail <x-icon name="arrow-right"/></a>
        </x-card-head>
        @forelse($attention as $item)
            <a href="{{ route('wali.students.show', $item['student']) }}" class="rank">
                <x-avatar :name="$item['student']->name" :src="$item['student']->photo_url" :size="38"/>
                <strong class="grow">{{ $item['student']->name }}</strong>
                <span class="chip chip-danger">{{ $item['summary']['failed'] }} mapel</span>
            </a>
        @empty
            <x-empty icon="check-circle" title="Semua siswa tuntas" text="Tidak ada nilai di bawah KKM."/>
        @endforelse
    </div>
</div>

<div class="card reveal">
    <x-card-head icon="trending-up" title="Perkembangan Nilai Kelas" :sub="count($trend['labels']).' bulan terakhir'"/>
    <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'height' => 220, 'bubble' => true]) }}"></div>
</div>
@endsection
