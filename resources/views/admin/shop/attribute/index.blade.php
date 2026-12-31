@extends('layouts.app')

@section('title', 'ویژگی‌های محصول')

@section('content')

    <x-partials.breadcrumb panel="admin" page="ویژگی‌های محصول" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20 space-y-8">

        <div>
            <h3 class="text-xl font-bold mb-2">ویژگی‌های محصول</h3>
            <p class="text-sm text-gray-500 leading-loose">
                «انتخابی» یعنی مشتری موقع خرید انتخاب می‌کند (حجم، رنگ، بسته‌بندی) و «اطلاعاتی» فقط برای اطلاع او در جدول مشخصات نمایش داده می‌شود (برند، کشور سازنده).
                مقدارهای هر ویژگی را خودتان تعریف می‌کنید.
            </p>
        </div>

        {{-- ساخت ویژگی --}}
        <form action="{{ route('admin.shop.attributes.store') }}" method="POST" novalidate
            class="bg-gray-50 rounded-2xl p-5 grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
            @csrf

            <div>
                <label for="name" class="block mb-1 font-semibold text-sm">نام ویژگی</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="60" placeholder="مثال: حجم"
                    class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                @error('name')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="slug" class="block mb-1 font-semibold text-sm">اسلاگ (انگلیسی)</label>
                <input type="text" id="slug" name="slug" value="{{ old('slug') }}" maxlength="120" dir="ltr" placeholder="volume"
                    class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                @error('slug')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="type" class="block mb-1 font-semibold text-sm">نوع</label>
                <select id="type" name="type"
                    class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(old('type', 'variant') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                @error('type')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block mb-1 text-sm invisible" aria-hidden="true">ثبت</label>
                <button type="submit" onclick="submitForm(this, 'در حال ثبت...')"
                    class="w-full px-6 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
                    ساخت ویژگی
                </button>
            </div>
        </form>

        @if ($attributes->isEmpty())
            <div class="flex flex-col items-center py-10">
                <img src="{{ config('images.ftp_path') . '/files/icon/empty-list.png' }}" class="w-28 mb-3 opacity-70" alt="">
                <h5 class="text-gray-500">هنوز ویژگی‌ای ساخته نشده</h5>
            </div>
        @else
            <div class="w-full border-2 border-gray-100 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="bg-gray-100 text-right">
                            <tr>
                                <th class="p-4">نام</th>
                                <th class="p-4">نوع</th>
                                <th class="p-4">تعداد مقدار</th>
                                <th class="p-4">ترتیب</th>
                                <th class="p-4">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attributes as $attribute)
                                <tr class="border-b-2 border-b-gray-100 hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <div class="font-bold">{{ $attribute->name }}</div>
                                        <div class="text-gray-500 text-xs" dir="ltr">{{ $attribute->slug }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @include('components.helper.badge', [
                                            'title' => $attribute->type->label(),
                                            'class' => $attribute->type === \App\Enums\Shop\AttributeType::Variant ? 'success' : 'light',
                                        ])
                                    </td>
                                    <td class="px-4 py-3">{{ $attribute->values_count }}</td>
                                    <td class="px-4 py-3">{{ $attribute->sort_order }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('admin.shop.attributes.edit', $attribute->id) }}"
                                            class="text-blue-500 hover:text-blue-800 flex items-center gap-1">
                                            <i class="fa fa-pen" aria-hidden="true"></i>
                                            <span class="hidden md:inline">مقدارها و ویرایش</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/shop/admin/form.js'])
@endpush
