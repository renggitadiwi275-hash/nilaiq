@extends('layouts.app')
@section('title', $student->name)
@section('page-title', 'Wali Kelas')

@section('content')
<x-page-head :title="$student->name" :sub="'NIS '.$student->nis.' · '.$classroom->name" :crumbs="['Siswa Kelas' => route('wali.students.index'), $student->name => null]">
    <a href="{{ route('wali.report-cards.edit', $student) }}" class="btn btn-primary"><x-icon name="file-text"/> Rapor</a>
</x-page-head>

<div class="stats">
    <x-stat icon="stat-bars" tone="orange" :value="$summary['average']" :decimals="1" label="Rata-rata Nilai"/>
    <x-stat icon="stat-check" tone="green" :value="$summary['passed']" label="Mapel Tuntas"/>
    <x-stat icon="stat-warn" tone="red" :value="$summary['failed']" label="Mapel Remedial"/>
    <x-stat icon="stat-rocket" tone="purple" :value="$tasks['progress']" suffix="%" label="Tugas Terkumpul"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="trending-up" title="Perkembangan Nilai"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'height' => 220, 'bubble' => true]) }}"></div>
    </div>
    <div class="card reveal">
        <x-card-head icon="star" title="Capaian Kompetensi"/>
        @foreach(['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'] as $key => $label)
            <div class="comp"><span class="comp-label">{{ $label }}</span><div class="progress"><span class="bar-{{ $key }}" data-progress="{{ $competencies[$key] ?? 0 }}"></span></div><span class="comp-value">{{ $competencies[$key] !== null ? nq_num($competencies[$key], 0).'%' : '–' }}</span></div>
        @endforeach
        <div class="badges mt-2">
            @foreach(collect($badges)->take(3) as $badge)<x-hexbadge :badge="$badge"/>@endforeach
        </div>
    </div>
</div>

<div class="dash-row thirds">
    <div class="card reveal">
        <x-card-head icon="clipboard" title="Nilai per Mata Pelajaran"/>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mapel</th><th class="num">KKM</th><th class="num">Nilai</th><th class="num">Pred.</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($rows as $row)
                    <tr><td class="strong">{{ $row['subject']->name }}</td><td class="num">{{ nq_num($row['kkm']) }}</td><td class="num final-cell">{{ nq_num($row['effective'], 2) }}</td><td class="num"><x-predicate :value="$row['predicate']"/></td><td><x-status-chip :passed="$row['passed']"/></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="card reveal">
        <x-card-head icon="message" title="Catatan Perkembangan">
            <a href="{{ route('wali.notes.index', ['siswa' => $student->id]) }}" class="card-link">Kelola <x-icon name="arrow-right"/></a>
        </x-card-head>
        @forelse($notes as $note)
            <div class="task mb-1" style="align-items:flex-start">
                <span class="task-icon tone-purple" style="width:38px;height:38px"><x-icon name="message"/></span>
                <div class="task-body"><div class="task-meta"><span class="chip chip-violet">{{ \App\Models\StudentNote::CATEGORIES[$note->category] }}</span> {{ nq_date($note->noted_on) }}</div><p style="font-weight:600;font-size:13.5px;margin-top:4px">{{ $note->note }}</p></div>
            </div>
        @empty
            <x-empty icon="message" title="Belum ada catatan"/>
        @endforelse
        <dl class="kv mt-2" style="grid-template-columns:120px 1fr">
            <dt>Orang tua</dt><dd>{{ $student->parent_name ?? '-' }}</dd>
            <dt>Kontak</dt><dd>{{ $student->parent_phone ?? '-' }}</dd>
            <dt>Alamat</dt><dd>{{ $student->address ?? '-' }}</dd>
        </dl>
    </div>
</div>
@endsection
