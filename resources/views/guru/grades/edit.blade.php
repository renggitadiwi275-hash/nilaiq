@extends('layouts.app')
@section('title', 'Input Nilai')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Input Nilai" :sub="$ta->subject->name.' · '.$ta->classroom->name.' · '.$ta->semester->label" :crumbs="['Input Nilai' => route('guru.grades.choose'), $ta->classroom->name => null]">
    <a href="{{ route('guru.components.index', $ta) }}" class="btn btn-ghost"><x-icon name="sliders"/> Komponen & Bobot</a>
    <a href="{{ route('guru.recap.pdf', $ta) }}" class="btn btn-ghost" data-no-transition><x-icon name="download"/> PDF</a>
</x-page-head>

@if(! $ta->weightsValid())
    <div class="alert alert-warn reveal"><x-icon name="alert-triangle"/>
        <div>Total bobot komponen saat ini <b>{{ nq_num($ta->totalWeight()) }}%</b>. Nilai hanya dapat disimpan bila total bobot tepat 100%.
            <a href="{{ route('guru.components.index', $ta) }}" class="strong" style="text-decoration:underline">Atur komponen sekarang</a>.</div>
    </div>
@endif

<div class="stats">
    <x-stat icon="stat-users" tone="purple" :value="$stats['students']" label="Siswa"/>
    <x-stat icon="stat-bars" tone="orange" :value="$stats['average']" :decimals="1" label="Rata-rata"/>
    <x-stat icon="stat-check" tone="green" :value="$stats['passed']" label="Tuntas"/>
    <x-stat icon="stat-warn" tone="red" :value="$stats['failed']" label="Di bawah KKM"/>
</div>

