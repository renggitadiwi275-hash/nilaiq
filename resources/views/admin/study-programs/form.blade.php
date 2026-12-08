@extends('layouts.app')
@section('title', $program->exists ? 'Ubah Program' : 'Tambah Program')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$program->exists ? 'Ubah Program Keahlian' : 'Tambah Program Keahlian'" :crumbs="['Program Keahlian' => route('admin.program-keahlian.index'), ($program->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $program->exists ? route('admin.program-keahlian.update', $program) : route('admin.program-keahlian.store') }}" class="card reveal">
    @csrf
    @if($program->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="code" label="Kode" :value="$program->code" required placeholder="mis. PPLG"/>
        <x-field name="name" label="Nama program keahlian" :value="$program->name" required/>
        <x-field name="head_name" label="Ketua program" :value="$program->head_name"/>
        <x-field name="description" type="textarea" label="Deskripsi" :value="$program->description" :span="true"/>
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.program-keahlian.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
