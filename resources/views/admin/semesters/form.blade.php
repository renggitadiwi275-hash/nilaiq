@extends('layouts.app')
@section('title', $semester->exists ? 'Ubah Semester' : 'Tambah Semester')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$semester->exists ? 'Ubah Semester' : 'Tambah Semester'" :crumbs="['Tahun Ajaran' => route('admin.tahun-ajaran.index'), ($semester->exists ? 'Ubah Semester' : 'Tambah Semester') => null]"/>

<form method="POST" action="{{ $semester->exists ? route('admin.semester.update', $semester) : route('admin.semester.store') }}" class="card reveal">
    @csrf
    @if($semester->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-select name="academic_year_id" label="Tahun ajaran" :value="$semester->academic_year_id" required placeholder="Pilih tahun ajaran" :options="$years->pluck('name', 'id')->all()"/>
        <x-select name="name" label="Semester" :value="$semester->name" required :options="['Ganjil' => 'Ganjil', 'Genap' => 'Genap']"/>
        <x-field name="start_date" type="date" label="Tanggal mulai" :value="optional($semester->start_date)->format('Y-m-d')" required/>
        <x-field name="end_date" type="date" label="Tanggal selesai" :value="optional($semester->end_date)->format('Y-m-d')" required/>
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
