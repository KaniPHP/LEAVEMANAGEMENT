@if ($paginator->total())
<div class="pagination-bar">
    <span class="pagination-range">{{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}</span>
    <div class="pagination-controls">
        @if ($paginator->onFirstPage())
            <span class="pagination-btn is-disabled">Previous</span>
        @else
            <a class="pagination-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination-dots">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination-btn is-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination-btn" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="pagination-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span class="pagination-btn is-disabled">Next</span>
        @endif
    </div>
</div>
@endif
