@extends('layouts.app')
@section('title', 'Rapor Kelas')
@section('page-title', 'Wali Kelas')

@section('content')
<x-page-head title="Pemeriksaan & Validasi Rapor" :sub="'Kelas '.$classroom->name.' · '.($semester?->label ?? '')">
    <a href="{{ route('wali.recap.pdf') }}" class="btn btn-ghost" data-no-transition><x-icon name="download"/> Rekap Kelas PDF</a>
</x-page-head>

<div class="stats cols-3">
    <x-stat icon="stat-file" tone="orange" :value="$counts['draft']" label="Draf"/>
    <x-stat icon="stat-check" tone="purple" :value="$counts['diperiksa']" label="Sudah diperiksa"/>
    <x-stat icon="stat-rocket" tone="green" :value="$counts['divalidasi']" label="Tervalidasi"/>
</div>

<div class="toolbar reveal">
    <div class="tabs">
        <a href="{{ route('wali.report-cards.index') }}" class="tab {{ request('status') ? '' : 'active' }}">Semua</a>
        @foreach(\App\Models\ReportCard::STATUSES as $k => $v)
            <a href="{{ route('wali.report-cards.index', ['status' => $k]) }}" class="tab {{ request('status') === $k ? 'active' : '' }}">{{ $v }}</a>
        @endforeach
    </div>
    <input type="search" class="input" placeholder="Cari siswa…" data-filter-rows="#rapor-table" style="max-width:240px">
</div>

<div class="table-wrap reveal">
    <table class="table" id="rapor-table">
        <thead><tr><th>Siswa</th><th class="num">Rata-rata</th><th class="num">Kelengkapan</th><th class="num">Remedial</th><th>Status rapor</th><th></th></tr></thead>
        <tbody>
        @forelse($students as $s)
            @php($sum = $summaries[$s->id])
            @php($card = $cards->get($s->id))
            @php($status = $card->status ?? 'draft')
            <tr>
                <td><div class="who"><x-avatar :name="$s->name" :src="$s->photo_url" :size="38"/><div><strong>{{ $s->name }}</strong><small>NIS {{ $s->nis }}</small></div></div></td>
                <td class="num strong">{{ nq_num($sum['average']) }}</td>
                <td class="num">
                    <span class="chip {{ $sum['complete'] === $sum['total'] && $sum['total'] > 0 ? 'chip-success' : 'chip-warn' }}">{{ $sum['complete'] }}/{{ $sum['total'] }} mapel</span>
                </td>
                <td class="num {{ $sum['failed'] ? 'cell-fail' : '' }}">{{ $sum['failed'] }}</td>
                <td><span class="chip {{ ['draft' => '', 'diperiksa' => 'chip-info', 'divalidasi' => 'chip-success'][$status] }}">{{ \App\Models\ReportCard::STATUSES[$status] }}</span></td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('wali.report-cards.edit', $s) }}" class="btn btn-soft btn-sm"><x-icon name="edit"/> Periksa</a>
                        <a href="{{ route('wali.report-cards.preview', $s) }}" class="btn btn-ghost btn-icon" title="Pratinjau"><x-icon name="eye"/></a>
                        <a href="{{ route('wali.report-cards.pdf', $s) }}" class="btn btn-ghost btn-icon" title="Unduh PDF" data-no-transition><x-icon name="download"/></a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="file-text" title="Tidak ada siswa pada filter ini"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
