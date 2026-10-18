<?php

/*
|--------------------------------------------------------------------------
| این روت‌ها عمومی‌ان و هدف مستقیم brute-force / اسپم. محدودیت‌شون توی
| routes/web.php با throttle:N,1 تعریف شده؛ اگه کسی اون میدل‌ور رو بردارد یا
| عددش رو عوض کنه، هیچ خطایی دیده نمیشه — فقط سایت بی‌دفاع میشه.
| throttle قبل از اعتبارسنجی اجرا میشه، پس یه payload خالی هم یه «تلاش» حساب میشه.
|--------------------------------------------------------------------------
*/

test('sensitive public endpoints are rate limited', function (string $uri, int $limit) {
    foreach (range(1, $limit) as $attempt) {
        expect($this->postJson($uri, [])->getStatusCode())->not->toBe(429);
    }

    $this->postJson($uri, [])->assertStatus(429);
})->with([
    'login' => ['/login', 10],
    'register' => ['/register', 5],
    'check email exists' => ['/check-email-exist', 10],
    'forgot password' => ['/forgot-password', 5],
    'reset password' => ['/reset-password', 10],
    'contact form' => ['/contact', 5],
]);
