<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * توکن‌های اتصال حساب:
     * - برای هر کاربر و هر پیام‌رسان فقط یک ردیف وجود دارد.
     * - توکن به‌صورت رمزنگاری‌شده ذخیره می‌شود تا لینک قبلی قابل نمایش مجدد باشد.
     * - جست‌وجوی توکن در Webhook از طریق token_hash انجام می‌شود.
     */
    public function up(): void
    {
        Schema::create('messenger_link_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('provider', 20);

            // توکن اصلی به‌صورت رمزنگاری‌شده
            $table->text('token')->nullable();

            // هش توکن برای جست‌وجوی امن در Webhook
            $table->char('token_hash', 64)->unique();

            $table->timestamp('expires_at');

            $table->timestamps();

            // هر کاربر برای هر پیام‌رسان فقط یک توکن دارد
            $table->unique(['user_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_link_tokens');
    }
};
