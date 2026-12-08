@props(['icon' => 'sparkles', 'title' => 'Belum ada data', 'text' => null])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <div class="e-icon"><x-icon :name="$icon"/></div>
    <strong>{{ $title }}</strong>
    @if($text)<p>{{ $text }}</p>@endif
    {{ $slot }}
</div>
