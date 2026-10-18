<?php

namespace App\Observers;

use App\Models\Comment;
use App\Services\Editor\EditorService;
use App\Services\ImageUploadService;

class CommentObserver
{
    public function __construct(private EditorService $editorService, private ImageUploadService $images) {}

    /**
     * عمداً created() نداریم: کامنت‌ها همیشه با content خالی ساخته میشن
     * (ثبت اولیه‌ی کاربر، نه ویرایش ادمین).
     */
    public function updated(Comment $comment): void
    {
        // پاسخ‌ها اصلاً ادیتور ندارن (فقط body ساده، طبق تصمیم پروژه)
        if ($comment->isReply()) {
            return;
        }

        // هر وقت content تغییر کرد sync می‌کنیم، چه پر بشه چه خالی. قبلاً فقط وقتی
        // content پر بود sync میشد، پس با خالی کردن ادیتور، عکس‌های قبلی روی
        // دیسک و دیتابیس یتیم می‌موندن.
        if ($comment->wasChanged('content')) {
            $this->editorService->sync($comment, 'content');
        }
    }

    public function deleting(Comment $comment): void
    {
        foreach ($comment->editorImages as $editorImage) {
            $this->images->delete($editorImage->image_path);
            $editorImage->delete();
        }

        // توجه: اگه این کامنت پاسخ هم داشته باشه، پاسخ‌ها با cascade
        // دیتابیسی حذف میشن (نه از طریق Eloquent)، پس این observer
        // براشون اجرا نمیشه. چون پاسخ‌ها اصلاً content/عکس ندارن
        // (طبق تصمیم این refactor)، این موضوع دیگه مشکلی ایجاد نمی‌کنه.
    }

    /**
     * بعد از حذف یک پاسخ، reply_count کامنت اصلی رو با تعداد واقعیِ پاسخ‌های
     * باقی‌مونده هماهنگ می‌کنیم (دکمه‌ی «مشاهده N پاسخ» از همین عدد میاد).
     *
     * عمداً «کم کردن یکی» نیست و دوباره می‌شماریم: حذف یک پاسخ ممکنه با
     * cascade دیتابیس (ستون reply_id) پاسخ‌های دیگه‌ای که بهش جواب داده بودن
     * رو هم ببره. وقتی خودِ کامنت اصلی حذف میشه این متد برای پاسخ‌هاش اجرا
     * نمیشه (cascade دیتابیسه)، که مشکلی نیست چون والد دیگه وجود نداره.
     */
    public function deleted(Comment $comment): void
    {
        if (! $comment->isReply()) {
            return;
        }

        $parentId = $comment->parent_id;
        $remainingReplies = Comment::where('parent_id', $parentId)->count();

        // toBase(): بدون دست زدن به updated_at و بدون ایجاد ایونت‌های مدل
        Comment::whereKey($parentId)->toBase()->update(['reply_count' => $remainingReplies]);
    }
}
