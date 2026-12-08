@extends('layouts.app')
@section('title', $target['title'])
@section('page-title', 'Mengajar')

@section('content')
<x-page-head :title="$target['title']" :sub="$target['desc']"/>

<div class="grid cols-3">
    @forelse($tas as $ta)
        <a href="{{ route($target['route'], $ta) }}" class="card hoverable reveal ta-card">
            <div class="ta-top">
                <x-subject-icon :subject="$ta->subject"/>
                <div class="grow"><h3>{{ $ta->subject->name }}</h3><span class="muted strong">{{ $ta->classroom->name }}</span></div>
                <x-icon name="chevron-right" class="chev"/>
            </div>
            <div class="flex flex-wrap">
                <span class="chip">{{ $ta->components->count() }} komponen</span>
                @if($ta->weightsValid())<span class="chip chip-success">Bobot 100%</span>@else<span class="chip chip-danger">Bobot {{ nq_num($ta->totalWeight()) }}%</span>@endif
            </div>
        </a>
    @empty
        <div class="card span-all"><x-empty icon="layers" title="Belum ada penugasan" text="Hubungi admin untuk penugasan kelas & mapel."/></div>
    @endforelse
</div>
@endsection
