@extends('layouts.app')

@section('title', 'محصول جدید')

@push('styles')
    @vite(['resources/css/component/ckeditor/index.css'])
@endpush

@section('content')

    <x-partials.breadcrumb panel="admin" page="محصول جدید" :parents="[['url' => route('admin.shop.products.index'), 'title' => 'محصولات فروشگاه']]" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">
        <h3 class="text-xl font-bold mb-6">محصول جدید</h3>

        @include('admin.shop.product.partials.form')

        <p class="mt-4 text-sm text-gray-500">بعد از ساخت محصول، تصاویر، ویژگی‌ها و تنوع‌ها را توی صفحه‌ی ویرایش اضافه می‌کنید.</p>
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/shop/admin/form.js'])
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckeditor.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckfinder/ckfinder.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/lang/de.js"></script>
@endpush
