@extends('layouts.app')
@section('title', 'Siswa Kelas')
@section('page-title', 'Wali Kelas')

@section('content')
<x-page-head :title="'Siswa Kelas '.$classroom->name" :sub="$classroom->studyProgram->name.' · '.$classroom->academicYear->name"/>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari nama atau NIS…"></div>
    <select name="jk" class="select" data-autosubmit>
        <option value="">L/P</option>
        <option value="L" @selected(request('jk') === 'L')>Laki-laki</option>
        <option value="P" @selected(request('jk') === 'P')>Perempuan</option>
    </select>
    <select name="status" class="select" data-autosubmit>
        <option value="">Semua status</option>
        @foreach(\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Siswa</th><th>NIS</th><th class="num">L/P</th><th class="num">Rata-rata</th><th class="num">Tuntas</th><th class="num">Remedial</th><th>Orang tua</th><th></th></tr></thead>
        <tbody>
        @forelse($students as $s)
            @php($sum = $summaries[$s->id] ?? ['average' => null, 'passed' => 0, 'failed' => 0])
            <tr>
                <td><div class="who"><x-avatar :name="$s->name" :src="$s->photo_url" :size="38"/><strong>{{ $s->name }}</strong></div></td>
                <td>{{ $s->nis }}</td>
                <td class="num">{{ $s->gender }}</td>
                <td class="num strong">{{ nq_num($sum['average']) }}</td>
                <td class="num cell-pass">{{ $sum['passed'] }}</td>
                <td class="num {{ $sum['failed'] ? 'cell-fail' : '' }}">{{ $sum['failed'] }}</td>
                <td>{{ $s->parent_name ?? '-' }}<br><small class="muted">{{ $s->parent_phone }}</small></td>
                <td class="actions-cell"><a href="{{ route('wali.students.show', $s) }}" class="btn btn-soft btn-sm"><x-icon name="eye"/> Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty icon="users" title="Siswa tidak ditemukan"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $students->links() }}
@endsection
