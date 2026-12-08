@extends('layouts.app')
@section('title', 'Data Siswa')
@section('page-title', 'Data Master')

@section('content')
<x-page-head title="Data Siswa" sub="Kelola identitas, kelas, foto, dan akun login siswa." :crumbs="['Admin' => route('admin.dashboard'), 'Data Siswa' => null]">
    <a href="{{ route('admin.reports.students', request()->only('kelas', 'status')) }}" class="btn btn-ghost" data-no-transition><x-icon name="download"/> PDF</a>
    <a href="{{ route('admin.siswa.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tambah Siswa</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari nama, NIS, atau NISN…"></div>
    <select name="kelas" class="select" data-autosubmit>
        <option value="">Semua kelas</option>
        @foreach($classrooms as $c)<option value="{{ $c->id }}" @selected(request('kelas') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="program" class="select" data-autosubmit>
        <option value="">Semua program</option>
        @foreach($programs as $p)<option value="{{ $p->id }}" @selected(request('program') == $p->id)>{{ $p->code }}</option>@endforeach
    </select>
    <select name="status" class="select" data-autosubmit>
        <option value="">Semua status</option>
        @foreach(\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="jk" class="select" data-autosubmit>
        <option value="">L/P</option>
        <option value="L" @selected(request('jk') === 'L')>Laki-laki</option>
        <option value="P" @selected(request('jk') === 'P')>Perempuan</option>
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
    @if(request()->hasAny(['q', 'kelas', 'program', 'status', 'jk']))<a href="{{ route('admin.siswa.index') }}" class="btn btn-ghost">Reset</a>@endif
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Siswa</th><th>NIS / NISN</th><th>Kelas</th><th class="num">L/P</th><th>Akun</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($students as $s)
            <tr>
                <td>
                    <div class="who">
                        <x-avatar :name="$s->name" :src="$s->photo_url" :size="40"/>
                        <div><strong>{{ $s->name }}</strong><small>{{ $s->birth_place ?? '' }}{{ $s->birth_date ? ', '.nq_date($s->birth_date) : '' }}</small></div>
                    </div>
                </td>
                <td>{{ $s->nis }}<br><small class="muted">{{ $s->nisn ?? '-' }}</small></td>
                <td>{{ $s->classroom->name ?? '-' }}<br><small class="muted">{{ $s->classroom->studyProgram->code ?? '' }}</small></td>
                <td class="num">{{ $s->gender }}</td>
                <td>
                    <code>{{ $s->user->username ?? '-' }}</code>
                    @if($s->user?->isDemo())<span class="chip chip-demo">DEMO</span>@endif
                </td>
                <td><span class="chip {{ $s->status === 'aktif' ? 'chip-success' : 'chip-warn' }}">{{ \App\Models\Student::STATUSES[$s->status] }}</span></td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('admin.siswa.edit', $s) }}" class="btn btn-soft btn-icon" title="Ubah"><x-icon name="edit"/></a>
                        <form method="POST" action="{{ route('admin.siswa.destroy', $s) }}" data-confirm="Data siswa {{ $s->name }} beserta akun, nilai, dan tugasnya akan dihapus permanen." data-confirm-title="Hapus siswa?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="users" title="Data siswa tidak ditemukan" text="Ubah kata kunci/filter atau tambahkan siswa baru."/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $students->links() }}
@endsection
