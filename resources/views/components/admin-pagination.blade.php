@if ($paginator->hasPages())
    <nav class="admin-pagination-nav" role="navigation" aria-label="Dataset pagination">
        <p class="admin-pagination-summary">
            Showing <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
            of <strong>{{ $paginator->total() }}</strong> plants
        </p>

        <div class="admin-pagination-controls">
            @if ($paginator->onFirstPage())
                <span class="admin-page-link admin-page-disabled" aria-disabled="true">&larr; Previous</span>
            @else
                <a class="admin-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&larr; Previous</a>
            @endif

            <div class="admin-page-numbers">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="admin-page-ellipsis" aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="admin-page-link admin-page-active" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="admin-page-link" href="{{ $url }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a class="admin-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next &rarr;</a>
            @else
                <span class="admin-page-link admin-page-disabled" aria-disabled="true">Next &rarr;</span>
            @endif
        </div>
    </nav>
@endif
