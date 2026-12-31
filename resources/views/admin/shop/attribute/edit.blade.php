@extends('layouts.app')

@section('title', 'ویرایش ویژگی')

@section('content')

    <x-partials.breadcrumb panel="admin" page="{{ $attribute->name }}" :parents="[['url' => route('admin.shop.attributes.index'), 'title' => 'ویژگی‌های محصول']]" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20 space-y-8">

        <div class="flex items-center gap-3">
            <h3 class="text-xl font-bold">{{ $attribute->name }}</h3>
            @include('components.helper.badge', [
                'title' => $attribute->type->label(),
                'class' => $attribute->type === \App\Enums\Shop\AttributeType::Variant ? 'success' : 'light',
            ])
        </div>

        {{-- نام و ترتیب (نوع و اسلاگ بعد از ساخت ثابتن، چون تنوع‌ها و محصول‌ها بهشون وابسته‌ان) --}}
        <form action="{{ route('admin.shop.attributes.update', $attribute->id) }}" method="POST" novalidate
            class="bg-gray-50 rounded-2xl p-5 grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
            @csrf
            @method('PUT')

            <div class="md:col-span-1">
                <label for="name" class="block mb-1 font-semibold text-sm">نام ویژگی</label>
                <input type="text" id="name" name="name" value="{{ old('name', $attribute->name) }}" maxlength="60"
                    class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                @error('name')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="sort_order" class="block mb-1 font-semibold text-sm">ترتیب نمایش</label>
                <input type="text" id="sort_order" name="sort_order" inputmode="numeric" value="{{ old('sort_order', $attribute->sort_order) }}"
                    class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                @error('sort_order')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block mb-1 text-sm invisible" aria-hidden="true">ثبت</label>
                <button type="submit" onclick="submitForm(this, 'در حال ذخیره...')"
                    class="w-full px-6 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
                    ذخیره ویژگی
                </button>
            </div>
        </form>

        {{-- مقدارها --}}
        <section>
            <h4 class="font-bold text-lg mb-3">مقدارها</h4>

            <form action="{{ route('admin.shop.attributes.values.store', $attribute->id) }}" method="POST" novalidate
                class="bg-gray-50 rounded-2xl p-4 mb-4 flex flex-wrap items-start gap-3">
                @csrf
                <div>
                    <input type="text" name="value" value="{{ old('value') }}" maxlength="100" placeholder="مثال: ۱ لیتر" aria-label="مقدار جدید"
                        class="border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                    @error('value')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <input type="text" name="sort_order" inputmode="numeric" value="0" aria-label="ترتیب" title="ترتیب نمایش"
                    class="w-20 border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                <button type="submit" onclick="submitForm(this, 'در حال ثبت...')"
                    class="px-5 py-2 bg-emerald-600 text-white rounded-xl shadow hover:bg-emerald-700 cursor-pointer">
                    افزودن مقدار
                </button>
            </form>

            @if ($attribute->values->isEmpty())
                <p class="text-sm text-gray-500">هنوز مقداری تعریف نشده است.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($attribute->values as $value)
                        <li class="bg-white border border-gray-100 rounded-xl p-3 flex flex-wrap items-center gap-3">
                            <form action="{{ route('admin.shop.attributes.values.update', [$attribute->id, $value->id]) }}" method="POST"
                                class="flex flex-wrap items-center gap-2 flex-1">
                                @csrf
                                @method('PUT')
                                <input type="text" name="value" value="{{ $value->value }}" maxlength="100" aria-label="مقدار"
                                    class="border rounded-lg px-3 py-1.5 border-gray-200 focus:outline-none focus:border-blue-400">
                                <input type="text" name="sort_order" inputmode="numeric" value="{{ $value->sort_order }}" aria-label="ترتیب"
                                    class="w-20 border rounded-lg px-3 py-1.5 border-gray-200 focus:outline-none focus:border-blue-400">
                                <button type="submit" class="text-blue-600 hover:text-blue-800 text-sm cursor-pointer">ذخیره</button>
                            </form>

                            <form action="{{ route('admin.shop.attributes.values.destroy', [$attribute->id, $value->id]) }}" method="POST"
                                onsubmit="return confirm('این مقدار حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-800 text-sm cursor-pointer">
                                    <i class="fa fa-trash ml-1" aria-hidden="true"></i>حذف
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/shop/admin/form.js'])
@endpush
