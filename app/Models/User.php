<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Traits\Imageable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, Imageable;

    public const IMAGE_DIRECTORY = 'user/images';
    public const IMAGE_UPLOAD_OPTIONS = [
        'width'   => 600,
        'format'  => 'webp',
        'quality' => 90,
        // تامبنیل برای هدر، منو و کامنت‌ها
        'has_thumb' => true,
    ];

    /**
     * profile_review_status: کاربری که اطلاعات/عکسش رو عوض کرده PENDING میشه
     * تا ادمین بتونه پیداش و بررسیش کنه (ستون status دست نخورده، چون جای دیگه
     * ممکنه کاربرد داشته باشه).
     */
    public const PROFILE_REVIEW_NONE = 0;
    public const PROFILE_REVIEW_PENDING = 1;

    /**
     * The attributes that are mass assignable.
     *
     * فیلدهای حساس (email_verified_at، status، image، profile_review_status و ...)
     * عمداً اینجا نیستن و فقط با کدِ سرور (forceFill / ویژگی مستقیم) عوض میشن.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'about',
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['thumb_url'];


    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'profile_changed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * ایمیل همیشه lowercase و بدون فاصله‌ی اضافی ذخیره میشه.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn(?string $value) => $value === null ? null : mb_strtolower(trim($value)),
        );
    }

    /**
     * نام کاربری همیشه lowercase ذخیره میشه.
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn(?string $value) => $value === null ? null : mb_strtolower(trim($value)),
        );
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * حساب‌های تلگرام/بله‌ی متصل‌شده (برای دریافت اعلان). حداکثر یکی برای هر پیام‌رسان.
     */
    public function messengerAccounts(): HasMany
    {
        return $this->hasMany(MessengerAccount::class);
    }

    public function defaultImage(): string
    {
        return config('images.ftp_path') . '/files/icon/profile2-40.png';
    }

    public function sendPasswordResetNotification($token)
    {
        $url = route('password.reset', ['token' => $token, 'email' => $this->email]);
        $this->notify(new ResetPasswordNotification($url));
    }

    /**
     * ایمیل فعال‌سازی با قالب اختصاصی سایت (لینک امضاشده و زمان‌دار رو خود لاراول می‌سازه).
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification());
    }
}
