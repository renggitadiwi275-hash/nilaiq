@extends('layouts.app')
@section('title', 'Tim Pengembang')
@section('page-title', 'Sistem')

@section('content')
<x-page-head title="Tim Pengembang" sub="Kartu profil individual: foto, nama lengkap, NIM, dan tanggung jawab utama." :crumbs="['Admin' => route('admin.dashboard'), 'Tim Pengembang' => null]">
    <a href="{{ route('team') }}" class="btn btn-ghost" target="_blank"><x-icon name="eye"/> Lihat halaman publik</a>
    <a href="{{ route('admin.tim-pengembang.create') }}" class="btn btn-primary"><x-icon name="plus"/> Tambah Anggota</a>
</x-page-head>

@if($members->isEmpty())
    <div class="card reveal">
        <x-empty icon="users" title="Belum ada anggota tim" text="Tambahkan anggota satu per satu. Data identitas diisi sendiri oleh tim (tidak ada data contoh).">
            <a href="{{ route('admin.tim-pengembang.create') }}" class="btn btn-primary mt-2"><x-icon name="plus"/> Tambah anggota pertama</a>
        </x-empty>
    </div>
@else
    <div class="team-grid {{ $members->count() <= 2 ? 'duo' : '' }}">
        @foreach($members as $member)
            @component('shared.team-card', ['member' => $member])
                <div class="btn-group mt-2" style="justify-content:center">
                    <a href="{{ route('admin.tim-pengembang.edit', $member) }}" class="btn btn-soft btn-sm"><x-icon name="edit"/> Ubah</a>
                    <form method="POST" action="{{ route('admin.tim-pengembang.destroy', $member) }}" data-confirm="Anggota {{ $member->name }} akan dihapus dari halaman Tim Pengembang." data-confirm-title="Hapus anggota?">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" type="submit"><x-icon name="trash"/> Hapus</button>
                    </form>
                </div>
            @endcomponent
        @endforeach
    </div>
@endif
@endsection
