@extends('layouts.guest')
@section('title', 'Tim Pengembang')

@section('content')
<div class="public-shell page-enter">
    @include('public.nav')

    <x-page-head title="Tim Pengembang NILAIQ" sub="Pembagian di bawah adalah tanggung jawab utama masing-masing. Keduanya tetap bekerja sama dalam pengembangan dan pengujian aplikasi."/>

    @if($members->isEmpty())
        <div class="card">
            <x-empty icon="users" title="Profil tim belum diisi" text="Admin dapat menambahkan anggota (foto, nama lengkap, NIM, dan tugas) melalui menu Admin → Tim Pengembang."/>
        </div>
    @else
        <div class="team-grid {{ $members->count() <= 2 ? 'duo' : '' }}">
            @foreach($members as $member)
                @include('shared.team-card', ['member' => $member])
            @endforeach
        </div>
    @endif
</div>
@endsection
