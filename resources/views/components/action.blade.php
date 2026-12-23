@props(['to', 'method' => 'post', 'confirm' => null, 'icon' => null, 'kind' => ''])
<form method="post" action="{{ $to }}" @if($confirm) data-confirm="{{ $confirm }}" @endif>
    @csrf @if($method !== 'post') @method($method) @endif
    <button type="submit" {{ $attributes->class(str_contains($kind, 'link') ? 'link-btn '.str_replace('link', '', $kind) : 'btn '.$kind) }}>@if($icon)<x-icon :name="$icon" size="18" />@endif{{ $slot }}</button>
</form>
