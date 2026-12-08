{{-- Loader: huruf "Nilai Q" muncul berurutan (nama resmi aplikasi tetap NILAIQ). --}}
<div class="nq-loader" role="status" aria-live="polite" aria-label="Memuat Nilai Q">
    <div class="box">
        <x-logo :text="false" class="cap-wrap"/>
        <div class="shadow"></div>
        <div class="word" aria-hidden="true">
            @foreach(['N', 'i', 'l', 'a', 'i'] as $i => $ch)<span class="ch" style="--i:{{ $i }}">{{ $ch }}</span>@endforeach<span class="ch gap" style="--i:5"></span><span class="ch q" style="--i:6">Q</span>
        </div>
    </div>
</div>
