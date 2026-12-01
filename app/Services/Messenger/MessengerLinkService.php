<?php

namespace App\Services\Messenger;

use App\Enums\MessengerProvider;
use App\Models\MessengerAccount;
use App\Models\MessengerLinkToken;
use App\Models\User;
use App\Services\Messenger\Exceptions\MessengerNotConfiguredException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * اتصال و تغییر حساب پیام‌رسان.
 *
 * جریان: داشبورد لینک اتصال می‌گیره (activeLink) → کاربر لینک رو توی ربات باز می‌کنه →
 * Webhook فقط با پیام واقعیِ /start {token} تایید رو انجام میده (confirm).
 * هیچ‌چیز از سمت مرورگر نمی‌تونه شناسه‌ی حساب پیام‌رسان رو تعیین کنه.
 */
class MessengerLinkService
{
    public function __construct(private MessengerManager $manager) {}

    public function tokenTtlMinutes(): int
    {
        return max(1, (int) config('messenger.link_token_ttl_minutes', 30));
    }

    /**
     * لینک اتصالِ فعالِ کاربر. تا وقتی لینک قبلی معتبره، همون برمی‌گرده و هیچ توکن جدیدی ساخته نمیشه؛
     * فقط اگه لینکی نباشه یا منقضی شده باشه، توکن تازه ساخته میشه.
     *
     * امنیت در برابر درخواست هم‌زمان (دو کلیک سریع، دو تب):
     *  - ردیف کاربر با lockForUpdate قفل میشه؛ درخواست دوم تا پایان اولی منتظر می‌مونه و بعدش
     *    لینکِ تازه‌ساخته‌شده رو می‌بینه و همون رو برمی‌گردونه
     *  - اگه ردیفی هنوز نبوده و دو درخواست هم‌زمان insert کنن، unique(user_id, provider) دیتابیس
     *    نفر دوم رو رد می‌کنه و اون با یک تلاش دوباره، همون ردیفِ نفر اول رو برمی‌داره
     *
     * @return array{token: string, url: string, expires_at: Carbon}
     *
     * @throws MessengerNotConfiguredException
     */
    public function activeLink(User $user, MessengerProvider $provider): array
    {
        $service = $this->manager->service($provider);

        if (! $service->isConfigured()) {
            throw new MessengerNotConfiguredException($provider);
        }

        try {
            $record = $this->resolveToken($user, $provider);
        } catch (UniqueConstraintViolationException) {
            $record = $this->resolveToken($user, $provider);
        }

        return [
            'token' => $record->token,
            'url' => $service->deepLink($record->token),
            'expires_at' => $record->expires_at,
        ];
    }

    private function resolveToken(User $user, MessengerProvider $provider): MessengerLinkToken
    {
        return DB::transaction(function () use ($user, $provider) {
            $record = MessengerLinkToken::query()
                ->where('user_id', $user->getKey())
                ->where('provider', $provider->value)
                ->lockForUpdate()
                ->first();

            if ($record && $this->isReusable($record)) {
                return $record;
            }

            $token = bin2hex(random_bytes(24)); // 192 بیت تصادفی، فقط [a-f0-9] (مجاز برای start تلگرام/بله)

            $attributes = [
                'token' => $token,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes($this->tokenTtlMinutes()),
            ];

            // توکن منقضی‌شده «درجا» عوض میشه؛ هیچ‌وقت دو ردیف برای یک کاربر و پیام‌رسان نداریم
            if ($record) {
                $record->update($attributes);

                return $record;
            }

            return MessengerLinkToken::create($attributes + [
                'user_id' => $user->getKey(),
                'provider' => $provider->value,
            ]);
        });
    }

    private function isReusable(MessengerLinkToken $record): bool
    {
        if ($record->isExpired()) {
            return false;
        }

        try {
            return filled($record->token);
        } catch (DecryptException) {
            // مثلاً APP_KEY عوض شده؛ توکن قابل خوندن نیست، پس یکی جدید می‌سازیم
            return false;
        }
    }

