@extends('layouts.app')
@section('title', $teacher->exists ? 'Ubah Guru' : 'Tambah Guru')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$teacher->exists ? 'Ubah Data Guru' : 'Tambah Guru'" :crumbs="['Data Guru' => route('admin.guru.index'), ($teacher->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $teacher->exists ? route('admin.guru.update', $teacher) : route('admin.guru.store') }}" class="card reveal">
    @csrf
    @if($teacher->exists) @method('PUT') @endif

    <x-card-head icon="user-check" title="Identitas Guru"/>
    <div class="form-grid">
        <x-field name="name" label="Nama lengkap & gelar" :value="$teacher->name" required/>
        <x-field name="nip" label="NIP" :value="$teacher->nip"/>
        <x-select name="gender" label="Jenis kelamin" :value="$teacher->gender" placeholder="—" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']"/>
        <x-field name="phone" label="No. HP" :value="$teacher->phone"/>
        <x-field name="expertise" label="Bidang keahlian" :value="$teacher->expertise" placeholder="mis. Rekayasa Perangkat Lunak"/>
        <div class="field">
            <label>Peran</label>
            <div class="input input-static">{{ $teacher->exists && $teacher->homeroomClassroom ? 'Guru · Wali Kelas '.$teacher->homeroomClassroom->name : 'Guru Mata Pelajaran' }}</div>
            <div class="hint">Satu akun untuk guru dan wali kelas. Wali kelas ditetapkan di menu Data Kelas atau lewat persetujuan pengajuan.</div>
        </div>
        <x-field name="address" type="textarea" label="Alamat" :value="$teacher->address" :span="true"/>
    </div>

    <div class="mt-3"><x-card-head icon="key" title="Akun Login"/></div>
    <div class="form-grid">
        <x-field name="username" label="Username" :value="$teacher->user->username ?? ''" required/>
        <x-field name="email" type="email" label="Email" :value="$teacher->user->email ?? ''"/>
        <x-field name="password" type="password" :label="$teacher->exists ? 'Atur ulang kata sandi' : 'Kata sandi sementara'" autocomplete="new-password"
            :hint="$teacher->exists ? 'Kosongkan jika tidak diubah. Guru wajib menggantinya saat login berikutnya.' : 'Kosongkan agar dibuat acak. Guru wajib menggantinya saat login pertama.'"/>
    </div>

    <div class="form-actions">
        <a href="{{ route('admin.guru.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
