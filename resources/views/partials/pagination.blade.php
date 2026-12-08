@if ($paginator->hasPages() || ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->total() > 0))
    <nav class="pagination" role="navigation" aria-label="Navigasi halaman">
        <div class="info">
            @if($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} data
            @else
                Halaman {{ $paginator->currentPage() }}
            @endif
        </div>
        @if($paginator->hasPages())
            <div class="pages">
                @if ($paginator->onFirstPage())
                    <span class="page-link disabled" aria-disabled="true"><x-icon name="chevron-left"/></span>
                @else
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"><x-icon name="chevron-left"/></a>
                @endif

                @isset($elements)
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="page-link disabled">{{ $element }}</span>
                        @endif
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="page-link active" aria-current="page">{{ $page }}</span>
                                @else
                                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                @endisset

                @if ($paginator->hasMorePages())
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"><x-icon name="chevron-right"/></a>
                @else
                    <span class="page-link disabled" aria-disabled="true"><x-icon name="chevron-right"/></span>
                @endif
            </div>
        @endif
    </nav>
@endif
