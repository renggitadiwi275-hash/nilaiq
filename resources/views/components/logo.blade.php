@props(['text' => true])
@php($gid = 'cap'.\Illuminate\Support\Str::random(6))
<span {{ $attributes->merge(['class' => 'logo']) }}>
    <svg viewBox="0 0 64 46" aria-hidden="true">
        <defs>
            <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" class="logo-cap-a"/>
                <stop offset="1" class="logo-cap-b"/>
            </linearGradient>
        </defs>
        <path d="M32 3 2 15.5 32 28l30-12.5z" fill="url(#{{ $gid }})"/>
        <path d="M13 21.5v10.2c0 4.4 8.5 9.3 19 9.3s19-4.9 19-9.3V21.5L32 29.4z" fill="url(#{{ $gid }})" opacity=".9"/>
        <path d="M56.5 17.5v13" stroke="url(#{{ $gid }})" stroke-width="2.6" stroke-linecap="round"/>
        <circle cx="56.5" cy="33" r="3.3" fill="url(#{{ $gid }})"/>
        <path d="M32 3 2 15.5 32 28z" fill="#fff" opacity=".2"/>
    </svg>
    @if($text)
        <span class="logo-text"><span class="l1">NI</span><span class="l2">LAIQ</span></span>
    @endif
</span>
