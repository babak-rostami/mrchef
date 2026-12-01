{{-- صفحه‌بندی فارسی داشبورد: $comments->links('dashboard.partials.pagination') --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="صفحه‌بندی" class="flex flex-wrap items-center justify-center gap-1.5 text-sm">

        @if ($paginator->onFirstPage())
            <span aria-disabled="true"
                class="h-10 inline-flex items-center gap-2 px-4 rounded-xl bg-gray-50 text-gray-300 cursor-not-allowed">
                <i class="fa fa-chevron-right text-[10px]" aria-hidden="true"></i>قبلی
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                class="h-10 inline-flex items-center gap-2 px-4 rounded-xl bg-white border border-gray-100 shadow-sm text-gray-700 hover:border-emerald-200 hover:text-emerald-700 transition">
                <i class="fa fa-chevron-right text-[10px]" aria-hidden="true"></i>قبلی
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="h-10 inline-flex items-center px-2 text-gray-400">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page"
                            class="h-10 min-w-10 inline-flex items-center justify-center px-3 rounded-xl bg-emerald-600 text-white font-bold shadow-sm shadow-emerald-600/30">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="صفحه {{ $page }}"
                            class="h-10 min-w-10 inline-flex items-center justify-center px-3 rounded-xl bg-white border border-gray-100 shadow-sm text-gray-700 hover:border-emerald-200 hover:text-emerald-700 transition">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                class="h-10 inline-flex items-center gap-2 px-4 rounded-xl bg-white border border-gray-100 shadow-sm text-gray-700 hover:border-emerald-200 hover:text-emerald-700 transition">
                بعدی<i class="fa fa-chevron-left text-[10px]" aria-hidden="true"></i>
            </a>
        @else
            <span aria-disabled="true"
                class="h-10 inline-flex items-center gap-2 px-4 rounded-xl bg-gray-50 text-gray-300 cursor-not-allowed">
                بعدی<i class="fa fa-chevron-left text-[10px]" aria-hidden="true"></i>
            </span>
        @endif
    </nav>
@endif