<div class="card reveal">
    <x-card-head icon="clipboard" title="Lembar Nilai" sub="Nilai akhir, predikat, dan status langsung dihitung saat Anda mengetik">
        <div class="search toolbar mt-0" style="margin:0"><input type="search" class="input" placeholder="Cari siswa…" data-filter-rows="#grade-table" style="min-width:200px"></div>
    </x-card-head>

    <div class="flex flex-wrap mb-2" style="font-size:13px">
        <span class="muted strong">KKM {{ nq_num($ta->subject->kkm) }} · Predikat:</span>
        @foreach($ranges as $p => [$from, $to])
            <span class="chip"><span class="pred pred-{{ $p }}" style="width:20px;height:20px;font-size:11px;border-radius:6px">{{ $p }}</span> {{ $p === 'D' ? '< '.nq_num($to) : nq_num($from).' – '.($p === 'A' ? '100' : '< '.nq_num($to)) }}</span>
        @endforeach
    </div>

    <form method="POST" action="{{ route('guru.grades.update', $ta) }}">
        @csrf @method('PUT')
        <div class="table-wrap" style="max-height:68vh">
            <table class="table" id="grade-table" data-grade-table
                   data-weights="{{ nq_json($ta->components->mapWithKeys(fn ($c) => [$c->id => (float) $c->weight])) }}"
                   data-kkm="{{ $ta->subject->kkm }}">
                <thead>
                <tr>
                    <th style="width:40px">#</th>
                    <th>Siswa</th>
                    @foreach($ta->components as $c)
                        <th class="num">{{ $c->name }}<br><small style="text-transform:none">{{ nq_num($c->weight) }}% · {{ \App\Models\AssessmentComponent::ASPECTS[$c->aspect] }}</small></th>
                    @endforeach
                    <th class="num">Nilai Akhir</th>
                    <th class="num">Predikat</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($matrix as $row)
                    @php($rem = $row['remedial'])
                    <tr @if($rem && $rem->status === 'selesai' && $rem->remedial_score !== null) data-remedial="{{ $rem->remedial_score }}" @endif>
                        <td class="muted">{{ $loop->iteration }}</td>
                        <td>
                            <div class="who">
                                <x-avatar :name="$row['student']->name" :src="$row['student']->photo_url" :size="34"/>
                                <div><strong>{{ $row['student']->name }}</strong><small>{{ $row['student']->nis }}</small>
                                    @if($rem)<span class="chip chip-violet" title="Remedial {{ $rem->status }}">Remedial {{ $rem->status === 'selesai' ? nq_num($rem->remedial_score) : 'dijadwalkan' }}</span>@endif
                                </div>
                            </div>
                        </td>
                        @foreach($ta->components as $c)
                            @php($val = old('scores.'.$row['student']->id.'.'.$c->id, $row['scores'][$c->id] ?? null))
                            <td class="num">
                                <input type="number" step="0.01" min="0" max="100" inputmode="decimal"
                                       class="input grade-input {{ $errors->has('scores.'.$row['student']->id.'.'.$c->id) ? 'invalid' : '' }}"
                                       name="scores[{{ $row['student']->id }}][{{ $c->id }}]"
                                       value="{{ $val !== null ? rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.') : '' }}"
                                       data-original="{{ isset($row['scores'][$c->id]) ? rtrim(rtrim(number_format((float) $row['scores'][$c->id], 2, '.', ''), '0'), '.') : '' }}"
                                       data-comp="{{ $c->id }}" aria-label="{{ $c->name }} {{ $row['student']->name }}"
                                       @disabled(! $ta->weightsValid())>
                            </td>
                        @endforeach
                        <td class="num final-cell">–</td>
                        <td class="num pred-cell"></td>
                        <td class="status-cell"></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $ta->components->count() + 5 }}"><x-empty icon="users" title="Belum ada siswa aktif di kelas ini"/></td></tr>
                @endforelse
                </tbody>
                @if($matrix->isNotEmpty())
                    <tfoot>
                    <tr>
                        <td></td><td>Rata-rata kelas</td>
                        @foreach($ta->components as $c)<td class="num" data-avg-comp="{{ $c->id }}">–</td>@endforeach
                        <td colspan="3"></td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div class="form-actions" data-grade-savebar style="position:sticky;bottom:12px;z-index:5;justify-content:space-between;background:var(--surface-solid);padding:12px 14px;border-radius:16px;border:1px solid var(--border);box-shadow:var(--shadow)">
            <span class="muted strong"><span data-changed-count>0</span> nilai berubah · Enter untuk pindah ke baris berikutnya</span>
            <button type="submit" class="btn btn-primary" @disabled(! $ta->weightsValid())><x-icon name="check"/> Simpan Nilai</button>
        </div>
    </form>
</div>

<div class="card reveal" id="riwayat">
    <x-card-head icon="clock" title="Riwayat Perubahan Nilai" sub="30 perubahan terakhir pada kelas ini: nilai lama, nilai baru, oleh siapa, dan kapan"/>
    @if($history->isEmpty())
        <x-empty icon="clock" title="Belum ada perubahan tercatat" text="Setiap input, perubahan, atau penghapusan nilai akan muncul di sini."/>
    @else
        <div class="table-wrap">
            <table class="table table-compact">
                <thead><tr><th>Waktu</th><th>Siswa</th><th>Komponen</th><th>Aksi</th><th class="num">Lama</th><th class="num">Baru</th><th>Oleh</th></tr></thead>
                <tbody>
                @foreach($history as $h)
                    <tr>
                        <td class="muted nowrap">{{ nq_date($h->created_at, 'd M Y H:i') }}</td>
                        <td>{{ $h->student?->name ?? '-' }}</td>
                        <td>{{ $h->component_name }}</td>
                        <td><span class="chip {{ ['input' => 'chip-success', 'ubah' => 'chip-warn', 'hapus' => 'chip-danger', 'remedial' => 'chip-violet'][$h->action] ?? '' }}">{{ $h->action_label }}</span></td>
                        <td class="num">{{ $h->old_score !== null ? nq_num($h->old_score) : '–' }}</td>
                        <td class="num strong">{{ $h->new_score !== null ? nq_num($h->new_score) : '–' }}</td>
                        <td class="muted">{{ $h->changer?->name ?? '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
