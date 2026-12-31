# ویرایش‌های دستی فایل‌های موجود پروژه (فروشگاه)

فقط همین چند خط توی فایل‌های موجود لازمه؛ بقیه‌ی فروشگاه فایل جدیده و با بسته‌ی zip میاد.
هر کدوم از این‌ها با فاز بعدی (سفارش‌ها، فروشگاه سمت کاربر، ...) هم‌چنان کار می‌کنه و چیز دیگه‌ای لازم نمیشه.

## ۱) `routes/web.php`: روت‌های ادمین فروشگاه

اول گروه روت‌های ادمین (`Route::middleware(['role:admin'])->prefix('admin_page')...`) این خط رو اضافه کن:

```php
Route::middleware(['role:admin'])
    ->prefix('admin_page')
    ->name('admin.')
    ->group(function () {
        require base_path('routes/shop-admin.php');   // ← خط جدید

        Route::resource('category', CategoryController::class);
        ...
```

## ۲) `vite.config.js`: ورودی JS مدیریت فروشگاه

توی آرایه‌ی `input`، بخش «for admin»:

```js
//--------------------------shop (admin)-----------------------
"resources/js/shop/admin/form.js",
```

## ۳) `app/Http/Controllers/Admin/BFCkeditorController.php`: آپلود عکس داخل متن (CKEditor)

```php
use App\Models\Shop\Category as ShopCategory;
use App\Models\Shop\Product as ShopProduct;

private const MODELS = [
    'recipe' => Recipe::class,
    'category' => Category::class,
    'comment' => Comment::class,
    'shop_product' => ShopProduct::class,     // ← جدید
    'shop_category' => ShopCategory::class,   // ← جدید
];
```

## ۴) `resources/views/admin/dashboard/index.blade.php`: کارت فروشگاه

```blade
<!-- فروشگاه -->
@include('admin.dashboard.page-item', [
    'route' => route('admin.shop.products.index'),
    'icon_class' => 'fa fa-store',
    'title' => 'فروشگاه',
    'desc' => 'محصولات، دسته‌بندی‌ها و ویژگی‌ها',
])
```

---

# فاز ۶: ویترین و خرید (سمت مشتری)

## ۵) `routes/web.php`: روت‌های ویترین

کنار بقیه‌ی روت‌های عمومی (خارج از گروه ادمین) اضافه کن:

```php
require base_path('routes/shop.php');
```

این فایل `/shop/*`، مسیر بازگشت از درگاه و `/dashboard/orders` رو تعریف می‌کنه. از میدلور `user` (همون `UserMiddleware`)
و `EnsureShopEnabled` (با نام کلاس) استفاده می‌کنه، پس `bootstrap/app.php` تغییری نمی‌خواد.

## ۶) `vite.config.js`: ورودی‌های JS ویترین

```js
//-------------------------shop (frontend)---------------------
"resources/js/shop/product.js",
"resources/js/shop/checkout.js",
"resources/js/shop/order.js",
```

## ۷) هدر سایت: لینک فروشگاه و سبد خرید

داخل `resources/views/components/partials/header.blade.php`، توی منوی وسط (کنار «رسپی‌ها»):

```blade
<li>
    <a href="{{ route('shop.index') }}"
        class="px-3.5 py-2 rounded-xl transition-all duration-200 hover:text-emerald-600 hover:bg-emerald-50/70">
        فروشگاه
    </a>
</li>
```

و کنار دکمه‌ی ورود / آواتار (بخش Profile / Auth):

```blade
<x-shop.cart-link />
```

توی موبایل هم می‌تونی یک آیتم «فروشگاه» به `components/mobile/bottom-nav.blade.php` اضافه کنی (`route('shop.index')`).

## ۸) داشبورد کاربر: «سفارش‌های من»

داخل `resources/views/dashboard/partials/nav.blade.php`، بعد از «نظرات من»:

```blade
<x-dashboard.nav-link route="dashboard.orders.index" icon="fa-box">
    سفارش‌های من
</x-dashboard.nav-link>
```

(اختیاری) یک کارت هم توی `dashboard/index.blade.php` بذار که به `route('dashboard.orders.index')` بره.

## ۹) `.env`

آدرس بازگشت از درگاه از `APP_URL` ساخته میشه؛ باید آدرس عمومی و `https` سایت باشه، وگرنه زرین‌پال callback رو رد می‌کنه.

```
APP_URL=https://cooking.becharkh.com
ZARINPAL_MERCHANT_ID=...
```

## ۱۰) اختیاری: refactor کوچک

`App\Support\Shop\DashboardData` همون سه کلیدی رو می‌سازه که `DashboardController::baseData` می‌سازه
(`user`، `emailVerifyRemaining`، `hasMessengerAccount`). اگه خواستی تکرار نشه، `baseData` رو به
`app(DashboardData::class)->for($user)` تغییر بده. تا اون موقع هر دو درست کار می‌کنن.

---

# فاز ۷: مدیریت سفارش‌ها (پنل ادمین)

## ۱۱) مایگریشن تازه

یک مایگریشن جدید اضافه شده (ستون «بررسی دستی انجام شد»)؛ حتماً اجرا کن:

```
php artisan migrate
```

## ۱۲) کارت «سفارش‌ها» توی داشبورد ادمین

داخل `app/Http/Controllers/Admin/AdminController.php`، توی متد `dashboard`:

```php
$orderCounts = app(\App\Services\Shop\OrderAdminService::class)->counts();

return view('admin.dashboard.index', compact('unreadMessagesCount', 'pendingUsersCount', 'orderCounts'));
```

و توی `resources/views/admin/dashboard/index.blade.php`، کنار بقیه‌ی کارت‌ها:

```blade
<!-- سفارش‌های فروشگاه: نشان = سفارش‌های نیازمند بررسی + در انتظار پردازش -->
@include('admin.dashboard.page-item', [
    'route' => route('admin.shop.orders.index'),
    'icon_class' => 'fa fa-receipt',
    'title' => 'سفارش‌های فروشگاه',
    'desc' => 'پردازش، ارسال و پیگیری سفارش‌ها',
    'badge' => ($orderCounts['needs_review'] + $orderCounts['to_process']) > 0
        ? $orderCounts['needs_review'] + $orderCounts['to_process']
        : null,
    'badge_label' => 'سفارش نیازمند اقدام',
])
```

(کارت محصولات و دسته‌بندی‌های فروشگاه از فاز ۵ هم باید اینجا باشه؛ لینکشون `admin.shop.products.index` و `admin.shop.categories.index`.)

## ۱۳) رفتار «نیازمند بررسی»

سه حالت از روی خودِ داده‌ی سفارش و پرداخت‌ها تشخیص داده میشن و فقط یک ستون ذخیره میشه (`review_resolved_at`):

| حالت | شرط |
|---|---|
| پرداخت تکراری | بیش از یک پرداخت موفق برای سفارش (`order_paid_key` خالی) |
| پرداخت بعد از لغو | سفارش لغو شده ولی وضعیت پرداخت «پرداخت‌شده» |
| کمبود موجودی بعد از پرداخت | پرداخت‌شده، سفارش لغو/مرجوع نیست، ولی موجودی کم نشده |

ادمین بعد از رسیدگی (مثلاً بازگشت وجه از درگاه) «رسیدگی شد» رو می‌زنه. هر هشدار تازه روی همون سفارش دوباره آزادش می‌کنه.

