<?php

namespace App\Notifications;

use App\Models\MessengerAccount;
use App\Support\Messenger\MessengerTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Notification;

/**
 * تنها کلاس اعلانِ پیام‌رسان. متن از قالب‌های lang/fa/messenger.php میاد.
 *
 * via() فقط کانال‌هایی رو برمی‌گردونه که کاربر واقعاً متصل کرده؛ لاراول برای هر کانال
 * یک Job جدا توی Queue میذاره، پس شکست/Retry تلگرام روی بله اثری نداره.
 * (ShouldQueueAfterCommit: اگه از داخل تراکنش صدا زده بشه، بعد از commit ارسال میشه.)
 * صف: config('messenger.queue') یعنی «bot» (Worker اختصاصی توی docker-compose.yml).
 */
class MessengerNotification extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  array<string, mixed>  $data  فقط مقدارهای ساده (متن/عدد)؛ توی Queue سریال میشه
     */
    public function __construct(public string $template, public array $data = [])
    {
        // قالب ناموجود همون لحظه‌ی ساخت خطا میده، نه بعداً توی Worker
        MessengerTemplates::assertExists($template);

        // همه‌ی Jobهای ربات‌ها (به‌ازای هر کانال یکی) روی صف اختصاصی اجرا میشن
        $this->onQueue(config('messenger.queue', 'bot'));
    }

    /** @return list<int> فاصله‌ی تلاش‌های دوباره (ثانیه) */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    /** @return list<string> نام کانال‌ها = مقدار MessengerProvider */
    public function via(object $notifiable): array
    {
        return $notifiable->messengerAccounts()
            ->get(['provider'])
            ->map(fn (MessengerAccount $account) => $account->provider->value)
            ->unique()
            ->values()
            ->all();
    }

    public function toMessenger(object $notifiable): string
    {
        return MessengerTemplates::render($this->template, $this->data);
    }
}
