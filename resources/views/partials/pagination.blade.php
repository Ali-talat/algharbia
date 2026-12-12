<div class="table-pagination">
    <div class="pagination-summary">
        @if($paginator->total() > 0)
            عرض {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} من {{ $paginator->total() }}
        @else
            لا توجد نتائج
        @endif
    </div>
    @if($paginator->lastPage() > 1)
        <nav class="pagination-links" aria-label="تنقل الصفحات">
            @if($paginator->onFirstPage())
                <span class="pagination-disabled" aria-disabled="true">السابق</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">السابق</a>
            @endif
            <span class="pagination-current" aria-current="page">صفحة {{ $paginator->currentPage() }} من {{ $paginator->lastPage() }}</span>
            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">التالي</a>
            @else
                <span class="pagination-disabled" aria-disabled="true">التالي</span>
            @endif
        </nav>
    @endif
</div>
