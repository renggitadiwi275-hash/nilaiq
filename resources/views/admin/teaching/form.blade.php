@extends('layouts.app')
@section('title', $ta->exists ? 'Ubah Penugasan' : 'Tambah Penugasan')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$ta->exists ? 'Ubah Penugasan Mengajar' : 'Tambah Penugasan Mengajar'" :crumbs="['Penugasan Guru' => route('admin.penugasan.index'), ($ta->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $ta->exists ? route('admin.penugasan.update', $ta) : route('admin.penugasan.store') }}" class="card reveal">
    @csrf
    @if($ta->exists) @method('PUT') @endif
    @unless($ta->exists)
        <div class="alert alert-info"><x-icon name="info"/><div>Penugasan baru otomatis mendapat komponen bawaan: <b>{{ \App\Models\TeachingAssignment::defaultTemplateLabel() }}</b>. Guru dapat mengubahnya di menu Komponen & Bobot.</div></div>
    @endunless
    <div class="form-grid">
        <x-select name="teacher_id" label="Guru" :value="$ta->teacher_id" required placeholder="Pilih guru" :options="$teachers->pluck('name', 'id')->all()"/>
        <x-select name="subject_id" label="Mata pelajaran" :value="$ta->subject_id" required placeholder="Pilih mapel" :options="$subjects->mapWithKeys(fn ($s) => [$s->id => $s->name.' ('.$s->code.')'])->all()"/>
        <x-select name="classroom_id" label="Kelas" :value="$ta->classroom_id" required placeholder="Pilih kelas" :options="$classrooms->pluck('name', 'id')->all()"/>
        <x-select name="semester_id" label="Semester" :value="$ta->semester_id" required placeholder="Pilih semester" :options="$semesters->mapWithKeys(fn ($s) => [$s->id => $s->label])->all()"/>
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.penugasan.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
