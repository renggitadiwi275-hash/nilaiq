@extends('layouts.guest')
@section('title', 'Verifikasi Rapor')

@section('content')
<div class="public-shell page-enter">
    @include('public.nav')

    <div class="verify-wrap">
        @if($card)
            <div class="card reveal verify-card is-valid">
                <span class="verify-ic"><x-icon name="check-circle"/></span>
                <h1>Rapor Asli &amp; Tervalidasi</h1>
                <p class="muted">Dokumen ini diterbitkan oleh NILAIQ {{ setting('school_name') }} dan telah divalidasi wali kelas.</p>
                <dl class="kv mt-2">
                    <dt>Nama siswa</dt><dd>{{ $card->student?->name ?? '-' }}</dd>
                    <dt>Kelas</dt><dd>{{ $card->classroom?->name ?? '-' }}</dd>
                    <dt>Semester</dt><dd>{{ $card->semester?->label ?? '-' }}</dd>
                    <dt>Divalidasi oleh</dt><dd>{{ $card->validator?->name ?? '-' }}</dd>
                    <dt>Tanggal validasi</dt><dd>{{ nq_date($card->validated_at, 'd F Y H:i') }}</dd>
                    <dt>Kode verifikasi</dt><dd><code>{{ $card->verification_code }}</code></dd>
                </dl>
                <p class="hint mt-2">Demi privasi, nilai tidak ditampilkan di halaman ini. Cocokkan identitas di atas dengan rapor yang Anda pegang.</p>
            </div>
        @else
            <div class="card reveal verify-card is-invalid">
                <span class="verify-ic"><x-icon name="x-circle"/></span>
                <h1>Rapor Tidak Ditemukan</h1>
                <p class="muted">Kode <code>{{ $code }}</code> tidak terdaftar atau validasi rapornya telah dibatalkan. Hubungi sekolah untuk memastikan keaslian dokumen.</p>
            </div>
        @endif
    </div>
</div>
@endsection
