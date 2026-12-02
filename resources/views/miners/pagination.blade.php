@if ($paginator->hasPages())
    <nav class="inventory-pagination" aria-label="{{ $label }}">
        @if ($paginator->previousPageUrl())
            <a class="inventory-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous page</a>
        @endif
        @if ($paginator->nextPageUrl())
            <a class="inventory-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next page</a>
        @endif
    </nav>
@endif
