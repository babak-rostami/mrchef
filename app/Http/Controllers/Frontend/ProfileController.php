<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\user\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    /**
     * مجوز دسترسی (UserPolicy) و اعتبارسنجی توی UpdateProfileRequest انجام میشه.
     * همیشه روی «کاربر لاگین‌شده» کار می‌کنه؛ هیچ id یا پارامتری از فرانت گرفته نمیشه.
     */
    public function update(UpdateProfileRequest $request, ProfileService $profiles): RedirectResponse
    {
        $result = $profiles->update($request->user(), $request->validated());

        if (! $result['changed']) {
            return redirect()->route('dashboard.edit')->with('info', 'تغییری برای ذخیره وجود نداشت.');
        }

        $message = $result['email_changed']
            ? 'اطلاعات شما ذخیره شد. ایمیل جدید هنوز تأیید نشده است؛ از بالای صفحه ایمیل فعال‌سازی دریافت کنید.'
            : 'اطلاعات شما با موفقیت ذخیره شد.';

        return redirect()->route('dashboard.edit')->with('success', $message);
    }
}
