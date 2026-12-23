@if ($paginator->hasPages())
<nav class="pager" aria-label="Halaman">
    @if ($paginator->onFirstPage())<span class="muted">Sebelumnya</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
    <span class="num">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>@else<span class="muted">Berikutnya</span>@endif
</nav>
@endif
