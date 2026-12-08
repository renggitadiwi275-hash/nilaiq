@props(['title', 'sub' => null, 'crumbs' => []])
<div class="page-head reveal">
    <div>
        @if($crumbs)
            <nav class="breadcrumb" aria-label="Breadcrumb">
                @foreach($crumbs as $label => $url)
                    @if($url)<a href="{{ $url }}">{{ $label }}</a>@else<span>{{ $label }}</span>@endif
                    @unless($loop->last)<x-icon name="chevron-right"/>@endunless
                @endforeach
            </nav>
        @endif
        <h1>{{ $title }}</h1>
        @if($sub)<p>{{ $sub }}</p>@endif
    </div>
    @if(trim((string) $slot) !== '')
        <div class="btn-group">{{ $slot }}</div>
    @endif
</div>
