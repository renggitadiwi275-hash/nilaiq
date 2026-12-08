@extends('layouts.app')
@section('title', 'Progress Belajar')
@section('page-title', 'Progress Belajar')

@section('content')
<x-page-head title="Progress Belajar" :sub="'Perkembangan nilai, kompetensi, dan tugas · '.($semester?->label ?? '')"/>

<div class="stats">
    <x-stat icon="stat-rocket" tone="purple" :value="$tasks['progress']" suffix="%" label="Tugas terkumpul"/>
    <x-stat icon="stat-check" tone="green" :value="$tasks['done']" label="Tugas selesai"/>
    <x-stat icon="stat-warn" tone="red" :value="$tasks['overdue']" label="Terlewat"/>
    <x-stat icon="stat-bars" tone="orange" :value="$summary['average']" :decimals="1" label="Rata-rata nilai"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="trending-up" title="Perkembangan Nilai Bulanan" sub="Rata-rata seluruh komponen penilaian per bulan"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'height' => 260, 'bubble' => true]) }}"></div>
    </div>
    <div class="card reveal">
        <x-card-head icon="star" title="Capaian Kompetensi"/>
        @foreach(['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'] as $key => $label)
            <div class="comp"><span class="comp-label">{{ $label }}</span><div class="progress"><span class="bar-{{ $key }}" data-progress="{{ $competencies[$key] ?? 0 }}"></span></div><span class="comp-value">{{ $competencies[$key] !== null ? nq_num($competencies[$key], 0).'%' : '–' }}</span></div>
        @endforeach
        <div class="mini-stats mt-2">
            <div class="mini-stat"><strong>{{ $tasks['on_time'] }}</strong><span>Tepat waktu</span></div>
            <div class="mini-stat"><strong>{{ $tasks['graded'] }}</strong><span>Tugas dinilai</span></div>
        </div>
    </div>
</div>

<div class="card reveal">
    <x-card-head icon="bar-chart" title="Nilai Akhir per Mata Pelajaran" sub="Batang merah menandakan nilai di bawah KKM"/>
    <div class="chart" data-chart="{{ nq_json(['type' => 'hbar', 'labels' => $rows->map(fn ($r) => $r['subject']->name)->values(), 'values' => $rows->map(fn ($r) => $r['effective'] ?? 0)->values(), 'kkm' => $rows->first()['kkm'] ?? 75, 'max' => 100]) }}"></div>
</div>
@endsection
