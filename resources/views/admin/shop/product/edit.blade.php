@extends('layouts.app')

@section('title', 'ویرایش محصول')

@push('styles')
    @vite(['resources/css/component/ckeditor/index.css'])
@endpush

@section('content')

    <x-partials.breadcrumb panel="admin" page="ویرایش {{ $product->title }}" :parents="[['url' => route('admin.shop.products.index'), 'title' => 'محصولات فروشگاه']]" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20 space-y-8">

        <div class="flex items-center gap-3">
            <img src="{{ $product->thumb_url }}" alt="" class="w-14 h-14 rounded-xl object-cover">
            <div class="min-w-0">
                <h3 class="text-xl font-bold truncate">{{ $product->title }}</h3>
                <div class="mt-1">
                    @include('components.helper.badge', ['title' => $product->status->label(), 'class' => $product->status->badge()])
                </div>
            </div>
        </div>

        @include('admin.shop.product.partials.form')

        @include('admin.shop.product.partials.images')

        @include('admin.shop.product.partials.attributes')

        @include('admin.shop.product.partials.variants')

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/shop/admin/form.js'])
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckeditor.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/ckfinder/ckfinder.js"></script>
    <script src="https://dl.becharkh.com/chef_files/files/library/ckeditor/lang/de.js"></script>
@endpush
