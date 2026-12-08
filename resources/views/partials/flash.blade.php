@php
    $flashes = [];
    foreach (['success', 'error', 'info', 'celebrate'] as $flashType) {
        if (session()->has($flashType)) {
            $flashes[] = ['type' => $flashType, 'message' => (string) session($flashType)];
        }
    }
    $bag = $errors ?? null;
    if ($bag && $bag->any() && ! session()->has('error')) {
        $flashes[] = [
            'type' => 'error',
            'message' => $bag->count() > 1 ? 'Ada '.$bag->count().' isian yang perlu diperbaiki. '.$bag->first() : $bag->first(),
        ];
    }
@endphp
<div class="toasts" aria-live="polite"></div>
@if($flashes)
    <script type="application/json" id="flash-data">@json($flashes)</script>
@endif
