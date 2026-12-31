<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ───────────── پرداخت‌ها (هر تلاش پرداخت = یک ردیف) ─────────────
        Schema::create('shop_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();

            $table->string('gateway', 30);                       // zarinpal | ...
            $table->string('status', 20)->default('pending');    // App\Enums\Shop\PaymentStatus: pending | paid | failed
            $table->unsignedBigInteger('amount');                // تومان (تبدیل به ریال فقط توی خود درگاه)

            $table->string('authority', 64)->nullable();         // شناسه‌ای که درگاه موقع درخواست میده
            $table->string('ref_id', 64)->nullable();            // کد پیگیری پرداخت (بعد از Verify)
            $table->string('card_pan', 32)->nullable();          // شماره کارت ماسک‌شده‌ی درگاه
            $table->smallInteger('gateway_code')->nullable();    // آخرین کد پاسخ درگاه (می‌تونه منفی باشه)
            $table->string('error_message')->nullable();
            $table->json('meta')->nullable();                    // فقط داده‌ی غیرمحرمانه

            // وقتی پرداخت موفق ثبت میشه = order_id. چون unique ئه، خودِ دیتابیس تضمین می‌کنه
            // برای یک سفارش بیشتر از یک پرداخت موفق ثبت نمیشه (حتی با Callback هم‌زمان)
            $table->unsignedBigInteger('order_paid_key')->nullable()->unique();

            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'authority'], 'shop_payments_authority_unique');
            $table->unique(['gateway', 'ref_id'], 'shop_payments_ref_unique');
            $table->index(['order_id', 'status'], 'shop_payments_order_status_idx');
        });

        // ───────────── تاریخچه‌ی موجودی ─────────────
        Schema::create('shop_inventory_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('shop_variants')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('shop_orders')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();  // null = سیستم

            // adjustment | order_paid | order_cancelled  (App\Enums\Shop\InventoryChangeType)
            $table->string('type', 20);
            $table->integer('quantity_change');                  // مثبت = افزایش، منفی = کاهش
            $table->unsignedInteger('stock_after');
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'variant_id', 'created_at'], 'shop_inventory_logs_item_idx');
            $table->index('order_id');
        });

        // ───────────── تنظیمات فروشگاه (key/value) ─────────────
        Schema::create('shop_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_settings');
        Schema::dropIfExists('shop_inventory_logs');
        Schema::dropIfExists('shop_payments');
    }
};
