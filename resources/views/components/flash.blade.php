@if (session('ok'))
    <div class="note ok" role="status"><x-icon name="check" /><div>{{ session('ok') }}</div></div>
@endif
@if (session('error'))
    <div class="note bad" role="alert"><x-icon name="alert" /><div>{{ session('error') }}</div></div>
@endif
@if ($errors->any())
    <div class="note bad" role="alert"><x-icon name="alert" /><div>
        @if ($errors->count() === 1) {{ $errors->first() }} @else
            <strong>Belum tersimpan. Perbaiki {{ $errors->count() }} isian ini:</strong>
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        @endif
    </div></div>
@endif
