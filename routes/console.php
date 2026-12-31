<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// فروشگاه (نیاز به سرویس scheduler توی docker-compose؛ نگاه کن به docs/shop-architecture.md)
Schedule::command('shop:release-expired-reservations')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('shop:reconcile-payments')->everyTenMinutes()->withoutOverlapping();
