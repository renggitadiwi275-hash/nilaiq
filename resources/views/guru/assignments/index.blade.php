@extends('layouts.app')
@section('title', 'Tugas')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Pengelolaan Tugas" sub="Buat tugas berlampiran, pantau pengumpulan, dan beri nilai.">
    <a href="{{ route('guru.assignments.create') }}" class="btn btn-primary"><x-icon name="plus"/> Buat Tugas</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari judul tugas…"></div>
    <select name="penugasan" class="select" data-autosubmit>
        <option value="">Semua kelas & mapel</option>
        @foreach($tas as $ta)<option value="{{ $ta->id }}" @selected(request('penugasan') == $ta->id)>{{ $ta->subject->name }} · {{ $ta->classroom->name }}</option>@endforeach
    </select>
    <select name="status" class="select" data-autosubmit>
        <option value="">Semua status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Masih berjalan</option>
        <option value="selesai" @selected(request('status') === 'selesai')>Lewat tenggat</option>
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="task-list">
    @forelse($assignments as $a)
        @php($size = $classSizes[$a->teachingAssignment->classroom_id] ?? 0)
        <a href="{{ route('guru.assignments.show', $a) }}" class="task reveal" style="padding:14px 16px">
            <x-subject-icon :subject="$a->teachingAssignment->subject"/>
            <div class="task-body">
                <div class="task-title">{{ $a->teachingAssignment->subject->name }} — {{ $a->title }}</div>
                <div class="task-meta">
                    <x-icon name="calendar"/> Tenggat {{ nq_date($a->due_at, 'd M Y, H:i') }} · {{ $a->teachingAssignment->classroom->name }}
                    · <span class="chip chip-violet">{{ ucfirst($a->aspect) }}</span>
                    @if($a->attachment_path)<span class="chip"><x-icon name="paperclip"/> Lampiran</span>@endif
                    @if($a->isOverdue())<span class="chip chip-warn">Lewat tenggat</span>@else<span class="chip chip-success">Berjalan</span>@endif
                </div>
            </div>
            <div style="min-width:150px" class="hide-sm">
                <div class="flex between" style="font-size:12.5px"><span class="muted strong">Terkumpul</span><b>{{ $a->submissions_count }}/{{ $size }}</b></div>
                <div class="progress sm"><span class="bar-praktik" data-progress="{{ $size ? min(100, $a->submissions_count / $size * 100) : 0 }}"></span></div>
                <small class="muted">{{ $a->graded_count }} sudah dinilai</small>
            </div>
            <x-icon name="chevron-right" class="chev"/>
        </a>
    @empty
        <div class="card"><x-empty icon="check-square" title="Belum ada tugas" text="Klik “Buat Tugas” untuk memberikan tugas pertama."/></div>
    @endforelse
</div>
{{ $assignments->links() }}
@endsection
