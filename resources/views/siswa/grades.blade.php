@extends('layouts.app')
@section('title', 'Nilai Saya')
@section('page-title', 'Nilai Saya')

@section('content')
<x-page-head title="Nilai Saya" :sub="($semester?->label ?? '-').' · '.($student->classroom->name ?? '')"/>

<div class="stats">
    <x-stat icon="stat-bars" tone="orange" :value="$summary['average']" :decimals="1" label="Rata-rata Nilai"/>
    <x-stat icon="stat-check" tone="green" :value="$summary['passed']" label="Mapel Tuntas"/>
    <x-stat icon="stat-warn" tone="red" :value="$summary['failed']" label="Mapel Remedial"/>
    <x-stat icon="stat-book" tone="purple" :value="$summary['total']" label="Total Mapel"/>
</div>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari mata pelajaran…"></div>
    <select name="semester" class="select" data-autosubmit>
        @foreach($semesters as $s)<option value="{{ $s->id }}" @selected($semester?->id === $s->id)>{{ $s->label }}</option>@endforeach
    </select>
    <select name="status" class="select" data-autosubmit>
        <option value="">Semua status</option>
        <option value="tuntas" @selected(request('status') === 'tuntas')>Tuntas</option>
        <option value="remedial" @selected(request('status') === 'remedial')>Remedial</option>
        <option value="belum" @selected(request('status') === 'belum')>Belum lengkap</option>
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="grid">
    @forelse($rows as $row)
        <details class="card reveal" style="padding:0" @if($loop->first) open @endif>
            <summary class="flex" style="padding:16px 20px;cursor:pointer;list-style:none">
                <x-subject-icon :subject="$row['subject']"/>
                <div class="grow">
                    <div class="card-title">{{ $row['subject']->name }}</div>
                    <div class="card-sub">{{ $row['assignment']->teacher->name ?? '-' }} · KKM {{ nq_num($row['kkm']) }} · {{ $row['filled'] }}/{{ $row['component_count'] }} komponen dinilai</div>
                </div>
                <div class="text-right" style="min-width:90px">
                    <div class="stat-value" style="font-size:24px">{{ nq_num($row['effective'], 2) }}</div>
                    <small class="muted strong">Nilai akhir</small>
                </div>
                <x-predicate :value="$row['predicate']"/>
                <span class="hide-sm"><x-status-chip :passed="$row['passed']"/></span>
                <x-icon name="chevron-down" class="chev"/>
            </summary>
            <div style="padding:0 20px 18px">
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Komponen</th><th>Aspek</th><th class="num">Bobot</th><th class="num">Nilai</th><th style="min-width:160px">Capaian</th><th>Tanggal</th></tr></thead>
                        <tbody>
                        @foreach($row['assignment']->components as $c)
                            @php($score = $row['scores'][$c->id] ?? null)
                            <tr>
                                <td class="strong">{{ $c->name }}</td>
                                <td><span class="chip chip-violet">{{ \App\Models\AssessmentComponent::ASPECTS[$c->aspect] }}</span></td>
                                <td class="num">{{ nq_num($c->weight) }}%</td>
                                <td class="num strong">{{ $score !== null ? nq_num($score, 2) : 'Belum dinilai' }}</td>
                                <td><div class="progress sm"><span class="{{ $score !== null && $score < $row['kkm'] ? 'bar-red' : 'bar-'.$c->aspect }}" data-progress="{{ $score ?? 0 }}"></span></div></td>
                                <td>{{ nq_date($c->assessed_on) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($row['remedial'])
                    <div class="alert alert-info mt-2"><x-icon name="calendar-check"/> Remedial {{ $row['remedial']->status === 'selesai' ? 'selesai dengan nilai '.nq_num($row['remedial']->remedial_score) : 'dijadwalkan '.nq_date($row['remedial']->scheduled_at, 'd M Y, H:i') }}. Nilai awal {{ nq_num($row['final'], 2) }}.</div>
                @endif
            </div>
        </details>
    @empty
        <div class="card"><x-empty icon="clipboard" title="Belum ada nilai" text="Nilai akan muncul setelah guru menginputnya."/></div>
    @endforelse
</div>
@endsection
