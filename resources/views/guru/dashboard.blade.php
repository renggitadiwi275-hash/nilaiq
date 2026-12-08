@extends('layouts.app')
@section('title', 'Beranda Guru')

@section('content')
@include('partials.hero', [
    'title' => 'Halo, '.auth()->user()->first_name.'!',
    'subtitle' => 'Pantau hasil belajar kelas yang Anda ajar dan bantu setiap siswa bertumbuh.',
    'chips' => array_values(array_filter([
        $semester ? ['text' => $semester->label, 'icon' => 'calendar'] : null,
        ['text' => $stats['subjects'].' penugasan mengajar', 'icon' => 'layers', 'class' => 'chip-violet'],
    ])),
])

<div class="stats">
    <x-stat icon="stat-layers" tone="orange" :value="$stats['classes']" label="Kelas Diajar"/>
    <x-stat icon="stat-users" tone="purple" :value="$stats['students']" label="Siswa"/>
    <x-stat icon="stat-bars" tone="pink" :value="$stats['average']" :decimals="1" label="Rata-rata Nilai"/>
    <x-stat icon="stat-check" tone="green" :value="$stats['pass_rate']" :decimals="1" suffix="%" label="Ketuntasan"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="bar-chart" title="Distribusi Nilai Akhir" sub="Seluruh kelas & mapel yang Anda ampu"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'bar', 'labels' => $distribution['labels'], 'values' => $distribution['values'], 'integer' => true, 'height' => 230]) }}"></div>
    </div>
    <div class="card reveal">
        <x-card-head icon="star" title="Capaian Kompetensi Kelas"/>
        @foreach(['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'] as $key => $label)
            <div class="comp"><span class="comp-label">{{ $label }}</span><div class="progress"><span class="bar-{{ $key }}" data-progress="{{ $competencies[$key] ?? 0 }}"></span></div><span class="comp-value">{{ $competencies[$key] !== null ? nq_num($competencies[$key], 0).'%' : '–' }}</span></div>
        @endforeach
        <div class="mini-stats mt-2">
            <div class="mini-stat"><strong>{{ $stats['remedial'] }}</strong><span>Nilai di bawah KKM</span></div>
            <div class="mini-stat"><strong>{{ $pendingCount }}</strong><span>Tugas perlu dinilai</span></div>
        </div>
    </div>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="clipboard-list" title="Kelas & Mapel Saya">
            <a href="{{ route('guru.teaching.index') }}" class="card-link">Lihat Semua <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="task-list">
            @forelse($cards as $card)
                @php($ta = $card['ta'])
                <a href="{{ route('guru.teaching.show', $ta) }}" class="task">
                    <x-subject-icon :subject="$ta->subject"/>
                    <div class="task-body">
                        <div class="task-title">{{ $ta->subject->name }} — {{ $ta->classroom->name }}</div>
                        <div class="task-meta">
                            <span>Rata-rata <b>{{ nq_num($card['stats']['average']) }}</b></span> ·
                            <span>Tuntas <b>{{ $card['stats']['pass_rate'] !== null ? nq_num($card['stats']['pass_rate']).'%' : '–' }}</b></span> ·
                            @if($ta->weightsValid())<span class="chip chip-success">Bobot 100%</span>@else<span class="chip chip-danger">Bobot {{ nq_num($ta->totalWeight()) }}%</span>@endif
                        </div>
                    </div>
                    <x-icon name="chevron-right" class="chev"/>
                </a>
            @empty
                <x-empty icon="layers" title="Belum ada kelas & mapel yang disetujui" text="Ajukan mata pelajaran dan kelas yang Anda ajar; setelah admin menyetujui, kelas akan muncul di sini.">
                    <a href="{{ route('guru.applications.index') }}" class="btn btn-primary mt-2"><x-icon name="send"/> Ajukan mapel & kelas</a>
                </x-empty>
            @endforelse
        </div>
    </div>
    <div class="card reveal">
        <x-card-head icon="check-square" title="Pengumpulan Terbaru" :sub="$pendingCount.' menunggu penilaian'">
            <a href="{{ route('guru.assignments.index') }}" class="card-link">Tugas <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="task-list">
            @forelse($pending as $sub)
                <a href="{{ route('guru.assignments.show', $sub->assignment) }}" class="task">
                    <x-avatar :name="$sub->student->name" :src="$sub->student->photo_url" :size="42"/>
                    <div class="task-body">
                        <div class="task-title">{{ $sub->student->name }}</div>
                        <div class="task-meta">{{ $sub->assignment->title }} · {{ $sub->submitted_at->diffForHumans() }}</div>
                    </div>
                    <x-icon name="chevron-right" class="chev"/>
                </a>
            @empty
                <x-empty icon="check-circle" title="Semua pengumpulan sudah dinilai"/>
            @endforelse
        </div>
        @if($upcoming->isNotEmpty())
            <h4 class="mt-2 mb-1" style="font-size:14px">Tenggat terdekat</h4>
            @foreach($upcoming as $a)
                <div class="flex between" style="padding:6px 0;border-bottom:1px dashed var(--border)">
                    <span class="strong" style="font-size:13.5px">{{ $a->title }} <small class="muted">· {{ $a->teachingAssignment->classroom->name }}</small></span>
                    <span class="chip chip-warn">{{ nq_date($a->due_at, 'd M') }}</span>
                </div>
            @endforeach
        @endif
    </div>
</div>

<div class="card reveal">
    <x-card-head icon="trending-up" title="Perkembangan Rata-rata Nilai" :sub="count($trend['labels']).' bulan terakhir'"/>
    <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'height' => 220, 'bubble' => true]) }}"></div>
</div>
@endsection
