{{-- صفحه‌بندی فارسی داشبورد: $comments->links('dashboard.partials.pagination') --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="صفحه‌بندی" class="flex flex-wrap items-center justify-center gap-2 text-sm">

        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-400">قبلی</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                class="px-4 py-2 rounded-xl bg-gray-50 text-gray-700 hover:bg-gray-100 transition">قبلی</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-gray-400">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page"
                            class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white font-bold">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="صفحه {{ $page }}"
                            class="px-3.5 py-2 rounded-xl bg-gray-50 text-gray-700 hover:bg-gray-100 transition">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                class="px-4 py-2 rounded-xl bg-gray-50 text-gray-700 hover:bg-gray-100 transition">بعدی</a>
        @else
            <span aria-disabled="true" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-400">بعدی</span>
        @endif
    </nav>
@endif