    /**
     * تایید اتصال (فقط از Webhook صدا زده میشه). همه‌چیز توی یک تراکنش:
     *  - ردیف توکن با lockForUpdate قفل میشه (دو تایید هم‌زمانِ یک توکن ممکن نیست)
     *  - اگه این chat_id مال کاربر دیگه‌ایه، رد میشه (و unique دیتابیس هم پشتیبانه)
     *  - «تغییر حساب» = جایگزینیِ chat_id همون ردیف؛ تا همین لحظه حساب قبلی دست‌نخورده بود
     *  - توکن بعد از موفقیت حذف میشه، پس هیچ‌وقت دوباره قابل استفاده نیست
     *  - اگه هر مرحله‌ای شکست بخوره، تراکنش برمی‌گرده و هم حساب قبلی و هم توکن همون‌طور می‌مونن
     */
    public function confirm(MessengerProvider $provider, string $rawToken, IncomingMessage $message): LinkResult
    {
        try {
            return DB::transaction(function () use ($provider, $rawToken, $message) {
                $token = MessengerLinkToken::query()
                    ->where('token_hash', hash('sha256', $rawToken))
                    ->where('provider', $provider->value)
                    ->lockForUpdate()
                    ->first();

                if (! $token || $token->isExpired()) {
                    return LinkResult::invalidToken();
                }

                $userId = (int) $token->user_id;

                $owner = MessengerAccount::query()
                    ->where('provider', $provider->value)
                    ->where('chat_id', $message->chatId)
                    ->lockForUpdate()
                    ->first();

                if ($owner && (int) $owner->user_id !== $userId) {
                    // توکن مصرف نمیشه؛ کاربر می‌تونه با یه حساب دیگه تا قبل از انقضا امتحان کنه
                    return LinkResult::chatTaken();
                }

                $account = MessengerAccount::query()
                    ->where('user_id', $userId)
                    ->where('provider', $provider->value)
                    ->lockForUpdate()
                    ->first();

                // همین حساب از قبل به همین کاربر وصله: اتصال تکراری ساخته نمیشه
                if ($account && $account->chat_id === $message->chatId) {
                    $token->delete();

                    return LinkResult::alreadyLinked(User::findOrFail($userId));
                }

                $previousChatId = $account?->chat_id;

                if ($account) {
                    $account->update([
                        'chat_id' => $message->chatId,
                        'username' => $message->username,
                        'linked_at' => now(),
                    ]);
                } else {
                    MessengerAccount::create([
                        'user_id' => $userId,
                        'provider' => $provider->value,
                        'chat_id' => $message->chatId,
                        'username' => $message->username,
                        'linked_at' => now(),
                    ]);
                }

                $token->delete();

                return LinkResult::linked(User::findOrFail($userId), $previousChatId);
            });
        } catch (UniqueConstraintViolationException) {
            // Race Condition: همین chat_id همزمان به کاربر دیگه‌ای وصل شد
            return LinkResult::chatTaken();
        }
    }

    /**
     * وضعیت واقعی (از دیتابیس) هر پیام‌رسان برای نمایش کارت‌ها.
     *
     * @return Collection<int, array{provider: MessengerProvider, configured: bool, linked: bool, username: ?string, linked_at: ?Carbon}>
     */
    public function overview(User $user): Collection
    {
        $accounts = $user->messengerAccounts()->get()->keyBy(fn (MessengerAccount $a) => $a->provider->value);

        return collect(MessengerProvider::cases())->map(function (MessengerProvider $provider) use ($accounts) {
            $account = $accounts->get($provider->value);

            return [
                'provider' => $provider,
                'configured' => $this->manager->service($provider)->isConfigured(),
                'linked' => $account !== null,
                'username' => $account?->username,
                'linked_at' => $account?->linked_at,
            ];
        });
    }
}
