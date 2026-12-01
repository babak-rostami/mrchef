<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\MessengerProvider;
use App\Http\Controllers\Controller;
use App\Services\Messenger\Exceptions\MessengerNotConfiguredException;
use App\Services\Messenger\MessengerLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * لینک اتصالِ مودال «فعال‌سازی / تغییر حساب» داشبورد. همیشه فقط روی «کاربر لاگین‌شده» کار می‌کنه
 * و هیچ شناسه‌ای (کاربر یا حساب پیام‌رسان) از مرورگر نمی‌گیره.
 */
class MessengerLinkController extends Controller
{
    public function __construct(private MessengerLinkService $links) {}

    /**
     * لینک اتصالِ فعال: تا پایان اعتبار هر بار همون لینک برمی‌گرده (کلیک مجدد، باز و بسته‌کردن مودال،
     * چند تب)؛ فقط بعد از انقضا لینک جدید ساخته میشه.
     */
    public function store(Request $request, string $provider): JsonResponse
    {
        $messenger = MessengerProvider::tryFrom($provider) ?? abort(404);

        try {
            $link = $this->links->activeLink($request->user(), $messenger);
        } catch (MessengerNotConfiguredException) {
            return response()->json([
                'message' => "اتصال {$messenger->label()} هنوز راه‌اندازی نشده است. بعداً دوباره تلاش کنید.",
            ], 503);
        }

        return response()->json([
            'url' => $link['url'],
            'expires_in' => max(0, $link['expires_at']->getTimestamp() - now()->getTimestamp()),
        ]);
    }
}
