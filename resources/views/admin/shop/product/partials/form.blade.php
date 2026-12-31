{{-- فرم اصلی محصول؛ هم برای ساخت ($product = null) هم ویرایش. رفتار JS: resources/js/shop/admin/form.js --}}
@php
    $isEdit = $product !== null;
@endphp

<form id="product-form" data-shop-form data-editor-id="description" data-editor-model="shop_product"
    data-editor-field="description" @unless ($isEdit) data-slug-auto @endunless
    action="{{ $isEdit ? route('admin.shop.products.update', $product->id) : route('admin.shop.products.store') }}"
    method="POST" novalidate class="bg-gray-50 rounded-2xl p-5 space-y-5">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <x-form.edit.input name="title" id="title" title="عنوان محصول" placeholder="مثال: روغن زیتون فرابکر طبیعی"
            :required="true" msg="کوتاه و مناسب نمایش روی کارت محصول؛ حداکثر 120 کاراکتر"
            :roles="['min-len' => 3, 'max-len' => 120]" :value="old('title', $product?->title)" />

        <x-form.edit.input name="slug" id="slug" title="اسلاگ (آدرس صفحه)" placeholder="مثال: extra-virgin-olive-oil"
            :required="true"
            :msg="$isEdit ? 'توجه: تغییر اسلاگ آدرس صفحه‌ی محصول را عوض می‌کند و لینک‌های قبلی (گوگل) از کار می‌افتند.' : 'فقط حروف انگلیسی، عدد و خط تیره'"
            :roles="['slug' => true, 'min-len' => 2, 'max-len' => 120]" :value="old('slug', $product?->slug)" />

        <x-form.edit.select title="وضعیت" name="status" id="status" :arrayItems="$statusOptions" :required="true"
            :value="old('status', $product?->status?->value ?? 0)" />

        <x-form.edit.select title="محصول تنوع دارد؟" name="has_variants" id="has_variants"
            :arrayItems="[['value' => 0, 'label' => 'خیر (محصول ساده)'], ['value' => 1, 'label' => 'بله (مثلاً حجم یا بسته‌بندی متفاوت)']]"
            msg="اگر تنوع دارد، قیمت و موجودی هر ترکیب را بعد از ساخت محصول وارد می‌کنید."
            :value="old('has_variants', (int) ($product?->has_variants ?? 0))" />
    </div>

    {{-- فقط برای محصول بدون تنوع؛ با انتخاب «تنوع دارد» مخفی میشه --}}
    <div data-simple-fields class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-form.edit.number name="price" id="price" title="قیمت (تومان)" placeholder="مثال: 250000"
            :roles="['min-number' => 1, 'max-number' => \App\Support\Shop\ShopRules::MAX_PRICE]"
            :value="old('price', $product?->price)" />

        <x-form.edit.number name="sale_price" id="sale_price" title="قیمت با تخفیف (اختیاری)" placeholder="مثال: 230000"
            msg="باید کمتر از قیمت اصلی باشد؛ خالی یعنی بدون تخفیف"
            :roles="['min-number' => 1, 'max-number' => \App\Support\Shop\ShopRules::MAX_PRICE]"
            :value="old('sale_price', $product?->sale_price)" />

        <x-form.edit.number name="stock" id="stock" title="موجودی" placeholder="مثال: 20"
            :msg="$isEdit ? 'رزروشده برای سفارش‌های در حال پرداخت: ' . $product->reserved . ' (موجودی کمتر از این مقدار قابل ثبت نیست)' : 'تعداد موجود در انبار'"
            :roles="['min-number' => 0, 'max-number' => \App\Support\Shop\ShopRules::MAX_STOCK]"
            :value="old('stock', $product?->stock ?? 0)" />

        <x-form.edit.input name="sku" id="sku" title="SKU (اختیاری)" placeholder="کد داخلی انبار"
            msg="فقط برای مدیریت داخلی؛ جایگزین اسلاگ نیست" :roles="['max-len' => 64]"
            :value="old('sku', $product?->sku)" />
    </div>

    {{-- دسته‌بندی‌ها (یک یا چند) --}}
    <fieldset>
        <legend class="font-semibold mb-2">دسته‌بندی‌ها</legend>

        @if ($categories->isEmpty())
            <p class="text-sm text-gray-500">
                هنوز دسته‌بندی‌ای ندارید.
                <a href="{{ route('admin.shop.categories.create') }}" class="text-blue-600 hover:underline">یک دسته‌بندی بسازید</a>
            </p>
        @else
            <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                @foreach ($categories as $category)
                    <label class="flex items-center gap-2 bg-white border border-gray-100 rounded-xl px-3 py-2 cursor-pointer">
                        <input type="checkbox" name="category_ids[]" value="{{ $category->id }}" class="w-4 h-4"
                            @checked(in_array($category->id, array_map('intval', (array) old('category_ids', $selectedCategoryIds))))>
                        <span class="text-sm">{{ $category->name }}</span>
                    </label>
                @endforeach
            </div>
        @endif

        @error('category_ids.*')
            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
        @enderror
    </fieldset>

    <x-form.edit.textarea name="short_description" id="short_description" title="توضیح کوتاه"
        placeholder="یک جمله‌ی جذاب برای کارت محصول و لیست‌ها" msg="حداکثر 500 کاراکتر" :roles="['max-len' => 500]"
        :value="old('short_description', $product?->short_description)" />

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-form.edit.input name="seo_title" id="seo_title" title="عنوان سئو (اختیاری)"
            msg="خالی بماند، عنوان محصول استفاده می‌شود" :roles="['max-len' => 120]"
            :value="old('seo_title', $product?->seo_title)" />

        <x-form.edit.input name="seo_description" id="seo_description" title="توضیحات سئو (اختیاری)"
            msg="حداکثر 320 کاراکتر" :roles="['max-len' => 320]"
            :value="old('seo_description', $product?->seo_description)" />
    </div>

    <x-form.edit.ckeditor title="توضیحات کامل محصول" name="description" id="description"
        placeholder="توضیحات کامل و سئوشده‌ی محصول"
        msg="این متن در صفحه‌ی محصول نمایش داده می‌شود" :value="old('description', $product?->description)" />

    <x-form.edit.submit :title="$isEdit ? 'ذخیره تغییرات محصول' : 'ساخت محصول'" />
</form>
