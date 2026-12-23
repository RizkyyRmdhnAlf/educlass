@props(['items', 'removable' => false])
@if ($items->isNotEmpty())
<ul class="sheet lines">
    @foreach ($items as $file)
        <li class="line">
            <div class="row"><x-icon name="file" /><div><a class="strong" href="{{ route('attachments.show', $file) }}">{{ $file->name }}</a><div class="sub">{{ $file->size_label }}</div></div></div>
            @if ($removable)
                <label class="row small"><input type="checkbox" name="remove[]" value="{{ $file->id }}"> Hapus</label>
            @elseif (in_array($file->mime, ['application/pdf', 'image/png', 'image/jpeg']))
                <a class="btn small" href="{{ route('attachments.show', [$file, 'lihat' => 1]) }}" target="_blank" rel="noopener">Lihat</a>
            @endif
        </li>
    @endforeach
</ul>
@endif
