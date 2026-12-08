@extends('layouts.app')
@section('title', 'Dokumen')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Dokumen & Materi" :sub="'Unggah, pratinjau, dan kelola berkas pembelajaran · total '.nq_filesize((int) $totalSize)">
    <button type="button" class="btn btn-primary" data-modal-open="doc-modal" data-reset data-title="Unggah Dokumen" data-action="{{ route('guru.documents.store') }}" data-method="POST"><x-icon name="upload"/> Unggah Dokumen</button>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari judul atau nama berkas…"></div>
    <select name="penugasan" class="select" data-autosubmit>
        <option value="">Semua kelas & mapel</option>
        @foreach($tas as $ta)<option value="{{ $ta->id }}" @selected(request('penugasan') == $ta->id)>{{ $ta->subject->name }} · {{ $ta->classroom->name }}</option>@endforeach
    </select>
    <select name="kategori" class="select" data-autosubmit>
        <option value="">Semua kategori</option>
        @foreach(\App\Models\LearningDocument::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Dokumen</th><th>Kelas & Mapel</th><th>Kategori</th><th class="num">Ukuran</th><th>Diunggah</th><th></th></tr></thead>
        <tbody>
        @forelse($documents as $doc)
            <tr>
                <td>
                    <div class="who">
                        <span class="task-icon tone-blue" style="width:40px;height:40px;font-size:10px;font-weight:800">{{ $doc->extension }}</span>
                        <div><strong>{{ $doc->title }}</strong><small>{{ $doc->file_name }}</small></div>
                    </div>
                </td>
                <td>{{ $doc->teachingAssignment->subject->name }}<br><small class="muted">{{ $doc->teachingAssignment->classroom->name }}</small></td>
                <td><span class="chip chip-violet">{{ \App\Models\LearningDocument::CATEGORIES[$doc->category] }}</span></td>
                <td class="num">{{ nq_filesize($doc->size) }}</td>
                <td>{{ nq_date($doc->created_at, 'd M Y') }}</td>
                <td class="actions-cell">
                    <div class="actions">
                        @if($doc->isPreviewable())
                            <a href="{{ route('files.show', ['dokumen', $doc->id]) }}" target="_blank" data-preview="{{ $doc->file_name ?? $doc->title }}" class="btn btn-ghost btn-icon" title="Pratinjau"><x-icon name="eye"/></a>
                        @endif
                        <a href="{{ route('files.show', ['dokumen', $doc->id]) }}?download=1" class="btn btn-ghost btn-icon" title="Unduh"><x-icon name="download"/></a>
                        <button type="button" class="btn btn-soft btn-icon" title="Ubah" data-modal-open="doc-modal" data-title="Ubah Dokumen" data-method="PUT"
                                data-action="{{ route('guru.documents.update', $doc) }}"
                                data-fill="{{ nq_json(['teaching_assignment_id' => $doc->teaching_assignment_id, 'title' => $doc->title, 'category' => $doc->category, 'description' => $doc->description]) }}"><x-icon name="edit"/></button>
                        <form method="POST" action="{{ route('guru.documents.destroy', $doc) }}" data-confirm="Dokumen “{{ $doc->title }}” akan dihapus permanen." data-confirm-title="Hapus dokumen?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="folder" title="Belum ada dokumen" text="Unggah materi, modul ajar, rubrik, atau soal untuk kelas Anda."/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $documents->links() }}

<div class="modal" id="doc-modal" aria-hidden="true" role="dialog" aria-modal="true" @if($errors->any()) data-open-on-load @endif>
    <div class="modal-box">
        <div class="modal-head">
            <span class="card-icon"><x-icon name="upload"/></span>
            <h3 data-modal-title>Unggah Dokumen</h3>
            <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><x-icon name="x"/></button>
        </div>
        <form method="POST" action="{{ route('guru.documents.store') }}" enctype="multipart/form-data" data-modal-form>
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div class="grid">
                <x-select name="teaching_assignment_id" label="Kelas & mapel" required placeholder="Pilih kelas & mapel" :value="request('penugasan')"
                    :options="$tas->mapWithKeys(fn ($t) => [$t->id => $t->subject->name.' · '.$t->classroom->name])->all()"/>
                <x-field name="title" label="Judul dokumen" required/>
                <x-select name="category" label="Kategori" required :options="\App\Models\LearningDocument::CATEGORIES"/>
                <x-field name="description" type="textarea" label="Deskripsi" rows="3"/>
                <x-file-input name="file" label="Berkas" :span="false" hint="PDF, Office, ZIP, gambar, TXT · maks. 10 MB (saat mengubah: kosongkan bila tidak diganti)"/>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
