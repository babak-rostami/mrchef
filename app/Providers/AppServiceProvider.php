<?php

namespace App\Providers;

use App\Http\Controllers\UserController;
use App\Services\EmailService;
use App\Services\ImageService;
use App\Services\NotifierService;
use App\Services\SmsService;
use App\View\Composers\SchemaComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $this->configureRateLimiters();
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
