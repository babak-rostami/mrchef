# معماری فروشگاه (فاز ۲ تا ۶)

اصل اصلی: **هر قانون، مقدار ثابت یا منطق مشترک فقط یک منبع دارد.** جدول زیر می‌گوید برای هر تغییر کجا باید رفت.

| می‌خوام... | فقط این‌جا رو عوض کن |
|---|---|
| وضعیت جدید برای سفارش اضافه کنم، یا قانون جابه‌جایی وضعیت‌ها / مراحل Timeline مشتری رو عوض کنم | `app/Enums/Shop/OrderStatus.php` |
| وضعیت پرداخت سفارش یا هر تلاش پرداخت | `OrderPaymentStatus.php` / `PaymentStatus.php` |
| درگاه پرداخت جدید | یک case توی `PaymentGateway.php` + کلاسی که `PaymentGatewayInterface` رو پیاده کنه + یک شاخه توی `PaymentGatewayFactory::make()` |
| وضعیت محصول / نوع ویژگی | `ProductStatus.php` / `AttributeType.php` |
| تنظیم جدید قابل‌مدیریت توسط ادمین | یک case توی `ShopSettingKey.php` (برچسب، نوع، پیش‌فرض همون‌جاست) |
| محدودیت آپلود تصویر، سقف تعداد هر قلم، مدت رزرو موجودی، شماره‌ی شروع سفارش، کوکی سبد | `config/shop.php` |
| Merchant ID و تنظیمات محیطی درگاه | `.env` ← `config/shop.php` (فقط همین‌جا `env()` خونده میشه) |
| فرمول قیمت نهایی، درصد تخفیف، هزینه ارسال | `app/Services/Shop/PricingService.php` |
| قوانین «قابل‌خرید بودن» و موجودی یک قلم سبد | `CartService::lineFor()` |
| رزرو / کسر / آزادسازی / تغییر دستی موجودی | `InventoryService` |
| تغییر وضعیت سفارش، ثبت ارسال، شماره رهگیری | `OrderStatusService` |
| ثبت سفارش از روی سبد | `OrderService::place()` |
| شروع پرداخت، Callback، Verify، پرداخت تکراری یا دیرهنگام | `PaymentService` |
| ارتباط با زرین‌پال (آدرس‌ها، پارامترها، کدهای پاسخ) | `app/Services/Shop/Payment/ZarinpalGateway.php` |
| تبدیل تومان ↔ ریال و نمایش مبلغ | `app/Support/Shop/Money.php` |
| الگوی موبایل، شماره رهگیری، کد پستی، سقف تعداد | `app/Support/Shop/ShopRules.php` |
| متن پیام‌های خطا و یادداشت‌های تاریخچه | `lang/fa/shop.php` |

## قراردادها

- **پول:** همه‌ی مبلغ‌ها «تومان» و عدد صحیح‌اند. ریال فقط داخل درگاه ساخته میشه (`Money::toRial`).
- **ویژگی‌ها و مقدارشون** (حجم، رنگ، بسته‌بندی، ...) داینامیک و توی دیتابیس‌اند، نه Enum.
- **DTO:** داده بین لایه‌ها با کلاس‌های `app/DTOs/Shop` جابه‌جا میشه (`CartLineData`، `CartSummaryData`، `OrderTotalsData`، `CheckoutData`، `ShipOrderData`، `SelectedOptionData`). یک قلم خرید هم برای نمایش سبد و هم برای ساخت آیتم سفارش از همون `CartLineData` میاد.
- **Controller** فقط Form Request + صدا زدن سرویس + پاسخ. هیچ منطق تجاری نداره.
- **خطای تجاری** = `ShopException` با پیام فارسی امن برای نمایش؛ کنترلر فقط `getMessage()` رو نشون میده.
- **اعلان‌ها** به رویدادهای `OrderPlaced` / `OrderStatusChanged` / `OrderTrackingUpdated` گوش میدن (بعد از commit)، پس خطای اعلان هیچ‌وقت ثبت سفارش یا تغییر وضعیت رو خراب نمی‌کنه.
- **موجودی:** قابل‌فروش = `stock − reserved`. همه‌ی شرط‌ها داخل خود UPDATE هستن (روی SQLite، MySQL و PostgreSQL یکسان کار می‌کنه).

## پرداخت

جریان: `start()` ردیف پرداخت «در انتظار» می‌سازه و رزرو موجودی رو تمدید می‌کنه، بعد درگاه رو صدا می‌زنه و آدرس هدایت مشتری رو برمی‌گردونه.
بازگشت مشتری: `complete(gateway, Authority, Status)`. فقط **بعد از Verify موفق درگاه** سفارش «پرداخت‌شده» میشه و موجودی کسر میشه.

- Callback تکراری یا هم‌زمان اثری نداره (قفل Cache برای هر پرداخت + قفل ردیف سفارش + `order_paid_key` یکتا در دیتابیس).
- تماس با درگاه بیرون از تراکنش دیتابیس انجام میشه؛ اگه درگاه جواب نده، پرداخت «در انتظار» می‌مونه و بعداً دوباره بررسی میشه.
- پرداختی که Callbackش نرسیده (مشتری بعد از پرداخت مرورگر رو بسته) با `shop:reconcile-payments` پیگیری میشه.
- سه حالتِ نیازمندِ بررسی دستی توی تاریخچه‌ی سفارش و لاگ (`critical`) ثبت میشن: پرداخت موفق تکراری، پرداخت بعد از لغو سفارش، و پرداخت موفق وقتی موجودی تموم شده.

