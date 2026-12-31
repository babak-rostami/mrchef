@extends('layouts.app')

@section('title', 'ویرایش دسته‌بندی')

@push('styles')
    @vite(['resources/css/component/ckeditor/index.css'])
@endpush

@section('content')

    <x-partials.breadcrumb panel="admin" page="ویرایش دسته‌بندی" :parents="[['url' => route('admin.shop.categories.index'), 'title' => 'دسته‌بندی‌های فروشگاه']]" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">
        <h3 class="text-xl font-bold mb-6">ویرایش دسته‌بندی</h3>

        @include('admin.shop.category.form')
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/shop/admin/form.js'])
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckeditor.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckfinder/ckfinder.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/lang/de.js"></script>
@endpush
