@if ($paginator->hasPages())
    <div class="pagination-area text-center">
        @unless ($paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="fas fa-angle-double-left"></i><span>Trước</span></a>
        @endunless
        @foreach ($elements as $element)
            @if (is_string($element))
                <a href="#0">{{ $element }}</a>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <a href="{{ $url }}" @class(['active' => $page === $paginator->currentPage()])>{{ $page }}</a>
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"><span>Sau</span><i class="fas fa-angle-double-right"></i></a>
        @endif
    </div>
@endif
