@php($logo = setting('school_logo') ? public_path('uploads/'.setting('school_logo')) : null)
<table class="kop">
    <tr>
        <td style="width:62px">
            @if($logo && is_file($logo))
                <img src="{{ $logo }}" style="width:52px;height:52px" alt="Logo">
            @else
                <div class="brand">NQ</div>
            @endif
        </td>
        <td>
            <h1>{{ setting('school_name') }}</h1>
            <p>{{ setting('school_address') ?: 'Sistem Informasi Penilaian Hasil Belajar' }}{{ setting('school_npsn') ? ' · NPSN '.setting('school_npsn') : '' }}</p>
            <p>Dicetak dari NILAIQ pada {{ nq_date(now(), 'd F Y, H:i') }}</p>
        </td>
    </tr>
</table>
<div class="rule"></div>
<div class="footer">NILAIQ — {{ setting('app_tagline', config('app.tagline')) }}</div>
