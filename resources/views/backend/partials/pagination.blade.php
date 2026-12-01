@if ($paginator->hasPages())
    @php
        $control = 'inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-muted transition-colors hover:bg-subtle hover:text-heading focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
    @endphp

    <nav aria-label="Phân trang" class="flex flex-wrap items-center gap-1">
        @if ($paginator->onFirstPage())
            <button type="button" class="{{ $control }} disabled:pointer-events-none disabled:opacity-40" aria-label="Trang trước" disabled>
                <i class="ph ph-caret-left text-base" aria-hidden="true"></i>
            </button>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $control }}" aria-label="Trang trước">
                <i class="ph ph-caret-left text-base" aria-hidden="true"></i>
            </a>
        @endif

        <span class="flex flex-wrap items-center gap-1">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex size-8 items-center justify-center text-muted" aria-hidden="true">{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span class="inline-flex size-8 items-center justify-center rounded-lg bg-primary-soft font-semibold text-primary" aria-current="page" aria-label="Trang {{ $page }}">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ $control }}" aria-label="Trang {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $control }}" aria-label="Trang sau">
                <i class="ph ph-caret-right text-base" aria-hidden="true"></i>
            </a>
        @else
            <button type="button" class="{{ $control }} disabled:pointer-events-none disabled:opacity-40" aria-label="Trang sau" disabled>
                <i class="ph ph-caret-right text-base" aria-hidden="true"></i>
            </button>
        @endif
    </nav>
@endif
