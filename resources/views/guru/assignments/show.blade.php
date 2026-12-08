@extends('layouts.app')
@section('title', $assignment->title)
@section('page-title', 'Mengajar')

@section('content')
<x-page-head :title="$assignment->title" :sub="$ta->subject->name.' · '.$ta->classroom->name.' · tenggat '.nq_date($assignment->due_at, 'd M Y, H:i')" :crumbs="['Tugas' => route('guru.assignments.index'), 'Detail' => null]">
    <a href="{{ route('guru.assignments.edit', $assignment) }}" class="btn btn-soft"><x-icon name="edit"/> Ubah</a>
    <form method="POST" action="{{ route('guru.assignments.destroy', $assignment) }}" data-confirm="Tugas beserta seluruh berkas pengumpulan siswa akan dihapus." data-confirm-title="Hapus tugas?">
        @csrf @method('DELETE')
        <button class="btn btn-danger" type="submit"><x-icon name="trash"/> Hapus</button>
    </form>
</x-page-head>

@php($submittedCount = $submissions->count())
<div class="stats">
    <x-stat icon="stat-users" tone="purple" :value="$students->count()" label="Siswa"/>
    <x-stat icon="stat-check" tone="green" :value="$submittedCount" label="Terkumpul"/>
    <x-stat icon="stat-warn" tone="red" :value="$students->count() - $submittedCount" label="Belum mengumpulkan"/>
    <x-stat icon="stat-bars" tone="orange" :value="$submissions->whereNotNull('score')->avg('score')" :decimals="1" label="Rata-rata nilai tugas"/>
</div>

<div class="dash-row thirds">
    <div class="card reveal">
        <x-card-head icon="users" title="Pengumpulan Siswa">
            <input type="search" class="input" placeholder="Cari siswa…" data-filter-rows="#sub-table" style="max-width:220px">
        </x-card-head>
        <div class="table-wrap">
            <table class="table" id="sub-table">
                <thead><tr><th>Siswa</th><th>Status</th><th>Berkas</th><th style="min-width:250px">Nilai & umpan balik</th></tr></thead>
                <tbody>
                @foreach($students as $student)
                    @php($sub = $submissions->get($student->id))
                    <tr>
                        <td><div class="who"><x-avatar :name="$student->name" :src="$student->photo_url" :size="34"/><div><strong>{{ $student->name }}</strong><small>{{ $sub ? 'Dikumpulkan '.nq_date($sub->submitted_at, 'd M, H:i') : 'Belum mengumpulkan' }}</small></div></div></td>
                        <td>
                            @if(! $sub)
                                <span class="chip {{ $assignment->isOverdue() ? 'chip-danger' : '' }}">{{ $assignment->isOverdue() ? 'Tidak mengumpulkan' : 'Belum' }}</span>
                            @elseif($sub->score !== null)
                                <span class="chip chip-success">Dinilai</span>
                            @else
                                <span class="chip {{ $sub->submitted_at->gt($assignment->due_at) ? 'chip-warn' : 'chip-info' }}">{{ $sub->submitted_at->gt($assignment->due_at) ? 'Terlambat' : 'Tepat waktu' }}</span>
                            @endif
                        </td>
                        <td>
                            @if($sub && $sub->file_path)
                                <a href="{{ route('files.show', ['pengumpulan', $sub->id]) }}" target="_blank" data-preview="{{ $sub->file_name ?? 'Berkas pengumpulan' }}" class="btn btn-ghost btn-sm" title="{{ $sub->file_name }}"><x-icon name="eye"/> Lihat</a>
                                <a href="{{ route('files.show', ['pengumpulan', $sub->id]) }}?download=1" class="btn btn-soft btn-icon" title="Unduh"><x-icon name="download"/></a>
                            @elseif($sub)
                                <small class="muted">Tanpa berkas (data demo)</small>
                            @else
                                –
                            @endif
                        </td>
                        <td>
                            @if($sub)
                                <form method="POST" action="{{ route('guru.assignments.grade', [$assignment, $sub]) }}" class="flex" data-no-loader>
                                    @csrf @method('PUT')
                                    <input type="number" name="score" min="0" max="100" step="0.01" class="input grade-input" value="{{ $sub->score !== null ? rtrim(rtrim(number_format($sub->score, 2, '.', ''), '0'), '.') : '' }}" required aria-label="Nilai">
                                    <input type="text" name="feedback" class="input" value="{{ $sub->feedback }}" placeholder="Umpan balik…" maxlength="1000">
                                    <button class="btn btn-primary btn-icon" type="submit" title="Simpan nilai"><x-icon name="check"/></button>
                                </form>
                            @else
                                <span class="muted">–</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card reveal">
        <x-card-head icon="file-text" title="Detail Tugas"/>
        <dl class="kv" style="grid-template-columns:110px 1fr">
            <dt>Aspek</dt><dd>{{ \App\Models\AssessmentComponent::ASPECTS[$assignment->aspect] }}</dd>
            <dt>Tenggat</dt><dd>{{ nq_date($assignment->due_at, 'l, d M Y H:i') }}</dd>
            <dt>Status</dt><dd>{!! $assignment->isOverdue() ? '<span class="chip chip-warn">Lewat tenggat</span>' : '<span class="chip chip-success">Berjalan</span>' !!}</dd>
        </dl>
        <p class="mt-2" style="white-space:pre-line;font-weight:600">{{ $assignment->description ?: 'Tidak ada instruksi tambahan.' }}</p>
        @if($assignment->attachment_path)
            <div class="task mt-2">
                <span class="task-icon tone-blue"><x-icon name="paperclip"/></span>
                <div class="task-body"><div class="task-title">{{ $assignment->attachment_name }}</div><div class="task-meta">Lampiran tugas</div></div>
                <a href="{{ route('files.show', ['lampiran', $assignment->id]) }}?download=1" class="btn btn-soft btn-icon"><x-icon name="download"/></a>
            </div>
        @endif
    </div>
</div>
@endsection
