@extends('layouts.app')
@section('title', $subject->exists ? 'Ubah Mapel' : 'Tambah Mapel')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$subject->exists ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran'" :crumbs="['Mata Pelajaran' => route('admin.mapel.index'), ($subject->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $subject->exists ? route('admin.mapel.update', $subject) : route('admin.mapel.store') }}" class="card reveal">
    @csrf
    @if($subject->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="name" label="Nama mata pelajaran" :value="$subject->name" required/>
        <x-field name="code" label="Kode" :value="$subject->code" required placeholder="mis. PWEB"/>
        <x-select name="group" label="Kelompok" :value="$subject->group" required :options="\App\Models\Subject::GROUPS"/>
        <x-select name="study_program_id" label="Program keahlian" :value="$subject->study_program_id" placeholder="Semua program (mapel umum)"
            :options="$programs->mapWithKeys(fn ($p) => [$p->id => $p->code.' — '.$p->name])->all()" hint="Wajib untuk mapel kejuruan."/>
        <x-field name="kkm" type="number" label="KKM" :value="$subject->kkm" required min="0" max="100" step="0.01"
            hint="Predikat: D < KKM ≤ C < B < A, dengan interval (100 − KKM) / 3."/>
        <x-select name="icon" label="Ikon" :value="$subject->icon" required :options="\App\Models\Subject::ICONS"/>
        <x-field name="description" type="textarea" label="Deskripsi" :value="$subject->description" :span="true"/>
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.mapel.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
