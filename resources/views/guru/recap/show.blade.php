@extends('layouts.app')
@section('title', 'Rekap '.$ta->subject->name)
@section('page-title', 'Mengajar')

@section('content')
<x-page-head :title="'Rekap Nilai · '.$ta->subject->name" :sub="$ta->classroom->name.' · '.$ta->semester->label" :crumbs="['Rekap Nilai' => route('guru.recap.index'), $ta->classroom->name => null]">
    <a href="{{ route('guru.recap.pdf', $ta) }}" class="btn btn-ghost" data-preview="Rekap nilai {{ $ta->subject->name }} · {{ $ta->classroom->name }}" data-no-transition><x-icon name="eye"/> Pratinjau</a>
    <a href="{{ route('guru.recap.pdf', $ta) }}" class="btn btn-primary" data-no-transition><x-icon name="download"/> Unduh PDF</a>
</x-page-head>

<div class="stats">
    <x-stat icon="stat-users" tone="purple" :value="$stats['students']" label="Siswa"/>
    <x-stat icon="stat-bars" tone="orange" :value="$stats['average']" :decimals="1" label="Rata-rata"/>
    <x-stat icon="stat-check" tone="green" :value="$stats['passed']" label="Tuntas"/>
    <x-stat icon="stat-warn" tone="red" :value="$stats['failed']" label="Remedial"/>
</div>

<div class="card reveal">
    <x-card-head icon="clipboard" title="Rekapitulasi">
        <input type="search" class="input" placeholder="Cari siswa…" data-filter-rows="#recap-table" style="max-width:220px">
    </x-card-head>
    <div class="table-wrap">
        <table class="table" id="recap-table">
            <thead><tr><th>#</th><th>Siswa</th><th>NIS</th>@foreach($ta->components as $c)<th class="num">{{ $c->name }}<br><small>{{ nq_num($c->weight) }}%</small></th>@endforeach<th class="num">Akhir</th><th class="num">Pred.</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($matrix as $row)
                <tr>
                    <td class="muted">{{ $loop->iteration }}</td>
                    <td class="strong">{{ $row['student']->name }}</td>
                    <td>{{ $row['student']->nis }}</td>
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
