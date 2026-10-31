<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\user\UpdateAvatarRequest;
use App\Services\AvatarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Throwable;

class AvatarController extends Controller
{
    /**
     * اعتبارسنجی کامل فایل و مجوز دسترسی توی UpdateAvatarRequest انجام میشه.
     * فقط تصویر «کاربر لاگین‌شده» عوض میشه.
     */
    public function update(UpdateAvatarRequest $request, AvatarService $avatars): JsonResponse
    {
        $user = $request->user();

        // دو آپلود هم‌زمان (چند تب / کلیک سریع) برای یک کاربر: دومی رد میشه
        $lock = Cache::lock(AvatarService::lockKey($user), 20);

        if (! $lock->get()) {
            return response()->json([
                'message' => 'آپلود قبلی هنوز در حال انجام است. چند لحظه صبر کنید.',
            ], 409);
        }

        try {
            $avatars->replace($user, $request->file('avatar'));
        } catch (Throwable $e) {
            // جزئیات فنی (مسیر فایل، stack trace و ...) فقط توی لاگ، نه برای کاربر
            report($e);

            return response()->json([
                'message' => 'ذخیره‌ی تصویر با مشکل مواجه شد. لطفاً دوباره تلاش کنید.',
            ], 500);
        } finally {
            $lock->release();
        }

        return response()->json([
            'message' => 'تصویر پروفایل با موفقیت تغییر کرد.',
            // URL هر آپلود یکتاست (نام کاربری + زمان)، پس مرورگر عکس قدیمیِ کش‌شده رو نشون نمیده
            'image_url' => $user->image_url,
            'thumb_url' => $user->thumb_url,
        ]);
    }
}
