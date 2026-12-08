@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'placeholder' => null, 'hint' => null, 'span' => false])
@php
    $fieldId = 'f_'.preg_replace('/[^A-Za-z0-9_]/', '_', $name);
    $current = (string) old($name, $value);
@endphp
<div class="field {{ $span ? 'span-2' : '' }}">
    <label for="{{ $fieldId }}">{{ $label }} @if($required)<span class="req">*</span>@endif</label>
    <select id="{{ $fieldId }}" name="{{ $name }}" class="select {{ $errors->has($name) ? 'is-invalid' : '' }}" {{ $required ? 'required' : '' }} {{ $attributes }}>
        @if($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach($options as $key => $text)
            <option value="{{ $key }}" {{ (string) $key === $current ? 'selected' : '' }}>{{ $text }}</option>
        @endforeach
    </select>
    @if($hint)<div class="hint">{{ $hint }}</div>@endif
    @error($name)<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
</div>
