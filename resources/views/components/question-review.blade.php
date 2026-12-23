@props(['q', 'number', 'answer' => null, 'optionOrder' => [], 'image' => null, 'heading' => 'h3'])
@php
    $options = $q->options->keyBy('id');
    $ordered = collect($optionOrder)->map(fn ($id) => $options->get($id))->filter();
    $ordered = $ordered->isEmpty() ? $q->options->values() : $ordered->values();
@endphp
<article class="question">
    <div class="row between"><{{ $heading }}>Soal {{ $number }}</{{ $heading }}><span class="chip {{ $answer?->graded_at ? ($answer->points >= $q->points ? 'green' : ($answer->points > 0 ? 'amber' : 'red')) : '' }}">{{ $answer?->graded_at ? angka($answer->points).' dari '.angka($q->points).' poin' : 'Belum diperiksa' }}</span></div>
    <div class="body">{{ $q->body }}</div>
    @if ($image)<img src="{{ $image }}" alt="Gambar soal {{ $number }}">@endif
    @if ($q->type === 'pilihan')
        <ul class="stack-s">
            @foreach ($ordered as $i => $o)
                @php $picked = $answer?->option_id === $o->id; @endphp
                <li class="row"><span class="bubble {{ $picked ? 'on' : '' }} {{ $o->is_correct ? 'key' : '' }}">{{ chr(65 + $i) }}</span><span>{{ $o->body }}</span>@if($o->is_correct)<span class="chip green">Kunci</span>@endif @if($picked)<span class="chip">Dijawab</span>@endif</li>
            @endforeach
        </ul>
        @if (! $answer?->option_id)<p class="muted">Tidak dijawab.</p>@endif
    @else
        <div class="answer-text">{{ trim((string) $answer?->text) !== '' ? $answer->text : 'Tidak dijawab.' }}</div>
    @endif
    @if ($q->explanation)<div><strong>Pembahasan</strong><div class="prose">{{ teks($q->explanation) }}</div></div>@endif
    {{ $slot }}
</article>
