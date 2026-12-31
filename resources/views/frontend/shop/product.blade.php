@extends('layouts.app')

@section('title', $page->product->seo_title ?: $page->product->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($page->product->seo_description ?: ($page->product->short_description ?: $page->product->description))), 155))
@section('og_type', 'product')
@section('og_image', $page->product->image_url)
@section('robots', $page->product->status === \App\Enums\Shop\ProductStatus::Published ? 'index, follow' : 'noindex, nofollow')

@section('content')

    @php
        $product = $page->product;
        $category = $product->categories->firstWhere('status', 1);
        $parents = [['url' => route('shop.index'), 'title' => 'فروشگاه']];
        if ($category) {
            $parents[] = ['url' => route('shop.category', $category->slug), 'title' => $category->name];
        }
        $initial = collect($page->variants)->firstWhere('id', $page->preselectedVariantId);
        $initialPrice = $initial?->price ?? $page->minPrice;
        $initialRegular = $initial?->regularPrice ?? $page->regularPrice;
        $initialDiscount = $initial?->discountPercent ?? $page->discountPercent;
        $initialAvailable = $initial?->available ?? $page->available;
        $maxQuantity = max(1, min($initialAvailable, (int) config('shop.cart.max_line_quantity')));
    @endphp

    <x-partials.breadcrumb panel="user" page="{{ $product->title }}" :parents="$parents" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-16" id="shop-product"
        data-currency="{{ config('shop.currency.label') }}"
        data-config="{{ json_encode($selectorConfig, JSON_UNESCAPED_UNICODE) }}">

        @unless ($shopEnabled)
            <div class="mb-6 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
                <i class="fa fa-circle-info" aria-hidden="true"></i>
                <span class="text-sm">فروشگاه موقتاً بسته است؛ امکان ثبت سفارش جدید وجود ندارد.</span>
            </div>
        @endunless

        @if ($product->status !== \App\Enums\Shop\ProductStatus::Published)
            <div class="mb-6 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
                این محصول منتشر نشده و فقط برای شما (ادمین) به‌صورت پیش‌نمایش نمایش داده میشه.
            </div>
        @endif

        <article class="grid grid-cols-1 gap-8 md:grid-cols-2">

            {{-- گالری --}}
            <section aria-label="تصاویر محصول">
                <div
                    class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-3xl border border-stone-100 bg-stone-50 p-4">
                    <img data-main-image src="{{ $page->gallery[0]->image_url ?? $product->image_url }}"
                        alt="{{ $product->title }}" class="h-full w-full object-contain">
                </div>

                @if (count($page->gallery) > 1)
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($page->gallery as $image)
                            <li>
                                <button type="button" data-thumb data-src="{{ $image->image_url }}"
                                    aria-label="نمایش تصویر {{ $loop->iteration }}"
                                    class="h-16 w-16 cursor-pointer overflow-hidden rounded-xl border border-stone-200 bg-white p-1 transition hover:border-emerald-400">
                                    <img src="{{ $image->thumb_url }}" alt="" loading="lazy" class="h-full w-full object-contain">
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- اطلاعات و خرید --}}
            <section>
                <h1 class="text-2xl font-black leading-snug text-stone-900 sm:text-3xl">{{ $product->title }}</h1>

                @if (filled($product->short_description))
                    <p class="mt-3 whitespace-pre-line leading-8 text-stone-600">{{ $product->short_description }}</p>
                @endif

                {{-- قیمت --}}
                <div class="mt-5 rounded-2xl bg-stone-50 p-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span data-price class="text-2xl font-black text-stone-900">
                            @if ($page->hasVariants() && $page->hasPriceRange() && ! $initial)
                                <span class="text-sm font-medium text-stone-500">از</span>
                            @endif
                            <x-shop.money :amount="$initialPrice" />
                        </span>
                        <del data-regular class="text-sm text-stone-400 {{ $initialDiscount > 0 ? '' : 'hidden' }}">{{ \App\Support\Shop\Money::format($initialRegular) }}</del>
                        <span data-discount
                            class="rounded-full bg-rose-600 px-2.5 py-0.5 text-xs font-bold text-white {{ $initialDiscount > 0 ? '' : 'hidden' }}">{{ $initialDiscount }}٪ تخفیف</span>
                    </div>
                    <p data-stock class="mt-2 text-sm font-medium {{ $initialAvailable > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ $initialAvailable > 0 ? ($initialAvailable <= 5 ? "تنها {$initialAvailable} عدد در انبار باقی مانده" : 'موجود در انبار') : 'ناموجود' }}
                    </p>
                </div>

                <form method="POST" action="{{ route('shop.cart.add') }}" class="mt-5 space-y-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="variant_id" data-variant-input value="{{ $page->preselectedVariantId }}">

                    {{-- انتخاب ویژگی‌ها (حجم، بسته‌بندی، رنگ و ...) --}}
                    @foreach ($page->optionGroups as $group)
                        <fieldset>
                            <legend class="mb-2 text-sm font-bold text-stone-700">{{ $group->name }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($group->values as $value)
                                    <button type="button" data-option data-group="{{ $group->attributeId }}"
                                        data-value="{{ $value['id'] }}" aria-pressed="false"
                                        class="cursor-pointer rounded-xl border border-stone-200 bg-white px-4 py-2 text-sm transition hover:border-emerald-400">
                                        {{ $value['value'] }}
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <div class="flex flex-wrap items-center gap-3">
                        <label class="sr-only" for="shop-qty">تعداد</label>
                        <input type="number" id="shop-qty" name="quantity" data-qty value="1" min="1"
                            max="{{ $maxQuantity }}" inputmode="numeric"
                            class="w-24 rounded-xl border border-stone-200 bg-white px-3 py-3 text-center focus:border-emerald-400 focus:outline-none">

                        <button type="submit" data-add @disabled(! $shopEnabled || $initialAvailable < 1)
                            class="flex-1 cursor-pointer rounded-xl bg-emerald-600 px-6 py-3 font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-stone-300 disabled:shadow-none sm:flex-none sm:px-10">
                            <i class="fa fa-cart-plus ml-1" aria-hidden="true"></i>
                            <span data-add-label>{{ $initialAvailable < 1 ? 'ناموجود' : 'افزودن به سبد خرید' }}</span>
                        </button>
                    </div>
                </form>

                @if (filled($product->sku) || $initial?->sku)
                    <p class="mt-4 text-xs text-stone-400">کد کالا: <span data-sku dir="ltr">{{ $initial?->sku ?? $product->sku }}</span></p>
                @endif

                @if (filled($shippingTerms))
                    <div class="mt-5 flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 text-sm leading-7 text-emerald-900">
                        <i class="fa fa-truck-fast mt-1" aria-hidden="true"></i>
                        <p class="whitespace-pre-line">{{ $shippingTerms }}</p>
                    </div>
                @endif
            </section>
        </article>

        {{-- مشخصات --}}
        @if ($page->infoAttributes !== [])
            <section class="mt-10" aria-labelledby="product-specs-title">
                <h2 id="product-specs-title" class="mb-3 text-xl font-black text-stone-900">مشخصات</h2>
                <dl class="divide-y divide-stone-100 overflow-hidden rounded-2xl border border-stone-100 bg-white">
                    @foreach ($page->infoAttributes as $attribute)
                        <div class="grid grid-cols-3 gap-3 px-4 py-3 text-sm">
                            <dt class="text-stone-500">{{ $attribute['name'] }}</dt>
                            <dd class="col-span-2 font-medium text-stone-800">{{ $attribute['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        {{-- توضیحات --}}
        @if (filled($product->description))
            <section class="mt-10" aria-labelledby="product-description-title">
                <h2 id="product-description-title" class="mb-3 text-xl font-black text-stone-900">توضیحات</h2>
                <x-shop.rich-content class="rounded-3xl border border-stone-100 bg-white p-6 sm:p-8">{!! $product->description !!}</x-shop.rich-content>
            </section>
        @endif
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/shop/product.js'])
@endpush

@push('schema')
    <x-schema-tag :data="$productSchema" />
@endpush
