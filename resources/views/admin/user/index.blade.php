@extends('layouts.app')

@section('title', 'مدیریت کاربران')

@section('content')

    <x-partials.breadcrumb panel="admin" page="مدیریت کاربران" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <h3 class="text-xl font-bold">مدیریت کاربران</h3>

            <a href="{{ route('admin.users.index', ['review' => 'pending']) }}"
                class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm bg-orange-100 text-orange-800 hover:bg-orange-200 transition">
                در انتظار بررسی
                <span class="bg-orange-500 text-white rounded-full min-w-6 h-6 px-2 flex items-center justify-center text-xs font-bold">
                    {{ $pendingCount }}
                </span>
            </a>
        </div>

        {{-- جستجو و فیلتر: GET (قابل اشتراک‌گذاری، سازگار با صفحه‌بندی) --}}
        <form method="GET" action="{{ route('admin.users.index') }}"
            class="bg-gray-50 rounded-2xl p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">

            <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100"
                placeholder="جستجوی نام، نام کاربری، ایمیل یا تلفن..." aria-label="جستجو"
                class="md:col-span-2 w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">

            <select name="review" aria-label="وضعیت بررسی"
                class="w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه‌ی وضعیت‌های بررسی</option>
                <option value="pending" @selected($filters['review'] === 'pending')>در انتظار بررسی</option>
                <option value="reviewed" @selected($filters['review'] === 'reviewed')>بررسی‌شده</option>
            </select>

            <select name="verified" aria-label="وضعیت ایمیل"
                class="w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه‌ی وضعیت‌های ایمیل</option>
                <option value="verified" @selected($filters['verified'] === 'verified')>ایمیل تأییدشده</option>
                <option value="unverified" @selected($filters['verified'] === 'unverified')>ایمیل تأییدنشده</option>
            </select>

            <div class="md:col-span-4 flex flex-wrap items-center gap-3">
                <button type="submit"
                    class="px-5 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
                    <i class="fa fa-search ml-1" aria-hidden="true"></i>
                    اعمال فیلتر
                </button>

                @if ($filters['q'] !== '' || $filters['review'] !== '' || $filters['verified'] !== '')
                    <a href="{{ route('admin.users.index') }}" class="text-gray-500 hover:text-gray-800 text-sm">
                        پاک کردن فیلترها
                    </a>
                @endif

                <span class="text-sm text-gray-500 mr-auto">{{ $users->total() }} کاربر</span>
            </div>
        </form>

        @if ($users->isEmpty())
            <div class="flex flex-col items-center py-10 mb-32">
                <img src="{{ config('images.ftp_path') . '/files/icon/empty-list.png' }}" class="w-28 mb-3 opacity-70"
                    alt="">
                <h5 class="text-gray-500">کاربری با این مشخصات پیدا نشد</h5>
            </div>
        @else
            <div class="w-full border-2 border-gray-100 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="bg-gray-100 text-right">
                            <tr>
                                <th class="p-4">کاربر</th>
                                <th class="p-4">ایمیل</th>
                                <th class="p-4">تلفن</th>
                                <th class="p-4">وضعیت بررسی</th>
                                <th class="p-4">آخرین تغییر</th>
                                <th class="p-4">نظرات</th>
                                <th class="p-4">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr class="border-b-2 border-b-gray-100 hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3 min-w-48">
                                            <img src="{{ $user->thumb_url }}" alt=""
                                                class="w-10 h-10 rounded-full object-cover shrink-0">
                                            <div class="min-w-0">
                                                <div class="font-bold truncate">
                                                    {{ $user->name }}
                                                    @if ($user->hasRole('admin'))
                                                        <span class="text-xs bg-purple-100 text-purple-700 rounded-full px-2 py-0.5 mr-1">ادمین</span>
                                                    @endif
                                                </div>
                                                <div class="text-gray-500 text-xs truncate" dir="ltr">{{ '@' . $user->username }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3">
                                        <div dir="ltr" class="text-right break-all">{{ $user->email }}</div>
                                        <div class="mt-1">
                                            @if ($user->hasVerifiedEmail())
                                                @include('components.helper.badge', ['title' => 'تأییدشده', 'class' => 'success'])
                                            @else
                                                @include('components.helper.badge', ['title' => 'تأییدنشده', 'class' => 'light'])
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-3" dir="ltr">{{ $user->phone ?: '—' }}</td>

                                    <td class="px-4 py-3">
                                        @if ((int) $user->profile_review_status === \App\Models\User::PROFILE_REVIEW_PENDING)
                                            @include('components.helper.badge', ['title' => 'در انتظار بررسی', 'class' => 'warning'])
                                        @else
                                            @include('components.helper.badge', ['title' => 'بررسی‌شده', 'class' => 'light'])
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                        {{ $user->profile_changed_at ? jdate($user->profile_changed_at)->format('Y/m/d H:i') : '—' }}
                                    </td>

                                    <td class="px-4 py-3">
                                        @if ($user->comments_count > 0)
                                            <a href="{{ route('admin.comments.index', ['user' => $user->id]) }}"
                                                class="text-blue-600 hover:underline">{{ $user->comments_count }}</a>
                                        @else
                                            0
                                        @endif
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3 whitespace-nowrap">
                                            <a href="{{ route('admin.users.show', $user->id) }}"
                                                class="text-gray-500 hover:text-gray-800 flex items-center gap-1">
                                                <i class="fa fa-eye" aria-hidden="true"></i>
                                                <span class="hidden md:inline">مشاهده</span>
                                            </a>

                                            <a href="{{ route('admin.users.edit', $user->id) }}"
                                                class="text-blue-500 hover:text-blue-800 flex items-center gap-1">
                                                <i class="fa fa-pen" aria-hidden="true"></i>
                                                <span class="hidden md:inline">ویرایش</span>
                                            </a>

                                            @if ((int) $user->profile_review_status === \App\Models\User::PROFILE_REVIEW_PENDING)
                                                <form action="{{ route('admin.users.approve', $user->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" onclick="submitForm(this,'در حال ثبت...')"
                                                        class="text-green-600 hover:text-green-800 cursor-pointer flex items-center gap-1">
                                                        <i class="fa fa-check" aria-hidden="true"></i>
                                                        <span class="hidden md:inline">تایید</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                {{ $users->links('dashboard.partials.pagination') }}
            </div>
        @endif

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/user-admin/index.js'])
@endpush
