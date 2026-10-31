<?php

namespace App\Http\Requests\adminUser;

use App\Http\Requests\Concerns\NormalizesProfileInput;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    use NormalizesProfileInput;

    /**
     * فقط ادمین (UserPolicy::manage). علاوه بر میدلور role:admin روی گروه روت‌ها.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizeProfileFields(['name', 'username', 'email', 'phone', 'about']));
    }

    /**
     * فقط همین کلیدها وارد validated() میشن؛ فیلدهای حساس (password، status، image، roles و ...)
     * از طریق این فرم قابل تغییر نیستن.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:3', 'max:50'],
            'username' => [
                'required',
                'alpha_num',
                'min:3',
                'max:30',
                Rule::unique('users', 'username')->ignore($target),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($target),
            ],
            'phone' => [
                'nullable',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'phone')->ignore($target),
            ],
            'about' => ['nullable', 'string', 'max:200'],

            // 1 = تاییدشده، 0 = تاییدنشده
            'email_verified' => ['required', 'in:0,1'],
            // 1 = در انتظار بررسی، 0 = بررسی‌شده
            'profile_review_status' => ['required', 'in:0,1'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'نام را وارد کنید.',
            'name.min' => 'نام باید حداقل :min کاراکتر باشد.',
            'name.max' => 'نام نمی‌تواند بیشتر از :max کاراکتر باشد.',

            'username.required' => 'نام کاربری را وارد کنید.',
            'username.alpha_num' => 'نام کاربری فقط شامل حروف و عدد باشد.',
            'username.min' => 'نام کاربری باید حداقل :min کاراکتر باشد.',
            'username.max' => 'نام کاربری نمی‌تواند بیشتر از :max کاراکتر باشد.',
            'username.unique' => 'این نام کاربری قبلاً برای کاربر دیگری ثبت شده است.',

            'email.required' => 'ایمیل را وارد کنید.',
            'email.email' => 'ایمیل واردشده معتبر نیست.',
            'email.max' => 'ایمیل نمی‌تواند بیشتر از :max کاراکتر باشد.',
            'email.unique' => 'این ایمیل قبلاً برای کاربر دیگری ثبت شده است.',

            'phone.regex' => 'شماره تلفن باید یک شماره موبایل معتبر مانند 09123456789 باشد.',
            'phone.unique' => 'این شماره تلفن قبلاً برای کاربر دیگری ثبت شده است.',

            'about.max' => 'متن «درباره من» نمی‌تواند بیشتر از :max کاراکتر باشد.',

            'email_verified.required' => 'وضعیت تأیید ایمیل را مشخص کنید.',
            'email_verified.in' => 'وضعیت تأیید ایمیل نامعتبر است.',
            'profile_review_status.required' => 'وضعیت بررسی را مشخص کنید.',
            'profile_review_status.in' => 'وضعیت بررسی نامعتبر است.',
        ];
    }
}
