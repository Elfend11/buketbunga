@if($paginator->hasPages())
    <nav class="admin-pagination" aria-label="Navigasi {{ $label }}">
        @if($paginator->onFirstPage())
            <span class="is-disabled" aria-disabled="true">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>
        @endif
        <span class="admin-pagination-count">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>
        @else
            <span class="is-disabled" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
