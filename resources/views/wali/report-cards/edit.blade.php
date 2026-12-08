@extends('layouts.app')
@section('title', 'Rapor '.$student->name)
@section('page-title', 'Wali Kelas')

@section('content')
<x-page-head :title="'Rapor · '.$student->name" :sub="($semester?->label ?? '').' · Status: '.$card->status_label" :crumbs="['Rapor' => route('wali.report-cards.index'), $student->name => null]">
    <a href="{{ route('wali.report-cards.preview', $student) }}" class="btn btn-ghost"><x-icon name="eye"/> Pratinjau</a>
    <a href="{{ route('wali.report-cards.pdf', $student) }}" class="btn btn-ghost" data-preview="Rapor {{ $student->name }}" data-no-transition><x-icon name="eye"/> Pratinjau</a>
    <a href="{{ route('wali.report-cards.pdf', $student) }}" class="btn btn-soft" data-no-transition><x-icon name="download"/> PDF</a>
</x-page-head>

@unless($complete)
    <div class="alert alert-warn reveal"><x-icon name="alert-triangle"/> Masih ada mata pelajaran yang nilainya belum lengkap. Rapor belum dapat divalidasi.</div>
@endunless

<div class="dash-row thirds">
    <div class="card reveal">
        <x-card-head icon="clipboard" title="Nilai Rapor" :sub="'Rata-rata '.nq_num($summary['average']).' · '.$summary['passed'].' tuntas, '.$summary['failed'].' remedial'"/>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mata Pelajaran</th><th class="num">KKM</th><th class="num">Nilai</th><th class="num">Pred.</th><th>Deskripsi capaian</th></tr></thead>
                <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td class="strong">{{ $row['subject']->name }}<br><small class="muted">{{ $row['subject']->group_label }}</small></td>
                        <td class="num">{{ nq_num($row['kkm']) }}</td>
                        <td class="num final-cell {{ $row['passed'] === false ? 'cell-fail' : '' }}">{{ nq_num($row['effective'], 2) }}</td>
                        <td class="num"><x-predicate :value="$row['predicate']"/></td>
                        <td style="font-size:13px;font-weight:600">{{ $row['description'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid" style="align-content:start">
        <form method="POST" action="{{ route('wali.report-cards.update', $student) }}" class="card reveal">
            @csrf @method('PUT')
            <x-card-head icon="edit" title="Kehadiran & Catatan"/>
            <fieldset style="border:0;padding:0;margin:0" @disabled($card->status === 'divalidasi')>
                <div class="form-grid cols-3">
                    <x-field name="sick" type="number" label="Sakit" :value="$card->sick ?? 0" min="0" required/>
                    <x-field name="permit" type="number" label="Izin" :value="$card->permit ?? 0" min="0" required/>
                    <x-field name="absent" type="number" label="Alpa" :value="$card->absent ?? 0" min="0" required/>
                    <x-field name="homeroom_note" type="textarea" label="Catatan wali kelas" :value="$card->homeroom_note" :span="true" rows="4" placeholder="Pesan motivasi dan saran untuk siswa…"/>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit"><x-icon name="check"/> Simpan</button></div>
            </fieldset>
        </form>

        <div class="card reveal">
            <x-card-head icon="shield" title="Pemeriksaan & Validasi"/>
            <ul class="timeline mb-2">
                <li class="done"><span class="dot"></span><strong>Draf</strong></li>
                <li class="{{ in_array($card->status, ['diperiksa', 'divalidasi']) ? 'done' : 'current' }}"><span class="dot"></span><strong>Diperiksa</strong> @if($card->checked_at)<br><small class="muted">{{ nq_date($card->checked_at, 'd M Y, H:i') }}</small>@endif</li>
                <li class="{{ $card->status === 'divalidasi' ? 'done' : ($card->status === 'diperiksa' ? 'current' : '') }}"><span class="dot"></span><strong>Divalidasi</strong> @if($card->validated_at)<br><small class="muted">{{ nq_date($card->validated_at, 'd M Y, H:i') }}</small>@endif</li>
            </ul>
            <div class="btn-group">
                @if($card->status !== 'divalidasi')
                    @if($card->status !== 'diperiksa')
                        <form method="POST" action="{{ route('wali.report-cards.status', $student) }}">@csrf<input type="hidden" name="action" value="periksa"><button class="btn btn-soft" type="submit"><x-icon name="check"/> Tandai diperiksa</button></form>
                    @endif
                    <form method="POST" action="{{ route('wali.report-cards.status', $student) }}" data-confirm="Rapor akan divalidasi dan dapat diunduh siswa. Data kehadiran & catatan terkunci." data-confirm-title="Validasi rapor?" data-confirm-ok="Ya, validasi">
                        @csrf<input type="hidden" name="action" value="validasi">
                        <button class="btn btn-success" type="submit" @disabled(! $complete)><x-icon name="shield"/> Validasi rapor</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('wali.report-cards.status', $student) }}" data-confirm="Validasi dibatalkan dan rapor kembali ke status diperiksa." data-confirm-title="Batalkan validasi?" data-confirm-ok="Ya, batalkan">
                        @csrf<input type="hidden" name="action" value="batal">
                        <button class="btn btn-danger" type="submit"><x-icon name="refresh"/> Batalkan validasi</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
