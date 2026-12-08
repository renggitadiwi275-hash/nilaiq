@extends('layouts.app')
@section('title', 'Beranda Admin')

@section('content')
@include('partials.hero', [
    'title' => 'Halo, '.auth()->user()->first_name.'!',
    'subtitle' => 'Kelola data sekolah dan pantau hasil belajar seluruh kelas dari satu tempat.',
    'chips' => array_values(array_filter([
        $semester ? ['text' => 'Semester '.$semester->label, 'icon' => 'calendar'] : null,
        ['text' => setting('school_name'), 'icon' => 'school', 'class' => 'chip-violet'],
    ])),
])

<div class="stats five">
    <x-stat icon="stat-users" tone="pink" :value="$stats['students']" label="Siswa Aktif"/>
    <x-stat icon="stat-teacher" tone="purple" :value="$stats['teachers']" label="Guru"/>
    <x-stat icon="stat-layers" tone="orange" :value="$stats['classrooms']" label="Kelas"/>
    <a href="{{ route('admin.approvals.index') }}" class="stat-link"><x-stat icon="stat-warn" tone="red" :value="$stats['pending']" label="Persetujuan"/></a>
    <x-stat icon="stat-check" tone="green" :value="$stats['active_accounts']" label="Akun Aktif"/>
</div>

@if($pendingTeachers->isNotEmpty())
    <div class="card reveal card-attention">
        <x-card-head icon="user-check" title="Pendaftaran Guru Baru" :sub="$stats['pending'].' menunggu keputusan'">
            <a href="{{ route('admin.approvals.index') }}" class="card-link">Lihat semua <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="task-list">
            @foreach($pendingTeachers as $t)
                <a href="{{ route('admin.approvals.show', $t) }}" class="task">
                    <x-avatar :user="$t->user" :name="$t->name" :size="40"/>
                    <div class="task-body">
                        <div class="task-title">{{ $t->name }}</div>
                        <div class="task-meta">{{ $t->asks_homeroom ? 'Guru sekaligus Wali Kelas' : 'Guru' }} · mendaftar {{ $t->user?->created_at?->diffForHumans() }}</div>
                    </div>
                    <span class="chip chip-warn">Tinjau</span>
                </a>
            @endforeach
        </div>
    </div>
@endif

<div class="dash-row">
    <div class="card reveal">
        <x-card-head icon="trending-up" title="Perkembangan Nilai Sekolah" :sub="'Rata-rata per bulan · '.count($trend['labels']).' bulan terakhir'"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'line', 'labels' => $trend['labels'], 'values' => $trend['values'], 'height' => 230, 'bubble' => true]) }}"></div>
    </div>
    <div class="card reveal">
        <x-card-head icon="pie-chart" title="Ketuntasan Sekolah" :sub="'Rata-rata nilai akhir: '.nq_num($overview['average'])"/>
        <div class="chart" style="min-height:190px" data-chart="{{ nq_json(['type' => 'donut', 'values' => [$overview['passed'], $overview['failed']], 'labels' => ['Tuntas', 'Di bawah KKM'], 'colors' => ['#22c55e', '#f43f5e'], 'centerLabel' => 'tuntas']) }}"></div>
        <div class="mini-stats mt-2">
            <div class="mini-stat"><strong>{{ $overview['teaching'] }}</strong><span>Penugasan guru</span></div>
            <div class="mini-stat"><strong>{{ $overview['pass_rate'] !== null ? nq_num($overview['pass_rate']).'%' : '–' }}</strong><span>Tingkat ketuntasan</span></div>
        </div>
    </div>
</div>

<div class="dash-row even">
    <div class="card reveal">
        <x-card-head icon="bar-chart" title="Distribusi Nilai Akhir" sub="Jumlah nilai mapel per rentang"/>
        <div class="chart" data-chart="{{ nq_json(['type' => 'bar', 'labels' => $distribution['labels'], 'values' => $distribution['values'], 'integer' => true, 'height' => 230]) }}"></div>
    </div>
    <div class="card reveal">
        <x-card-head icon="briefcase" title="Siswa per Program Keahlian">
            <a href="{{ route('admin.program-keahlian.index') }}" class="card-link">Kelola <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="chart" data-chart="{{ nq_json(['type' => 'hbar', 'labels' => $programs->map(fn ($p) => $p->code.' · '.$p->classrooms_count.' kelas')->values(), 'values' => $programs->pluck('students_total')->values(), 'max' => max(1, $programs->max('students_total'))]) }}"></div>
    </div>
</div>

