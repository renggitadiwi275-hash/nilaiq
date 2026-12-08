@extends('layouts.app')
@section('title', 'Tugas')
@section('page-title', 'Tugas')

@section('content')
<x-page-head title="Tugas" sub="Kumpulkan tugas sebelum tenggat untuk mencapai target bulananmu."/>

<form method="GET" class="toolbar reveal">
    <div class="tabs">
        @foreach(['' => ['Semua', $counts['total']], 'belum' => ['Belum', $counts['belum']], 'selesai' => ['Selesai', $counts['selesai']], 'terlambat' => ['Terlewat', $counts['terlambat']]] as $key => [$label, $n])
            <a href="{{ request()->fullUrlWithQuery(['status' => $key ?: null, 'page' => null]) }}" class="tab {{ (string) request('status') === (string) $key ? 'active' : '' }}">{{ $label }} <span class="count">{{ $n }}</span></a>
        @endforeach
    </div>
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari tugas atau mapel…"></div>
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <button class="btn btn-soft" type="submit"><x-icon name="search"/> Cari</button>
</form>

<div class="dash-row thirds">
    <div class="task-list">
        @forelse($assignments as $a)
            @php($sub = $submissions->get($a->id))
            <a href="{{ route('siswa.assignments.show', $a) }}" class="task reveal" style="padding:14px 16px">
                <x-subject-icon :subject="$a->teachingAssignment->subject"/>
                <div class="task-body">
                    <div class="task-title">{{ $a->teachingAssignment->subject->name }} - {{ $a->title }}</div>
                    <div class="task-meta"><x-icon name="calendar"/> Kumpul: {{ nq_date($a->due_at, 'd M Y, H:i') }}
                        @if($sub && $sub->score !== null)
                            <span class="chip chip-success">Dinilai {{ nq_num($sub->score) }}</span>
                        @elseif($sub)
                            <span class="chip chip-info">Terkumpul</span>
                        @elseif($a->isOverdue())
                            <span class="chip chip-danger">Terlewat</span>
                        @else
                            <span class="chip chip-warn">{{ $a->due_at->diffForHumans() }}</span>
                        @endif
                    </div>
                </div>
                <x-icon name="chevron-right" class="chev"/>
            </a>
        @empty
            <div class="card"><x-empty icon="check-square" title="Tidak ada tugas" text="Tidak ada tugas pada filter ini."/></div>
        @endforelse
        {{ $assignments->links() }}
    </div>

    <div class="card reveal" style="align-self:start">
        <x-card-head icon="folder" title="Materi dari Guru" sub="Dokumen terbaru untuk kelasmu"/>
        @forelse($documents as $doc)
            <div class="task mb-1">
                <span class="task-icon tone-blue" style="font-size:10px;font-weight:800">{{ $doc->extension }}</span>
                <div class="task-body"><div class="task-title">{{ $doc->title }}</div><div class="task-meta">{{ $doc->teachingAssignment->subject->name }} · {{ nq_filesize($doc->size) }}</div></div>
                <a href="{{ route('files.show', ['dokumen', $doc->id]) }}" class="btn btn-ghost btn-icon" title="Pratinjau" target="_blank" data-preview="{{ $doc->file_name ?? $doc->title }}"><x-icon name="eye"/></a>
                <a href="{{ route('files.show', ['dokumen', $doc->id]) }}?download=1" class="btn btn-soft btn-icon" title="Unduh"><x-icon name="download"/></a>
            </div>
        @empty
            <x-empty icon="folder" title="Belum ada materi"/>
        @endforelse
    </div>
</div>
@endsection
