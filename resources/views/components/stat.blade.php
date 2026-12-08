@props(['icon', 'tone' => 'pink', 'value' => null, 'label', 'decimals' => 0, 'suffix' => '', 'empty' => '–'])
<div {{ $attributes->merge(['class' => 'stat reveal tone-'.$tone]) }}>
    <div class="stat-icon"><x-icon :name="$icon"/></div>
    <div>
        @if($value === null)
            <div class="stat-value">{{ $empty }}</div>
        @else
            <div class="stat-value" data-count="{{ $value }}" data-decimals="{{ $decimals }}" data-suffix="{{ $suffix }}">{{ nq_num($value, (int) $decimals) }}{{ $suffix }}</div>
        @endif
        <div class="stat-label" title="{{ $label }}">{{ $label }}</div>
    </div>
</div>
