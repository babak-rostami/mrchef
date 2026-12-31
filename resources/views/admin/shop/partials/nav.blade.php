{{-- منوی بخش «فروشگاه» پنل ادمین؛ آیتم تازه فقط همین‌جا اضافه میشه --}}
@php
    // نشان‌های سفارش‌ها: به‌پردازش (زرد) و نیازمند بررسی (قرمز)؛ دو کوئری count ساده
    $orderCounts = app(\App\Services\Shop\OrderAdminService::class)->counts();

    $shopNavItems = [
        ['label' => 'سفارش‌ها', 'route' => 'admin.shop.orders.index', 'match' => 'admin.shop.orders.*', 'icon' => 'fa-receipt', 'badges' => [
            ['count' => $orderCounts['needs_review'], 'class' => 'bg-red-500', 'title' => 'نیازمند بررسی'],
            ['count' => $orderCounts['to_process'], 'class' => 'bg-amber-500', 'title' => 'در انتظار پردازش'],
        ]],
        ['label' => 'محصولات', 'route' => 'admin.shop.products.index', 'match' => 'admin.shop.products.*', 'icon' => 'fa-box-open'],
        ['label' => 'دسته‌بندی‌ها', 'route' => 'admin.shop.categories.index', 'match' => 'admin.shop.categories.*', 'icon' => 'fa-folder-tree'],
        ['label' => 'ویژگی‌ها', 'route' => 'admin.shop.attributes.index', 'match' => 'admin.shop.attributes.*', 'icon' => 'fa-sliders'],
    ];
@endphp

<nav aria-label="مدیریت فروشگاه" class="flex flex-wrap gap-2 mb-6 px-3 md:p-0 md:mx-8 lg:mx-44">
    @foreach ($shopNavItems as $item)
        <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['match'])) aria-current="page" @endif
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-medium border transition
                {{ request()->routeIs($item['match']) ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-white text-gray-600 border-gray-100 hover:bg-gray-50' }}">
            <i class="fa {{ $item['icon'] }} text-xs" aria-hidden="true"></i>
            {{ $item['label'] }}
            @foreach ($item['badges'] ?? [] as $badge)
                @if ($badge['count'] > 0)
                    <span title="{{ $badge['title'] }}"
                        class="{{ $badge['class'] }} text-white rounded-full min-w-5 h-5 px-1.5 flex items-center justify-center text-[11px] font-bold">{{ $badge['count'] }}</span>
                @endif
            @endforeach
        </a>
    @endforeach
</nav>
