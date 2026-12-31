@extends('layouts.app')

@section('title', $pageTitle)
@section('meta_description', $category && filled($category->description) ? \Illuminate\Support\Str::limit($category->description, 155) : 'خرید آنلاین محصولات اصل و با کیفیت؛ روغن زیتون، ادویه و مواد اولیه آشپزی')

{{-- نتیجه‌ی جستجو نباید ایندکس بشه (محتوای تکراری) --}}
@section('robots', $filters->search !== '' ? 'noindex, follow' : 'index, follow')

@section('content')

    @if ($category)
        <x-partials.breadcrumb panel="user" page="{{ $category->name }}" :parents="[['url' => route('shop.index'), 'title' => 'فروشگاه']]" />
    @else
        <x-partials.breadcrumb panel="user" page="فروشگاه" />
    @endif

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-16">

        @unless ($shopEnabled)
            <div class="mb-6 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
                <i class="fa fa-circle-info" aria-hidden="true"></i>
                <span class="text-sm">فروشگاه موقتاً بسته است؛ می‌تونید محصولات رو ببینید ولی ثبت سفارش جدید ممکن نیست.</span>
            </div>
        @endunless

        <header class="mb-6">
            <h1 class="text-2xl font-black text-stone-900 sm:text-3xl">{{ $pageTitle }}</h1>
            @if ($category && filled($category->description))
                <p class="mt-2 max-w-3xl leading-8 text-stone-600">{{ $category->description }}</p>
            @endif
        </header>

        {{-- دسته‌بندی‌ها --}}
        @if ($rootCategories->isNotEmpty())
            <nav aria-label="دسته‌بندی‌های فروشگاه" class="mb-6 flex flex-wrap gap-2">
                <a href="{{ route('shop.index') }}"
                    class="rounded-full border px-4 py-1.5 text-sm transition {{ $category ? 'border-stone-200 bg-white text-stone-600 hover:border-emerald-300' : 'border-emerald-600 bg-emerald-600 font-bold text-white' }}">
                    همه محصولات
                </a>
                @foreach ($rootCategories as $root)
                    @php
                        $active = $category && ($category->id === $root->id || $category->parent_id === $root->id);
                    @endphp
                    <a href="{{ route('shop.category', $root->slug) }}"
                        class="rounded-full border px-4 py-1.5 text-sm transition {{ $active ? 'border-emerald-600 bg-emerald-600 font-bold text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-emerald-300' }}">
                        {{ $root->name }}
                    </a>
                @endforeach
            </nav>

            {{-- زیردسته‌های دسته‌ی انتخاب‌شده --}}
            @php
                $activeRoot = $category ? ($category->parent ?? $category) : null;
                $subCategories = $activeRoot ? $rootCategories->firstWhere('id', $activeRoot->id)?->children ?? collect() : collect();
            @endphp
            @if ($subCategories->isNotEmpty())
                <div class="mb-6 flex flex-wrap gap-2 text-sm">
                    @foreach ($subCategories as $child)
                        <a href="{{ route('shop.category', $child->slug) }}"
                            class="rounded-lg px-3 py-1 transition {{ $category && $category->id === $child->id ? 'bg-emerald-100 font-bold text-emerald-800' : 'bg-stone-100 text-stone-600 hover:bg-emerald-50' }}">
                            {{ $child->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        @endif

        {{-- جستجو و مرتب‌سازی --}}
        <form method="GET" action="{{ $category ? route('shop.category', $category->slug) : route('shop.index') }}"
            class="mb-6 grid grid-cols-1 gap-3 rounded-2xl bg-stone-50 p-4 sm:grid-cols-3">
            <input type="search" name="q" value="{{ $filters->search }}" maxlength="60"
                placeholder="جستجوی محصول..." aria-label="جستجوی محصول"
                class="w-full rounded-xl border border-stone-200 bg-white px-4 py-2.5 focus:border-emerald-400 focus:outline-none sm:col-span-1">

            <select name="sort" aria-label="مرتب‌سازی" onchange="this.form.submit()"
                class="w-full rounded-xl border border-stone-200 bg-white px-4 py-2.5 focus:border-emerald-400 focus:outline-none">
                @foreach (\App\Enums\Shop\ProductSort::cases() as $sort)
                    <option value="{{ $sort->value }}" @selected($filters->sort === $sort)>{{ $sort->label() }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit"
                    class="flex-1 cursor-pointer rounded-xl bg-emerald-600 px-5 py-2.5 font-medium text-white transition hover:bg-emerald-700">
                    اعمال
                </button>
                @if ($filters->search !== '')
                    <a href="{{ $category ? route('shop.category', $category->slug) : route('shop.index') }}"
                        class="rounded-xl bg-white px-4 py-2.5 text-stone-500 ring-1 ring-stone-200 hover:text-stone-800">پاک کردن</a>
                @endif
            </div>
        </form>

        @if ($products->isEmpty())
            <div class="flex flex-col items-center rounded-3xl border border-stone-100 bg-white px-6 py-14 text-center shadow-sm">
                <img src="{{ config('images.ftp_path') . '/files/icon/empty-list.png' }}" class="mb-3 w-28 opacity-70" alt="">
                <h2 class="font-bold text-stone-700">محصولی پیدا نشد</h2>
                <p class="mt-2 text-sm text-stone-500">
                    @if ($filters->search !== '')
                        عبارت جستجو رو تغییر بدید یا فیلترها رو پاک کنید.
                    @else
                        به‌زودی محصولات این بخش اضافه میشه.
                    @endif
                </p>
            </div>
        @else
            <section aria-label="لیست محصولات">
                <div class="grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <x-shop.product-card :product="$product" />
                    @endforeach
                </div>
            </section>

            <div class="mt-8">
                {{ $products->links('dashboard.partials.pagination') }}
            </div>
        @endif

        @if ($category && filled($category->body) && ! request()->has('page'))
            <x-shop.rich-content class="mt-12 rounded-3xl border border-stone-100 bg-white p-6 sm:p-8">{!! $category->body !!}</x-shop.rich-content>
        @endif
    </div>

@endsection
