@extends('layouts.app')
@section('title', 'Data Kelas')
@section('page-title', 'Data Master')

@section('content')
<x-page-head title="Data Kelas" sub="Rombongan belajar, program keahlian, dan wali kelas." :crumbs="['Admin' => route('admin.dashboard'), 'Data Kelas' => null]">
    <button type="button" class="btn btn-ghost" data-modal-open="bulk-modal"><x-icon name="layers"/> Buat Banyak Kelas</button>
    <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tambah Kelas</a>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari nama kelas…"></div>
    <select name="tingkat" class="select" data-autosubmit>
        <option value="">Semua tingkat</option>
        @foreach(\App\Models\Classroom::LEVELS as $k => $v)<option value="{{ $k }}" @selected(request('tingkat') == $k)>Kelas {{ $v }}</option>@endforeach
    </select>
    <select name="program" class="select" data-autosubmit>
        <option value="">Semua program</option>
        @foreach($programs as $p)<option value="{{ $p->id }}" @selected(request('program') == $p->id)>{{ $p->code }}</option>@endforeach
    </select>
    <select name="tahun" class="select" data-autosubmit>
        <option value="">Semua tahun ajaran</option>
        @foreach($years as $y)<option value="{{ $y->id }}" @selected(request('tahun') == $y->id)>{{ $y->name }}</option>@endforeach
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Kelas</th><th>Program Keahlian</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th style="min-width:160px">Terisi</th><th></th></tr></thead>
        <tbody>
        @forelse($classrooms as $c)
            <tr>
                <td><div class="who"><span class="task-icon tone-purple" style="width:40px;height:40px"><x-icon name="layers"/></span><div><strong>{{ $c->name }}</strong><small>Tingkat {{ $c->level_label }}</small></div></div></td>
                <td>{{ $c->studyProgram->name ?? '-' }}</td>
                <td>{{ $c->academicYear->name ?? '-' }}</td>
                <td>{{ $c->homeroomTeacher->name ?? '—' }}</td>
                <td>
                    <div class="flex"><div class="progress sm grow"><span class="bar-praktik" data-progress="{{ min(100, $c->students_count / max(1, $c->capacity) * 100) }}"></span></div><b>{{ $c->students_count }}/{{ $c->capacity }}</b></div>
                </td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('admin.siswa.index', ['kelas' => $c->id]) }}" class="btn btn-ghost btn-icon" title="Lihat siswa"><x-icon name="users"/></a>
                        <a href="{{ route('admin.kelas.edit', $c) }}" class="btn btn-soft btn-icon" title="Ubah"><x-icon name="edit"/></a>
                        <form method="POST" action="{{ route('admin.kelas.destroy', $c) }}" data-confirm="Kelas {{ $c->name }} akan dihapus beserta penugasan mengajarnya." data-confirm-title="Hapus kelas?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="layers" title="Belum ada kelas"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $classrooms->links() }}

<div class="modal" id="bulk-modal" aria-hidden="true" role="dialog" aria-modal="true" @if($errors->hasAny(['levels', 'programs', 'parallel'])) data-open-on-load @endif>
    <div class="modal-box">
        <div class="modal-head"><span class="card-icon"><x-icon name="layers"/></span><h3>Buat Banyak Kelas</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><x-icon name="x"/></button></div>
        <form method="POST" action="{{ route('admin.kelas.bulk') }}">
            @csrf
            <p class="muted mb-2">Nama kelas dibuat otomatis: <b>tingkat + kode program + nomor</b>, mis. <b>X TKJ 1</b>, <b>X TKJ 2</b>, <b>XI TKJ 1</b>. Kelas yang sudah ada tidak diubah.</p>
            <div class="field mb-2">
                <label>Tingkat</label>
                <div class="check-grid">
                    @foreach(\App\Models\Classroom::LEVELS as $k => $v)
                        <label class="check"><input type="checkbox" name="levels[]" value="{{ $k }}" @checked(in_array($k, old('levels', [10, 11, 12])))> Kelas {{ $v }}</label>
                    @endforeach
                </div>
            </div>
            <div class="field mb-2">
                <label>Program keahlian</label>
                <div class="check-grid">
                    @forelse($programs as $p)
                        <label class="check"><input type="checkbox" name="programs[]" value="{{ $p->id }}" @checked(in_array($p->id, old('programs', [])))> <span><b>{{ $p->code }}</b> <small class="muted">{{ $p->name }}</small></span></label>
                    @empty
                        <span class="muted">Belum ada program keahlian. <a href="{{ route('admin.program-keahlian.create') }}" class="strong">Tambah dulu</a>.</span>
                    @endforelse
                </div>
            </div>
            <div class="form-grid cols-3">
                <x-field label="Rombel per tingkat" name="parallel" type="number" :value="old('parallel', 2)" min="1" max="10" required/>
                <x-field label="Kapasitas" name="capacity" type="number" :value="old('capacity', 36)" min="1" max="60" required/>
                <div class="field">
                    <label for="bulk-year">Tahun ajaran</label>
                    <select id="bulk-year" name="academic_year_id" class="select" required>
                        @foreach($years as $y)<option value="{{ $y->id }}" @selected(old('academic_year_id', $currentYear?->id) == $y->id)>{{ $y->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions"><button type="button" class="btn btn-ghost" data-modal-close>Batal</button><button type="submit" class="btn btn-primary"><x-icon name="check"/> Buat Kelas</button></div>
        </form>
    </div>
</div>
@endsection
