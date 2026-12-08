@props(['name' => 'photo', 'label' => 'Foto', 'src' => null, 'round' => false, 'removeName' => 'remove_photo', 'maxKb' => 3072, 'hint' => 'JPG, PNG, atau WebP · maks. 2 MB. Pratinjau langsung tampil sebelum disimpan.'])
@php($previewId = 'preview_'.preg_replace('/[^A-Za-z0-9_]/', '_', $name))
<div class="field span-2">
    <label>{{ $label }}</label>
    <div class="photo-picker">
        <div class="photo-preview {{ $round ? 'round' : '' }}" id="{{ $previewId }}">
            @if($src)
                <img src="{{ $src }}" alt="Foto saat ini">
            @else
                <x-icon name="camera"/>
            @endif
        </div>
        <div class="grow" style="min-width:220px">
            <label class="file-drop">
                <span class="fd-icon"><x-icon name="camera"/></span>
                <span class="grow">
                    <span class="fd-name">{{ $src ? 'Ganti foto' : 'Pilih foto' }}</span>
                    <span class="hint fd-hint" style="display:block;margin:2px 0 0">{{ $hint }}</span>
                </span>
                <input type="file" name="{{ $name }}" accept="image/png,image/jpeg,image/webp" data-preview="#{{ $previewId }}" data-max-kb="{{ $maxKb }}">
            </label>
            @if($src)
                <label class="check mt-1"><input type="checkbox" name="{{ $removeName }}" value="1"> Hapus foto saat ini</label>
            @endif
            @error($name)<div class="error"><x-icon name="alert-triangle" width="14" height="14"/> {{ $message }}</div>@enderror
        </div>
    </div>
</div>
