@extends('layouts.app')
@section('title', 'Rekap Nilai')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Rekap Nilai" sub="Lihat rekap lengkap atau unduh laporan PDF per kelas & mapel."/>

<div class="table-wrap reveal">
    <table class="table">
        <thead><tr><th>Mata Pelajaran</th><th>Kelas</th><th class="num">Siswa</th><th class="num">Rata-rata</th><th class="num">Tuntas</th><th class="num">Remedial</th><th></th></tr></thead>
        <tbody>
        @forelse($items as $item)
            @php($ta = $item['ta'])
            <tr>
                <td><div class="who"><x-subject-icon :subject="$ta->subject" :size="38"/><strong>{{ $ta->subject->name }}</strong></div></td>
                <td class="strong">{{ $ta->classroom->name }}</td>
                <td class="num">{{ $item['stats']['students'] }}</td>
                <td class="num strong">{{ nq_num($item['stats']['average']) }}</td>
                <td class="num cell-pass">{{ $item['stats']['passed'] }}</td>
                <td class="num cell-fail">{{ $item['stats']['failed'] }}</td>
                <td class="actions-cell">
                    <div class="actions">
                        <a href="{{ route('guru.recap.show', $ta) }}" class="btn btn-soft btn-sm"><x-icon name="eye"/> Lihat</a>
                        <a href="{{ route('guru.recap.pdf', $ta) }}" class="btn btn-primary btn-sm" data-no-transition><x-icon name="download"/> PDF</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="file-text" title="Belum ada penugasan"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
