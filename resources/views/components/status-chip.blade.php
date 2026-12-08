@props(['passed' => null])
@if($passed === true)
    <span class="chip chip-success"><x-icon name="check"/> Tuntas</span>
@elseif($passed === false)
    <span class="chip chip-danger"><x-icon name="alert-triangle"/> Remedial</span>
@else
    <span class="chip">Belum lengkap</span>
@endif
