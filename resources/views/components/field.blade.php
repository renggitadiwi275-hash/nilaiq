@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'placeholder' => null, 'span' => false])
@php
    $fieldId = 'f_'.preg_replace('/[^A-Za-z0-9_]/', '_', $name);
    $current = old($name, $value);
@endphp
<div class="field {{ $span ? 'span-2' : '' }}">
    <label for="{{ $fieldId }}">{{ $label }} @if($required)<span class="req">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $fieldId }}" name="{{ $name }}" class="textarea {{ $errors->has($name) ? 'is-invalid' : '' }}" placeholder="{{ $placeholder }}" {{ $required ? 'required' : '' }} {{ $attributes }}>{{ $current }}</textarea>
    @else
        <input id="{{ $fieldId }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" class="input {{ $errors->has($name) ? 'is-invalid' : '' }}" placeholder="{{ $placeholder }}" {{ $required ? 'required' : '' }} {{ $attributes }}>
    @endif
    @if($hint)<div class="hint">{{ $hint }}</div>@endif
    @error($name)<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
</div>
