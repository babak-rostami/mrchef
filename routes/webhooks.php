<?php

use App\Http\Controllers\Webhook\MessengerWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Webhook پیام‌رسان‌ها
|--------------------------------------------------------------------------
|
| در bootstrap/app.php با prefix «webhooks» و فقط middleware «throttle:messenger-webhook»
| بارگذاری میشه، یعنی بدون گروه «web» (بدون Session، Cookie و CSRF). اگه از گروه web رد
| می‌شد، هر درخواست Webhook یک ردیف بی‌مصرف توی جدول sessions می‌ساخت.
|
| آدرس نهایی: POST /webhooks/telegram/{secret} و POST /webhooks/bale/{secret}
|
*/

Route::post('{provider}/{secret}', MessengerWebhookController::class)
    ->whereIn('provider', ['telegram', 'bale'])
    ->name('webhooks.messenger');
