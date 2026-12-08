@extends('layouts.guest')
@section('title', 'Daftar Guru')

@section('content')
<div class="auth-top">
    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left"/> Masuk</a>
    @include('partials.theme-toggle')
</div>

<div class="auth-shell">
    <div class="auth-card auth-wide page-enter">
        @include('auth._brand', [
            'heading' => 'Daftar sebagai Guru',
            'points' => [
                ['send', 'Ajukan mata pelajaran dan kelas yang Anda ajar'],
                ['user-check', 'Admin sekolah meninjau dan menyetujui pengajuan'],
                ['users', 'Pilih: Guru, atau Guru sekaligus Wali Kelas (satu akun)'],
            ],
        ])

        <section class="auth-form">
            <h1>Buat akun guru</h1>
            <p class="sub">Akun aktif setelah disetujui admin. Sebelum itu Anda belum dapat mengelola nilai.</p>

            @php
                $oldSubjects = array_map('intval', (array) old('subjects', []));
                $oldClasses = array_map('intval', (array) old('classrooms', []));
            @endphp

            <form method="POST" action="{{ route('register.teacher.store') }}" novalidate>
                @csrf
                <div class="form-step"><span class="step-no">1</span> Data akun</div>
                <div class="form-grid">
                    <x-field name="name" label="Nama lengkap & gelar" required autocomplete="name" :span="true" placeholder="mis. Siti Rahma, S.Kom."/>
                    <x-field name="username" label="Username" autocomplete="username" hint="Opsional jika memakai email; huruf, angka, - atau _"/>
                    <x-field name="email" type="email" label="Email" autocomplete="email" hint="Isi username atau email untuk masuk." placeholder="nama@sekolah.sch.id"/>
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

                <div class="form-step mt-3"><span class="step-no">2</span> Jenis pendaftaran</div>
                @php($choice = old('role_choice', 'guru'))
                <div class="role-choice" role="radiogroup" aria-label="Jenis pendaftaran">
                    <label class="role-option">
                        <input type="radio" name="role_choice" value="guru" @checked($choice === 'guru')>
                        <span><x-icon name="book"/> <b>Guru</b><small>Mengelola nilai, tugas, dan remedial mapel yang diajar.</small></span>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="role_choice" value="guru_wali" data-reveal-radio="#homeroom-field" @checked($choice === 'guru_wali')>
                        <span><x-icon name="users"/> <b>Guru sekaligus Wali Kelas</b><small>Satu akun: fitur guru + fitur wali untuk satu kelas.</small></span>
                    </label>
                </div>
                @error('role_choice')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
                <div id="homeroom-field" class="field mt-2" @if($choice !== 'guru_wali') hidden @endif>
                    <label for="homeroom_classroom_id">Kelas yang menjadi tanggung jawab Anda <span class="req">*</span></label>
                    <select id="homeroom_classroom_id" name="homeroom_classroom_id" class="select {{ $errors->has('homeroom_classroom_id') ? 'is-invalid' : '' }}">
                        <option value="">Pilih kelas</option>
                        @foreach($classrooms->groupBy('level_label') as $level => $group)
                            <optgroup label="Kelas {{ $level }}">
                                @foreach($group as $c)
                                    <option value="{{ $c->id }}" @selected(old('homeroom_classroom_id') == $c->id) @disabled($c->homeroom_teacher_id)>{{ $c->name }}{{ $c->homeroom_teacher_id ? ' — sudah ada wali kelas' : '' }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <div class="hint">Admin hanya meninjau dan menyetujui/menolak pendaftaran Anda. Peran tidak dapat diubah sendiri setelah disetujui.</div>
                    @error('homeroom_classroom_id')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
                </div>

                <div class="form-step mt-3"><span class="step-no">3</span> Mata pelajaran yang diampu</div>
                @include('shared.subject-picker', ['subjects' => $subjects, 'selected' => $oldSubjects])
                @error('subjects')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror

                <div class="form-step mt-3"><span class="step-no">4</span> Kelas yang diajar</div>
                @include('shared.class-picker', ['classrooms' => $classrooms, 'selected' => $oldClasses, 'name' => 'classrooms[]'])
                @error('classrooms')<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
                <p class="hint mt-1">Mapel kejuruan hanya diajukan untuk kelas dengan program keahlian yang sama.</p>

                <div class="mt-2"><x-field name="note" label="Catatan untuk admin" placeholder="Opsional, mis. jam mengajar atau keterangan lain" maxlength="255"/></div>

                <button type="submit" class="btn btn-primary btn-block mt-3" style="padding:13px 18px;font-size:15px"><x-icon name="send"/> Kirim Pendaftaran</button>
            </form>

            <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a> · Siswa? <a href="{{ route('register.student') }}">Daftar sebagai siswa</a></p>
        </section>
    </div>
</div>
@endsection
