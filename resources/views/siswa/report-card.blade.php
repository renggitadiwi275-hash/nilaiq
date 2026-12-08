@extends('layouts.app')
@section('title', 'Rapor')
@section('page-title', 'Rapor')

@section('content')
<x-page-head title="Rapor Digital" :sub="($semester?->label ?? '').' · '.($classroom->name ?? '')">
    @if($card->exists && $card->status === 'divalidasi')
        <a href="{{ route('siswa.report-card.pdf') }}" class="btn btn-ghost" data-preview="Rapor {{ $semester?->label }}" data-no-transition><x-icon name="eye"/> Pratinjau PDF</a>
        <a href="{{ route('siswa.report-card.pdf') }}" class="btn btn-primary" data-no-transition><x-icon name="download"/> Unduh PDF</a>
    @endif
</x-page-head>

@if($card->exists && $card->status === 'divalidasi')
    <div class="alert alert-success reveal"><x-icon name="check-circle"/> Rapor telah divalidasi wali kelas pada {{ nq_date($card->validated_at, 'd M Y, H:i') }}.</div>
    <div class="paper reveal">@include('shared.report-card-sheet')</div>
@else
    <div class="dash-row">
        <div class="card reveal">
            <x-card-head icon="clock" title="Status Rapor"/>
            @php($status = $card->exists ? $card->status : 'draft')
            <ul class="timeline">
                <li class="done"><span class="dot"></span><strong>Nilai diinput guru mata pelajaran</strong><br><small class="muted">{{ $summary['complete'] }} dari {{ $summary['total'] }} mapel memiliki nilai akhir</small></li>
                <li class="{{ in_array($status, ['diperiksa', 'divalidasi']) ? 'done' : 'current' }}"><span class="dot"></span><strong>Diperiksa wali kelas</strong></li>
                <li class="{{ $status === 'divalidasi' ? 'done' : ($status === 'diperiksa' ? 'current' : '') }}"><span class="dot"></span><strong>Divalidasi & siap diunduh</strong></li>
            </ul>
            <p class="muted mt-2" style="font-weight:600">Rapor dapat dilihat dan diunduh setelah divalidasi oleh wali kelas.</p>
        </div>
        <div class="card reveal">
            <x-card-head icon="clipboard" title="Ringkasan Sementara"/>
            <div class="mini-stats">
                <div class="mini-stat"><strong>{{ nq_num($summary['average']) }}</strong><span>Rata-rata</span></div>
                <div class="mini-stat"><strong>{{ $summary['passed'] }}</strong><span>Tuntas</span></div>
                <div class="mini-stat"><strong>{{ $summary['failed'] }}</strong><span>Remedial</span></div>
            </div>
            <a href="{{ route('siswa.grades') }}" class="btn btn-soft btn-block mt-2"><x-icon name="clipboard"/> Lihat Nilai Saya</a>
        </div>
    </div>
@endif
@endsection
