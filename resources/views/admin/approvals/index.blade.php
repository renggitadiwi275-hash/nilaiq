@extends('layouts.app')
@section('title', 'Persetujuan Pendaftaran Guru')
@section('page-title', 'Admin')

@section('content')
<x-page-head title="Persetujuan Pendaftaran Guru" sub="Pendaftar memilih sendiri: Guru, atau Guru sekaligus Wali Kelas. Admin memeriksa lalu menyetujui atau menolak." :crumbs="['Admin' => route('admin.dashboard'), 'Persetujuan' => null]"/>

<form method="GET" class="toolbar reveal">
    <div class="tabs" role="tablist" aria-label="Status pendaftaran">
        @foreach(\App\Http\Controllers\Admin\ApprovalController::FILTERS as $key => $label)
            <a href="{{ route('admin.approvals.index', array_filter(['status' => $key, 'q' => $term])) }}" class="tab {{ $status === $key ? 'active' : '' }}" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}">
                {{ $label }}@if(isset($counts[$key]) && $counts[$key] > 0) <span class="count">{{ $counts[$key] }}</span>@endif
            </a>
        @endforeach
    </div>
    <input type="hidden" name="status" value="{{ $status }}">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ $term }}" placeholder="Cari nama, username, atau email…"></div>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Cari</button>
</form>

<div class="card reveal">
    <x-card-head icon="user-check" :title="'Pendaftar · '.\App\Http\Controllers\Admin\ApprovalController::FILTERS[$status]" :sub="$teachers->total().' guru'"/>
    @if($teachers->isEmpty())
        <x-empty icon="check-circle" title="Tidak ada data" text="Pendaftaran guru baru akan muncul di sini."/>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pendaftar</th><th>Jenis pendaftaran</th><th class="num">Mapel·kelas</th><th>Status</th><th>Diputuskan oleh</th><th></th></tr></thead>
                <tbody>
                @foreach($teachers as $t)
                    @php($u = $t->user)
                    <tr>
                        <td><div class="who"><x-avatar :user="$u" :name="$t->name" :size="38"/><div><strong>{{ $t->name }}</strong><small>{{ $u?->username }}{{ $u?->email ? ' · '.$u->email : '' }} · {{ $u?->created_at?->format('d M Y') }}</small></div></div></td>
                        <td>
                            @if($t->asks_homeroom)<span class="chip chip-violet">Guru + Wali Kelas</span>
                            @else<span class="chip chip-primary">Guru</span>@endif
                        </td>
                        <td class="num"><b>{{ $t->teaching_count }}</b></td>
                        <td>
                            @if($u?->isPending())<span class="chip chip-warn">Menunggu</span>
                            @elseif($u?->isRejected())<span class="chip chip-danger" title="{{ $u->rejection_note }}">Ditolak</span>
                            @elseif($t->pending_count)<span class="chip chip-warn">Aktif · {{ $t->pending_count }} pengajuan baru</span>
                            @else<span class="chip chip-success">Disetujui</span>@endif
                        </td>
                        <td class="muted">{{ $u?->approver?->name ?? '—' }}@if($u?->approved_at)<small class="d-block">{{ nq_date($u->approved_at, 'd M Y H:i') }}</small>@endif</td>
                        <td class="actions-cell"><a href="{{ route('admin.approvals.show', $t) }}" class="btn {{ ($u?->isPending() || $t->pending_count) ? 'btn-primary' : 'btn-soft' }} btn-sm"><x-icon name="eye"/> {{ ($u?->isPending() || $t->pending_count) ? 'Tinjau' : 'Detail' }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $teachers->links() }}
    @endif
</div>

<div class="card reveal">
    <x-card-head icon="clock" title="Riwayat Keputusan" sub="Setiap mapel/kelas dan pengajuan wali kelas yang sudah diputuskan, beserta admin yang memutuskan"/>
    @if($history->isEmpty())
        <x-empty icon="clock" title="Belum ada riwayat"/>
    @else
        <div class="table-wrap">
            <table class="table table-compact">
                <thead><tr><th>Waktu</th><th>Guru</th><th>Pengajuan</th><th>Keputusan</th><th>Oleh</th><th>Alasan / catatan</th></tr></thead>
                <tbody>
                @foreach($history as $h)
                    <tr>
                        <td class="muted nowrap">{{ nq_date($h->reviewed_at, 'd M Y H:i') }}</td>
                        <td><a href="{{ route('admin.approvals.show', $h->teacher_id) }}" class="strong">{{ $h->teacher?->name }}</a></td>
                        <td>{{ $h->label }}</td>
                        <td><span class="chip {{ $h->status === 'approved' ? 'chip-success' : 'chip-danger' }}">{{ $h->status_label }}</span></td>
                        <td class="muted">{{ $h->reviewer?->name ?? '-' }}</td>
                        <td class="muted">{{ $h->admin_note ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $history->links() }}
    @endif
</div>
@endsection
