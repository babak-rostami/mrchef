<?php

namespace App\Http\Requests\user;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    /**
     * مجوز دسترسی با UserPolicy؛ فقط تصویر پروفایلِ خودِ کاربرِ لاگین‌شده.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('updateAvatar', $user);
    }

    /**
     * به پسوند یا Content-Type ارسالی مرورگر اعتماد نمی‌کنیم: قوانین image/mimes/dimensions
     * محتوای واقعی فایل رو (تشخیص نوع از روی خودِ فایل و خوندن ابعاد) بررسی می‌کنن.
     * علاوه بر این، ImageUploadService تصویر رو decode و دوباره encode (webp) می‌کنه،
     * پس هیچ محتوای اضافه‌ای (اسکریپت داخل متادیتا و ...) ذخیره نمیشه.
     * SVG عمداً مجاز نیست (می‌تونه اسکریپت داشته باشه).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048', // کیلوبایت
                'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000',
            ],
        ];
    }

    public function messages(): array
    {
        $formatMessage = 'فرمت تصویر معتبر نیست. فقط JPG، PNG یا WebP مجاز است. '
            . 'اگر از آیفون استفاده می‌کنید، تصویر را به JPG تبدیل کنید '
            . 'یا در تنظیمات دوربین، فرمت «Most Compatible» را انتخاب کنید.';

        return [
            'avatar.required' => 'یک تصویر انتخاب کنید.',
            'avatar.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'avatar.uploaded' => 'آپلود تصویر کامل انجام نشد. دوباره تلاش کنید.',
            'avatar.image' => $formatMessage,
            'avatar.mimes' => $formatMessage,
            'avatar.max' => 'حجم تصویر نباید بیشتر از ۲ مگابایت باشد.',
            'avatar.dimensions' => 'ابعاد تصویر باید حداقل ۱۰۰×۱۰۰ و حداکثر ۴۰۰۰×۴۰۰۰ پیکسل باشد.',
        ];
    }
}
