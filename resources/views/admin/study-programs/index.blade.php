@extends('layouts.app')
@section('title', 'Program Keahlian')
@section('page-title', 'Data Master')

@section('content')
<x-page-head title="Program Keahlian" sub="Konsentrasi keahlian SMK yang tersedia di sekolah." :crumbs="['Admin' => route('admin.dashboard'), 'Program Keahlian' => null]">
    <a href="{{ route('admin.program-keahlian.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tambah Program</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari kode atau nama program…"></div>
    <button class="btn btn-soft" type="submit"><x-icon name="search"/> Cari</button>
</form>

<div class="grid cols-3">
    @forelse($programs as $p)
        <div class="card hoverable reveal ta-card">
            <div class="ta-top">
                <span class="task-icon tone-{{ ['pink', 'purple', 'teal', 'orange', 'blue'][$loop->index % 5] }}"><x-icon name="briefcase"/></span>
                <div class="grow"><h3>{{ $p->name }}</h3><span class="chip chip-primary">{{ $p->code }}</span></div>
            </div>
            <p class="muted" style="font-weight:600;font-size:13.5px">{{ $p->description ?: 'Belum ada deskripsi.' }}</p>
            <div class="mini-stats">
                <div class="mini-stat"><strong>{{ $p->classrooms_count }}</strong><span>Kelas</span></div>
                <div class="mini-stat"><strong>{{ $p->subjects_count }}</strong><span>Mapel kejuruan</span></div>
            </div>
            <small class="muted">Ketua program: <b>{{ $p->head_name ?: '-' }}</b></small>
            <div class="ta-links">
                <a href="{{ route('admin.program-keahlian.edit', $p) }}" class="btn btn-soft btn-sm"><x-icon name="edit"/> Ubah</a>
                <form method="POST" action="{{ route('admin.program-keahlian.destroy', $p) }}" data-confirm="Program {{ $p->name }} akan dihapus." data-confirm-title="Hapus program?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit"><x-icon name="trash"/> Hapus</button>
                </form>
            </div>
        </div>
    @empty
        <div class="card span-all"><x-empty icon="briefcase" title="Belum ada program keahlian"/></div>
    @endforelse
</div>
{{ $programs->links() }}
@endsection
