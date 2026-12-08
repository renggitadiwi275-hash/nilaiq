@extends('layouts.app')
@section('title', $year->exists ? 'Ubah Tahun Ajaran' : 'Tambah Tahun Ajaran')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$year->exists ? 'Ubah Tahun Ajaran' : 'Tambah Tahun Ajaran'" :crumbs="['Tahun Ajaran' => route('admin.tahun-ajaran.index'), ($year->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $year->exists ? route('admin.tahun-ajaran.update', $year) : route('admin.tahun-ajaran.store') }}" class="card reveal">
    @csrf
    @if($year->exists) @method('PUT') @endif
    <div class="form-grid cols-3">
        <x-field name="name" label="Tahun ajaran" :value="$year->name" required placeholder="2026/2027"/>
        <x-field name="start_date" type="date" label="Tanggal mulai" :value="optional($year->start_date)->format('Y-m-d')" required/>
        <x-field name="end_date" type="date" label="Tanggal selesai" :value="optional($year->end_date)->format('Y-m-d')" required/>
        @unless($year->exists)
            <div class="field span-all">
                <label class="check"><input type="checkbox" name="generate_semesters" value="1" checked> Buat otomatis Semester Ganjil & Genap</label>
            </div>
        @endunless
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
