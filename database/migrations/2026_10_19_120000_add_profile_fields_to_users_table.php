<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // متن کوتاه «درباره من» که زیر اسم کاربر توی نظرات نشون داده میشه
            $table->string('about', 200)->nullable()->after('phone');

            // برای اینکه ادمین بتونه کاربرهایی که اطلاعاتشون رو عوض کردن پیدا و بررسی کنه:
            // 0 = تغییری نداشته / بررسی شده، 1 = اطلاعات پروفایل (یا عکس) تغییر کرده و منتظر بررسیه.
            // ستون status عمداً دست نخورده: کاربرد فعلیش فعال/غیرفعال بودن حسابه.
            $table->unsignedTinyInteger('profile_review_status')->default(0)->after('status');
            $table->timestamp('profile_changed_at')->nullable()->after('profile_review_status');

            $table->index('profile_review_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['profile_review_status']);
            $table->dropColumn(['about', 'profile_review_status', 'profile_changed_at']);
        });
    }
};
