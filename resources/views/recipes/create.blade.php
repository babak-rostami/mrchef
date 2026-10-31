@extends('layouts.app')

@section('title', 'رسپی جدید')

@push('styles')
    @vite(['resources/css/component/ckeditor/index.css'])
@endpush

@section('content')

    <x-partials.breadcrumb panel="admin" page="رسپی جدید" :parents="[['url' => route('admin.recipes.index'), 'title' => 'مدیریت رسپی ها']]" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44">

        <!-- Title -->
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold">رسپی جدید</h3>
        </div>

        <div class="flex justify-center">
            <form id="recipes-store-form" action="{{ route('admin.recipes.store') }}" method="POST"
                enctype="multipart/form-data" class="w-full space-y-6">
                @csrf

                <div class="grid grid-cols-1 gap-4">
                    {{-- IMAGE --}}
                    <x-form.create.image title="عکس رسپی" name="image" id="image" :required="true" accept="image/*"
                        msg="برای نمایش بهتر سایز عکس 1*1 انتخاب کنید" />

                    {{-- APARAT VIDEO EMBED LINK --}}
                    <x-form.create.input name="aparat_url" id="aparat_url" title="لینک ویدیوی آپارات (اختیاری)"
                        placeholder="کد script امبد آپارات"
                        msg="اگه این رسپی ویدیو داره، لینک embed آپارات رو اینجا بذارید (فقط برای نمایش، توی نتایج گوگل نمیاد)" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    {{-- CATEGORY --}}
                    <x-form.create.select title="دسته بندی" name="category_id" id="category_id" :required="true"
                        default="یک دسته‌بندی انتخاب کنید..." :items="$categories" itemsName="name" />

                    {{-- TITLE --}}
                    <x-form.create.input name="title" id="title" title="عنوان"
                        placeholder="مثال: طرز تهیه پاستا مخصوص" :required="true" msg="حداکثر 55 کاراکتر برای سئو بهتر"
                        :roles="['min-len' => 15, 'max-len' => 55]" />

                    {{-- SLUG --}}
                    <x-form.create.input name="slug" id="slug" title="اسلاگ" placeholder="مثال: olive-oil"
                        :required="true" msg="فقط حروف انگلیسی، عدد و خط تیره مجاز است، فاصله مجاز نیست."
                        :roles="['slug' => true, 'min-len' => 15, 'max-len' => 55]" />

                    {{-- STATUS --}}
                    <x-form.create.select title="وضعیت" name="status" id="status" :arrayItems="$status_select_options" />

                    {{-- TIME PREPARE --}}
                    <x-form.create.number name="time_prepare" id="time_prepare" title="زمان آماده سازی"
                        placeholder="مثال: 20" msg="چند دقیقه طول میکشه وسایل آماده بشه؟" :roles="['min-number' => 5, 'max-number' => 1000]" />

                    {{-- TIME COOK --}}
                    <x-form.create.number name="time_cook" id="time_cook" title="زمان پخت" placeholder="مثال: 45"
                        msg="چند دقیقه طول میکشه که غذا بپزه؟" :roles="['min-number' => 5, 'max-number' => 1000]" />

                    {{-- SERVINGS --}}
                    <x-form.create.number name="servings" id="servings" title="تعداد سرو" placeholder="مثال: 4"
                        msg="این دستور پخت برای چند نفر تهیه شده؟" :roles="['min-number' => 2, 'max-number' => 500]" />

                </div>

                {{-- DESCRIPTION --}}
                <x-form.create.textarea title="توضیحات کوتاه" name="description" id="description"
                    placeholder="توضیح کوتاه درباره رسپی ..." msg="یک توضیح کوتاه جذاب برای ابتدای مقاله بنویس"
                    :required="true" :roles="['min-len' => 25]" />

                {{-- display_title --}}
                <x-form.edit.input name="display_title" id="display_title" title="عنوان پیشنهادی"
                    placeholder="قرمه سبزی مامان معصومه" msg="توی بقیه صفحات سایت این عنوان نمایش داده میشه"
                    :roles="['min-len' => 10, 'max-len' => 55]" />

                {{-- display_body --}}
                <x-form.edit.input name="display_body" id="display_body" title="توضیح پیشنهادی"
                    placeholder="عطرش کل محله رو برداشته" msg="یه متن کوتاه جذب کننده" :roles="['min-len' => 10, 'max-len' => 55]" />


                {{-- body CKEDITOR --}}
                <x-form.create.ckeditor title="طرز پخت" name="body" id="body"
                    placeholder="طرز پخت رو کامل‌ و با جزئیات بنویس" msg="در این قسمت طرز پخت رو کامل‌ و با جزئیات بنویس"
                    :required="true" />

                {{-- SUBMIT --}}
                <x-form.create.submit title="ثبت رسپی" />

            </form>
        </div>

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/recipe/create.js'])
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckeditor.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckfinder/ckfinder.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/lang/de.js"></script>
@endpush