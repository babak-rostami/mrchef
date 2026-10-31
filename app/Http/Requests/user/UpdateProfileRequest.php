<?php

namespace App\Http\Requests\user;

use App\Http\Requests\Concerns\NormalizesProfileInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use NormalizesProfileInput;

    /**
     * مجوز دسترسی با UserPolicy؛ فقط صاحب حساب (کاربرِ لاگین‌شده) می‌تونه حساب خودش رو ویرایش کنه.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('updateProfile', $user);
    }

    /**
     * نرمال‌سازی قبل از اعتبارسنجی (کد مشترک با فرم ادمین: NormalizesProfileInput).
     */
    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizeProfileFields());
    }

    /**
     * فقط فیلدهای همین لیست وارد validated() میشن؛ هر ورودی دیگه‌ای
     * (status، image، email_verified_at، id کاربر دیگه و ...) نادیده گرفته میشه.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'min:3', 'max:50'],

            // ایمیل تاییدشده فقط نمایش داده میشه و قابل تغییر نیست
            'email' => $user->hasVerifiedEmail()
                ? ['prohibited']
                : [
                    'required',
                    'string',
                    'email',
                    'max:100',
                    Rule::unique('users', 'email')->ignore($user->getKey()),
                ],

            'phone' => [
                'nullable',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'phone')->ignore($user->getKey()),
            ],

            'about' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'نام خود را وارد کنید.',
            'name.min' => 'نام باید حداقل :min کاراکتر باشد.',
            'name.max' => 'نام نمی‌تواند بیشتر از :max کاراکتر باشد.',

            'email.required' => 'ایمیل خود را وارد کنید.',
            'email.email' => 'ایمیل واردشده معتبر نیست.',
            'email.max' => 'ایمیل نمی‌تواند بیشتر از :max کاراکتر باشد.',
            'email.unique' => 'این ایمیل قبلاً برای حساب دیگری ثبت شده است.',
            'email.prohibited' => 'ایمیل تأییدشده قابل تغییر نیست.',

            'phone.regex' => 'شماره تلفن باید یک شماره موبایل معتبر مانند 09123456789 باشد.',
            'phone.unique' => 'این شماره تلفن قبلاً برای حساب دیگری ثبت شده است.',

            'about.max' => 'متن «درباره من» نمی‌تواند بیشتر از :max کاراکتر باشد.',
        ];
    }
}
