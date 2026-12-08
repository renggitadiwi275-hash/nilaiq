@extends('layouts.app')
@section('title', 'Notifikasi')
@section('page-title', 'Notifikasi')

@section('content')
<x-page-head title="Notifikasi" sub="Pemberitahuan nilai, tugas, remedial, dan rapor.">
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
        <button class="btn btn-soft" type="submit"><x-icon name="check"/> Tandai semua dibaca</button>
    </form>
</x-page-head>

<form method="GET" class="toolbar reveal">
    <div class="tabs">
        <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="tab {{ request('status') ? '' : 'active' }}">Semua</a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'belum', 'page' => null]) }}" class="tab {{ request('status') === 'belum' ? 'active' : '' }}">Belum dibaca</a>
    </div>
    <select name="type" class="select" data-autosubmit>
        <option value="">Semua jenis</option>
        @foreach(['nilai' => 'Nilai', 'tugas' => 'Tugas', 'remedial' => 'Remedial', 'rapor' => 'Rapor', 'info' => 'Info', 'sistem' => 'Akun'] as $k => $v)
            <option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
</form>

<div class="card reveal" style="padding:8px">
    @forelse($notifications as $note)
        <a href="{{ route('notifications.open', $note) }}" class="dd-item {{ $note->read_at ? '' : 'unread' }}" style="border-radius:14px">
            <span class="ic"><x-icon :name="$note->icon"/></span>
            <div class="grow">
                <strong>{{ $note->title }}</strong>
                <p>{{ $note->message }}</p>
                <time>{{ nq_date($note->created_at, 'd M Y, H:i') }} · {{ $note->created_at->diffForHumans() }}</time>
            </div>
            @unless($note->read_at)<span class="chip chip-primary">Baru</span>@endunless
        </a>
    @empty
        <x-empty icon="bell" title="Tidak ada notifikasi" text="Notifikasi akan muncul ketika ada nilai, tugas, remedial, atau rapor baru."/>
    @endforelse
</div>
{{ $notifications->links() }}
@endsection
