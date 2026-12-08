@extends('layouts.app')
@section('title', 'Analisis Hasil Belajar')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Analisis Hasil Belajar" sub="Bandingkan rata-rata dan ketuntasan antar kelas & mapel yang Anda ampu."/>

<div class="card reveal mb-3">
    <x-card-head icon="bar-chart" title="Rata-rata & Ketuntasan per Penugasan"/>
    <div class="chart" data-chart="{{ nq_json(['type' => 'bar', 'labels' => $chart['labels'], 'series' => [['name' => 'Rata-rata', 'values' => $chart['average']], ['name' => 'Ketuntasan %', 'values' => $chart['pass']]], 'max' => 100, 'height' => 260]) }}"></div>
    <div class="legend"><span><i style="background:var(--chart-bar-b)"></i>Rata-rata nilai</span><span><i style="background:var(--chart-alt-b)"></i>Ketuntasan (%)</span></div>
</div>

<div class="grid cols-3">
    @forelse($items as $item)
        @php($ta = $item['ta'])
        <a href="{{ route('guru.analysis.show', $ta) }}" class="card hoverable reveal ta-card">
            <div class="ta-top">
                <x-subject-icon :subject="$ta->subject"/>
                <div class="grow"><h3>{{ $ta->subject->name }}</h3><span class="muted strong">{{ $ta->classroom->name }}</span></div>
                <x-icon name="chevron-right" class="chev"/>
            </div>
            <div class="mini-stats">
                <div class="mini-stat"><strong>{{ nq_num($item['stats']['average']) }}</strong><span>Rata-rata</span></div>
                <div class="mini-stat"><strong>{{ nq_num($item['stats']['max']) }}</strong><span>Tertinggi</span></div>
                <div class="mini-stat"><strong>{{ nq_num($item['stats']['min']) }}</strong><span>Terendah</span></div>
            </div>
            <div class="flex"><div class="progress grow"><span class="bar-green" data-progress="{{ $item['stats']['pass_rate'] ?? 0 }}"></span></div><b>{{ $item['stats']['pass_rate'] !== null ? nq_num($item['stats']['pass_rate']).'%' : '–' }}</b></div>
        </a>
    @empty
        <div class="card span-all"><x-empty icon="bar-chart" title="Belum ada data untuk dianalisis"/></div>
    @endforelse
</div>
@endsection
