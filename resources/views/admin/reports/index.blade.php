@extends('layouts.app')
@section('title', 'Laporan PDF')
@section('page-title', 'Sistem')

@section('content')
<x-page-head title="Laporan PDF" sub="Buat dan unduh laporan resmi dalam format PDF." :crumbs="['Admin' => route('admin.dashboard'), 'Laporan PDF' => null]"/>

<div class="dash-row even">
    <form method="GET" action="{{ route('admin.reports.classroom') }}" class="card reveal" data-no-loader>
        <x-card-head icon="file-text" title="Rekap Nilai & Ketuntasan Kelas" sub="Nilai akhir seluruh mapel, rata-rata, dan status ketuntasan siswa."/>
        <div class="grid">
            <x-select name="kelas" label="Kelas" required placeholder="Pilih kelas" :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name.' ('.$c->students_count.' siswa)'])->all()"/>
            <x-select name="semester" label="Semester" :value="$current?->id" required :options="$semesters->mapWithKeys(fn ($s) => [$s->id => $s->label])->all()"/>
        </div>
        <div class="form-actions"><button class="btn btn-ghost" type="submit" name="preview" value="1" formtarget="_blank"><x-icon name="eye"/> Pratinjau</button><button class="btn btn-primary" type="submit"><x-icon name="download"/> Unduh PDF</button></div>
    </form>

    <form method="GET" action="{{ route('admin.reports.students') }}" class="card reveal" data-no-loader>
        <x-card-head icon="users" title="Daftar Siswa" sub="Identitas siswa per kelas atau seluruh sekolah."/>
        <div class="grid">
            <x-select name="kelas" label="Kelas" placeholder="Semua kelas" :options="$classrooms->pluck('name', 'id')->all()"/>
            <x-select name="status" label="Status" placeholder="Semua status" :options="\App\Models\Student::STATUSES"/>
        </div>
        <div class="form-actions"><button class="btn btn-ghost" type="submit" name="preview" value="1" formtarget="_blank"><x-icon name="eye"/> Pratinjau</button><button class="btn btn-primary" type="submit"><x-icon name="download"/> Unduh PDF</button></div>
    </form>
</div>

<div class="card reveal">
    <x-card-head icon="info" title="Laporan lainnya"/>
    <ul class="muted" style="font-weight:600;margin:0;padding-left:18px">
        <li>Rekap nilai per mapel: menu <b>Rekap Nilai</b> pada akun guru.</li>
        <li>Rapor digital per siswa: menu <b>Rapor</b> pada akun wali kelas (dan siswa setelah divalidasi).</li>
        <li>Rekap hasil belajar kelas perwalian: menu <b>Ketuntasan</b> pada akun wali kelas.</li>
    </ul>
</div>
@endsection
