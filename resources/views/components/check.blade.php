@props(['name', 'label', 'hint' => null, 'checked' => false, 'value' => 1])
@php $id = 'c-'.str_replace(['[', ']'], '-', $name).'-'.$value; @endphp
<div class="check">
    <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @checked(session()->hasOldInput() && ! str_contains($name, '[') ? old($name) : $checked) {{ $attributes }}>
    <label for="{{ $id }}">{{ $label }}@if($hint)<span class="hint">{{ $hint }}</span>@endif</label>
</div>
