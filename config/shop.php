<?php

/*
|--------------------------------------------------------------------------
| تنظیمات «محیطی و ثابت» فروشگاه
|--------------------------------------------------------------------------
|
| مقدارهایی که ادمین از پنل عوض می‌کنه (هزینه ارسال، فعال/غیرفعال بودن فروشگاه و ...) اینجا نیستن؛
| اون‌ها توی جدول shop_settings نگه‌داری میشن (ShopSettingKey + ShopSettings).
| env() فقط توی همین فایل خونده میشه و بقیه‌ی برنامه فقط config('shop.*') می‌خونه.
|
*/

return [

    'currency' => [
        'label' => 'تومان',
        // همه‌ی مبلغ‌ها توی دیتابیس «تومان» هستن؛ ضرب در این عدد فقط داخل درگاه‌ها (Money::toRial) انجام میشه
        'rial_multiplier' => 10,
    ],

    'gateways' => [
        'zarinpal' => [
            'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
            'sandbox' => (bool) env('ZARINPAL_SANDBOX', false),
            'timeout' => (int) env('ZARINPAL_TIMEOUT', 15),
        ],
    ],

    'images' => [
        'directories' => [
            'product' => 'shop/product/images',
            'category' => 'shop/category/images',
        ],
        'max_kb' => 2048,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_per_product' => 10,
        // گزینه‌های ImageUploadService::upload
        'product_upload' => ['width' => 1000, 'format' => 'webp', 'quality' => 90, 'has_thumb' => true],
        'category_upload' => ['width' => 600, 'format' => 'webp', 'quality' => 90, 'has_thumb' => true],
    ],

    'catalog' => [
        'max_variants_per_product' => 100,
        'admin_per_page' => 20,
        'per_page' => 12,               // تعداد محصول در هر صفحه‌ی فروشگاه
    ],

    'cart' => [
        'cookie' => 'shop_cart',        // توکن سبد مهمان
        'lifetime_days' => 30,
        'max_line_quantity' => 20,      // سقف تعداد هر قلم (سقف منطقی، فارغ از موجودی)
    ],

    'checkout' => [
        // مدت رزرو موجودی بعد از ثبت سفارش تا پایان پرداخت (با هر شروع پرداخت تمدید میشه)
        'reservation_minutes' => 30,
        // سفارشِ پرداخت‌نشده بعد از پایان رزرو + این مدت، خودکار لغو و موجودیش آزاد میشه
        // (بیشتر از عمر نشست درگاه، تا پرداخت دیرهنگام کمتر پیش بیاد)
        'expiry_grace_minutes' => 15,
    ],

    'payment' => [
        // پرداختی که Callback‌ش نرسیده: بعد از این مدت از ساختش، دستور shop:reconcile-payments از درگاه استعلام می‌گیره
        'reconcile_after_minutes' => 15,
        // و فقط تا این مدت بعد از ساخت پرداخت پیگیری میشه
        'reconcile_window_hours' => 6,
    ],

    'order' => [
        // شماره‌ی سفارش = number_offset + id
        'number_offset' => 1000,
    ],

];
