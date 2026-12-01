<?php

namespace Tests\Support;

use App\Models\MessengerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Testing\TestResponse;

/**
 * کمک‌کننده‌های مشترک تست‌های اتصال/اعلان تلگرام و بله.
 */
final class Messenger
{
    public const TELEGRAM_SECRET = 'tgsecret0123456789abcdef0123456789abcdef';
    public const BALE_SECRET = 'balesecret0123456789abcdef0123456789abcdef';
    public const TELEGRAM_TOKEN = '111:TELEGRAM-TOKEN';
    public const BALE_TOKEN = '222:BALE-TOKEN';

    /** هر دو ربات با تنظیمات تستی (خوانده شدن config به‌صورت lazy است، پس هر زمان قبل از اولین استفاده کافیه) */
    public static function configure(): void
    {
        config([
            'messenger.link_token_ttl_minutes' => 30,
            'messenger.queue' => 'bot',
            'messenger.bots.telegram' => [
                'token' => self::TELEGRAM_TOKEN,
                'username' => 'mrchef_test_bot',
                'webhook_secret' => self::TELEGRAM_SECRET,
                'api_url' => 'https://api.telegram.org',
                'proxy' => null,
                'timeout' => 5,
            ],
            'messenger.bots.bale' => [
                'token' => self::BALE_TOKEN,
                'username' => 'mrchef_bale_bot',
                'webhook_secret' => self::BALE_SECRET,
                'api_url' => 'https://tapi.bale.ai',
                'proxy' => null,
                'timeout' => 5,
            ],
        ]);
    }

    /** مستقیم یک حساب متصل می‌سازه (بدون عبور از فرایند توکن) */
    public static function link(User $user, string $provider = 'telegram', ?string $chatId = null, ?string $username = null): MessengerAccount
    {
        return MessengerAccount::create([
            'user_id' => $user->getKey(),
            'provider' => $provider,
            'chat_id' => $chatId ?? (string) random_int(100000, 999999999),
            'username' => $username,
            'linked_at' => now(),
        ]);
    }

    /**
     * Update شبیه چیزی که تلگرام/بله به Webhook می‌فرسته.
     *
     * @return array<string, mixed>
     */
    public static function update(string $chatId, string $text, string $chatType = 'private', ?string $username = 'tester'): array
    {
        return [
            'update_id' => random_int(1, 999999),
            'message' => [
                'message_id' => 1,
                'from' => ['id' => (int) $chatId, 'is_bot' => false, 'first_name' => 'Test', 'username' => $username],
                'chat' => ['id' => (int) $chatId, 'type' => $chatType],
                'date' => time(),
                'text' => $text,
            ],
        ];
    }

    /**
     * ارسال Update به Webhook. پیش‌فرض: secret درست + (برای تلگرام) هدر درست.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>|null  $headers  null = هدر پیش‌فرض هر پیام‌رسان
     */
    public static function webhook(TestCase $test, string $provider, array $payload, ?string $secret = null, ?array $headers = null): TestResponse
    {
        $secret ??= $provider === 'bale' ? self::BALE_SECRET : self::TELEGRAM_SECRET;
        $headers ??= $provider === 'telegram' ? ['X-Telegram-Bot-Api-Secret-Token' => self::TELEGRAM_SECRET] : [];

        return $test->postJson("/webhooks/{$provider}/{$secret}", $payload, $headers);
    }
}
