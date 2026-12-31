<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سبد خرید (مهمان و کاربر).
 *
 * - مهمان: ردیف با token (کوکی بلندمدت)، user_id = null
 * - کاربر: یک سبد برای هر کاربر (unique user_id)
 * - بعد از ورود، سبد مهمان با سبد کاربر ادغام میشه (Listener روی رویداد Login)
 * - قیمت و موجودی هیچ‌وقت توی سبد ذخیره نمیشن؛ همیشه لحظه‌ی نمایش/تسویه از دیتابیس خونده میشن
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('token', 64)->nullable()->unique();
            $table->timestamps();

            $table->index('updated_at'); // پاک‌سازی سبدهای مهمانِ قدیمی
        });

        Schema::create('shop_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('shop_carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('shop_variants')->cascadeOnDelete();

            // "p{product}-v{variant|0}"؛ چون NULL توی unique ایندکس یکتا حساب نمیشه، ادغام اقلام یکسان با این کلید تضمین میشه
            $table->string('line_key', 40);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['cart_id', 'line_key'], 'shop_cart_items_line_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_cart_items');
        Schema::dropIfExists('shop_carts');
    }
};
