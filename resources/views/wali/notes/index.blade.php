@extends('layouts.app')
@section('title', 'Catatan Siswa')
@section('page-title', 'Wali Kelas')

@section('content')
<x-page-head title="Catatan Perkembangan Siswa" :sub="'Kelas '.$classroom->name.' · catatan terbaru tampil di rapor'">
    <button type="button" class="btn btn-primary" data-modal-open="note-modal" data-reset data-title="Tambah Catatan" data-method="POST" data-action="{{ route('wali.notes.store') }}"><x-icon name="plus"/> Tambah Catatan</button>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari isi catatan…"></div>
    <select name="siswa" class="select" data-autosubmit>
        <option value="">Semua siswa</option>
        @foreach($students as $s)<option value="{{ $s->id }}" @selected(request('siswa') == $s->id)>{{ $s->name }}</option>@endforeach
    </select>
    <select name="kategori" class="select" data-autosubmit>
        <option value="">Semua kategori</option>
        @foreach(\App\Models\StudentNote::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="task-list">
    @forelse($notes as $note)
        <div class="task reveal" style="align-items:flex-start;padding:14px 16px">
            <x-avatar :name="$note->student->name" :src="$note->student->photo_url" :size="42"/>
            <div class="task-body">
                <div class="task-title">{{ $note->student->name }}</div>
                <div class="task-meta"><span class="chip chip-violet">{{ \App\Models\StudentNote::CATEGORIES[$note->category] }}</span> {{ nq_date($note->noted_on, 'd M Y') }} · oleh {{ $note->author->name ?? '-' }}</div>
                <p style="font-weight:600;margin-top:6px;white-space:pre-line">{{ $note->note }}</p>
            </div>
            <div class="actions flex">
                <button type="button" class="btn btn-soft btn-icon" title="Ubah" data-modal-open="note-modal" data-title="Ubah Catatan" data-method="PUT" data-action="{{ route('wali.notes.update', $note) }}"
                        data-fill="{{ nq_json(['student_id' => $note->student_id, 'category' => $note->category, 'noted_on' => $note->noted_on->format('Y-m-d'), 'note' => $note->note]) }}"><x-icon name="edit"/></button>
                <form method="POST" action="{{ route('wali.notes.destroy', $note) }}" data-confirm="Catatan untuk {{ $note->student->name }} akan dihapus." data-confirm-title="Hapus catatan?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                </form>
            </div>
        </div>
    @empty
        <div class="card"><x-empty icon="message" title="Belum ada catatan" text="Catat perkembangan akademik, karakter, prestasi, atau kehadiran siswa."/></div>
    @endforelse
</div>
{{ $notes->links() }}

<div class="modal" id="note-modal" aria-hidden="true" role="dialog" aria-modal="true" @if($errors->any()) data-open-on-load @endif>
    <div class="modal-box">
        <div class="modal-head"><span class="card-icon"><x-icon name="message"/></span><h3 data-modal-title>Tambah Catatan</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><x-icon name="x"/></button></div>
        <form method="POST" action="{{ route('wali.notes.store') }}" data-modal-form>
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div class="form-grid">
                <x-select name="student_id" label="Siswa" required placeholder="Pilih siswa" :value="request('siswa')" :options="$students->pluck('name', 'id')->all()" :span="true"/>
                <x-select name="category" label="Kategori" required :options="\App\Models\StudentNote::CATEGORIES"/>
                <x-field name="noted_on" type="date" label="Tanggal" required :value="now()->format('Y-m-d')"/>
                <x-field name="note" type="textarea" label="Catatan" required :span="true" rows="4"/>
            </div>
            <div class="form-actions"><button type="button" class="btn btn-ghost" data-modal-close>Batal</button><button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button></div>
        </form>
    </div>
</div>
@endsection
