@if ($paginator->hasPages())
    <nav role="navigation" aria-label="صفحه‌بندی" class="flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-muted">
            نمایش {{ fa_num($paginator->firstItem()) }} تا {{ fa_num($paginator->lastItem()) }} از {{ fa_num($paginator->total()) }} مورد
        </div>
        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn btn-ghost btn-sm opacity-40" aria-disabled="true">قبلی</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-sm">قبلی</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="btn btn-ghost btn-sm opacity-60" aria-disabled="true">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="btn btn-primary btn-sm">{{ fa_num($page) }}</span>
                        @else
                            <a href="{{ $url }}" class="btn btn-ghost btn-sm">{{ fa_num($page) }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-sm">بعدی</a>
            @else
                <span class="btn btn-ghost btn-sm opacity-40" aria-disabled="true">بعدی</span>
            @endif
        </div>
    </nav>
@endif
