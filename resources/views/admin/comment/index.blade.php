@extends('layouts.app')

@section('title', 'مدیریت نظرات')

@section('content')

    <x-partials.breadcrumb panel="admin" page="مدیریت نظرات" :parents="$filterUser ? [['url' => route('admin.users.index'), 'title' => 'مدیریت کاربران']] : []" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">

        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold">مدیریت نظرات</h3>
        </div>

        {{-- فیلتر کاربر: وقتی از مدیریت کاربران با ?user={id} اومده باشیم --}}
        @if ($filterUser)
            <div
                class="flex flex-wrap items-center justify-between gap-3 bg-blue-50 border border-blue-100 text-blue-800 rounded-2xl p-4 mb-6">
                <div class="text-sm leading-relaxed">
                    نظرات کاربر
                    <a href="{{ route('admin.users.show', $filterUser->id) }}" class="font-bold underline">
                        {{ $filterUser->name }}
                    </a>
                    <span dir="ltr" class="text-blue-600">{{ '@' . $filterUser->username }}</span>
                    — {{ $comments->count() }} نظر
                </div>

                <a href="{{ route('admin.comments.index') }}"
                    class="px-4 py-1.5 bg-white rounded-xl text-sm text-blue-700 hover:bg-blue-100 transition">
                    نمایش همه‌ی نظرات
                </a>
            </div>
        @endif

        @if ($comments->count() == 0)
            <div class="flex flex-col items-center py-10 mb-32">
                <img src="{{ config('images.ftp_path') . '/files/icon/empty-list.png' }}" class="w-28 mb-3 opacity-70">
                <h5 class="text-gray-500">
                    {{ $filterUser ? 'این کاربر هنوز نظری ثبت نکرده است' : 'هنوز نظری ثبت نشده' }}
                </h5>
            </div>
        @else
            <x-partials.table.index id="comments" :columns="[
                    ['key' => 'id', 'label' => 'id', 'sortable' => true],
                    ['key' => 'user', 'label' => 'کاربر', 'view' => 'admin.comment.part.table.user'],
                    ['key' => 'body', 'label' => 'متن', 'searchable' => true, 'view' => 'admin.comment.part.table.body'],
                    ['key' => 'status', 'label' => 'وضعیت', 'view' => 'admin.comment.part.table.status'],
                    ['key' => 'created_at', 'label' => 'تاریخ', 'sortable' => true],
                    ['key' => 'actions', 'label' => '#', 'view' => 'admin.comment.part.table.actions'],
                ]" :rows="$comments" />
        @endif

    </div>

@endsection
