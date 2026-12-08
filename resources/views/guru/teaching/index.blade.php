@extends('layouts.app')
@section('title', 'Kelas & Mapel')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Kelas & Mata Pelajaran" sub="Hanya kelas dan mapel sesuai penugasan dari admin sekolah.">
    <form method="GET">
        <select name="semester" class="select" data-autosubmit>
            @foreach($semesters as $s)<option value="{{ $s->id }}" @selected($semester?->id === $s->id)>{{ $s->label }}</option>@endforeach
        </select>
    </form>
</x-page-head>

<div class="grid cols-3">
    @forelse($cards as $card)
        @php($ta = $card['ta'])
        <div class="card hoverable reveal ta-card">
            <div class="ta-top">
                <x-subject-icon :subject="$ta->subject"/>
                <div class="grow"><h3>{{ $ta->subject->name }}</h3><span class="muted strong">{{ $ta->classroom->name }} · KKM {{ nq_num($ta->subject->kkm) }}</span></div>
            </div>
            <div class="mini-stats">
                <div class="mini-stat"><strong>{{ $card['stats']['students'] }}</strong><span>Siswa</span></div>
                <div class="mini-stat"><strong>{{ nq_num($card['stats']['average']) }}</strong><span>Rata-rata</span></div>
                <div class="mini-stat"><strong>{{ $card['stats']['pass_rate'] !== null ? nq_num($card['stats']['pass_rate']).'%' : '–' }}</strong><span>Tuntas</span></div>
            </div>
            <div class="flex flex-wrap">
                @if($ta->weightsValid())<span class="chip chip-success"><x-icon name="check"/> Bobot 100%</span>@else<span class="chip chip-danger"><x-icon name="alert-triangle"/> Bobot {{ nq_num($ta->totalWeight()) }}%</span>@endif
                <span class="chip">{{ $ta->assignments_count }} tugas</span>
                <span class="chip">{{ $ta->documents_count }} dokumen</span>
            </div>
            <div class="ta-links">
                <a href="{{ route('guru.grades.edit', $ta) }}" class="btn btn-primary btn-sm"><x-icon name="clipboard"/> Input Nilai</a>
                <a href="{{ route('guru.components.index', $ta) }}" class="btn btn-soft btn-sm"><x-icon name="sliders"/> Bobot</a>
                <a href="{{ route('guru.teaching.show', $ta) }}" class="btn btn-ghost btn-sm"><x-icon name="eye"/> Detail</a>
            </div>
        </div>
    @empty
        <div class="card span-all"><x-empty icon="layers" title="Belum ada penugasan pada semester ini"/></div>
    @endforelse
</div>
@endsection
