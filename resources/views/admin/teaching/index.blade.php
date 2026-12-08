@extends('layouts.app')
@section('title', 'Penugasan Guru')
@section('page-title', 'Data Master')

@section('content')
<x-page-head title="Penugasan Mengajar" sub="Guru hanya dapat mengelola nilai kelas & mapel sesuai penugasan ini." :crumbs="['Admin' => route('admin.dashboard'), 'Penugasan Guru' => null]">
    <a href="{{ route('admin.penugasan.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tambah Penugasan</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari mata pelajaran…"></div>
    <select name="semester" class="select" data-autosubmit>
        @foreach($semesters as $sem)<option value="{{ $sem->id }}" @selected($semesterId == $sem->id)>{{ $sem->label }}</option>@endforeach
    </select>
    <select name="guru" class="select" data-autosubmit>
        <option value="">Semua guru</option>
        @foreach($teachers as $t)<option value="{{ $t->id }}" @selected(request('guru') == $t->id)>{{ $t->name }}</option>@endforeach
    </select>
    <select name="kelas" class="select" data-autosubmit>
        <option value="">Semua kelas</option>
        @foreach($classrooms as $c)<option value="{{ $c->id }}" @selected(request('kelas') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Mata Pelajaran</th><th>Kelas</th><th>Guru</th><th>Semester</th><th class="num">Komponen</th><th></th></tr></thead>
        <tbody>
        @forelse($assignments as $ta)
            <tr>
                <td><div class="who"><x-subject-icon :subject="$ta->subject" :size="38"/><div><strong>{{ $ta->subject->name }}</strong><small>KKM {{ nq_num($ta->subject->kkm) }}</small></div></div></td>
                <td class="strong">{{ $ta->classroom->name }}</td>
                <td>{{ $ta->teacher->name }}</td>
                <td>{{ $ta->semester->label }}</td>
                <td class="num">{{ $ta->components_count }}</td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('admin.penugasan.edit', $ta) }}" class="btn btn-soft btn-icon" title="Ubah"><x-icon name="edit"/></a>
                        <form method="POST" action="{{ route('admin.penugasan.destroy', $ta) }}" data-confirm="Penugasan {{ $ta->subject->name }} di {{ $ta->classroom->name }} beserta komponen, nilai, tugas, dan dokumennya akan dihapus." data-confirm-title="Hapus penugasan?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="clipboard-list" title="Belum ada penugasan pada filter ini"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $assignments->links() }}
@endsection
