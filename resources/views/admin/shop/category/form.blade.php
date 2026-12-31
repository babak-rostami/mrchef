{{-- فرم دسته‌بندی فروشگاه؛ هم ساخت ($category = null) هم ویرایش. اسلاگ فقط موقع ساخت قابل‌تعیینه. --}}
@php
    $isEdit = $category !== null;
@endphp

<form id="shop-category-form" data-shop-form data-images="image" data-editor-id="body" data-editor-model="shop_category"
    data-editor-field="body" @unless ($isEdit) data-slug-auto data-slug-from="name" @endunless
    action="{{ $isEdit ? route('admin.shop.categories.update', $category->id) : route('admin.shop.categories.store') }}"
    method="POST" enctype="multipart/form-data" novalidate class="bg-gray-50 rounded-2xl p-5 space-y-5">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-form.edit.image title="تصویر دسته‌بندی" name="image" id="image" accept="image/*"
        msg="برای نمایش بهتر، تصویر مربعی انتخاب کنید" :src="$isEdit ? $category->image_url : null" />

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-form.edit.input name="name" id="name" title="نام دسته‌بندی" placeholder="مثال: روغن‌ها" :required="true"
            msg="حداکثر 60 کاراکتر" :roles="['min-len' => 2, 'max-len' => 60]" :value="old('name', $category?->name)" />

        @if ($isEdit)
            <x-form.edit.readonly id="slug" title="اسلاگ" msg="اسلاگ بعد از ساخت تغییر نمی‌کند" :value="$category->slug" />
        @else
            <x-form.edit.input name="slug" id="slug" title="اسلاگ (آدرس صفحه)" placeholder="مثال: oils" :required="true"
                msg="فقط حروف انگلیسی، عدد و خط تیره" :roles="['slug' => true, 'min-len' => 2, 'max-len' => 120]"
                :value="old('slug')" />
        @endif

        <x-form.edit.select title="دسته‌ی پدر" name="parent_id" id="parent_id" :items="$parents" itemsName="name"
            default="بدون دسته‌ی پدر" :value="old('parent_id', $category?->parent_id)" />

        <x-form.edit.select title="وضعیت" name="status" id="status"
            :arrayItems="[['value' => 1, 'label' => 'فعال'], ['value' => 0, 'label' => 'غیرفعال']]"
            :value="old('status', $category?->status ?? 1)" />

        <x-form.edit.number name="priority" id="priority" title="اولویت نمایش" placeholder="مثال: 1"
            msg="عدد کوچک‌تر، بالاتر نمایش داده می‌شود" :roles="['min-number' => 0, 'max-number' => 1000]"
            :value="old('priority', $category?->priority ?? 0)" />

        <x-form.edit.input name="title" id="title" title="عنوان صفحه‌ی دسته‌بندی" placeholder="مثال: خرید انواع روغن"
            :required="true" msg="حداکثر 100 کاراکتر" :roles="['min-len' => 2, 'max-len' => 100]"
            :value="old('title', $category?->title)" />
    </div>

    <x-form.edit.textarea name="description" id="description" title="توضیحات کوتاه (متای سئو)"
        placeholder="توضیح کوتاه درباره‌ی دسته‌بندی" msg="حداکثر 320 کاراکتر" :roles="['max-len' => 320]"
        :value="old('description', $category?->description)" />

    <x-form.edit.ckeditor title="متن سئوشده‌ی صفحه‌ی دسته‌بندی" name="body" id="body"
        placeholder="متن سئوشده برای صفحه‌ی این دسته‌بندی" :value="old('body', $category?->body)" />

    <x-form.edit.submit :title="$isEdit ? 'ذخیره تغییرات دسته‌بندی' : 'ساخت دسته‌بندی'" />
</form>
