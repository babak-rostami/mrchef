@extends('dashboard.layout')

@section('title', 'نظرات من')
@section('dashboard-title', 'نظرات من')

@section('dashboard-content')

    @if ($comments->isEmpty())

        {{-- Empty State --}}
        <div class="bg-gray-50 rounded-2xl p-8 flex flex-col items-center text-center gap-3">
            <i class="fa fa-comments text-5xl text-gray-300" aria-hidden="true"></i>
            <h2 class="font-bold text-gray-700">هنوز نظری ثبت نکرده‌اید</h2>
            <p class="text-sm text-gray-500 leading-relaxed">
                زیر رسپی‌های مورد علاقه‌تان تجربه‌ی خود را با دیگران به اشتراک بگذارید.
            </p>
            <a href="{{ route('recipes.index') }}"
                class="mt-2 inline-block bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2.5 rounded-2xl transition">
                دیدن رسپی‌ها
            </a>
        </div>
    @else
        <ul class="space-y-4">
            @foreach ($comments as $comment)
                <li class="bg-gray-50 rounded-2xl p-4 md:p-5">

                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div class="min-w-0 flex items-center gap-2 text-gray-500">
                            @if ($comment['is_reply'])
                                <span class="shrink-0 text-xs bg-blue-100 text-blue-700 rounded-full px-2.5 py-0.5">پاسخ</span>
                            @endif

                            @if ($comment['target_url'])
                                <a href="{{ $comment['target_url'] }}"
                                    class="font-bold text-emerald-700 hover:underline truncate">{{ $comment['target_title'] }}</a>
                            @elseif ($comment['target_title'])
                                <span class="font-bold text-gray-600 truncate">{{ $comment['target_title'] }}</span>
                            @else
                                <span class="text-gray-400">مطلب حذف شده</span>
                            @endif
                        </div>

                        <span class="text-xs text-gray-400">{{ $comment['created_at'] }}</span>
                    </div>

                    {{-- متن همیشه escape میشه (متن ساده؛ تگ‌های ادیتور قبلاً حذف شدن) --}}
                    <p class="mt-3 text-gray-700 leading-loose break-words">{{ $comment['text'] }}</p>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-gray-500">
                        <span><i class="fa fa-thumbs-up ml-1" aria-hidden="true"></i>{{ $comment['likes'] }}</span>
                        <span><i class="fa fa-thumbs-down ml-1" aria-hidden="true"></i>{{ $comment['dislikes'] }}</span>
                        @if (!$comment['is_reply'])
                            <span><i class="fa fa-reply ml-1" aria-hidden="true"></i>{{ $comment['replies'] }} پاسخ</span>
                        @endif
                        @if ($comment['edited_by_admin'])
                            <span class="text-amber-600">ویرایش‌شده توسط مدیر</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">
            {{ $comments->links('dashboard.partials.pagination') }}
        </div>
    @endif

@endsection
