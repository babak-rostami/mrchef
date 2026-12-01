<?php

namespace App\Providers;

use App\Enums\MessengerProvider;
use App\Http\Controllers\UserController;
use App\Notifications\Channels\MessengerChannel;
use App\Services\EmailService;
use App\Services\ImageService;
use App\Services\Messenger\MessengerManager;
use App\Services\NotifierService;
use App\Services\SmsService;
use App\View\Composers\SchemaComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('image-service', function () {
            return new ImageService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // اسکیمای سراسری سایت (Organization/WebSite) رو به لایوت اصلی share می‌کنه
        View::composer('layouts.app', SchemaComposer::class);

        $this->registerMessengerChannels();
        $this->configureRateLimiters();
    }

    /**
     * کانال‌های اعلان «telegram» و «bale». هر دو یک کلاس‌اند و فقط provider فرق می‌کنه؛
     * MessengerNotification::via() همین نام‌ها رو (بر اساس حساب‌های متصل کاربر) برمی‌گردونه.
     */
    private function registerMessengerChannels(): void
    {
        foreach (MessengerProvider::cases() as $provider) {
            Notification::extend(
                $provider->value,
                fn ($app) => new MessengerChannel($provider, $app->make(MessengerManager::class))
            );
        }
    }

    /**
     * سقف درخواست‌های داشبورد (لایه‌ی دوم بعد از cooldown و قفل سمت سرور).
     * کلید هر محدودیت جدا از بقیه‌ست تا شمارنده‌هاشون قاطی نشن.
     */
    private function configureRateLimiters(): void
    {
        RateLimiter::for('email-verification', function (Request $request) {
            $key = $this->limiterKey($request);

            return [
                Limit::perMinute(5)->by('min:' . $key)
                    ->response(fn(Request $request, array $headers) => $this->tooManyAttempts($headers)),
                Limit::perHour(20)->by('hour:' . $key)
                    ->response(fn(Request $request, array $headers) => $this->tooManyAttempts($headers)),
            ];
        });

        RateLimiter::for('dashboard-avatar', function (Request $request) {
            return Limit::perMinute(6)->by($this->limiterKey($request))
                ->response(fn(Request $request, array $headers) => $this->tooManyAttempts($headers));
        });

        // دریافت لینک اتصال تلگرام/بله (هر باز شدن مودال، یک درخواست)
        RateLimiter::for('messenger-link', function (Request $request) {
            return Limit::perMinute(10)->by($this->limiterKey($request))
                ->response(fn(Request $request, array $headers) => $this->tooManyAttempts($headers));
        });

        // Webhook پیام‌رسان‌ها: ترافیک واقعی خیلی کمه؛ سقف فقط جلوی سیل درخواست رو می‌گیره
        RateLimiter::for('messenger-webhook', function (Request $request) {
            return Limit::perMinute(240)->by('webhook:' . $request->ip());
        });
    }

    private function limiterKey(Request $request): string
    {
        return (string) ($request->user()?->getAuthIdentifier() ?: $request->ip());
    }

    private function tooManyAttempts(array $headers): JsonResponse
    {
        return response()->json([
            'message' => 'تعداد درخواست‌های شما بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.',
            'retry_after' => (int) ($headers['Retry-After'] ?? 60),
        ], 429, $headers);
    }
}
