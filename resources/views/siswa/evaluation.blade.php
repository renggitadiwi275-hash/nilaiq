@extends('layouts.app')
@section('title', 'Evaluasi & Remedial')
@section('page-title', 'Evaluasi & Remedial')

@section('content')
<x-page-head title="Evaluasi & Remedial" sub="Evaluasi hasil belajar semester ini dan jadwal remedialmu."/>

<div class="stats">
    <x-stat icon="stat-check" tone="green" :value="$summary['passed']" label="Mapel tuntas"/>
    <x-stat icon="stat-warn" tone="red" :value="$summary['failed']" label="Di bawah KKM"/>
    <x-stat icon="stat-file" tone="purple" :value="$remedials->where('status', 'dijadwalkan')->count()" label="Remedial terjadwal"/>
    <x-stat icon="stat-rocket" tone="orange" :value="$remedials->where('status', 'selesai')->count()" label="Remedial selesai"/>
</div>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="calendar-check" title="Jadwal & Hasil Remedial"/>
        <div class="task-list">
            @forelse($remedials as $rem)
                @php($kkm = (float) $rem->teachingAssignment->subject->kkm)
                <div class="task">
                    <x-subject-icon :subject="$rem->teachingAssignment->subject"/>
                    <div class="task-body">
                        <div class="task-title">{{ $rem->teachingAssignment->subject->name }}</div>
                        <div class="task-meta"><x-icon name="calendar"/> {{ nq_date($rem->scheduled_at, 'l, d M Y H:i') }} · {{ $rem->method ?? 'Remedial' }}</div>
                        @if($rem->notes)<small class="muted">{{ $rem->notes }}</small>@endif
                    </div>
                    <div class="text-right">
                        @if($rem->status === 'selesai')
                            <span class="chip chip-success">Selesai</span>
                            <div class="strong mt-1">{{ nq_num($rem->original_score) }} → {{ nq_num(\App\Services\GradeService::effective($rem->original_score, $rem, $kkm)) }}</div>
                        @else
                            <span class="chip chip-warn">Dijadwalkan</span>
                            <div class="muted strong mt-1">Nilai awal {{ nq_num($rem->original_score) }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <x-empty icon="check-circle" title="Tidak ada remedial" text="Pertahankan prestasimu!"/>
            @endforelse
        </div>
    </div>
    <div class="card reveal">
        <x-card-head icon="pie-chart" title="Sebaran Predikat"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'donut', 'values' => [$predicates['A'] ?? 0, $predicates['B'] ?? 0, $predicates['C'] ?? 0, $predicates['D'] ?? 0], 'labels' => ['A · Sangat Baik', 'B · Baik', 'C · Cukup', 'D · Perlu Bimbingan'], 'colors' => ['#22c55e', '#3b82f6', '#f59e0b', '#f43f5e'], 'center' => $summary['total'], 'centerLabel' => 'mapel']) }}"></div>
    </div>
</div>

<div class="card reveal">
    <x-card-head icon="alert-triangle" title="Mata Pelajaran di Bawah KKM"/>
    @forelse($below as $row)
        <div class="comp" style="grid-template-columns:minmax(120px,220px) 1fr 120px">
            <span class="comp-label">{{ $row['subject']->name }}</span>
            <div class="progress"><span class="bar-red" data-progress="{{ $row['effective'] }}"></span></div>
            <span class="comp-value">{{ nq_num($row['effective'], 2) }} / KKM {{ nq_num($row['kkm']) }}</span>
        </div>
    @empty
        <x-empty icon="check-circle" title="Semua mata pelajaran tuntas" text="Tidak ada nilai di bawah KKM. Hebat!"/>
    @endforelse
</div>
@endsection
