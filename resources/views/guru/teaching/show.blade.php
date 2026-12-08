@extends('layouts.app')
@section('title', $ta->subject->name.' '.$ta->classroom->name)
@section('page-title', 'Mengajar')

@section('content')
<x-page-head :title="$ta->subject->name.' · '.$ta->classroom->name" :sub="$ta->semester->label.' · KKM '.nq_num($ta->subject->kkm)" :crumbs="['Kelas & Mapel' => route('guru.teaching.index'), $ta->classroom->name => null]">
    <a href="{{ route('guru.grades.edit', $ta) }}" class="btn btn-primary"><x-icon name="clipboard"/> Input Nilai</a>
    <a href="{{ route('guru.recap.pdf', $ta) }}" class="btn btn-ghost" data-no-transition><x-icon name="download"/> PDF</a>
</x-page-head>

<div class="stats">
    <x-stat icon="stat-users" tone="purple" :value="$stats['students']" label="Siswa"/>
    <x-stat icon="stat-bars" tone="orange" :value="$stats['average']" :decimals="1" label="Rata-rata"/>
    <x-stat icon="stat-check" tone="green" :value="$stats['passed']" label="Tuntas"/>
    <x-stat icon="stat-warn" tone="red" :value="$stats['failed']" label="Perlu Remedial"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="sliders" title="Komponen & Bobot">
            <a href="{{ route('guru.components.index', $ta) }}" class="card-link">Atur <x-icon name="arrow-right"/></a>
        </x-card-head>
        @foreach($ta->components as $c)
            <div class="comp" style="grid-template-columns:120px 1fr 52px">
                <span class="comp-label">{{ $c->name }} <small class="muted">· {{ \App\Models\AssessmentComponent::ASPECTS[$c->aspect] }}</small></span>
                <div class="progress"><span class="bar-{{ $c->aspect }}" data-progress="{{ $c->weight }}"></span></div>
                <span class="comp-value">{{ nq_num($c->weight) }}%</span>
            </div>
        @endforeach
        @unless($ta->weightsValid())
            <div class="alert alert-warn mt-2"><x-icon name="alert-triangle"/> Total bobot {{ nq_num($ta->totalWeight()) }}% — harus tepat 100% agar nilai akhir dapat dihitung.</div>
        @endunless
    </div>
    <div class="card reveal">
        <x-card-head icon="sparkles" title="Aksi Cepat"/>
        <div class="grid cols-2">
            <a href="{{ route('guru.assignments.create', ['penugasan' => $ta->id]) }}" class="btn btn-soft"><x-icon name="plus"/> Buat Tugas</a>
            <a href="{{ route('guru.documents.index', ['penugasan' => $ta->id]) }}" class="btn btn-soft"><x-icon name="upload"/> Dokumen</a>
            <a href="{{ route('guru.analysis.show', $ta) }}" class="btn btn-soft"><x-icon name="bar-chart"/> Analisis</a>
            <a href="{{ route('guru.remedials.index', ['penugasan' => $ta->id]) }}" class="btn btn-soft"><x-icon name="calendar-check"/> Remedial</a>
        </div>
        <h4 class="mt-3 mb-1" style="font-size:14px">Tugas terbaru</h4>
        @forelse($assignments as $a)
            <a href="{{ route('guru.assignments.show', $a) }}" class="flex between" style="padding:7px 0;border-bottom:1px dashed var(--border)">
                <span class="strong" style="font-size:13.5px">{{ $a->title }}</span>
                <span class="chip">{{ $a->submissions_count }}/{{ $stats['students'] }}</span>
            </a>
        @empty
            <p class="muted">Belum ada tugas.</p>
        @endforelse
    </div>
</div>

<div class="card reveal">
    <x-card-head icon="clipboard" title="Nilai Siswa" sub="Nilai akhir & ketuntasan dihitung otomatis dari komponen berbobot">
        <a href="{{ route('guru.recap.show', $ta) }}" class="card-link">Rekap lengkap <x-icon name="arrow-right"/></a>
    </x-card-head>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Siswa</th>@foreach($ta->components as $c)<th class="num">{{ $c->name }}<br><small>{{ nq_num($c->weight) }}%</small></th>@endforeach<th class="num">Nilai Akhir</th><th class="num">Predikat</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($matrix as $row)
                <tr>
                    <td><div class="who"><x-avatar :name="$row['student']->name" :src="$row['student']->photo_url" :size="34"/><strong>{{ $row['student']->name }}</strong></div></td>
                    @foreach($ta->components as $c)<td class="num">{{ nq_num($row['scores'][$c->id] ?? null, 2) }}</td>@endforeach
                    <td class="num final-cell">{{ nq_num($row['effective'], 2) }}</td>
                    <td class="num"><x-predicate :value="$row['predicate']"/></td>
                    <td><x-status-chip :passed="$row['passed']"/></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
