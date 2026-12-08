@props(['user' => null, 'name' => null, 'src' => null, 'size' => 44])
@php
    $displayName = $name ?? ($user?->name ?? 'NILAIQ');
    $imageSrc = $src ?? $user?->avatar_url;
@endphp
<span {{ $attributes->merge(['class' => 'avatar']) }} style="--s: {{ (int) $size }}px">
    @if($imageSrc)
        <img src="{{ $imageSrc }}" alt="Foto {{ $displayName }}" loading="lazy">
    @else
        {{ nq_initials($displayName) }}
    @endif
</span>
