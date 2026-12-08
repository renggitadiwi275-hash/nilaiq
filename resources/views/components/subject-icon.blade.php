@props(['subject', 'size' => null])
@php
    $tones = ['code' => 'pink', 'image' => 'teal', 'database' => 'purple', 'layers' => 'blue', 'calculator' => 'orange', 'globe' => 'blue', 'book' => 'purple', 'flask' => 'red', 'activity' => 'green', 'shield' => 'orange', 'rocket' => 'purple', 'palette' => 'pink', 'network' => 'teal'];
    $icon = $subject->icon ?? 'book';
    $tone = $tones[$icon] ?? 'pink';
@endphp
<span {{ $attributes->merge(['class' => 'task-icon tone-'.$tone]) }} @if($size) style="width:{{ $size }}px;height:{{ $size }}px" @endif><x-icon :name="$icon"/></span>
