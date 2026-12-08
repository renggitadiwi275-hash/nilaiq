@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
{{-- Komposisi mengikuti mockup: hero → 4 statistik → grafik + kompetensi → tugas + pencapaian → target belajar --}}
@include('partials.hero', [
    'title' => 'Halo, '.$student->user->first_name.'!',
    'subtitle' => 'Semangat belajar dan raih targetmu hari ini!',
])

<div class="stats">
    <x-stat icon="stat-bars" tone="orange" :value="$summary['average']" :decimals="1" label="Rata-rata Nilai"/>
    <x-stat icon="stat-check" tone="green" :value="$summary['passed']" label="Mapel Tuntas"/>
    <x-stat icon="stat-warn" tone="red" :value="$summary['failed']" label="Mapel Remedial"/>
    <x-stat icon="stat-rocket" tone="purple" :value="$tasks['progress']" suffix="%" label="Progress Belajar"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="trending-up" title="Perkembangan Nilai" :sub="count($trend['labels']) ? count($trend['labels']).' Bulan Terakhir' : 'Belum ada data'">
            <a href="{{ route('siswa.progress') }}" class="card-link">Detail <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'min' => (collect($trend['values'])->min() ?? 0) >= 72 ? 70 : null, 'max' => 100, 'height' => 222, 'bubble' => true]) }}"></div>
    </div>

    <div class="card reveal">
        <x-card-head icon="star" title="Capaian Kompetensi"/>
        @foreach(['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'] as $key => $label)
            <div class="comp">
                <span class="comp-label">{{ $label }}</span>
                <div class="progress"><span class="bar-{{ $key }}" data-progress="{{ $competencies[$key] ?? 0 }}"></span></div>
                <span class="comp-value">{{ $competencies[$key] !== null ? nq_num($competencies[$key], 0).'%' : '–' }}</span>
            </div>
        @endforeach
        <p class="hint">Dihitung dari nilai komponen berbobot sesuai aspek teori, praktik, dan proyek.</p>
    </div>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="clipboard-list" title="Tugas Mendatang">
            <a href="{{ route('siswa.assignments.index') }}" class="card-link">Lihat Semua <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="task-list">
            @forelse($tasks['upcoming']->take(3) as $task)
                <a href="{{ route('siswa.assignments.show', $task) }}" class="task">
                    <x-subject-icon :subject="$task->teachingAssignment->subject"/>
                    <div class="task-body">
                        <div class="task-title">{{ $task->teachingAssignment->subject->name }} - {{ $task->title }}</div>
                        <div class="task-meta"><x-icon name="calendar"/> Kumpul: {{ nq_date($task->due_at, 'd M Y') }}
                            @if($task->due_at->lte(now()->addDays(2)))<span class="chip chip-warn">Segera</span>@endif
                        </div>
                    </div>
                    <x-icon name="chevron-right" class="chev"/>
                </a>
            @empty
                <x-empty icon="check-circle" title="Tidak ada tugas tertunda" text="Semua tugas sudah kamu kumpulkan. Keren!"/>
            @endforelse
        </div>
    </div>

    <div class="card reveal">
        <span class="confetti-deco" aria-hidden="true"><svg viewBox="0 0 40 40" fill="currentColor"><rect x="20" y="4" width="5" height="12" rx="2" transform="rotate(25 22 10)"/><rect x="28" y="16" width="5" height="11" rx="2" transform="rotate(60 30 21)"/><rect x="10" y="6" width="4" height="9" rx="2" transform="rotate(-15 12 10)"/></svg></span>
        <x-card-head icon="award" title="Pencapaian" :sub="count($earnedBadges).' Badge Diraih'">
        </x-card-head>
        @php($shown = collect($earnedBadges)->take(3))
        @php($shown = $shown->count() < 3 ? $shown->merge(collect($badges)->where('earned', false)->take(3 - $shown->count())) : $shown)
        <a href="{{ route('siswa.achievements') }}" class="badges" title="Lihat semua pencapaian">
            @foreach($shown as $badge)
                <x-hexbadge :badge="$badge" :show-name="false"/>
            @endforeach
        </a>
    </div>
</div>

<div class="card target-card reveal">
    <img class="t-img trophy art-light-only" src="{{ asset('images/illustrations/trophy-light.webp') }}" alt="" width="104" height="104">
    <img class="t-img trophy art-dark-only" src="{{ asset('images/illustrations/trophy-dark.webp') }}" alt="" width="104" height="104">
    <div>
        <h3>Target Belajarmu</h3>
        <p>
            @if($tasks['month_total'] === 0)
                Belum ada tugas bulan ini. Gunakan waktumu untuk mengulang materi, ya!
            @elseif($tasks['month_remaining'] > 0)
                Selesaikan {{ $tasks['month_remaining'] }} tugas lagi untuk mencapai target bulanan!
            @else
                Target bulan ini tercapai! Semua {{ $tasks['month_total'] }} tugas sudah dikumpulkan. 🎉
            @endif
        </p>
        <div class="target-progress">
            <div class="progress lg"><span class="bar-target" data-progress="{{ $tasks['month_progress'] }}"></span></div>
            <strong data-count="{{ $tasks['month_progress'] }}" data-suffix="%">{{ $tasks['month_progress'] }}%</strong>
        </div>
    </div>
    <img class="t-img goal art-light-only" src="{{ asset('images/illustrations/target-light.webp') }}" alt="">
    <img class="t-img goal art-dark-only" src="{{ asset('images/illustrations/target-dark.webp') }}" alt="">
</div>
@endsection
