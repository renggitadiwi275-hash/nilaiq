<section class="auth-brand">
    <x-logo/>
    <h2>{{ $heading ?? 'Sistem Informasi Penilaian Hasil Belajar' }}</h2>
    <p class="tagline">{{ setting('app_tagline', config('app.tagline')) }}</p>
    <ul class="points">
        @foreach($points ?? [
            ['clipboard', 'Nilai akhir, predikat & ketuntasan dihitung otomatis'],
            ['trending-up', 'Pantau perkembangan kompetensi teori, praktik, proyek'],
            ['file-text', 'Remedial, tugas, dan rapor digital dalam satu tempat'],
        ] as [$icon, $text])
            <li><span class="ic"><x-icon :name="$icon"/></span> {{ $text }}</li>
        @endforeach
    </ul>
    <div class="art" aria-hidden="true">
        <img class="art-light-only" src="{{ asset('images/illustrations/hero-light.webp') }}" alt="">
        <img class="art-dark-only" src="{{ asset('images/illustrations/hero-dark.webp') }}" alt="">
    </div>
</section>
