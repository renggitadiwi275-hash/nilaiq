@props(['name', 'label' => null, 'accept' => null, 'hint' => 'PDF, Office, ZIP, gambar, atau TXT · maks. 10 MB', 'maxKb' => 10240, 'current' => null, 'required' => false, 'span' => true])
<div class="field {{ $span ? 'span-2' : '' }}">
    @if($label)<label>{{ $label }} @if($required)<span class="req">*</span>@endif</label>@endif
    <label class="file-drop">
        <span class="fd-icon"><x-icon name="upload"/></span>
        <span class="grow">
            <span class="fd-name">{{ $current ?? 'Klik atau seret berkas ke sini' }}</span>
            <span class="hint fd-hint" style="display:block;margin:2px 0 0">{{ $hint }}</span>
        </span>
        <input type="file" name="{{ $name }}" @if($accept) accept="{{ $accept }}" @endif data-max-kb="{{ $maxKb }}" {{ $required ? 'required' : '' }} {{ $attributes }}>
    </label>
    @error($name)<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
</div>
