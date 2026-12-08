{{-- Banner sapaan sesuai mockup: teks kiri, ilustrasi karakter kanan (berganti sesuai tema). --}}
<section class="hero reveal">
    <div class="hero-text">
        <h1>{{ $title }} <span class="wave" aria-hidden="true">👋</span></h1>
        <p>{{ $subtitle ?? 'Semangat belajar dan raih targetmu hari ini!' }}</p>
        @if(!empty($chips))
            <div class="hero-chips">
                @foreach($chips as $chip)
                    <span class="chip {{ $chip['class'] ?? 'chip-primary' }}">
                        @isset($chip['icon'])<x-icon :name="$chip['icon']"/>@endisset
                        {{ $chip['text'] }}
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    <span class="deco d1" aria-hidden="true">✦</span>
    <span class="deco d2" aria-hidden="true">♥</span>
    <span class="deco d3" aria-hidden="true">✦</span>

    <svg class="hero-wave" viewBox="0 0 800 120" preserveAspectRatio="none" aria-hidden="true">
        <path class="w1" d="M0 70 C 120 30, 240 110, 380 70 S 640 30, 800 60 L800 120 L0 120 Z"/>
        <path class="w2" d="M0 96 C 150 70, 260 120, 420 95 S 650 70, 800 92 L800 120 L0 120 Z"/>
        <path class="ln" d="M0 82 C 140 40, 260 120, 400 78 S 650 30, 800 66"/>
    </svg>

    <div class="hero-art art-light" aria-hidden="true"><img src="{{ asset('images/illustrations/hero-light.webp') }}" alt=""></div>
    <div class="hero-art art-dark" aria-hidden="true"><img src="{{ asset('images/illustrations/hero-dark.webp') }}" alt=""></div>
</section>
