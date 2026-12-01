<?php

namespace App\Services\Messenger;

use App\Models\Comment;
use App\Models\Contact;
use App\Models\Recipe;
use App\Models\User;
use App\Notifications\MessengerNotification;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * نقطه‌ی مرکزی همه‌ی اعلان‌های سایت. هر اتفاقِ قابل‌اطلاع یک متد داره و هر جای پروژه
 * که اون اتفاق می‌افته فقط همون یک متد صدا زده میشه (نگاه کن به CommentService، ContactController و ...).
 *
 * قواعد مشترک:
 *  - ارسال همیشه Queue-based و برای همه‌ی پیام‌رسان‌های متصل‌شده‌ی گیرنده است
 *    (کاربری که هیچ حسابی متصل نکرده اصلاً Job نمی‌گیره)
 *  - هیچ متدی exception بیرون نمیده: شکست اعلان (حتی خرابی Queue/Cache) فقط گزارش میشه
 *    و عملیات اصلی سایت هیچ‌وقت به‌خاطرش شکست نمی‌خوره
 *  - جلوگیری از تکرار: هر اعلان یک کلید یکتا (رویداد + گیرنده) داره و فقط یک‌بار صف میشه
 *  - کسی که خودش کار رو انجام داده (نظر داده، پاسخ داده، ادمینی که ویرایش کرده) اعلان نمی‌گیره
 *
 * متن پیام‌ها: lang/fa/messenger.php
 */
class SiteNotifier
{
    // ───────────────────────── نظرات ─────────────────────────

    /**
     * یک کامنت اصلی تازه ثبت شد → ادمین‌ها.
     */
    public function commentPosted(Comment $comment): void
    {
        $this->safely(function () use ($comment) {
            $target = $this->target($comment);

            if (! $target) {
                return;
            }

            $comment->loadMissing('user');

            $this->toAdmins('comment.admin_new', [
                'name' => (string) $comment->user?->name,
                'title' => $target['title'],
                'excerpt' => $this->excerpt($comment->body),
                'url' => $target['url'],
                'admin_url' => route('admin.comments.edit', $comment->id),
            ], "comment.admin_new:{$comment->id}", except: [$comment->user_id]);
        });
    }

    /**
     * یک پاسخ تازه ثبت شد → صاحب کامنت/پاسخی که بهش جواب داده شده + ادمین‌ها.
     * ($repliedTo خودِ کامنت یا پاسخیه که کاربر روش «پاسخ» زده.)
     */
    public function replyPosted(Comment $reply, Comment $repliedTo): void
    {
        $this->safely(function () use ($reply, $repliedTo) {
            $root = $this->rootOf($reply);
            $target = $root ? $this->target($root) : null;

            if (! $target) {
                return;
            }

            $reply->loadMissing('user');
            $repliedTo->loadMissing('user');

            $data = [
                'name' => (string) $reply->user?->name,
                'title' => $target['title'],
                'url' => $target['url'],
            ];

            if ((int) $repliedTo->user_id !== (int) $reply->user_id) {
                $this->toUser($repliedTo->user, 'comment.reply_received', $data, "comment.reply:{$reply->id}");
            }

            // ادمینی که همین الان به‌عنوان صاحب کامنت اعلان گرفته، اعلان دوم نمی‌گیره
            $this->toAdmins('comment.admin_new_reply', $data + [
                'excerpt' => $this->excerpt($reply->body),
                'admin_url' => route('admin.comments.edit', $reply->id),
            ], "comment.admin_reply:{$reply->id}", except: [$reply->user_id, $repliedTo->user_id]);
        });
    }

    // ───────────────────────── تماس با ما ─────────────────────────

    public function contactReceived(Contact $contact): void
    {
        $this->safely(function () use ($contact) {
            $this->toAdmins('contact.admin_new', [
                'name' => (string) $contact->name,
                'excerpt' => $this->excerpt($contact->body, 300),
                'url' => route('admin.messages.index'),
            ], "contact:{$contact->id}");
        });
    }

    // ───────────────────────── کاربران ─────────────────────────

    public function userRegistered(User $user): void
    {
        $this->safely(function () use ($user) {
            $this->toAdmins('user.admin_registered', [
                'name' => (string) $user->name,
                'username' => '@' . $user->username,
                'url' => route('admin.users.show', $user->id),
            ], "user.registered:{$user->id}", except: [$user->getKey()]);
        });
    }

