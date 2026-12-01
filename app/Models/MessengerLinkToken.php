<?php

namespace App\Models;

use App\Enums\MessengerProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * لینک اتصال فعالِ یک کاربر برای یک پیام‌رسان (حداکثر یک ردیف؛ unique user_id + provider).
 *
 * - token_hash: برای پیدا کردن توکن توی Webhook (SHA-256؛ خودِ توکن از روی اون قابل برگشت نیست)
 * - token: همون توکن، رمزنگاری‌شده با APP_KEY، فقط برای اینکه تا پایان اعتبار همون لینک دوباره نمایش داده بشه
 * - توکنِ مصرف‌شده همون لحظه حذف میشه؛ توکنِ منقضی‌شده با درخواست بعدیِ کاربر جایگزین میشه
 */
class MessengerLinkToken extends Model
{
    use Prunable;

    protected $fillable = ['user_id', 'provider', 'token', 'token_hash', 'expires_at'];

    protected $hidden = ['token', 'token_hash'];

    protected function casts(): array
    {
        return [
            'provider' => MessengerProvider::class,
            'token' => 'encrypted',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * توکن‌هایی که مدت‌ها پیش منقضی شدن و کاربرشون دیگه لینک نخواسته، با
     * `php artisan model:prune` پاک میشن (اختیاری؛ مصرف و جایگزینی خودکار هم پاک‌سازی می‌کنه).
     */
    public function prunable(): Builder
    {
        return static::where('expires_at', '<', now()->subDay());
    }
}
