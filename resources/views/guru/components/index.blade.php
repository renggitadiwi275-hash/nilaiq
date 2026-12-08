@extends('layouts.app')
@section('title', 'Komponen & Bobot')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Komponen & Bobot Penilaian" :sub="$ta->subject->name.' · '.$ta->classroom->name.' · '.$ta->semester->label" :crumbs="['Komponen & Bobot' => route('guru.components.choose'), $ta->classroom->name => null]">
    <a href="{{ route('guru.grades.edit', $ta) }}" class="btn btn-ghost"><x-icon name="clipboard"/> Ke Input Nilai</a>
</x-page-head>

<div class="dash-row thirds">
    <form method="POST" action="{{ route('guru.components.sync', $ta) }}" class="card reveal" data-weight-editor data-template="component-row-template">
        @csrf @method('PUT')
        <x-card-head icon="sliders" title="Daftar Komponen" sub="Total bobot wajib tepat 100%">
            <span data-weight-total class="chip">0%</span>
        </x-card-head>
        <div class="progress lg mb-2"><span data-weight-bar class="bar-teori" style="width:0"></span></div>
        @error('components')<div class="alert alert-danger"><x-icon name="alert-triangle"/> {{ $message }}</div>@enderror

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama komponen</th><th>Aspek</th><th class="num" style="width:120px">Bobot (%)</th><th>Tanggal penilaian</th><th></th></tr></thead>
                <tbody data-rows>
                @php($rows = old('components', $ta->components->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'aspect' => $c->aspect, 'weight' => $c->weight, 'assessed_on' => optional($c->assessed_on)->format('Y-m-d')])->values()->all()))
                @foreach($rows as $i => $row)
                    <tr data-has-grades="{{ !empty($row['id']) && ($gradeCounts[$row['id']] ?? 0) > 0 ? '1' : '0' }}">
                        <td>
                            <input type="hidden" name="components[{{ $i }}][id]" value="{{ $row['id'] ?? '' }}">
                            <input class="input" name="components[{{ $i }}][name]" value="{{ $row['name'] }}" required maxlength="60">
                            @if(!empty($row['id']) && ($gradeCounts[$row['id']] ?? 0))<small class="muted">{{ $gradeCounts[$row['id']] }} nilai tersimpan</small>@endif
                        </td>
                        <td>
                            <select class="select" name="components[{{ $i }}][aspect]">
                                @foreach(\App\Models\AssessmentComponent::ASPECTS as $k => $v)<option value="{{ $k }}" @selected($row['aspect'] === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </td>
                        <td><input class="input text-center" type="number" step="0.01" min="1" max="100" name="components[{{ $i }}][weight]" value="{{ $row['weight'] }}" data-weight required></td>
                        <td><input class="input" type="date" name="components[{{ $i }}][assessed_on]" value="{{ $row['assessed_on'] ?? '' }}"></td>
                        <td><button type="button" class="btn btn-danger btn-icon" data-remove-row title="Hapus komponen"><x-icon name="trash"/></button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="form-actions" style="justify-content:space-between">
            <button type="button" class="btn btn-soft" data-add-row><x-icon name="plus"/> Tambah komponen</button>
            <button type="submit" class="btn btn-primary" data-weight-submit><x-icon name="check"/> Simpan komponen</button>
        </div>
    </form>

    <div class="grid" style="align-content:start">
        <div class="card reveal">
            <x-card-head icon="info" title="Aturan Perhitungan"/>
            <ul class="muted" style="font-weight:600;margin:0;padding-left:18px;font-size:14px">
                <li>Nilai akhir = Σ (nilai komponen × bobot) ÷ 100.</li>
                <li>Nilai akhir dihitung bila semua komponen sudah dinilai.</li>
                <li>Aspek dipakai untuk grafik capaian kompetensi teori, praktik, proyek.</li>
                <li>Tanggal penilaian dipakai untuk grafik perkembangan nilai per bulan.</li>
                <li>Menghapus komponen juga menghapus nilainya.</li>
            </ul>
        </div>
        <div class="card reveal">
            <x-card-head icon="refresh" title="Template Bawaan" :sub="\App\Models\TeachingAssignment::defaultTemplateLabel()"/>
            <form method="POST" action="{{ route('guru.components.template', $ta) }}" data-confirm="Komponen saat ini akan diganti template bawaan (hanya bila belum ada nilai)." data-confirm-title="Terapkan template?" data-confirm-ok="Ya, terapkan">
                @csrf
                <button class="btn btn-ghost btn-block" type="submit"><x-icon name="refresh"/> Terapkan template</button>
            </form>
        </div>
    </div>
</div>

<template id="component-row-template">
    <tr data-has-grades="0">
        <td><input type="hidden" name="components[__i__][id]" value=""><input class="input" name="components[__i__][name]" placeholder="mis. Proyek" required maxlength="60"></td>
        <td><select class="select" name="components[__i__][aspect]">@foreach(\App\Models\AssessmentComponent::ASPECTS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></td>
        <td><input class="input text-center" type="number" step="0.01" min="1" max="100" name="components[__i__][weight]" value="0" data-weight required></td>
        <td><input class="input" type="date" name="components[__i__][assessed_on]"></td>
        <td><button type="button" class="btn btn-danger btn-icon" data-remove-row title="Hapus komponen"><x-icon name="trash"/></button></td>
    </tr>
</template>
@endsection
