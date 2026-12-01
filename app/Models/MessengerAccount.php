<?php

namespace App\Models;

use App\Enums\MessengerProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * حساب تلگرام/بله‌ی متصل‌شده به یک کاربر سایت.
 * chat_id شناسه‌ی گفتگوی خصوصی با ربات است و فقط با کد سرور (تایید webhook) نوشته میشه.
 */
class MessengerAccount extends Model
{
    protected $fillable = ['user_id', 'provider', 'chat_id', 'username', 'linked_at'];

    protected function casts(): array
    {
        return [
            'provider' => MessengerProvider::class,
            'linked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
