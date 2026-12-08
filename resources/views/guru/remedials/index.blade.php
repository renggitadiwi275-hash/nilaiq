@extends('layouts.app')
@section('title', 'Remedial')
@section('page-title', 'Mengajar')

@section('content')
<x-page-head title="Pengelolaan Remedial" sub="Siswa dengan nilai akhir di bawah KKM terdeteksi otomatis. Nilai remedial maksimal setara KKM."/>

<form method="GET" class="toolbar reveal">
    <div class="search"><x-icon name="search"/><input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="Cari nama siswa…"></div>
    <select name="penugasan" class="select" data-autosubmit>
        <option value="">Semua kelas & mapel</option>
        @foreach($tas as $ta)<option value="{{ $ta->id }}" @selected($selected?->id === $ta->id)>{{ $ta->subject->name }} · {{ $ta->classroom->name }}</option>@endforeach
    </select>
    <select name="status" class="select" data-autosubmit>
        <option value="">Semua status</option>
        @foreach(\App\Models\Remedial::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn btn-soft" type="submit"><x-icon name="filter"/> Terapkan</button>
</form>

<div class="card reveal mb-3">
    <x-card-head icon="alert-triangle" title="Perlu Dijadwalkan" :sub="$candidates->count().' siswa di bawah KKM belum memiliki jadwal remedial'"/>
    @if($candidates->isEmpty())
        <x-empty icon="check-circle" title="Tidak ada siswa yang perlu dijadwalkan" text="Semua siswa di bawah KKM sudah dijadwalkan, atau semua sudah tuntas."/>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Siswa</th><th>Mapel & Kelas</th><th class="num">Nilai Akhir</th><th class="num">KKM</th><th></th></tr></thead>
                <tbody>
                @foreach($candidates as $row)
                    <tr>
                        <td><div class="who"><x-avatar :name="$row['student']->name" :src="$row['student']->photo_url" :size="34"/><strong>{{ $row['student']->name }}</strong></div></td>
                        <td>{{ $row['subject']->name }} · {{ $row['assignment']->classroom->name }}</td>
                        <td class="num cell-fail">{{ nq_num($row['final'], 2) }}</td>
                        <td class="num">{{ nq_num($row['kkm']) }}</td>
                        <td class="actions-cell">
                            <button type="button" class="btn btn-primary btn-sm" data-modal-open="schedule-modal"
                                    data-fill="{{ nq_json(['student_id' => $row['student']->id, 'teaching_assignment_id' => $row['assignment']->id, 'student_label' => $row['student']->name.' — '.$row['subject']->name]) }}">
                                <x-icon name="calendar-check"/> Jadwalkan
                            </button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card reveal">
    <x-card-head icon="calendar-check" title="Daftar Remedial"/>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Siswa</th><th>Mapel</th><th>Jadwal</th><th>Bentuk</th><th class="num">Awal</th><th class="num">Remedial</th><th class="num">Akhir</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($remedials as $rem)
                @php($kkm = (float) $rem->teachingAssignment->subject->kkm)
                <tr>
                    <td class="strong">{{ $rem->student->name }}</td>
                    <td>{{ $rem->teachingAssignment->subject->name }}<br><small class="muted">{{ $rem->teachingAssignment->classroom->name }}</small></td>
                    <td>{{ nq_date($rem->scheduled_at, 'd M Y, H:i') }}</td>
                    <td>{{ $rem->method ?? '-' }}</td>
                    <td class="num cell-fail">{{ nq_num($rem->original_score, 2) }}</td>
                    <td class="num">{{ nq_num($rem->remedial_score, 2) }}</td>
                    <td class="num strong">{{ nq_num(\App\Services\GradeService::effective($rem->original_score, $rem, $kkm), 2) }}</td>
                    <td><span class="chip {{ $rem->status === 'selesai' ? 'chip-success' : 'chip-warn' }}">{{ \App\Models\Remedial::STATUSES[$rem->status] }}</span></td>
                    <td class="actions-cell">
                        <div class="actions">
                            <button type="button" class="btn btn-soft btn-icon" title="Input nilai / ubah" data-modal-open="remedial-modal"
                                    data-action="{{ route('guru.remedials.update', $rem) }}"
                                    data-title="Remedial {{ $rem->student->name }}"
                                    data-fill="{{ nq_json(['status' => $rem->status, 'remedial_score' => $rem->remedial_score, 'scheduled_at' => optional($rem->scheduled_at)->format('Y-m-d\TH:i'), 'method' => $rem->method, 'notes' => $rem->notes]) }}"><x-icon name="edit"/></button>
                            <form method="POST" action="{{ route('guru.remedials.destroy', $rem) }}" data-confirm="Data remedial {{ $rem->student->name }} akan dihapus." data-confirm-title="Hapus remedial?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-icon" type="submit" title="Hapus"><x-icon name="trash"/></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty icon="calendar-check" title="Belum ada remedial"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $remedials->links() }}
</div>

<div class="modal" id="schedule-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-box">
        <div class="modal-head"><span class="card-icon"><x-icon name="calendar-check"/></span><h3>Jadwalkan Remedial</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><x-icon name="x"/></button></div>
        <form method="POST" action="{{ route('guru.remedials.store') }}" data-modal-form>
            @csrf
            <input type="hidden" name="student_id">
            <input type="hidden" name="teaching_assignment_id">
            <div class="grid">
                <div class="field"><label>Siswa</label><input class="input" name="student_label" readonly></div>
                <x-field name="scheduled_at" type="datetime-local" label="Jadwal remedial" required :value="now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i')"/>
                <x-field name="method" label="Bentuk remedial" placeholder="mis. Tes ulang, tugas perbaikan, proyek mini"/>
                <x-field name="notes" type="textarea" label="Catatan" rows="3"/>
            </div>
            <div class="form-actions"><button type="button" class="btn btn-ghost" data-modal-close>Batal</button><button type="submit" class="btn btn-primary"><x-icon name="check"/> Jadwalkan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="remedial-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-box">
        <div class="modal-head"><span class="card-icon"><x-icon name="edit"/></span><h3 data-modal-title>Remedial</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><x-icon name="x"/></button></div>
        <form method="POST" action="#" data-modal-form>
            @csrf @method('PUT')
            <div class="form-grid">
                <x-select name="status" label="Status" required :options="\App\Models\Remedial::STATUSES"/>
                <x-field name="remedial_score" type="number" label="Nilai remedial" min="0" max="100" step="0.01" hint="Nilai akhir efektif maksimal = KKM."/>
                <x-field name="scheduled_at" type="datetime-local" label="Jadwal" required/>
                <x-field name="method" label="Bentuk remedial"/>
                <x-field name="notes" type="textarea" label="Catatan" :span="true" rows="3"/>
            </div>
            <div class="form-actions"><button type="button" class="btn btn-ghost" data-modal-close>Batal</button><button type="submit" class="btn btn-primary"><x-icon name="check"/> Simpan</button></div>
        </form>
    </div>
</div>
@endsection
