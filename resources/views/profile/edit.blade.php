@extends('layouts.app')
@section('title', 'Profil')
@section('page-title', 'Profil Saya')

@section('content')
<x-page-head title="Profil Saya" sub="Kelola foto, kontak, preferensi tema, dan keamanan akun."/>

@if($user->must_change_password)
    <div class="alert alert-warn reveal"><x-icon name="lock"/>
        <div>Anda masih memakai <b>kata sandi sementara</b>. Ganti kata sandi pada kartu <b>Ganti Kata Sandi</b> untuk mulai memakai aplikasi.</div>
    </div>
@endif

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="user" title="Informasi Profil" sub="{{ $user->role_label }}"/>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="form-grid">
                <x-photo-input name="avatar" label="Foto profil" :src="$user->avatar_url" :round="true" remove-name="remove_avatar"/>

                @if($user->role === 'siswa')
                    <div class="field">
                        <label>Nama lengkap</label>
                        <input class="input" value="{{ $user->name }}" disabled>
                        <div class="hint">Nama resmi siswa hanya dapat diubah oleh admin sekolah.</div>
                    </div>
                @else
                    <x-field name="name" label="Nama lengkap" :value="$user->name" required/>
                @endif
                <div class="field">
                    <label>Username</label>
                    <input class="input" value="{{ $user->username }}" disabled>
                </div>
                <x-field name="email" type="email" label="Email" :value="$user->email" placeholder="nama@sekolah.sch.id"/>
                <x-field name="phone" label="{{ $user->role === 'siswa' ? 'No. HP orang tua' : 'No. HP' }}" :value="$user->teacher->phone ?? $user->student->parent_phone ?? ''"/>
                @if($user->teacher || $user->student)
                    <x-field name="address" type="textarea" label="Alamat" :value="$user->teacher->address ?? $user->student->address ?? ''" :span="true"/>
                @endif

                <div class="field span-2">
                    <label>Tema tampilan</label>
                    <div class="flex flex-wrap">
                        <label class="check btn btn-ghost"><input type="radio" name="theme" value="light" {{ old('theme', $user->theme) === 'light' ? 'checked' : '' }}> ☀️ Light Mode (Pink)</label>
                        <label class="check btn btn-ghost"><input type="radio" name="theme" value="dark" {{ old('theme', $user->theme) === 'dark' ? 'checked' : '' }}> 🌙 Dark Mode (Navy)</label>
                    </div>
                    <div class="hint">Semua pengguna bebas memilih tema. Pilihan tersimpan dan berlaku di semua halaman.</div>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><x-icon name="check"/> Simpan profil</button>
            </div>
        </form>
    </div>

    <div class="grid" style="align-content:start">
        <div class="card reveal {{ $user->must_change_password ? 'card-attention' : '' }}" id="kata-sandi">
            <x-card-head icon="lock" title="Ganti Kata Sandi"/>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf @method('PUT')
                <div class="grid">
                    <x-field name="current_password" type="password" :label="$user->must_change_password ? 'Kata sandi sementara' : 'Kata sandi saat ini'" required autocomplete="current-password" :autofocus="$user->must_change_password"/>
                    <x-field name="password" type="password" label="Kata sandi baru" required hint="Minimal 8 karakter, mengandung huruf dan angka." autocomplete="new-password"/>
                    <x-field name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password"/>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit"><x-icon name="key"/> Perbarui kata sandi</button></div>
            </form>
        </div>
        <div class="card reveal">
            <x-card-head icon="info" title="Detail Akun"/>
            <dl class="kv">
                <dt>Peran</dt><dd>{{ $user->role === 'wali_kelas' ? 'Guru · Wali Kelas' : $user->role_label }}</dd>
                @if($user->student)
                    <dt>NIS / NISN</dt><dd>{{ $user->student->nis ?? '-' }} / {{ $user->student->nisn ?? '-' }}</dd>
                    <dt>Kelas</dt><dd>{{ $user->student->classroom->name ?? '-' }}</dd>
                @endif
                @if($user->teacher)
                    <dt>NIP</dt><dd>{{ $user->teacher->nip ?? '-' }}</dd>
                    <dt>Keahlian</dt><dd>{{ $user->teacher->expertise ?? '-' }}</dd>
                @endif
                <dt>Login terakhir</dt><dd>{{ $user->last_login_at ? nq_date($user->last_login_at, 'd M Y, H:i') : '-' }}</dd>
            </dl>
        </div>
    </div>
</div>
@endsection
