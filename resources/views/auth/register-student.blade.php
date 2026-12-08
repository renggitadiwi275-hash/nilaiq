@extends('layouts.guest')
@section('title', 'Daftar Siswa')

@section('content')
<div class="auth-top">
    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left"/> Masuk</a>
    @include('partials.theme-toggle')
</div>

<div class="auth-shell">
    <div class="auth-card page-enter">
        @include('auth._brand', [
            'heading' => 'Daftar sebagai Siswa',
            'points' => [
                ['check-circle', 'Akun langsung aktif setelah mendaftar'],
                ['clipboard', 'Lihat nilai, progres, dan status ketuntasan'],
                ['file-text', 'Kumpulkan tugas dan unduh rapor digital'],
            ],
        ])

        <section class="auth-form">
            <h1>Buat akun siswa</h1>
            <p class="sub">Cukup isi data berikut. NIS/NISN tidak diperlukan.</p>

            <form method="POST" action="{{ route('register.student.store') }}" novalidate>
                @csrf
                <div class="grid gap-sm">
                    <x-field name="name" label="Nama lengkap" required autocomplete="name" placeholder="Nama sesuai data sekolah"/>
                    <div class="form-grid">
                        <x-field name="username" label="Username" autocomplete="username" hint="Opsional jika memakai email; huruf, angka, - atau _" placeholder="mis. aulia_putri"/>
                        <x-field name="email" type="email" label="Email" autocomplete="email" hint="Isi username atau email. Email bisa dipakai untuk masuk." placeholder="nama@email.com"/>
                    </div>
                    <div class="field">
                        <label for="classroom_id">Kelas <span class="req">*</span></label>
                        <select id="classroom_id" name="classroom_id" class="select {{ $errors->has('classroom_id') ? 'is-invalid' : '' }}" required>
                            <option value="">Pilih kelas</option>
                            @foreach($classrooms->groupBy('level_label') as $level => $group)
                                <optgroup label="Kelas {{ $level }}">
                                    @foreach($group as $c)
                                        <option value="{{ $c->id }}" @selected(old('classroom_id') == $c->id)>{{ $c->name }} — {{ $c->studyProgram->name ?? '' }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @if($classrooms->isEmpty())<div class="hint">Belum ada kelas. Hubungi admin sekolah.</div>@endif
                        @error('classroom_id')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="password">Kata sandi <span class="req">*</span></label>
                            <div class="input-group">
                                <input id="password" name="password" type="password" class="input {{ $errors->has('password') ? 'is-invalid' : '' }}" required autocomplete="new-password" placeholder="Min. 8 karakter">
                                <button type="button" class="btn btn-icon btn-soft addon" data-toggle-password="password" aria-label="Tampilkan kata sandi"><x-icon name="eye"/></button>
                            </div>
                            <div class="hint">Minimal 8 karakter, berisi huruf dan angka.</div>
                            @error('password')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
                        </div>
                        <x-field name="password_confirmation" type="password" label="Ulangi kata sandi" required autocomplete="new-password"/>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-3" style="padding:13px 18px;font-size:15px"><x-icon name="check"/> Daftar & Masuk</button>
            </form>

            <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a> · Guru? <a href="{{ route('register.teacher') }}">Daftar sebagai guru</a></p>
        </section>
    </div>
</div>
@endsection
