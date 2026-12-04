@if ($paginator->hasPages())
    <nav class="row row--between mt-3" aria-label="Pagination">
        <p class="small muted mb-0">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
            of {{ $paginator->total() }}
        </p>

        <div class="row">
            @if ($paginator->onFirstPage())
                <span class="btn btn--ghost btn--sm" aria-disabled="true">Previous</span>
            @else
                <a class="btn btn--ghost btn--sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            <span class="small muted nowrap">
                Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a class="btn btn--ghost btn--sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="btn btn--ghost btn--sm" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
