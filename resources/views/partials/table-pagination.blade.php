@php
$paginator = $paginator ?? null;
$view = $view ?? 'pagination.thesishub';
$alignment = $alignment ?? 'center'; // left, center, right
@endphp

@if ($paginator && $paginator->hasPages())
<div class="p-4 border-t flex flex-wrap items-center justify-{{ $alignment }} gap-2" role="navigation" aria-label="Pagination">
    {{-- Previous page link --}}
    @if ($paginator->onFirstPage())
        <span class="btn btn--ghost btn--sm" aria-disabled="true" aria-label="Previous page">
            <x-icon name="chevron-left" :size="16" aria-hidden="true" />
        </span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" class="btn btn--ghost btn--sm" aria-label="Previous page">
            <x-icon name="chevron-left" :size="16" aria-hidden="true" />
        </a>
    @endif

    {{-- Page links --}}
    @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
        @if ($page === $paginator->currentPage())
            <span class="btn btn--primary btn--sm" aria-current="page" aria-label="Page {{ $page }}">{{ $page }}</span>
        @else
            <a href="{{ $url }}" class="btn btn--ghost btn--sm" aria-label="Page {{ $page }}">{{ $page }}</a>
        @endif
    @endforeach

    {{-- Next page link --}}
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="btn btn--ghost btn--sm" aria-label="Next page">
            <x-icon name="chevron-right" :size="16" aria-hidden="true" />
        </a>
    @else
        <span class="btn btn--ghost btn--sm" aria-disabled="true" aria-label="Next page">
            <x-icon name="chevron-right" :size="16" aria-hidden="true" />
        </span>
    @endif

    {{-- Per page selector (optional) --}}
    @if (isset($perPageOptions))
        <div class="flex items-center gap-2 ml-auto">
            <label for="per_page" class="sr-only">Items per page</label>
            <select id="per_page" name="per_page" class="input input--sm" onchange="this.form.submit()">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" {{ request('per_page') == $option ? 'selected' : '' }}>
                        {{ $option }} per page
                    </option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn--ghost btn--sm">Apply</button></noscript>
        </div>
    @endif
</div>
@endif