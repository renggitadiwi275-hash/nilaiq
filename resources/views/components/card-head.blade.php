@props(['icon' => 'sparkles', 'title', 'sub' => null])
<div class="card-head">
    <span class="card-icon"><x-icon :name="$icon"/></span>
    <div style="min-width:0">
        <div class="card-title">{{ $title }}</div>
        @if($sub)<div class="card-sub">{{ $sub }}</div>@endif
    </div>
    @if(trim((string) $slot) !== '')
        <div class="actions">{{ $slot }}</div>
    @endif
</div>
