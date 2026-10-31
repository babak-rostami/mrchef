@extends('layouts.app')

@section('title', 'کاربر ' . $user->name)

@section('content')

    <x-partials.breadcrumb panel="admin" page="{{ $user->name }}" :parents="[['url' => route('admin.users.index'), 'title' => 'مدیریت کاربران']]" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            {{-- کارت کاربر --}}
            <section class="bg-gray-50 rounded-2xl p-5 flex flex-col items-center text-center gap-3">
                <img src="{{ $user->image_url }}" alt="عکس {{ $user->name }}"
                    class="w-32 h-32 rounded-full object-cover border-4 border-white shadow bg-white">

                <div class="min-w-0 w-full">
                    <h2 class="font-bold text-lg break-words">{{ $user->name }}</h2>
                    <p class="text-sm text-gray-500" dir="ltr">{{ '@' . $user->username }}</p>
                    @if ($user->hasRole('admin'))
                        <span class="inline-block mt-1 text-xs bg-purple-100 text-purple-700 rounded-full px-2 py-0.5">ادمین</span>
                    @endif
                </div>

                @if ((int) $user->profile_review_status === \App\Models\User::PROFILE_REVIEW_PENDING)
                    @include('components.helper.badge', ['title' => 'در انتظار بررسی', 'class' => 'warning'])
                @else
                    @include('components.helper.badge', ['title' => 'بررسی‌شده', 'class' => 'light'])
                @endif

                @if ($user->image)
                    <button type="button" onclick="openModal('removeAvatar')"
                        class="text-red-500 hover:text-red-800 text-sm cursor-pointer">
                        <i class="fa fa-trash ml-1" aria-hidden="true"></i>
                        حذف تصویر پروفایل
                    </button>

                    <x-modal id="removeAvatar">
                        <h2 class="text-xl font-bold mb-3">حذف تصویر پروفایل</h2>

                        <form action="{{ route('admin.users.avatar.destroy', $user->id) }}" method="POST">
                            @csrf
                            @method('DELETE')

                            <div class="flex flex-col mt-2 mb-4">
                                <span class="font-bold">{{ $user->name }}</span>
                                <span class="text-red-600 font-bold">هشدار</span>
                                <span>مطمئنید می‌خواهید تصویر پروفایل این کاربر حذف شود؟</span>
                            </div>

                            <div class="flex">
                                <button type="button" onclick="closeModal('removeAvatar')"
                                    class="bg-gray-400 hover:bg-gray-500 cursor-pointer text-white px-4 py-2 rounded">
                                    نمی‌خواهم حذف شود
                                </button>

                                <button type="submit" onclick="submitForm(this,'در حال حذف...')"
                                    class="bg-red-600 hover:bg-red-400 cursor-pointer mr-2 text-white px-4 py-2 rounded">
                                    حذف شود
                                </button>
                            </div>
                        </form>
                    </x-modal>
                @endif
            </section>

            {{-- اطلاعات --}}
            <section class="md:col-span-2 space-y-6">

                <div class="bg-gray-50 rounded-2xl p-5">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div>
                            <dt class="text-gray-500">ایمیل</dt>
                            <dd class="mt-1 break-all" dir="ltr" style="text-align:right">{{ $user->email }}</dd>
                            <dd class="mt-1">
                                @if ($user->hasVerifiedEmail())
                                    @include('components.helper.badge', ['title' => 'تأییدشده', 'class' => 'success'])
                                @else
                                    @include('components.helper.badge', ['title' => 'تأییدنشده', 'class' => 'light'])
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">شماره تلفن</dt>
                            <dd class="mt-1" dir="ltr" style="text-align:right">{{ $user->phone ?: '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">عضویت از</dt>
                            <dd class="mt-1">{{ jdate($user->created_at)->format('Y/m/d') }}</dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">آخرین تغییر اطلاعات</dt>
                            <dd class="mt-1">
                                {{ $user->profile_changed_at ? jdate($user->profile_changed_at)->format('Y/m/d H:i') : '—' }}
                            </dd>
                        </div>

                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">درباره من</dt>
                            <dd class="mt-1 leading-loose whitespace-pre-line break-words">{{ $user->about ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- عملیات --}}
                <div class="flex flex-wrap items-center gap-3">
                    @if ((int) $user->profile_review_status === \App\Models\User::PROFILE_REVIEW_PENDING)
                        <form action="{{ route('admin.users.approve', $user->id) }}" method="POST">
                            @csrf
                            <button type="submit" onclick="submitForm(this,'در حال ثبت...')"
                                class="px-5 py-2 bg-green-600 text-white rounded-xl shadow hover:bg-green-700 cursor-pointer">
                                <i class="fa fa-check ml-1" aria-hidden="true"></i>
                                تایید اطلاعات
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('admin.users.edit', $user->id) }}"
                        class="px-5 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700">
                        <i class="fa fa-pen ml-1" aria-hidden="true"></i>
                        ویرایش
                    </a>

                    {{-- نظرات این کاربر: همون صفحه‌ی مدیریت نظرات، فیلترشده روی همین کاربر --}}
                    <a href="{{ route('admin.comments.index', ['user' => $user->id]) }}"
                        class="px-5 py-2 bg-gray-100 text-gray-700 rounded-xl shadow-sm hover:bg-gray-200">
                        <i class="fa fa-comments ml-1" aria-hidden="true"></i>
                        نظرات کاربر ({{ $user->comments_count }})
                    </a>
                </div>
            </section>
        </div>
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/user-admin/index.js'])
@endpush
