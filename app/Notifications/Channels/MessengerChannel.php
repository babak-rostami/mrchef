<?php

namespace App\Notifications\Channels;

use App\Enums\MessengerProvider;
use App\Models\MessengerAccount;
use App\Notifications\MessengerNotification;
use App\Services\Messenger\MessengerManager;

/**
 * یک کلاس برای هر دو پیام‌رسان؛ در AppServiceProvider برای هر MessengerProvider یک بار
 * با نام کانال (telegram / bale) ثبت میشه.
 */
class MessengerChannel
{
    public function __construct(
        private MessengerProvider $provider,
        private MessengerManager $manager,
    ) {}

    public function send(object $notifiable, MessengerNotification $notification): void
    {
        // شناسه‌ی حساب لحظه‌ی ارسال از دیتابیس خونده میشه: اگه کاربر بین صف‌شدن و ارسال
        // حسابش رو عوض کرده باشه، پیام به حساب جدید میره؛ اگه نباشه چیزی ارسال نمیشه.
        $account = MessengerAccount::query()
            ->where('user_id', $notifiable->getKey())
            ->where('provider', $this->provider->value)
            ->first();

        if (! $account) {
            return;
        }

        $this->manager->deliver($this->provider, $account->chat_id, $notification->toMessenger($notifiable));
    }
}
