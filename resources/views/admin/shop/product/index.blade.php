@extends('layouts.app')

@section('title', 'محصولات فروشگاه')

@section('content')

    <x-partials.breadcrumb panel="admin" page="محصولات فروشگاه" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <h3 class="text-xl font-bold">محصولات فروشگاه</h3>

            <a href="{{ route('admin.shop.products.create') }}"
                class="px-4 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700">
                <i class="fa fa-plus ml-1" aria-hidden="true"></i>
                محصول جدید
            </a>
        </div>

        {{-- جستجو و فیلتر: GET (قابل اشتراک‌گذاری، سازگار با صفحه‌بندی) --}}
        <form method="GET" action="{{ route('admin.shop.products.index') }}"
            class="bg-gray-50 rounded-2xl p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">

            <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="جستجوی عنوان یا اسلاگ..."
                aria-label="جستجو"
                class="md:col-span-2 w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">

            <select name="status" aria-label="وضعیت"
                class="w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه‌ی وضعیت‌ها</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === (string) $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>

            <select name="stock" aria-label="موجودی"
                class="w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه‌ی موجودی‌ها</option>
                <option value="in" @selected($filters['stock'] === 'in')>موجود</option>
                <option value="out" @selected($filters['stock'] === 'out')>ناموجود</option>
            </select>

            <select name="category" aria-label="دسته‌بندی"
                class="md:col-span-2 w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه‌ی دسته‌بندی‌ها</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>

            <div class="md:col-span-2 flex flex-wrap items-center gap-3">
                <button type="submit"
                    class="px-5 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
                    <i class="fa fa-search ml-1" aria-hidden="true"></i>
                    اعمال فیلتر
                </button>

                @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['stock'] !== '' || $filters['category'] !== null)
                    <a href="{{ route('admin.shop.products.index') }}" class="text-gray-500 hover:text-gray-800 text-sm">
                        پاک کردن فیلترها
                    </a>
                @endif

                <span class="text-sm text-gray-500 mr-auto">{{ $products->total() }} محصول</span>
            </div>
        </form>

        @if ($products->isEmpty())
            <div class="flex flex-col items-center py-10 mb-32">
                <img src="{{ config('images.ftp_path') . '/files/icon/empty-list.png' }}" class="w-28 mb-3 opacity-70" alt="">
                <h5 class="text-gray-500">محصولی پیدا نشد</h5>
            </div>
        @else
            <div class="w-full border-2 border-gray-100 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="bg-gray-100 text-right">
                            <tr>
                                <th class="p-4">تصویر</th>
                                <th class="p-4">محصول</th>
                                <th class="p-4">قیمت</th>
                                <th class="p-4">موجودی</th>
                                <th class="p-4">تنوع</th>
                                <th class="p-4">وضعیت</th>
                                <th class="p-4">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr class="border-b-2 border-b-gray-100 hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <img src="{{ $product->thumb_url }}" alt="" class="w-12 h-12 rounded-lg object-cover">
                                    </td>

                                    <td class="px-4 py-3 min-w-48">
                                        <a href="{{ route('admin.shop.products.edit', $product->id) }}"
                                            class="font-bold hover:text-blue-700">{{ $product->title }}</a>
                                        <div class="text-gray-500 text-xs mt-1" dir="ltr">{{ $product->slug }}</div>
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($product->min_price !== null)
                                            {{ $product->has_variants ? 'از ' : '' }}{{ \App\Support\Shop\Money::formatWithLabel($product->min_price) }}
                                            @if ($product->discount_percent > 0)
                                                <span class="text-xs text-red-600 font-bold mr-1">{{ $product->discount_percent }}٪ تخفیف</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3">
                                        @include('components.helper.badge', [
                                            'title' => $product->in_stock ? 'موجود' : 'ناموجود',
                                            'class' => $product->in_stock ? 'success' : 'danger',
                                        ])
                                    </td>

                                    <td class="px-4 py-3">{{ $product->has_variants ? $product->variants_count . ' ترکیب' : '—' }}</td>

                                    <td class="px-4 py-3">
                                        @include('components.helper.badge', [
                                            'title' => $product->status->label(),
                                            'class' => $product->status->badge(),
                                        ])
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3 whitespace-nowrap">
                                            <a href="{{ route('admin.shop.products.edit', $product->id) }}"
                                                class="text-blue-500 hover:text-blue-800 flex items-center gap-1">
                                                <i class="fa fa-pen" aria-hidden="true"></i>
                                                <span class="hidden md:inline">ویرایش</span>
                                            </a>

                                            @if (\Illuminate\Support\Facades\Route::has('shop.product'))
                                                <a href="{{ route('shop.product', $product->slug) }}" target="_blank"
                                                    class="text-gray-500 hover:text-gray-800 flex items-center gap-1">
                                                    <i class="fa fa-eye" aria-hidden="true"></i>
                                                    <span class="hidden md:inline">مشاهده</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                {{ $products->links('dashboard.partials.pagination') }}
            </div>
        @endif

    </div>

@endsection
