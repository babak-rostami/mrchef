<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * کاتالوگ فروشگاه: دسته‌بندی، محصول، تصاویر، ویژگی‌ها و تنوع‌ها.
 *
 * قرارداد پول: همه‌ی مبلغ‌ها «تومان» و به‌صورت عدد صحیح (unsigned bigint) ذخیره میشن.
 * تبدیل به ریال فقط داخل ZarinpalGateway انجام میشه (×10).
 *
 * اسم ایندکس‌ها عمداً دستی داده شده تا از سقف ۶۳/۶۴ کاراکتر PostgreSQL/MySQL رد نشن.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ───────────── دسته‌بندی فروشگاه (جدا از دسته‌بندی رسپی‌ها) ─────────────
        Schema::create('shop_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('shop_categories')->nullOnDelete();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->string('title', 100);                    // H1 و عنوان صفحه
            $table->string('description', 320)->nullable();  // meta description
            $table->text('body')->nullable();                // متن سئوی صفحه (CKEditor)
            $table->string('image')->nullable();
            $table->unsignedTinyInteger('status')->default(1);   // 0 = غیرفعال، 1 = فعال
            $table->unsignedSmallInteger('priority')->default(0);
            $table->timestamps();

            $table->index(['status', 'priority'], 'shop_categories_status_priority_idx');
        });

        // ───────────── محصول ─────────────
        Schema::create('shop_products', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('slug', 120)->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();          // CKEditor (EDITOR_FIELDS)
            $table->unsignedTinyInteger('status')->default(0);    // 0 پیش‌نویس، 1 منتشرشده، 2 غیرفعال
            $table->boolean('has_variants')->default(false);

            // فقط برای محصول بدون تنوع (has_variants = false)؛ برای محصول دارای تنوع، قیمت و موجودی روی shop_variants است
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedBigInteger('sale_price')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('reserved')->default(0);      // رزرو موقت حین پرداخت؛ قابل‌فروش = stock - reserved
            $table->string('sku', 64)->nullable()->unique();

            // ستون‌های خلاصه برای لیست/مرتب‌سازی؛ فقط ProductSummary (سرویس) به‌روزشون می‌کنه
            $table->unsignedBigInteger('min_price')->nullable();          // ارزان‌ترین قیمت نهایی بین گزینه‌های فعال
            $table->unsignedBigInteger('min_regular_price')->nullable();  // قیمت اصلی همون گزینه (برای خط‌خوردن)
            $table->boolean('in_stock')->default(false);
            $table->unsignedInteger('sales_count')->default(0);

            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'shop_products_status_created_idx');
            $table->index(['status', 'min_price'], 'shop_products_status_price_idx');
            $table->index(['status', 'sales_count'], 'shop_products_status_sales_idx');
        });

        // یک محصول می‌تونه توی چند دسته باشه
        Schema::create('shop_category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained('shop_categories')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();

            $table->primary(['category_id', 'product_id']);
            $table->index('product_id');
        });

        // ───────────── تصاویر محصول ─────────────
        Schema::create('shop_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('image');                              // مسیر نسبی (ImageUploadService)؛ تامبنیل: name-thumb.webp
            $table->string('alt', 160)->nullable();
            $table->boolean('is_main')->default(false);           // فقط یکی برای هر محصول (ProductImageService)
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'is_main'], 'shop_product_images_main_idx');
            $table->index(['product_id', 'sort_order'], 'shop_product_images_sort_idx');
        });

        // ───────────── ویژگی‌ها (پویا) ─────────────
        Schema::create('shop_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->string('type', 12)->default('variant');       // variant = انتخابی، info = اطلاعاتی
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('shop_attributes')->cascadeOnDelete();
            $table->string('value', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['attribute_id', 'value'], 'shop_attribute_values_unique');
        });

        // ویژگی‌های «اطلاعاتی» یک محصول: یک ردیف برای هر ویژگی (attribute_value_id یا value_text).
        // ویژگی‌های «انتخابی» اینجا ذخیره نمیشن؛ از روی shop_variants و shop_variant_values خونده میشن.
        Schema::create('shop_product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('shop_attributes')->cascadeOnDelete();
            $table->foreignId('attribute_value_id')->nullable()->constrained('shop_attribute_values')->cascadeOnDelete();
            $table->string('value_text')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'attribute_id', 'attribute_value_id'], 'shop_product_attributes_unique');
            $table->index(['product_id', 'attribute_id'], 'shop_product_attributes_lookup_idx');
        });

        // ───────────── تنوع‌ها ─────────────
        Schema::create('shop_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('image_id')->nullable()->constrained('shop_product_images')->nullOnDelete();

            // کلید قطعی ترکیب (مثلاً "1:3-2:7" = جفت‌های attribute:value مرتب‌شده)؛ ترکیب تکراری رو توی خود دیتابیس رد می‌کنه
            $table->string('combination_key', 120);
            $table->string('sku', 64)->nullable()->unique();

            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('sale_price')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'combination_key'], 'shop_variants_combination_unique');
            $table->index(['product_id', 'is_active'], 'shop_variants_product_active_idx');
        });

        Schema::create('shop_variant_values', function (Blueprint $table) {
            $table->foreignId('variant_id')->constrained('shop_variants')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('shop_attributes')->restrictOnDelete();
            $table->foreignId('attribute_value_id')->constrained('shop_attribute_values')->restrictOnDelete();

            // هر تنوع برای هر ویژگی دقیقاً یک مقدار داره
            $table->primary(['variant_id', 'attribute_id']);
            $table->index('attribute_value_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_variant_values');
        Schema::dropIfExists('shop_variants');
        Schema::dropIfExists('shop_product_attributes');
        Schema::dropIfExists('shop_attribute_values');
        Schema::dropIfExists('shop_attributes');
        Schema::dropIfExists('shop_product_images');
        Schema::dropIfExists('shop_category_product');
        Schema::dropIfExists('shop_products');
        Schema::dropIfExists('shop_categories');
    }
};
