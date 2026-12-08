@extends('layouts.app')
@section('title', 'Akun Pengguna')
@section('page-title', 'Sistem')

@section('content')
<x-page-head title="Akun Pengguna" sub="Kelola akses login, status aktif, dan kata sandi seluruh pengguna." :crumbs="['Admin' => route('admin.dashboard'), 'Akun Pengguna' => null]">
    @if(($counts['pending'] ?? 0) > 0)
        <a href="{{ route('admin.approvals.index') }}" class="btn btn-primary"><x-icon name="user-check"/> {{ $counts['pending'] }} menunggu persetujuan</a>
    @endif
</x-page-head>

<div class="stats reveal">
    <x-stat icon="stat-teacher" tone="pink" :value="$counts['admin'] ?? 0" label="Admin Sekolah"/>
    <x-stat icon="stat-book" tone="purple" :value="($counts['guru'] ?? 0) + ($counts['wali_kelas'] ?? 0)" label="Guru (termasuk wali kelas)"/>
    <x-stat icon="stat-layers" tone="orange" :value="$counts['wali_kelas'] ?? 0" label="Guru yang menjadi wali kelas"/>
    <x-stat icon="stat-users" tone="teal" :value="$counts['siswa'] ?? 0" label="Siswa"/>
</div>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari nama, username, atau email…"></div>
    <select name="role" class="select" data-autosubmit>
        <option value="">Semua peran</option>
        @foreach(\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="status" class="select" data-autosubmit>
        <option value="">Semua status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Pengguna</th><th>Username</th><th>Peran</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($users as $u)
            <tr>
                <td><div class="who"><x-avatar :user="$u" :size="38"/><div><strong>{{ $u->name }}</strong><small>{{ $u->email ?? '-' }}</small></div></div></td>
                <td><code>{{ $u->username }}</code> @if($u->isDemo())<span class="chip chip-demo">DEMO</span>@endif</td>
                <td>
                    <span class="chip chip-primary">{{ $u->role === 'wali_kelas' ? 'Guru · Wali Kelas' : $u->role_label }}</span>
                    @if(! $u->isApproved())<span class="chip {{ $u->isPending() ? 'chip-warn' : 'chip-danger' }}">{{ $u->approval_label }}</span>@endif
                    @if($u->must_change_password)<span class="chip" title="Kata sandi sementara, wajib diganti saat login">Sandi sementara</span>@endif
                </td>
                <td>{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Belum pernah' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.pengguna.toggle', $u) }}">
                        @csrf
                        <button type="submit" class="chip {{ $u->is_active ? 'chip-success' : 'chip-danger' }}" style="border:0;cursor:pointer" title="Klik untuk mengubah status" @disabled($u->id === auth()->id())>
                            <x-icon name="{{ $u->is_active ? 'check' : 'x' }}"/> {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                </td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('admin.pengguna.edit', $u) }}" class="btn btn-soft btn-icon" title="Ubah / reset kata sandi"><x-icon name="key"/></a>
                        @if($u->role === 'admin' && $u->id !== auth()->id() && ! in_array($u->username, array_column(\App\Services\AdminAccountService::FOUNDERS, 'username'), true))
                            <form method="POST" action="{{ route('admin.pengguna.destroy', $u) }}" data-confirm="Akun admin {{ $u->name }} akan dihapus." data-confirm-title="Hapus akun?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="key" title="Akun tidak ditemukan"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $users->links() }}
@endsection
