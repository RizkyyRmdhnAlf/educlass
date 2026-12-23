@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'options' => null, 'rows' => 4, 'id' => null, 'error' => null])
@php
    $id ??= 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $message = $error ?? $errors->first($key);
    $current = in_array($type, ['password', 'file'], true) ? null : old($key, $value);
    $described = trim(($hint ? "$id-h " : '').($message ? "$id-e" : ''));
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    @if ($hint)<span class="hint" id="{{ $id }}-h">{{ $hint }}</span>@endif
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->class('input') }} @if($described) aria-describedby="{{ $described }}" @endif @if($message) aria-invalid="true" @endif>
            {{ $slot }}
            @foreach ($options as $k => $text)
                <option value="{{ $k }}" @selected((string) $current === (string) $k)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->class('input') }} @if($described) aria-describedby="{{ $described }}" @endif @if($message) aria-invalid="true" @endif>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if($current !== null) value="{{ $current }}" @endif {{ $attributes->class('input') }} @if($described) aria-describedby="{{ $described }}" @endif @if($message) aria-invalid="true" @endif>
    @endif
    @if ($message)<span class="error" id="{{ $id }}-e">{{ $message }}</span>@endif
</div>
