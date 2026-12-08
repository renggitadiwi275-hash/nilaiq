@extends('layouts.app')
@section('title', $classroom->exists ? 'Ubah Kelas' : 'Tambah Kelas')
@section('page-title', 'Data Master')

@section('content')
<x-page-head :title="$classroom->exists ? 'Ubah Kelas' : 'Tambah Kelas'" :crumbs="['Data Kelas' => route('admin.kelas.index'), ($classroom->exists ? 'Ubah' : 'Tambah') => null]"/>

<form method="POST" action="{{ $classroom->exists ? route('admin.kelas.update', $classroom) : route('admin.kelas.store') }}" class="card reveal">
    @csrf
    @if($classroom->exists) @method('PUT') @endif
    <x-card-head icon="layers" title="Informasi Kelas"/>
    <div class="form-grid">
        <x-field name="name" label="Nama kelas" :value="$classroom->name" required placeholder="mis. XI PPLG 1"/>
        <x-select name="grade_level" label="Tingkat" :value="$classroom->grade_level" required :options="collect(\App\Models\Classroom::LEVELS)->mapWithKeys(fn ($v, $k) => [$k => 'Kelas '.$v])->all()"/>
        <x-select name="study_program_id" label="Program keahlian" :value="$classroom->study_program_id" required placeholder="Pilih program"
            :options="$programs->mapWithKeys(fn ($p) => [$p->id => $p->code.' — '.$p->name])->all()"/>
        <x-select name="academic_year_id" label="Tahun ajaran" :value="$classroom->academic_year_id" required placeholder="Pilih tahun ajaran"
            :options="$years->pluck('name', 'id')->all()"/>
        <div class="field">
            <label>Wali kelas</label>
            <div class="input input-static">{{ $classroom->homeroomTeacher?->name ?? '— Belum ada —' }}</div>
            <div class="hint">Ditentukan oleh guru saat mendaftar sebagai <b>Guru sekaligus Wali Kelas</b> dan disetujui admin.</div>
            @if($classroom->homeroom_teacher_id)
                <label class="check mt-1"><input type="checkbox" name="release_homeroom" value="1"> Lepaskan wali kelas ini (mis. guru pindah tugas)</label>
            @endif
        </div>
        <x-field name="capacity" type="number" label="Kapasitas siswa" :value="$classroom->capacity" required min="1" max="60"/>
    </div>
    <div class="form-actions">
        <a href="{{ route('admin.kelas.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
    </div>
</form>
@endsection
