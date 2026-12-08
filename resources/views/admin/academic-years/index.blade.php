@extends('layouts.app')
@section('title', 'Tahun Ajaran & Semester')
@section('page-title', 'Data Master')

@section('content')
<x-page-head title="Tahun Ajaran & Semester" sub="Hanya satu semester yang aktif; seluruh dashboard dan input nilai mengikuti semester aktif." :crumbs="['Admin' => route('admin.dashboard'), 'Tahun Ajaran' => null]">
    <a href="{{ route('admin.semester.create') }}" class="btn btn-ghost"><x-icon name="plus"/> Semester</a>
    <a href="{{ route('admin.tahun-ajaran.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tahun Ajaran</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari tahun ajaran, mis. 2026"></div>
    <button class="btn btn-soft" type="submit"><x-icon name="search"/> Cari</button>
</form>

<div class="grid">
    @forelse($years as $year)
        <div class="card reveal">
            <x-card-head icon="calendar" :title="'Tahun Ajaran '.$year->name" :sub="nq_date($year->start_date).' – '.nq_date($year->end_date).' · '.$year->classrooms_count.' kelas'">
                @if($year->is_active)
                    <span class="chip chip-success"><x-icon name="check"/> Aktif</span>
                @else
                    <form method="POST" action="{{ route('admin.tahun-ajaran.activate', $year) }}">@csrf<button class="btn btn-soft btn-sm" type="submit">Aktifkan</button></form>
                @endif
                <a href="{{ route('admin.semester.create', ['tahun' => $year->id]) }}" class="btn btn-ghost btn-sm"><x-icon name="plus"/> Semester</a>
                <a href="{{ route('admin.tahun-ajaran.edit', $year) }}" class="btn btn-soft btn-icon" title="Ubah"><x-icon name="edit"/></a>
                <form method="POST" action="{{ route('admin.tahun-ajaran.destroy', $year) }}" data-confirm="Tahun ajaran {{ $year->name }} beserta semesternya akan dihapus." data-confirm-title="Hapus tahun ajaran?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                </form>
            </x-card-head>

            <div class="grid cols-2">
                @forelse($year->semesters as $sem)
                    <div class="task">
                        <span class="task-icon {{ $sem->is_active ? 'tone-green' : 'tone-purple' }}"><x-icon name="calendar-check"/></span>
                        <div class="task-body">
                            <div class="task-title">Semester {{ $sem->name }} @if($sem->is_active)<span class="chip chip-success">Aktif</span>@endif</div>
                            <div class="task-meta"><x-icon name="calendar"/> {{ nq_date($sem->start_date) }} – {{ nq_date($sem->end_date) }} · {{ $sem->teaching_assignments_count }} penugasan</div>
                        </div>
                        <div class="actions flex">
                            @unless($sem->is_active)
                                <form method="POST" action="{{ route('admin.semester.activate', $sem) }}">@csrf<button class="btn btn-soft btn-sm" type="submit">Aktifkan</button></form>
                            @endunless
                            <a href="{{ route('admin.semester.edit', $sem) }}" class="btn btn-ghost btn-icon" title="Ubah"><x-icon name="edit"/></a>
                            <form method="POST" action="{{ route('admin.semester.destroy', $sem) }}" data-confirm="Semester {{ $sem->name }} {{ $year->name }} akan dihapus." data-confirm-title="Hapus semester?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="muted">Belum ada semester. Tambahkan semester Ganjil & Genap.</p>
                @endforelse
            </div>
        </div>
    @empty
        <div class="card"><x-empty icon="calendar" title="Belum ada tahun ajaran"/></div>
    @endforelse
</div>
{{ $years->links() }}
@endsection
