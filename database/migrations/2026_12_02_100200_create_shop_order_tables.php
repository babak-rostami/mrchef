<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سفارش‌ها. هر چیزی که مشتری موقع خرید دیده (قیمت، عنوان، تصویر، آدرس، گیرنده، هزینه‌ی ارسال)
 * توی خود سفارش snapshot میشه؛ پس تغییر بعدیِ محصول، تنظیمات یا آدرس کاربر سفارش قبلی رو عوض نمیکنه.
 *
 * رابطه‌ی مبلغ‌ها (تومان):
 *   subtotal       = مجموع «قیمت اصلی × تعداد»
 *   discount_total = مجموع «(قیمت اصلی − قیمت نهایی) × تعداد»
 *   total          = subtotal − discount_total + shipping_cost   (مبلغ قابل‌پرداخت)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();

            // بعد از insert توی همون تراکنش = 1000 + id (شماره‌ی قابل‌نمایش به مشتری)
            $table->unsignedBigInteger('order_number')->nullable()->unique();
            // جلوگیری از ثبت چندباره (دابل‌کلیک / رفرش فرم): هر فرم تسویه یک توکن یکتا داره
            $table->string('checkout_token', 64)->nullable()->unique();

            // سفارشِ بدون کاربر وجود نداره؛ حذف کاربرِ دارای سفارش مجاز نیست (تاریخچه‌ی مالی)
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            // وضعیت‌ها (مقدارهای مجاز: App\Enums\Shop\OrderStatus / OrderPaymentStatus)
            $table->string('status', 20)->default('pending');
            $table->string('payment_status', 20)->default('unpaid');

            // snapshot گیرنده
            $table->string('recipient_name', 100);
            $table->string('recipient_mobile', 20);
            $table->text('address');
            $table->string('postal_code', 10)->nullable();
            $table->text('customer_note')->nullable();

            // snapshot مبلغ‌ها
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('total');

            // وضعیت موجودی این سفارش: none | reserved | deducted | released
            // فقط زیر قفل ردیف سفارش عوض میشه؛ همین ستون جلوی کسر/آزادسازی دوباره رو میگیره
            $table->string('stock_state', 12)->default('none');
            $table->timestamp('reserved_until')->nullable();

            $table->string('tracking_code', 64)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'shop_orders_user_created_idx');
            $table->index(['status', 'created_at'], 'shop_orders_status_created_idx');
            $table->index('payment_status', 'shop_orders_payment_status_idx');
            $table->index(['stock_state', 'reserved_until'], 'shop_orders_reservation_idx');
        });

        Schema::create('shop_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();

            // مرجع زنده فقط برای لینک/آمار؛ حذف محصول سفارش رو خراب نمیکنه
            $table->foreignId('product_id')->nullable()->constrained('shop_products')->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('shop_variants')->nullOnDelete();

            // snapshot
            $table->string('product_title', 120);
            $table->string('variant_title', 255)->nullable();   // مثلاً «۱ لیتر / شیشه‌ای»
            $table->json('variant_values')->nullable();         // [{"attribute":"حجم","value":"۱ لیتر"}, ...]
            $table->string('sku', 64)->nullable();
            $table->string('image')->nullable();                // مسیر نسبی عکس زمان خرید

            $table->unsignedBigInteger('unit_regular_price');   // قیمت اصلی هر واحد
            $table->unsignedBigInteger('unit_price');           // قیمت نهایی هر واحد (بعد از تخفیف)
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('line_total');           // unit_price × quantity
            $table->timestamps();

            $table->index('order_id');
            $table->index('product_id');
        });

        // تاریخچه‌ی تغییر وضعیت سفارش (چه کسی، کی، از چه وضعیتی به چه وضعیتی). user_id = null یعنی سیستم/درگاه
        Schema::create('shop_order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at'], 'shop_order_histories_order_idx');
        });

        // یادداشت داخلی ادمین؛ هیچ‌وقت به مشتری نشون داده نمیشه
        Schema::create('shop_order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_order_notes');
        Schema::dropIfExists('shop_order_status_histories');
        Schema::dropIfExists('shop_order_items');
        Schema::dropIfExists('shop_orders');
    }
};
