@extends('layouts.app')
@section('title', 'Pengaturan')
@section('page-title', 'Sistem')

@section('content')
<x-page-head title="Pengaturan Aplikasi" sub="Identitas sekolah dipakai pada kop laporan PDF dan rapor digital." :crumbs="['Admin' => route('admin.dashboard'), 'Pengaturan' => null]"/>

<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="dash-row">
    @csrf @method('PUT')
    <div class="card reveal">
        <x-card-head icon="school" title="Identitas Sekolah"/>
        <div class="form-grid">
            <x-field name="school_name" label="Nama sekolah" :value="$settings['school_name']" required :span="true"/>
            <x-field name="school_npsn" label="NPSN" :value="$settings['school_npsn']"/>
            <x-field name="school_city" label="Kota/Kabupaten" :value="$settings['school_city']" hint="Dipakai pada tempat & tanggal tanda tangan rapor."/>
            <x-field name="school_address" type="textarea" label="Alamat sekolah" :value="$settings['school_address']" :span="true"/>
            <x-field name="principal_name" label="Nama kepala sekolah" :value="$settings['principal_name']"/>
            <x-field name="principal_nip" label="NIP kepala sekolah" :value="$settings['principal_nip']"/>
        </div>
    </div>
    <div class="grid" style="align-content:start">
        <div class="card reveal">
            <x-card-head icon="sliders" title="Penilaian & Tampilan"/>
            <div class="grid">
                <x-field name="default_kkm" type="number" label="KKM bawaan mapel baru" :value="$settings['default_kkm']" required min="0" max="100" step="0.01"/>
                <x-field name="app_tagline" label="Tagline aplikasi" :value="$settings['app_tagline']"/>
                <x-photo-input name="school_logo" label="Logo sekolah (untuk kop PDF)" :src="nq_upload_url($settings['school_logo'] ?: null)" remove-name="remove_logo" hint="PNG/JPG/WebP · maks. 1 MB"/>
            </div>
        </div>
        <div class="form-actions mt-0">
            <button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan pengaturan</button>
        </div>
    </div>
</form>

@if($demo['total'] > 0)
    <div class="card reveal" id="data-contoh">
        <x-card-head icon="database" title="Data Contoh" :sub="$demo['total'].' akun contoh ('.$demo['teachers'].' guru, '.$demo['students'].' siswa) · '.$demo['active'].' masih aktif'"/>
        <p class="muted mb-2">Akun ber-email <code>{{ \App\Models\User::DEMO_DOMAIN }}</code> dibuat oleh data contoh untuk demonstrasi, bukan data sekolah yang sebenarnya. Nonaktifkan agar tidak bisa dipakai login, atau hapus permanen setelah data asli siap.</p>
        <div class="flex flex-wrap">
            <form method="POST" action="{{ route('admin.settings.demo.toggle') }}">
                @csrf
                @if($demo['active'] > 0)
                    <input type="hidden" name="action" value="nonaktifkan">
                    <button class="btn btn-soft" type="submit"><x-icon name="lock"/> Nonaktifkan akun contoh</button>
                @else
                    <input type="hidden" name="action" value="aktifkan">
                    <button class="btn btn-soft" type="submit"><x-icon name="refresh"/> Aktifkan kembali akun contoh</button>
                @endif
            </form>
            <form method="POST" action="{{ route('admin.settings.demo.purge') }}" class="flex flex-wrap" data-confirm="Semua akun contoh beserta nilai, tugas, dan rapornya akan dihapus permanen. Kelas, mapel, dan program keahlian tetap ada. Tindakan ini tidak bisa dibatalkan." data-confirm-title="Hapus data contoh?" data-confirm-ok="Ya, hapus permanen">
                @csrf @method('DELETE')
                <input type="text" name="confirm" class="input" placeholder="Ketik HAPUS" style="width:150px" autocomplete="off" aria-label="Ketik HAPUS untuk konfirmasi">
                <button class="btn btn-danger" type="submit"><x-icon name="trash"/> Hapus permanen</button>
            </form>
        </div>
        @error('confirm')<div class="error mt-1"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
    </div>
@endif
@endsection
