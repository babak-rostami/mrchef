<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

/**
 * منطق مدیریت کاربران توی پنل ادمین.
 */
class UserAdminService
{
    public const PER_PAGE = 20;

    public function __construct(private ImageUploadService $images) {}

    /**
     * لیست صفحه‌بندی‌شده با جستجو و فیلتر (همه توی کوئری دیتابیس؛ هیچ فیلتری توی PHP انجام نمیشه).
     *
     * @param  array{q?: string, review?: string, verified?: string}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $review = $filters['review'] ?? '';
        $verified = $filters['verified'] ?? '';

        $users = User::query()
            ->with('roles:id,name')
            ->withCount('comments')
            ->when($search !== '', fn(Builder $query) => $this->applySearch($query, $search))
            ->when($review === 'pending', fn(Builder $query) => $query->where('profile_review_status', User::PROFILE_REVIEW_PENDING))
            ->when($review === 'reviewed', fn(Builder $query) => $query->where('profile_review_status', User::PROFILE_REVIEW_NONE))
            ->when($verified === 'verified', fn(Builder $query) => $query->whereNotNull('email_verified_at'))
            ->when($verified === 'unverified', fn(Builder $query) => $query->whereNull('email_verified_at'));

        // توی صف بررسی، تازه‌ترین تغییر اول
        if ($review === 'pending') {
            $users->orderByDesc('profile_changed_at');
        }

        return $users->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    public function pendingCount(): int
    {
        return User::where('profile_review_status', User::PROFILE_REVIEW_PENDING)->count();
    }

    /**
     * ویرایش توسط ادمین. فقط کلیدهای مجاز اعمال میشن (فیلدهای حساس هیچ‌وقت از فرم نمیان).
     *
     * @param  array<string, mixed>  $data  داده‌ی اعتبارسنجی‌شده‌ی adminUser\UpdateRequest
     */
    public function update(User $user, array $data): void
    {
        $user->fill(Arr::only($data, ['name', 'username', 'email', 'phone', 'about']));

        // وضعیت تایید ایمیل رو خودِ ادمین مشخص می‌کنه
        if ((int) $data['email_verified'] === 1) {
            if (! $user->hasVerifiedEmail()) {
                $user->email_verified_at = now();
            }
        } else {
            $user->email_verified_at = null;
        }

        $user->profile_review_status = (int) $data['profile_review_status'];
        $user->save();
    }

    /**
     * تایید اطلاعات کاربر (خروج از صف بررسی).
     *
     * @return bool false اگه کاربر از قبل در صف بررسی نبوده
     */
    public function approve(User $user): bool
    {
        if ((int) $user->profile_review_status === User::PROFILE_REVIEW_NONE) {
            return false;
        }

        $user->forceFill(['profile_review_status' => User::PROFILE_REVIEW_NONE])->save();

        return true;
    }

    /**
     * حذف تصویر پروفایل (مثلاً تصویر نامناسب). اول دیتابیس، بعد فایل‌ها.
     */
    public function removeAvatar(User $user): bool
    {
        $path = $user->image;

        if (! $path) {
            return false;
        }

        $thumbPath = $user->thumb_path;

        $user->forceFill(['image' => null])->save();

        $this->images->delete($path);
        $this->images->delete($thumbPath);

        return true;
    }

    /**
     * جستجو توی نام، نام کاربری، ایمیل (بدون حساسیت به حروف بزرگ و کوچک) و شماره تلفن.
     * ارقام فارسی/عربی هم برای جستجوی شماره تلفن قبول میشن.
     */
    private function applySearch(Builder $query, string $search): void
    {
        $needle = '%' . mb_strtolower($search) . '%';
        $digits = $this->phoneDigits($search);

        $query->where(function (Builder $inner) use ($needle, $digits) {
            $inner->whereRaw('LOWER(name) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(username) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(email) LIKE ?', [$needle]);

            if ($digits !== '') {
                $inner->orWhere('phone', 'like', '%' . $digits . '%');
            }
        });
    }

    /** اگه عبارت جستجو فقط عدد (و فاصله/خط تیره/+) باشه، رقم‌های انگلیسیش رو برمی‌گردونه */
    private function phoneDigits(string $search): string
    {
        $converted = strtr($search, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        if (! preg_match('/^[\d\s\-+]+$/', $converted)) {
            return '';
        }

        return preg_replace('/\D/', '', $converted);
    }
}
