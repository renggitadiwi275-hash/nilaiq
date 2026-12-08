@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
<div class="auth-top">
    <a href="{{ route('about') }}" class="btn btn-ghost btn-sm hide-sm"><x-icon name="info"/> Tentang</a>
    <a href="{{ route('team') }}" class="btn btn-ghost btn-sm hide-sm"><x-icon name="users"/> Tim Pengembang</a>
    @include('partials.theme-toggle')
</div>

<div class="auth-shell">
    <div class="auth-card page-enter">
        @include('auth._brand')

        <section class="auth-form">
            <h1>Selamat datang! 👋</h1>
            <p class="sub">Masuk untuk melanjutkan ke dashboard {{ setting('school_name') }}.</p>

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf
                <div class="field mb-2">
                    <label for="login">Username atau email</label>
                    <input id="login" name="login" type="text" class="input {{ $errors->has('login') ? 'is-invalid' : '' }}" value="{{ old('login') }}" autocomplete="username" autofocus required placeholder="username atau nama@sekolah.sch.id">
                    @error('login')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
                </div>
                <div class="field mb-2">
                    <label for="password">Kata sandi</label>
                    <div class="input-group">
                        <input id="password" name="password" type="password" class="input {{ $errors->has('password') ? 'is-invalid' : '' }}" autocomplete="current-password" required placeholder="••••••••">
                        <button type="button" class="btn btn-icon btn-soft addon" data-toggle-password="password" aria-label="Tampilkan kata sandi"><x-icon name="eye"/></button>
                    </div>
                    @error('password')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
                </div>
                <div class="flex between mb-2">
                    <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="padding:13px 18px;font-size:15px">
                    <x-icon name="arrow-right"/> Masuk
                </button>
            </form>

            <div class="auth-alt">
                <span>Belum punya akun?</span>
                <div class="auth-alt-links">
                    <a href="{{ route('register.student') }}" class="btn btn-ghost"><x-icon name="graduation"/> Daftar sebagai Siswa</a>
                    <a href="{{ route('register.teacher') }}" class="btn btn-ghost"><x-icon name="briefcase"/> Daftar sebagai Guru</a>
                </div>
                <p class="hint">Akun guru aktif setelah disetujui admin sekolah. Akun admin tidak dapat didaftarkan dari sini.</p>
            </div>
        </section>
    </div>
</div>
@endsection
