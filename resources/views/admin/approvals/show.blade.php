@extends('layouts.app')
@section('title', 'Pendaftaran '.$teacher->name)
@section('page-title', 'Admin')

@section('content')
@php
    $user = $teacher->user;
    $pending = $applications->where('status', 'pending');
    $decided = $applications->where('status', '!=', 'pending');
    $homeroomApp = $applications->firstWhere('type', 'wali_kelas');
    $teaching = $applications->where('type', 'mengajar');
    $isNewAccount = $user && ! $user->isApproved() && ! $user->isRejected();
@endphp

<x-page-head :title="$teacher->name" :sub="'Didaftarkan '.($user?->created_at?->translatedFormat('d F Y H:i') ?? '-')" :crumbs="['Persetujuan' => route('admin.approvals.index'), $teacher->name => null]"/>

<div class="dash-row">
    <div class="grid" style="align-content:start">
        <div class="card reveal">
            <x-card-head icon="user" title="Identitas Pendaftar"/>
            <dl class="kv">
                <dt>Nama lengkap</dt><dd>{{ $teacher->name }}</dd>
                <dt>Username</dt><dd>{{ $user?->username ?? '-' }}</dd>
                <dt>Email</dt><dd>{{ $user?->email ?? '-' }}</dd>
                <dt>Jenis pendaftaran</dt>
                <dd>
                    @if($homeroomApp)
                        <span class="chip chip-violet">Guru sekaligus Wali Kelas</span> kelas <b>{{ $homeroomApp->classroom?->name }}</b>
                    @else
                        <span class="chip chip-primary">Guru</span>
                    @endif
                </dd>
                <dt>Status akun</dt>
                <dd>
                    @if($user?->isPending())<span class="chip chip-warn">Menunggu persetujuan</span>
                    @elseif($user?->isRejected())<span class="chip chip-danger">Ditolak</span>
                    @else<span class="chip chip-success">Aktif</span>@endif
                    @if($user?->approver)<small class="muted d-block">oleh {{ $user->approver->name }} · {{ nq_date($user->approved_at, 'd M Y H:i') }}</small>@endif
                    @if($user?->rejection_note)<small class="muted d-block">Alasan: {{ $user->rejection_note }}</small>@endif
                </dd>
                @if($applications->firstWhere('note'))
                    <dt>Catatan pendaftar</dt><dd>“{{ $applications->firstWhere('note')->note }}”</dd>
                @endif
            </dl>
        </div>

        <div class="card reveal">
            <x-card-head icon="book" title="Mata Pelajaran & Kelas yang Diajukan" :sub="$teaching->count().' pasangan mapel–kelas'"/>
            @if($teaching->isEmpty())
                <x-empty icon="book" title="Tidak ada pengajuan mapel"/>
            @else
                <div class="table-wrap">
                    <table class="table table-compact">
                        <thead><tr><th>Mata pelajaran</th><th>Kelas</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach($teaching as $a)
                            @php($conflict = $conflicts[$a->id] ?? null)
                            <tr>
                                <td><strong>{{ $a->subject?->name }}</strong>@if($a->subject?->studyProgram) <small class="muted">{{ $a->subject->studyProgram->code }}</small>@endif</td>
                                <td>{{ $a->classroom?->name }}</td>
                                <td>
                                    <span class="chip {{ ['pending' => 'chip-warn', 'approved' => 'chip-success', 'rejected' => 'chip-danger'][$a->status] }}">{{ $a->status_label }}</span>
                                    @if($conflict)<small class="text-danger d-block"><x-icon name="alert-triangle" width="13" height="13"/> {{ $conflict }}</small>@endif
                                    @if($a->status !== 'pending' && $a->admin_note)<small class="muted d-block">{{ $a->admin_note }}</small>@endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="grid" style="align-content:start">
        <div class="card reveal {{ $pending->isNotEmpty() || $isNewAccount ? 'card-attention' : '' }}">
            <x-card-head icon="user-check" title="Keputusan Admin"/>
            @if($pending->isEmpty() && ! $isNewAccount)
                <p class="muted">Tidak ada yang menunggu keputusan.</p>
            @else
                @if($homeroomApp && ($c = $conflicts[$homeroomApp->id] ?? null))
                    <div class="alert alert-warn mb-2"><x-icon name="alert-triangle"/><div>{{ $c }} Bila disetujui, akun aktif sebagai guru dan pengajuan wali kelas ditolak otomatis.</div></div>
                @endif
                <p class="muted mb-2">
                    {{ $isNewAccount ? 'Menyetujui akan mengaktifkan akun' : 'Menyetujui akan menambahkan' }}
                    sesuai pilihan pendaftar{{ $homeroomApp && $homeroomApp->status === 'pending' ? ' (termasuk akses wali kelas '.$homeroomApp->classroom?->name.')' : '' }}.
                </p>
                <form method="POST" action="{{ route('admin.approvals.decide', $teacher) }}">
                    @csrf
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn btn-primary btn-block"><x-icon name="check"/> Setujui {{ $isNewAccount ? 'Pendaftaran' : 'Pengajuan' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.approvals.decide', $teacher) }}" class="mt-2" data-confirm="{{ $isNewAccount ? 'Pendaftar tidak akan mendapat akses ke dashboard guru.' : 'Pengajuan yang menunggu akan ditolak.' }}" data-confirm-title="Tolak {{ $isNewAccount ? 'pendaftaran' : 'pengajuan' }}?">
                    @csrf
                    <input type="hidden" name="action" value="reject">
                    <x-field name="reason" type="textarea" label="Alasan penolakan" rows="3" maxlength="255" placeholder="Wajib diisi bila menolak"/>
                    <button type="submit" class="btn btn-danger btn-block mt-1"><x-icon name="x"/> Tolak {{ $isNewAccount ? 'Pendaftaran' : 'Pengajuan' }}</button>
                </form>
            @endif
        </div>

        <div class="card reveal">
            <x-card-head icon="layers" title="Tugas Saat Ini"/>
            <dl class="kv">
                <dt>Wali kelas</dt><dd>{{ $teacher->homeroomClassroom?->name ?? '—' }}</dd>
                <dt>Mengajar</dt>
                <dd>
                    @forelse($teacher->teachingAssignments->sortBy(fn ($ta) => $ta->classroom?->name) as $ta)
                        <span class="chip">{{ $ta->subject?->name }} · {{ $ta->classroom?->name }}</span>
                    @empty
                        —
                    @endforelse
                </dd>
            </dl>
            @if($decided->isNotEmpty())
                <div class="muted strong mt-2 mb-1" style="font-size:13px">Riwayat keputusan</div>
                @foreach($decided->take(10) as $d)
                    <div class="flex between" style="font-size:13px;padding:4px 0;gap:8px">
                        <span>{{ $d->label }} <small class="muted">· {{ $d->reviewer?->name ?? '-' }}, {{ nq_date($d->reviewed_at, 'd M H:i') }}</small></span>
                        <span class="chip {{ $d->status === 'approved' ? 'chip-success' : 'chip-danger' }}">{{ $d->status_label }}</span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection
