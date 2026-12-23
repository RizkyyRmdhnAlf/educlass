@props(['id', 'title'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-t" {{ $attributes }}>
    <div class="dialog-body">
        <div class="dialog-head"><h2 id="{{ $id }}-t">{{ $title }}</h2><button type="button" class="icon-btn" data-close aria-label="Tutup"><x-icon name="x" /></button></div>
        {{ $slot }}
    </div>
</dialog>
