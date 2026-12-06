@if ($paginator->hasPages())
    <nav class="owner-pagination" aria-label="{{ __('admin.pagination') }}">
        @if ($paginator->previousPageUrl())
            <a class="owner-secondary" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('admin.previous_page') }}</a>
        @endif
        <span>{{ __('admin.page_count', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
        @if ($paginator->nextPageUrl())
            <a class="owner-secondary" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('admin.next_page') }}</a>
        @endif
    </nav>
@endif
