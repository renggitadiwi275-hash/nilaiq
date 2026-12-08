@extends('layouts.app')
@section('title', $assignment->exists ? 'Ubah Tugas' : 'Buat Tugas')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head :title="$assignment->exists ? 'Ubah Tugas' : 'Buat Tugas Baru'" sub="Siswa di kelas terkait akan menerima notifikasi." :crumbs="['Tugas' => route('guru.assignments.index'), ($assignment->exists ? 'Ubah' : 'Buat') => null]"/>

<form method="POST" action="{{ $assignment->exists ? route('guru.assignments.update', $assignment) : route('guru.assignments.store') }}" enctype="multipart/form-data" class="card reveal" style="max-width:900px">
    @csrf
    @if($assignment->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-select name="teaching_assignment_id" label="Kelas & mata pelajaran" :value="$assignment->teaching_assignment_id" required placeholder="Pilih kelas & mapel" :span="true"
            :options="$tas->mapWithKeys(fn ($t) => [$t->id => $t->subject->name.' · '.$t->classroom->name])->all()"/>
        <x-field name="title" label="Judul tugas" :value="$assignment->title" required :span="true" placeholder="mis. Layout Responsif"/>
        <x-select name="aspect" label="Aspek kompetensi" :value="$assignment->aspect" required :options="\App\Models\AssessmentComponent::ASPECTS"/>
        <x-field name="due_at" type="datetime-local" label="Tenggat pengumpulan" :value="optional($assignment->due_at)->format('Y-m-d\TH:i')" required/>
        <x-field name="description" type="textarea" label="Instruksi" :value="$assignment->description" :span="true" rows="6"/>
        <x-file-input name="attachment" label="Lampiran (opsional)" :current="$assignment->attachment_name"/>
        @if($assignment->attachment_path)
            <div class="field span-2 flex">
                <a href="{{ route('files.show', ['lampiran', $assignment->id]) }}" target="_blank" data-preview="Lampiran: {{ $assignment->attachment_name ?? $assignment->title }}" class="btn btn-ghost btn-sm"><x-icon name="eye"/> Lihat lampiran saat ini</a>
                <label class="check"><input type="checkbox" name="remove_attachment" value="1"> Hapus lampiran</label>
            </div>
        @endif
    </div>
    <div class="form-actions">
        <a href="{{ $assignment->exists ? route('guru.assignments.show', $assignment) : route('guru.assignments.index') }}" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="send"/> {{ $assignment->exists ? 'Simpan perubahan' : 'Terbitkan tugas' }}</button>
    </div>
</form>
@endsection
