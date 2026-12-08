@extends('layouts.app')
@section('title', 'Pencapaian')
@section('page-title', 'Pencapaian')

@section('content')
<x-page-head title="Pencapaian" :sub="count($earnedBadges).' dari '.count($badges).' badge diraih · dihitung otomatis dari nilai & tugasmu'"/>

<div class="grid cols-3">
    @foreach($badges as $badge)
        <div class="card hoverable reveal text-center" style="padding:26px 20px">
            <div style="display:flex;justify-content:center"><x-hexbadge :badge="$badge" size="lg" :show-name="false"/></div>
            <h3 class="mt-1" style="font-size:17px">{{ $badge['name'] }}</h3>
            <p class="muted" style="font-weight:600;font-size:13.5px">{{ $badge['desc'] }}</p>
            <div class="flex mt-2"><div class="progress grow"><span class="{{ $badge['earned'] ? 'bar-green' : 'bar-teori' }}" data-progress="{{ $badge['progress'] }}"></span></div><b>{{ $badge['progress'] }}%</b></div>
            <div class="mt-1">
                @if($badge['earned'])<span class="chip chip-success"><x-icon name="check"/> Diraih</span>@else<span class="chip"><x-icon name="lock"/> Terkunci</span>@endif
                <span class="chip">{{ $badge['value'] }}</span>
            </div>
        </div>
    @endforeach
</div>
@endsection