    /**
     * کاربر اطلاعات یا عکس پروفایلش رو تغییر داد و وارد صف بررسی شد → ادمین‌ها.
     * فقط لحظه‌ی «ورود به صف» صدا زده میشه، نه با هر ویرایش بعدیِ کاربری که از قبل توی صفه.
     */
    public function profileAwaitingReview(User $user): void
    {
        $this->safely(function () use ($user) {
            $stamp = $user->profile_changed_at?->getTimestamp() ?? $this->minute();

            $this->toAdmins('profile.admin_pending', [
                'name' => (string) $user->name,
                'url' => route('admin.users.show', $user->id),
            ], "profile.pending:{$user->id}:{$stamp}", except: [$user->getKey()]);
        });
    }

    // ───────────────────────── داخلی ─────────────────────────

    /**
     * ارسال به یک کاربر. اگه هیچ حسابی متصل نکرده، اصلاً کاری نمی‌کنه.
     *
     * @param  array<string, mixed>  $data
     */
    private function toUser(?User $user, string $template, array $data, string $dedupeKey): void
    {
        if (! $user || ! $user->messengerAccounts()->exists()) {
            return;
        }

        $key = "{$dedupeKey}:user:{$user->getKey()}";

        if (! $this->claim($key)) {
            return;
        }

        try {
            $user->notify(new MessengerNotification($template, $data));
        } catch (Throwable $e) {
            // صف‌شدن شکست خورد: کلید رو آزاد می‌کنیم تا رویداد بعدیِ مشابه دوباره امکان ارسال داشته باشه
            Cache::forget($this->cacheKey($key));

            throw $e;
        }
    }

    /**
     * ارسال به همه‌ی ادمین‌هایی که حداقل یک پیام‌رسان متصل دارن.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, int|null>  $except  شناسه‌ی کاربرانی که نباید اعلان بگیرن (مثلاً خودِ عامل)
     */
    private function toAdmins(string $template, array $data, string $dedupeKey, array $except = []): void
    {
        $except = array_values(array_filter($except));

        $admins = User::query()
            ->whereHas('roles', fn($query) => $query->where('name', 'admin'))
            ->whereHas('messengerAccounts')
            ->when($except !== [], fn($query) => $query->whereNotIn('id', $except))
            ->get();

        foreach ($admins as $admin) {
            // شکست ارسال برای یک ادمین نباید بقیه رو متوقف کنه
            $this->safely(fn() => $this->toUser($admin, $template, $data, $dedupeKey));
        }
    }

    private function safely(Closure $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** فقط اولین فراخوانیِ هر کلید true میشه (اتمیک روی Redis/Database) */
    private function claim(string $key): bool
    {
        try {
            return Cache::add($this->cacheKey($key), true, now()->addDay());
        } catch (Throwable) {
            // خرابیِ Cache نباید اعلان رو از بین ببره
            return true;
        }
    }

    private function cacheKey(string $key): string
    {
        return 'messenger:dedupe:' . sha1($key);
    }

    /** برای رویدادهایی که شناسه‌ی یکتا ندارن: درخواست تکراری توی همون دقیقه یک بار حساب میشه */
    private function minute(): int
    {
        return intdiv(now()->getTimestamp(), 60);
    }

    /** پاسخ‌ها زیر کامنت اصلی هستن (ساختار مسطح)؛ ریشه‌ی هر کامنت/پاسخ */
    private function rootOf(Comment $comment): ?Comment
    {
        return $comment->parent_id ? Comment::query()->find($comment->parent_id) : $comment;
    }

    /**
     * صفحه‌ای که کامنتِ اصلی روش ثبت شده. برای commentable جدید (مثلاً محصول) فقط یه شاخه به match اضافه کن.
     *
     * @return array{title: string, url: string, page_url: string}|null
     */
    private function target(Comment $root): ?array
    {
        $commentable = $root->commentable;

        return match (true) {
            $commentable instanceof Recipe => [
                'title' => (string) $commentable->title,
                'url' => route('recipes.show', $commentable->slug) . '#comment-box-' . $root->id,
                'page_url' => route('recipes.show', $commentable->slug),
            ],
            default => null,
        };
    }

    /** خلاصه‌ی متن ساده (بدون تگ، فاصله‌های اضافه و بیش از حد طولانی) */
    private function excerpt(?string $text, int $limit = 120): string
    {
        $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        return Str::limit($plain, $limit);
    }
}
