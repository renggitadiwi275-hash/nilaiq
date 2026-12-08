@extends('layouts.app')
@section('title', 'Status Akun')
@section('page-title', 'Status Akun')

@section('content')
<x-page-head title="Status Akun Guru" :sub="'Halo, '.$user->first_name.'. Berikut perkembangan pendaftaran Anda.'"/>

@if($user->isRejected())
    <div class="status-hero is-rejected reveal">
        <span class="status-ic"><x-icon name="x-circle"/></span>
        <div>
            <h2>Pendaftaran belum dapat disetujui</h2>
            <p>{{ $user->rejection_note ? 'Catatan admin: '.$user->rejection_note : 'Silakan hubungi admin sekolah untuk informasi lebih lanjut.' }}</p>
        </div>
    </div>
@else
    <div class="status-hero reveal">
        <span class="status-ic"><x-icon name="clock"/></span>
        <div>
            <h2>Menunggu persetujuan admin</h2>
            <p>Admin sekolah sedang meninjau pendaftaran Anda. Setelah disetujui, Anda dapat mengelola nilai untuk mata pelajaran dan kelas yang disetujui. Anda akan menerima notifikasi di sini.</p>
        </div>
    </div>
@endif

<div class="card reveal">
    <x-card-head icon="send" title="Pengajuan Anda" :sub="$applications->count().' pengajuan'"/>
    @if($applications->isEmpty())
        <x-empty icon="send" title="Belum ada pengajuan" text="Admin tetap dapat menyetujui akun Anda; pengajuan mapel & kelas dapat dikirim setelah akun aktif."/>
    @else
        <div class="table-wrap">
            <table class="table table-compact">
                <thead><tr><th>Jenis</th><th>Mata pelajaran</th><th>Kelas</th><th>Status</th><th>Catatan admin</th></tr></thead>
                <tbody>
                @foreach($applications as $a)
                    <tr>
                        <td><span class="chip {{ $a->type === 'wali_kelas' ? 'chip-violet' : 'chip-primary' }}">{{ \App\Models\TeacherApplication::TYPES[$a->type] }}</span></td>
                        <td>{{ $a->subject?->name ?? '—' }}</td>
                        <td>{{ $a->classroom?->name ?? '—' }}</td>
                        <td><span class="chip {{ ['pending' => 'chip-warn', 'approved' => 'chip-success', 'rejected' => 'chip-danger'][$a->status] }}">{{ $a->status_label }}</span></td>
                        <td class="muted">{{ $a->admin_note ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
