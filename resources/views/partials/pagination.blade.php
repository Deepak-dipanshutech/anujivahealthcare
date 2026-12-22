@if($paginator->hasPages())
    <nav class="pager" aria-label="Pages">
        @if(! $paginator->onFirstPage())<a class="btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())<a class="btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@endif
    </nav>
@endif
