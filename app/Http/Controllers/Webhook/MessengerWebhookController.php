<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\MessengerProvider;
use App\Http\Controllers\Controller;
use App\Services\Messenger\BotUpdateHandler;
use App\Services\Messenger\MessengerManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Webhook تلگرام و بله: POST /webhooks/{provider}/{secret}
 *
 * - بدون session/cookie/CSRF (نگاه کن به bootstrap/app.php و routes/webhooks.php)
 * - secret اشتباه یا ربات تنظیم‌نشده = ۴۰۴ (وجود آدرس لو نمیره)
 * - برای درخواست معتبر همیشه ۲۰۰ برمی‌گردونه، حتی اگه پردازشش خطا بده؛ وگرنه پیام‌رسان
 *   همون Update رو بارها دوباره می‌فرسته. خطا فقط گزارش میشه.
 */
class MessengerWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        string $provider,
        string $secret,
        MessengerManager $manager,
        BotUpdateHandler $handler,
    ): JsonResponse {
        $messenger = MessengerProvider::tryFrom($provider) ?? abort(404);
        $service = $manager->service($messenger);

        if (! $service->isConfigured() || ! $service->verifyWebhookRequest($request, $secret)) {
            abort(404);
        }

        try {
            $handler->handle($service, $request->all());
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true]);
    }
}
