@extends('layouts.app')
@section('title', 'Pengajuan')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Pengajuan Mapel & Kelas" sub="Ajukan mata pelajaran dan kelas tambahan yang Anda ajar. Berlaku setelah disetujui admin. Peran (guru/wali kelas) tidak dapat diubah sendiri."/>

<div class="dash-row">
    <form method="POST" action="{{ route('guru.applications.store') }}" class="card reveal">
        @csrf
        <x-card-head icon="send" title="Ajukan Baru"/>
        <div class="form-step"><span class="step-no">1</span> Mata pelajaran</div>
        @include('shared.subject-picker', ['subjects' => $subjects, 'selected' => array_map('intval', (array) old('subjects', []))])
        <div class="form-step mt-2"><span class="step-no">2</span> Kelas</div>
        @include('shared.class-picker', ['classrooms' => $classrooms, 'selected' => array_map('intval', (array) old('classrooms', [])), 'name' => 'classrooms[]'])
        @error('classrooms')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror

        @if($teacher->homeroomClassroom)
            <p class="muted mt-2">Anda adalah wali kelas <b>{{ $teacher->homeroomClassroom->name }}</b>.</p>
        @endif
        <div class="mt-2"><x-field name="note" label="Catatan untuk admin" placeholder="Opsional" maxlength="255"/></div>
        <div class="form-actions"><button type="submit" class="btn btn-primary"><x-icon name="send"/> Kirim Pengajuan</button></div>
    </form>

    <div class="card reveal" style="align-self:start">
        <x-card-head icon="clock" title="Riwayat Pengajuan" :sub="$applications->total().' pengajuan'"/>
        @if($applications->isEmpty())
            <x-empty icon="send" title="Belum ada pengajuan"/>
        @else
            <div class="task-list">
                @foreach($applications as $a)
                    <div class="task">
                        <span class="task-icon {{ $a->type === 'wali_kelas' ? 'tone-purple' : 'tone-pink' }}" style="width:40px;height:40px"><x-icon :name="$a->type === 'wali_kelas' ? 'users' : 'book'"/></span>
                        <div class="task-body">
                            <div class="task-title">{{ $a->label }}</div>
                            <div class="task-meta">{{ $a->created_at->diffForHumans() }}@if($a->admin_note) · {{ $a->admin_note }}@endif</div>
                        </div>
                        <span class="chip {{ ['pending' => 'chip-warn', 'approved' => 'chip-success', 'rejected' => 'chip-danger'][$a->status] }}">{{ $a->status_label }}</span>
                        @if($a->status === 'pending')
                            <form method="POST" action="{{ route('guru.applications.destroy', $a) }}" data-confirm="Batalkan pengajuan {{ $a->label }}?" data-confirm-title="Batalkan pengajuan?">
                                @csrf @method('DELETE')
                                <button class="btn btn-ghost btn-icon btn-sm" type="submit" title="Batalkan"><x-icon name="x"/></button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
            {{ $applications->links() }}
        @endif
    </div>
</div>
@endsection