آدرس Callback رو کنترلر با `route()` می‌سازه (مثلاً `/shop/payment/callback/{gateway}`) و به `start()` میده؛ سرویس هیچ وابستگی به روت‌ها نداره.

## Scheduler (لازم)

دو دستور زمان‌بندی‌شده توی `routes/console.php` تعریف شدن (لغو سفارش‌های پرداخت‌نشده‌ی منقضی و پیگیری پرداخت‌های بی‌Callback).
توی `docker-compose.yml` باید یک سرویس برای اجراشون اضافه بشه:

```yaml
  scheduler:
    <<: *queue-worker
    container_name: cooking-scheduler
    command: php artisan schedule:work
```

## `.env`

```
ZARINPAL_MERCHANT_ID=
ZARINPAL_SANDBOX=false
ZARINPAL_TIMEOUT=15
```

## اجرا

```
php artisan migrate
php artisan test --filter=Shop
```

## ویترین (فاز ۶)

| مسیر | کنترلر | توضیح |
|---|---|---|
| `GET /shop` و `/shop/category/{slug}` | `CatalogController` | لیست با جستجو، مرتب‌سازی (`ProductSort`) و صفحه‌بندی؛ فقط منتشرشده‌های قیمت‌دار، موجودها اول |
| `GET /shop/products/{slug}` | `CatalogController` | گالری، انتخابگر تنوع (`product.js`)، مشخصات، اسکیمای `Product`؛ ادمین پیش‌نویس رو هم می‌بینه |
| `/shop/cart*` | `CartController` | مهمان با کوکی، کاربر با حساب؛ قیمت هیچ‌وقت ذخیره نمیشه |
| `GET/POST /shop/checkout` | `CheckoutController` | مهمان دکمه‌ی ورود (مودال) می‌بینه؛ ثبت سفارش فقط برای کاربر، با توکن یک‌بارمصرف فرم |
| `POST /shop/payment/start/{order}` | `PaymentController` | شروع یا تکرار پرداخت (فقط مالک سفارش) |
| `GET /shop/payment/callback/{gateway}` | `PaymentController` | بازگشت از درگاه؛ بدون لاگین؛ همیشه Verify سمت سرور؛ حتی وقتی فروشگاه بسته‌ست کار می‌کنه |
| `GET /shop/payment/result/{order}` | `PaymentController` | نتیجه از روی وضعیت ذخیره‌شده (نه آدرس)؛ فقط مالک |
| `/dashboard/orders*` | `OrderController` | سفارش‌های من، timeline، کد رهگیری قابل کپی؛ یادداشت داخلی و تاریخچه هیچ‌وقت نشون داده نمیشه |

نکته‌ها:

- **سرویس‌ها:** همه‌ی کوئری‌های ویترین توی `CatalogService`؛ قیمت فقط از `PricingService`.
- **بسته بودن فروشگاه:** `EnsureShopEnabled` افزودن به سبد، تسویه‌حساب و شروع پرداخت رو می‌بنده؛ لیست، صفحه‌ی محصول،
  سبد (ویرایش/حذف)، callback و صفحه‌ی نتیجه باز می‌مونن.
- **ارسال دوباره‌ی فرم تسویه‌حساب:** `OrderService::findByToken` سفارشِ قبلاً ثبت‌شده رو پیدا می‌کنه و مشتری به صفحه‌ی همون سفارش
  میره (پرداخت تازه‌ای ساخته نمیشه).

## مدیریت سفارش‌ها (فاز ۷)

| مسیر (زیر `/admin_page/shop`) | توضیح |
|---|---|
| `GET orders` | لیست: جستجو (شماره، گیرنده، موبایل، کد رهگیری)، فیلتر وضعیت/پرداخت/نیازمند بررسی، صفحه‌بندی ۲۰تایی |
| `GET orders/{شماره}` | جزئیات: اقلام، پرداخت‌ها، تاریخچه، یادداشت‌ها، عملیات |
| `POST orders/{شماره}/status` | تغییر وضعیت (فقط `OrderStatus::adminSelectable`؛ ارسال از مسیر جدا) |
| `POST orders/{شماره}/ship` | ثبت ارسال با کد رهگیری اختیاری؛ «ارسال شده» نهاییه |
| `PUT orders/{شماره}/tracking` | تغییر یا حذف کد رهگیری بعد از ارسال |
| `POST orders/{شماره}/notes` | یادداشت داخلی (فقط ادمین، هیچ‌وقت به مشتری نمیرسه) |
| `POST orders/{شماره}/review` | «رسیدگی شد» برای سفارش‌های نیازمند بررسی |

- **بدون route model binding:** سفارش با شماره‌ی سفارش توی کنترلر پیدا میشه تا میدلور ادمین قبل از هر چیز اجرا بشه
  (مهمان وجود یا نبود سفارش رو نمی‌فهمه و تست `AdminWriteAccessTest` پروژه هم سالم می‌مونه).
- **ReviewReason:** هر حالت دو تعریف داره (`appliesTo` برای نشان، `applyTo` برای فیلتر) و `ReviewReasonTest` یکی‌بودنشون
  رو روی همه‌ی ترکیب‌های وضعیت تضمین می‌کنه.
- **جستجو:** `LIKE ... ESCAPE '!'` (روی SQLite، MySQL و PostgreSQL یکسان کار می‌کنه) و `LOWER()` برای حروف لاتین.

