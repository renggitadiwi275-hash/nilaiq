@extends('layouts.app')
@section('title', 'Mata Pelajaran')
@section('page-title', 'Data Master')

@section('content')
<x-page-head title="Mata Pelajaran" sub="Daftar mapel, kelompok, dan KKM yang menjadi dasar ketuntasan." :crumbs="['Admin' => route('admin.dashboard'), 'Mata Pelajaran' => null]">
    <a href="{{ route('admin.mapel.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tambah Mapel</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari kode atau nama mapel…"></div>
    <select name="kelompok" class="select" data-autosubmit>
        <option value="">Semua kelompok</option>
        @foreach(\App\Models\Subject::GROUPS as $k => $v)<option value="{{ $k }}" @selected(request('kelompok') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="program" class="select" data-autosubmit>
        <option value="">Semua program</option>
        @foreach($programs as $p)<option value="{{ $p->id }}" @selected(request('program') == $p->id)>{{ $p->code }}</option>@endforeach
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Mata Pelajaran</th><th>Kode</th><th>Kelompok</th><th>Program</th><th class="num">KKM</th><th class="num">Penugasan</th><th></th></tr></thead>
        <tbody>
        @forelse($subjects as $s)
            <tr>
                <td><div class="who"><x-subject-icon :subject="$s" :size="40"/><div><strong>{{ $s->name }}</strong><small>{{ \Illuminate\Support\Str::limit($s->description, 50) }}</small></div></div></td>
                <td><code>{{ $s->code }}</code></td>
                <td><span class="chip {{ $s->group === 'kejuruan' ? 'chip-violet' : 'chip-info' }}">{{ $s->group_label }}</span></td>
                <td>{{ $s->studyProgram->code ?? 'Semua' }}</td>
                <td class="num strong">{{ nq_num($s->kkm) }}</td>
                <td class="num">{{ $s->teaching_assignments_count }}</td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('admin.mapel.edit', $s) }}" class="btn btn-soft btn-icon" title="Ubah"><x-icon name="edit"/></a>
                        <form method="POST" action="{{ route('admin.mapel.destroy', $s) }}" data-confirm="Mapel {{ $s->name }} akan dihapus." data-confirm-title="Hapus mapel?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="book" title="Mata pelajaran tidak ditemukan"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $subjects->links() }}
@endsection
