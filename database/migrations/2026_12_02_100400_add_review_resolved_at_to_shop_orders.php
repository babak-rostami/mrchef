<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «بررسی دستی انجام شد»: سه حالتِ نیازمند بررسی (پرداخت تکراری، پرداخت بعد از لغو، کمبود موجودی بعد از پرداخت)
     * از روی خودِ داده‌ی سفارش تشخیص داده میشن و تا وقتی شرطشون برقراره پا برجان. ادمین بعد از رسیدگی (مثلاً
     * بازگشت وجه) این زمان رو ثبت می‌کنه تا سفارش از صف بررسی بیرون بره؛ با هر هشدار تازه دوباره null میشه.
     */
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->timestamp('review_resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropColumn('review_resolved_at');
        });
    }
};
