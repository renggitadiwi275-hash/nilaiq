@extends('layouts.app')
@section('title', $member->exists ? 'Ubah Anggota' : 'Tambah Anggota')
@section('page-title', 'Sistem')

@section('content')
<x-page-head :title="$member->exists ? 'Ubah Anggota Tim' : 'Tambah Anggota Tim'" sub="Gunakan foto individual (bukan foto kelompok)." :crumbs="['Tim Pengembang' => route('admin.tim-pengembang.index'), ($member->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $member->exists ? route('admin.tim-pengembang.update', $member) : route('admin.tim-pengembang.store') }}" enctype="multipart/form-data" class="card reveal" style="max-width:820px">
    @csrf
    @if($member->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-photo-input name="photo" label="Foto anggota" :src="$member->photo_url" :round="true" hint="Foto individual · JPG/PNG/WebP · maks. 3 MB"/>
        <x-field name="name" label="Nama lengkap" :value="$member->name" required/>
        <x-field name="nim" label="NIM" :value="$member->nim" required/>
        <x-field name="responsibility" type="textarea" label="Tanggung jawab utama" :value="$member->responsibility" required :span="true" rows="6"
            hint="Tulis satu butir per baris; akan tampil sebagai daftar." placeholder="mis. Perancangan database"/>
        <x-field name="sort_order" type="number" label="Urutan tampil" :value="$member->sort_order" min="0"/>
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.tim-pengembang.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
