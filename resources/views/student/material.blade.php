<x-layouts.app :title="$material->title">
    <header class="page-head"><a class="back" href="{{ route('student.courses.show', $material->course_id) }}"><x-icon name="left" size="18" />{{ $material->course->subject->name }}</a><h1>{{ $material->title }}</h1><p class="muted">Diterbitkan {{ tgl_jam($material->published_at) }}</p></header>
    @if ($material->body)<section class="sheet pad"><div class="prose">{{ teks($material->body) }}</div></section>@endif
    @if ($material->link)<p><a class="btn" href="{{ $material->link }}" target="_blank" rel="noopener noreferrer"><x-icon name="link" size="18" />Buka tautan</a> <span class="muted small">{{ parse_url($material->link, PHP_URL_HOST) }}</span></p>@endif
    @if ($material->attachments->isNotEmpty())<section class="stack"><h2>Berkas</h2><x-files :items="$material->attachments" /></section>@endif
</x-layouts.app>
