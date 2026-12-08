@extends('layouts.app')
@section('title', 'Ubah Akun')
@section('page-title', 'Sistem')

@section('content')
<x-page-head :title="'Ubah Akun: '.$user->name" :sub="$user->role === 'wali_kelas' ? 'Guru · Wali Kelas' : $user->role_label" :crumbs="['Akun Pengguna' => route('admin.pengguna.index'), 'Ubah' => null]"/>

<form method="POST" action="{{ route('admin.pengguna.update', $user) }}" class="card reveal" style="max-width:760px">
    @csrf
    @method('PUT')
    <div class="form-grid">
        <x-field name="name" label="Nama" :value="$user->name" required/>
        <x-field name="username" label="Username" :value="$user->username" required/>
        <x-field name="email" type="email" label="Email" :value="$user->email"/>
        <x-field name="password" type="password" label="Atur ulang kata sandi" autocomplete="new-password"
            :hint="$user->id === auth()->id() ? 'Kosongkan bila tidak diganti. Untuk akun sendiri, lebih aman lewat menu Profil.' : 'Kosongkan bila tidak diganti. Kata sandi ini bersifat sementara: pengguna wajib menggantinya saat login berikutnya.'"/>
        @if($user->exists && $user->id !== auth()->id())
            <div class="field span-2"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Akun aktif (dapat login)</label></div>
        @elseif($user->exists)
            <input type="hidden" name="is_active" value="1">
        @endif
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.pengguna.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
