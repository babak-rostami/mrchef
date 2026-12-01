<?php

/*
|--------------------------------------------------------------------------
| تنظیمات ربات‌های تلگرام و بله (اعلان‌ها)
|--------------------------------------------------------------------------
|
| همه‌ی مقدارهای حساس فقط از .env خونده میشن؛ هیچ توکنی توی کد نیست.
|
| webhook_secret: یه رشته‌ی تصادفی بلند فقط با حروف انگلیسی/عدد/_/- (مثلاً 48 کاراکتر hex).
|   - بخشی از آدرس webhook هست (/webhooks/{provider}/{secret})
|   - برای تلگرام، به‌عنوان secret_token هم ثبت میشه و هدر
|     X-Telegram-Bot-Api-Secret-Token هر درخواست با اون چک میشه.
|   ساخت: php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
|
| api_url: آدرس پایه‌ی API (اگه سرور به api.telegram.org دسترسی مستقیم نداره، آدرس
|   یه mirror/reverse-proxy خودتون رو اینجا بذارید). proxy: مثلاً http://127.0.0.1:8080
|
*/

return [

    // مدت اعتبار لینک اتصال (دقیقه). تا پایان این مدت، همان لینک به کاربر نمایش داده میشه.
    'link_token_ttl_minutes' => (int) env('MESSENGER_LINK_TTL_MINUTES', 30),

    // صف اختصاصی همه‌ی Jobهای ربات‌ها (اعلان‌ها و پاسخ‌های ربات). Worker این صف توی
    // docker-compose.yml (سرویس queue-bot) با همین نام تعریف شده؛ اگه عوضش کردی اون‌جا هم عوض کن.
    'queue' => env('MESSENGER_QUEUE', 'bot'),

    'bots' => [

        'telegram' => [
            'token' => env('TELEGRAM_BOT_TOKEN'),
            'username' => env('TELEGRAM_BOT_USERNAME'), // بدون @
            'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
            'api_url' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),
            'proxy' => env('TELEGRAM_PROXY'),
            'timeout' => (int) env('TELEGRAM_TIMEOUT', 10),
        ],

        'bale' => [
            'token' => env('BALE_BOT_TOKEN'),
            'username' => env('BALE_BOT_USERNAME'), // بدون @
            'webhook_secret' => env('BALE_WEBHOOK_SECRET'),
            'api_url' => env('BALE_API_URL', 'https://tapi.bale.ai'),
            'proxy' => env('BALE_PROXY'),
            'timeout' => (int) env('BALE_TIMEOUT', 10),
        ],

    ],

];