<div class="dash-row thirds">
    <div class="card reveal">
        <x-card-head icon="layers" title="Ringkasan Hasil Belajar per Kelas">
            <a href="{{ route('admin.reports.index') }}" class="card-link">Laporan PDF <x-icon name="arrow-right"/></a>
        </x-card-head>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kelas</th><th>Program</th><th class="num">Siswa</th><th class="num">Rata-rata</th><th style="min-width:180px">Ketuntasan</th></tr></thead>
                <tbody>
                @forelse($classSummaries as $row)
                    <tr>
                        <td class="strong">{{ $row['classroom']->name }}</td>
                        <td>{{ $row['classroom']->studyProgram->code ?? '-' }}</td>
                        <td class="num">{{ $row['students'] }}</td>
                        <td class="num strong">{{ nq_num($row['average']) }}</td>
                        <td>
                            @if($row['pass_rate'] !== null)
                                <div class="flex"><div class="progress grow sm"><span class="{{ $row['pass_rate'] >= 75 ? 'bar-green' : 'bar-teori' }}" data-progress="{{ $row['pass_rate'] }}"></span></div><b>{{ nq_num($row['pass_rate']) }}%</b></div>
                            @else
                                <span class="muted">Belum ada nilai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="layers" title="Belum ada kelas"/></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card reveal">
        <x-card-head icon="clock" title="Aktivitas Terbaru" sub="Dari data pendaftaran, persetujuan, nilai, tugas, dan rapor"/>
        <div class="activity">
            @forelse($activities as $a)
                <div class="activity-item">
                    <span class="task-icon {{ $a['tone'] }}"><x-icon :name="$a['icon']"/></span>
                    <div class="grow"><span>{{ $a['text'] }}</span><small class="muted d-block">{{ $a['at']->diffForHumans() }}</small></div>
                </div>
            @empty
                <x-empty icon="clock" title="Belum ada aktivitas"/>
            @endforelse
        </div>
    </div>
</div>

<div class="dash-row even">
    <div class="card reveal">
        <x-card-head icon="alert-triangle" title="Mapel dengan Ketuntasan Terendah" sub="Persentase nilai akhir ≥ KKM per mata pelajaran"/>
        @forelse($subjectPass as $row)
            <div class="comp comp-wide">
                <span class="comp-label" title="{{ $row['name'] }}">{{ $row['name'] }}</span>
                <div class="progress"><span class="{{ $row['rate'] >= 75 ? 'bar-green' : 'bar-proyek' }}" data-progress="{{ $row['rate'] }}"></span></div>
                <span class="comp-value">{{ nq_num($row['rate'], 0) }}%</span>
            </div>
        @empty
            <x-empty icon="bar-chart" title="Belum ada nilai"/>
        @endforelse
    </div>
    <div class="card reveal">
        <x-card-head icon="users" title="Siswa Perlu Perhatian" sub="Minimal 2 mapel di bawah KKM"/>
        @forelse($attention as $row)
            <div class="rank">
                <x-avatar :name="$row['student']->name" :src="$row['student']->photo_url" :size="38"/>
                <div class="grow"><strong class="strong" style="display:block;font-size:14px">{{ $row['student']->name }}</strong><small class="muted">{{ $row['classroom']->name }} · rata-rata {{ nq_num($row['average']) }}</small></div>
                <span class="chip chip-danger">{{ $row['failed'] }} mapel</span>
            </div>
        @empty
            <x-empty icon="check-circle" title="Tidak ada siswa yang perlu perhatian khusus"/>
        @endforelse
    </div>
</div>

<div class="dash-row thirds">
    <div class="card reveal">
        <x-card-head icon="qr" title="QR Code NILAIQ" sub="Pindai untuk membuka halaman masuk aplikasi"/>
        <div class="qr-box">
            {!! \App\Support\QrCode::svg(route('login'), 6) !!}
            <div>
                <p class="muted">Tempel di kelas atau bagikan agar siswa & guru dapat langsung membuka NILAIQ.</p>
                <code class="d-block mt-1">{{ route('login') }}</code>
                <a href="{{ route('qr.download', ['target' => 'masuk']) }}" class="btn btn-soft btn-sm mt-2"><x-icon name="download"/> Unduh QR (SVG)</a>
            </div>
        </div>
    </div>
    <div class="card reveal">
        <x-card-head icon="clock" title="Aktivitas Login Terakhir"/>
        @forelse($recentUsers as $u)
            <div class="rank">
                <x-avatar :user="$u" :size="38"/>
                <div class="grow"><strong class="strong" style="display:block;font-size:14px">{{ $u->name }}</strong><small class="muted">{{ $u->role_label }}</small></div>
                <small class="faint nowrap">{{ $u->last_login_at->diffForHumans() }}</small>
            </div>
        @empty
            <x-empty icon="clock" title="Belum ada aktivitas"/>
        @endforelse
        <div class="btn-group mt-2">
            <a href="{{ route('admin.siswa.create') }}" class="btn btn-soft btn-sm"><x-icon name="plus"/> Siswa</a>
            <a href="{{ route('admin.guru.create') }}" class="btn btn-soft btn-sm"><x-icon name="plus"/> Guru</a>
            <a href="{{ route('admin.penugasan.create') }}" class="btn btn-soft btn-sm"><x-icon name="plus"/> Penugasan</a>
        </div>
    </div>
</div>
@endsection
