@extends('layouts.app')
@section('title', $assignment->title)
@section('page-title', 'Tugas')

@section('content')
<x-page-head :title="$assignment->title" :sub="$assignment->teachingAssignment->subject->name.' · '.($assignment->teachingAssignment->teacher->name ?? '')" :crumbs="['Tugas' => route('siswa.assignments.index'), 'Detail' => null]"/>

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="file-text" title="Instruksi Tugas"/>
        <div class="flex flex-wrap mb-2">
            <span class="chip chip-violet">{{ \App\Models\AssessmentComponent::ASPECTS[$assignment->aspect] }}</span>
            <span class="chip {{ $assignment->isOverdue() ? 'chip-danger' : 'chip-warn' }}"><x-icon name="clock"/> Tenggat {{ nq_date($assignment->due_at, 'l, d M Y H:i') }}</span>
            @unless($assignment->isOverdue())<span class="chip">{{ $assignment->due_at->diffForHumans() }}</span>@endunless
        </div>
        <p style="white-space:pre-line;font-weight:600">{{ $assignment->description ?: 'Tidak ada instruksi tambahan.' }}</p>
        @if($assignment->attachment_path)
            <div class="task mt-2">
                <span class="task-icon tone-blue"><x-icon name="paperclip"/></span>
                <div class="task-body"><div class="task-title">{{ $assignment->attachment_name }}</div><div class="task-meta">Lampiran dari guru</div></div>
                <a href="{{ route('files.show', ['lampiran', $assignment->id]) }}" target="_blank" data-preview="Lampiran: {{ $assignment->attachment_name ?? $assignment->title }}" class="btn btn-ghost btn-icon" title="Lihat"><x-icon name="eye"/></a>
                <a href="{{ route('files.show', ['lampiran', $assignment->id]) }}?download=1" class="btn btn-soft btn-icon" title="Unduh"><x-icon name="download"/></a>
            </div>
        @endif
    </div>

    <div class="card reveal">
        <x-card-head icon="upload" title="Pengumpulanmu"/>
        @if($submission)
            <ul class="timeline mb-2">
                <li class="done"><span class="dot"></span><strong>Dikumpulkan</strong><br><small class="muted">{{ nq_date($submission->submitted_at, 'd M Y, H:i') }} {{ $submission->submitted_at->gt($assignment->due_at) ? '(terlambat)' : '(tepat waktu)' }}</small></li>
                <li class="{{ $submission->score !== null ? 'done' : 'current' }}"><span class="dot"></span><strong>{{ $submission->score !== null ? 'Dinilai guru' : 'Menunggu penilaian' }}</strong>
                    @if($submission->score !== null)<br><span class="stat-value" style="font-size:26px">{{ nq_num($submission->score) }}</span>@endif
                </li>
            </ul>
            @if($submission->feedback)<div class="alert alert-info"><x-icon name="message"/><div><b>Umpan balik guru:</b> {{ $submission->feedback }}</div></div>@endif
            @if($submission->file_path)
                <div class="task">
                    <span class="task-icon tone-green"><x-icon name="file-text"/></span>
                    <div class="task-body"><div class="task-title">{{ $submission->file_name }}</div><div class="task-meta">{{ nq_filesize($submission->file_size) }}</div></div>
                    <a href="{{ route('files.show', ['pengumpulan', $submission->id]) }}" target="_blank" data-preview="{{ $submission->file_name ?? 'Berkas pengumpulan' }}" class="btn btn-ghost btn-icon" title="Lihat"><x-icon name="eye"/></a>
                </div>
            @endif
            @if($submission->score === null && ! $assignment->isOverdue())
                <form method="POST" action="{{ route('siswa.assignments.cancel', $assignment) }}" class="mt-2" data-confirm="Berkas yang sudah kamu kumpulkan akan dihapus. Kamu bisa mengunggah ulang sebelum tenggat." data-confirm-title="Batalkan pengumpulan?" data-confirm-ok="Ya, batalkan">
                    @csrf @method('DELETE')
                    <button class="btn btn-ghost btn-sm" type="submit"><x-icon name="refresh"/> Batalkan & unggah ulang</button>
                </form>
            @endif
        @else
            @if($assignment->isOverdue())
                <div class="alert alert-warn"><x-icon name="alert-triangle"/> Tenggat sudah lewat. Kamu masih bisa mengumpulkan, tetapi akan tercatat terlambat.</div>
            @endif
            <form method="POST" action="{{ route('siswa.assignments.submit', $assignment) }}" enctype="multipart/form-data">
                @csrf
                <div class="grid">
                    <x-file-input name="file" label="Berkas tugas" required :span="false"/>
                    <x-field name="note" type="textarea" label="Catatan untuk guru (opsional)" rows="3"/>
                </div>
                <div class="form-actions"><button class="btn btn-primary btn-block" type="submit"><x-icon name="send"/> Kumpulkan Tugas</button></div>
            </form>
        @endif
    </div>
</div>
@endsection
