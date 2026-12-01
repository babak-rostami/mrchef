<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * حساب‌های پیام‌رسانِ متصل‌شده‌ی کاربران (تلگرام / بله).
     *
     * - هر کاربر برای هر پیام‌رسان فقط یک حساب دارد (unique user_id + provider)
     * - هر حساب پیام‌رسان فقط به یک کاربر سایت وصل می‌شود (unique provider + chat_id)
     *   این دو قید توی خود دیتابیس هستن، پس حتی با Race Condition هم نقض نمیشن.
     */
    public function up(): void
    {
        Schema::create('messenger_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('chat_id', 64);
            $table->string('username', 64)->nullable();
            $table->timestamp('linked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'provider']);
            $table->unique(['provider', 'chat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_accounts');
    }
};
