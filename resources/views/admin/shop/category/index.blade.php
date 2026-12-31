@extends('layouts.app')

@section('title', 'دسته‌بندی‌های فروشگاه')

@section('content')

    <x-partials.breadcrumb panel="admin" page="دسته‌بندی‌های فروشگاه" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">

        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold">دسته‌بندی‌های فروشگاه</h3>

            <a href="{{ route('admin.shop.categories.create') }}"
                class="px-4 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700">
                <i class="fa fa-plus ml-1" aria-hidden="true"></i>
                دسته‌بندی جدید
            </a>
        </div>

        @if ($categories->isEmpty())
            <div class="flex flex-col items-center py-10 mb-32">
                <img src="{{ config('images.ftp_path') . '/files/icon/empty-list.png' }}" class="w-28 mb-3 opacity-70" alt="">
                <h5 class="text-gray-500">هنوز دسته‌بندی‌ای ساخته نشده</h5>
            </div>
        @else
            <div class="w-full border-2 border-gray-100 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="bg-gray-100 text-right">
                            <tr>
                                <th class="p-4">تصویر</th>
                                <th class="p-4">نام</th>
                                <th class="p-4">دسته‌ی پدر</th>
                                <th class="p-4">محصولات</th>
                                <th class="p-4">اولویت</th>
                                <th class="p-4">وضعیت</th>
                                <th class="p-4">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr class="border-b-2 border-b-gray-100 hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <img src="{{ $category->thumb_url }}" alt="" class="w-12 h-12 rounded-lg object-cover">
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold">{{ $category->name }}</div>
                                        <div class="text-gray-500 text-xs" dir="ltr">{{ $category->slug }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $category->parent?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ $category->products_count }}</td>
                                    <td class="px-4 py-3">{{ $category->priority }}</td>
                                    <td class="px-4 py-3">
                                        @include('components.helper.badge', [
                                            'title' => $category->status ? 'فعال' : 'غیرفعال',
                                            'class' => $category->status ? 'success' : 'danger',
                                        ])
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('admin.shop.categories.edit', $category->id) }}"
                                            class="text-blue-500 hover:text-blue-800 flex items-center gap-1">
                                            <i class="fa fa-pen" aria-hidden="true"></i>
                                            <span class="hidden md:inline">ویرایش</span>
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
