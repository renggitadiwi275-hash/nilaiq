@extends('layouts.app')
@section('title', 'Data Guru')
@section('page-title', 'Data Master')

@section('content')
<x-page-head title="Data Guru" sub="Guru mata pelajaran dan wali kelas beserta akun loginnya." :crumbs="['Admin' => route('admin.dashboard'), 'Data Guru' => null]">
    <a href="{{ route('admin.guru.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tambah Guru</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari nama, NIP, atau keahlian…"></div>
    <select name="role" class="select" data-autosubmit>
        <option value="">Semua peran</option>
        <option value="guru" @selected(request('role') === 'guru')>Guru Mapel</option>
        <option value="wali_kelas" @selected(request('role') === 'wali_kelas')>Wali Kelas</option>
    </select>
    <select name="jk" class="select" data-autosubmit>
        <option value="">L/P</option>
        <option value="L" @selected(request('jk') === 'L')>Laki-laki</option>
        <option value="P" @selected(request('jk') === 'P')>Perempuan</option>
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
    @if(request()->hasAny(['q', 'role', 'jk']))<a href="{{ route('admin.guru.index') }}" class="btn btn-ghost">Reset</a>@endif
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Guru</th><th>NIP</th><th>Keahlian</th><th>Peran</th><th class="num">Penugasan</th><th>Akun</th><th></th></tr></thead>
        <tbody>
        @forelse($teachers as $t)
            <tr>
                <td><div class="who"><x-avatar :user="$t->user" :name="$t->name" :size="40"/><div><strong>{{ $t->name }}</strong><small>{{ $t->phone ?? '' }}</small></div></div></td>
                <td>{{ $t->nip ?? '-' }}</td>
                <td>{{ $t->expertise ?? '-' }}</td>
                <td>
                    @if($t->user?->role === 'wali_kelas')
                        <span class="chip chip-violet">Wali {{ $t->homeroomClassroom->name ?? 'Kelas' }}</span>
                    @else
                        <span class="chip chip-info">Guru Mapel</span>
                    @endif
                </td>
                <td class="num strong">{{ $t->teaching_assignments_count }}</td>
                <td><code>{{ $t->user->username ?? '-' }}</code> @if($t->user?->isDemo())<span class="chip chip-demo">DEMO</span>@endif</td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('admin.guru.edit', $t) }}" class="btn btn-soft btn-icon" title="Ubah"><x-icon name="edit"/></a>
                        <form method="POST" action="{{ route('admin.guru.destroy', $t) }}" data-confirm="Data guru {{ $t->name }} beserta akunnya akan dihapus." data-confirm-title="Hapus guru?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="user-check" title="Data guru tidak ditemukan"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $teachers->links() }}
@endsection
