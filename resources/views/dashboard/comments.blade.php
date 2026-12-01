@extends('dashboard.layout')

@section('title', 'نظرات من')
@section('dashboard-title', 'نظرات من')

@section('dashboard-content')

    @if ($comments->isEmpty())

        {{-- Empty State --}}
        <div class="bg-white border border-gray-100 shadow-sm rounded-2xl px-6 py-12 flex flex-col items-center text-center">
            <span aria-hidden="true"
                class="w-20 h-20 rounded-full bg-gray-50 ring-8 ring-gray-50/50 flex items-center justify-center text-3xl text-gray-300">
                <i class="fa fa-comments"></i>
            </span>
            <h2 class="mt-5 font-bold text-gray-800">هنوز نظری ثبت نکرده‌اید</h2>
            <p class="mt-2 max-w-sm text-sm text-gray-500 leading-relaxed">
                زیر رسپی‌های مورد علاقه‌تان تجربه‌ی خود را با دیگران به اشتراک بگذارید.
            </p>
            <a href="{{ route('recipes.index') }}"
                class="mt-6 inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-6 py-2.5 rounded-xl shadow-sm shadow-emerald-600/20 transition">
                دیدن رسپی‌ها
                <i class="fa fa-arrow-left text-xs" aria-hidden="true"></i>
            </a>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($comments as $comment)
                <li
                    class="bg-white border border-gray-100 shadow-sm rounded-2xl p-4 md:p-5 hover:shadow-md transition duration-300">

                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div class="min-w-0 flex items-center gap-2.5 text-gray-500">
                            <span aria-hidden="true"
                                class="w-9 h-9 shrink-0 rounded-xl bg-gray-50 text-gray-400 flex items-center justify-center text-sm">
                                <i class="fa {{ $comment['is_reply'] ? 'fa-reply' : 'fa-comment' }}"></i>
                            </span>

                            @if ($comment['is_reply'])
                                <span
                                    class="shrink-0 text-xs font-medium bg-blue-50 text-blue-600 ring-1 ring-blue-100 rounded-full px-2.5 py-0.5">پاسخ</span>
                            @endif

                            @if ($comment['target_url'])
                                <a href="{{ $comment['target_url'] }}"
                                    class="font-bold text-gray-800 hover:text-emerald-600 transition truncate">{{ $comment['target_title'] }}</a>
                            @elseif ($comment['target_title'])
                                <span class="font-bold text-gray-600 truncate">{{ $comment['target_title'] }}</span>
                            @else
                                <span class="text-gray-400 italic">مطلب حذف شده</span>
                            @endif
                        </div>

                        <span class="inline-flex items-center gap-1.5 text-xs text-gray-400">
                            <i class="fa fa-clock" aria-hidden="true"></i>
                            {{ $comment['created_at'] }}
                        </span>
                    </div>

                    {{-- متن همیشه escape میشه (متن ساده؛ تگ‌های ادیتور قبلاً حذف شدن) --}}
                    <p class="mt-3 text-gray-700 leading-loose break-words">{{ $comment['text'] }}</p>

                    <div class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                        <span class="inline-flex items-center gap-1.5 bg-gray-50 rounded-lg px-2.5 py-1">
                            <i class="fa fa-thumbs-up text-emerald-500" aria-hidden="true"></i>{{ $comment['likes'] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 bg-gray-50 rounded-lg px-2.5 py-1">
                            <i class="fa fa-thumbs-down text-red-400" aria-hidden="true"></i>{{ $comment['dislikes'] }}
                        </span>
                        @if (!$comment['is_reply'])
                            <span class="inline-flex items-center gap-1.5 bg-gray-50 rounded-lg px-2.5 py-1">
                                <i class="fa fa-reply text-gray-400" aria-hidden="true"></i>{{ $comment['replies'] }} پاسخ
                            </span>
                        @endif
                        @if ($comment['edited_by_admin'])
                            <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-700 rounded-lg px-2.5 py-1">
                                <i class="fa fa-pen text-[10px]" aria-hidden="true"></i>ویرایش‌شده توسط مدیر
                            </span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-8">
            {{ $comments->links('dashboard.partials.pagination') }}
        </div>
    @endif

@endsection