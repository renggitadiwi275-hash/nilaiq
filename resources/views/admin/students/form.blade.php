@extends('layouts.app')
@section('title', $student->exists ? 'Ubah Siswa' : 'Tambah Siswa')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$student->exists ? 'Ubah Data Siswa' : 'Tambah Siswa'" sub="Akun login siswa dibuat/diperbarui otomatis." :crumbs="['Data Siswa' => route('admin.siswa.index'), ($student->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $student->exists ? route('admin.siswa.update', $student) : route('admin.siswa.store') }}" enctype="multipart/form-data" class="card reveal">
    @csrf
    @if($student->exists) @method('PUT') @endif

    <x-card-head icon="user" title="Identitas Siswa"/>
    <div class="form-grid">
        <x-photo-input name="photo" label="Foto siswa" :src="$student->photo_url"/>
        <x-field name="name" label="Nama lengkap" :value="$student->name" required/>
        <x-select name="classroom_id" label="Kelas" :value="$student->classroom_id" required placeholder="Pilih kelas"
            :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name.' — '.($c->studyProgram->code ?? '')])->all()"/>
        <x-field name="nis" label="NIS" :value="$student->nis" hint="Opsional"/>
        <x-field name="nisn" label="NISN" :value="$student->nisn" hint="Opsional, 10 digit"/>
        <x-select name="gender" label="Jenis kelamin" :value="$student->gender" placeholder="—" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']"/>
        <x-select name="status" label="Status" :value="$student->status" required :options="\App\Models\Student::STATUSES"/>
        <x-field name="birth_place" label="Tempat lahir" :value="$student->birth_place"/>
        <x-field name="birth_date" type="date" label="Tanggal lahir" :value="optional($student->birth_date)->format('Y-m-d')"/>
        <x-field name="parent_name" label="Nama orang tua/wali" :value="$student->parent_name"/>
        <x-field name="parent_phone" label="No. HP orang tua" :value="$student->parent_phone"/>
        <x-field name="address" type="textarea" label="Alamat" :value="$student->address" :span="true"/>
    </div>

    <div class="mt-3"><x-card-head icon="key" title="Akun Login" sub="Siswa login memakai username atau email. Siswa juga dapat mendaftar sendiri dari halaman masuk."/></div>
    <div class="form-grid">
        <x-field name="username" label="Username" :value="$student->user->username ?? ''" hint="Wajib bila NIS kosong; bila dikosongkan dipakai NIS."/>
        <x-field name="email" type="email" label="Email" :value="$student->user->email ?? ''"/>
        <x-field name="password" type="password" :label="$student->exists ? 'Atur ulang kata sandi' : 'Kata sandi sementara'" autocomplete="new-password"
            :hint="$student->exists ? 'Kosongkan jika tidak diubah. Siswa wajib menggantinya saat login berikutnya.' : 'Kosongkan agar dibuat acak. Siswa wajib menggantinya saat login pertama.'"/>
    </div>

    <div class="form-actions">
        <a href="{{ route('admin.siswa.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
