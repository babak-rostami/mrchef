<?php

namespace App\Services\comment;

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * لیست «نظرات من» داشبورد.
 *
 * - فقط نظرات خودِ کاربر ($user->comments())
 * - صفحه‌بندی واقعی توی دیتابیس (۲۰ تا در هر صفحه)، نه گرفتن همه و برش توی PHP
 * - Eager Loading برای مقصد نظر (commentable)، و برای پاسخ‌ها مقصدِ کامنت اصلی (parent.commentable)
 * - متن خروجی همیشه «متن ساده»ست (تگ‌ها حذف میشن) و توی Blade با {{ }} escape میشه
 */
class UserCommentService
{
    public const PER_PAGE = 20;

    public function paginate(User $user): LengthAwarePaginator
    {
        $constrainTarget = fn(MorphTo $morphTo) => $morphTo->constrain([
            Recipe::class => fn($query) => $query->select('id', 'title', 'slug', 'status'),
        ]);

        return $user->comments()
            ->select([
                'id', 'user_id', 'parent_id', 'commentable_id', 'commentable_type',
                'body', 'content', 'like_count', 'dislike_count', 'reply_count', 'created_at',
            ])
            ->with([
                'commentable' => $constrainTarget,
                'parent:id,commentable_id,commentable_type',
                'parent.commentable' => $constrainTarget,
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn(Comment $comment) => $this->present($comment));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Comment $comment): array
    {
        $isReply = $comment->parent_id !== null;

        // پاسخ‌ها commentable ندارن؛ مقصدشون همون مقصدِ کامنت اصلیه
        $target = $isReply ? $comment->parent?->commentable : $comment->commentable;

        return [
            'id' => $comment->id,
            'is_reply' => $isReply,
            // همون چیزی که توی سایت نشون داده میشه: نسخه‌ی ویرایش‌شده‌ی ادمین (content) یا متن خود کاربر
            'text' => $this->plainText($isReply ? null : $comment->content, $comment->body),
            'edited_by_admin' => ! $isReply && filled($comment->content),
            'created_at' => $comment->created_at,
            'likes' => (int) $comment->like_count,
            'dislikes' => (int) $comment->dislike_count,
            'replies' => (int) $comment->reply_count,
            'target_title' => $target instanceof Recipe ? $target->title : null,
            // رسپی منتشرنشده برای عموم ۴۰۴ میده؛ برای اون‌ها لینک نمی‌سازیم
            'target_url' => $target instanceof Recipe && (int) $target->status === Recipe::STATUS_PUBLISHED
                ? route('recipes.show', $target->slug)
                : null,
        ];
    }

    /**
     * content خروجی CKEditor (HTML) داره؛ اینجا به متن ساده تبدیل میشه تا هیچ تگ یا
     * اسکریپتی به صفحه نرسه. (باز هم توی Blade با {{ }} escape میشه.)
     */
    private function plainText(?string $html, string $fallback): string
    {
        $source = filled($html) ? $html : $fallback;

        $withBreaks = preg_replace('/<\/(p|div|li|h[1-6]|blockquote)>|<br\s*\/?>/i', ' ', $source);
        $text = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return Str::limit($text, 240);
    }
}
