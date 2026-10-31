<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\comment\UpdateRequest;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    /**
     * لیست نظرات. با ?user={id} فقط نظرات همون کاربر برمی‌گرده (یه where روی user_id)؛
     * «نظرات کاربر» توی مدیریت کاربران به همین صفحه لینک میشه، پس صفحه‌ی جدایی نداریم.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $query = Comment::with('user:id,name,username')->latest();
        $filterUser = null;

        $rawUser = $request->query('user');

        if ($rawUser !== null) {
            $filterUser = is_string($rawUser) && ctype_digit($rawUser)
                ? User::select('id', 'name', 'username')->find((int) $rawUser)
                : null;

            if (! $filterUser) {
                return redirect()->route('admin.comments.index')->with('error', 'کاربر موردنظر پیدا نشد.');
            }

            $query->where('user_id', $filterUser->id);
        }

        $comments = $query->get();

        return view('admin.comment.index', compact('comments', 'filterUser'));
    }

    public function edit(Comment $comment)
    {
        return view('admin.comment.edit', compact('comment'));
    }

    public function update(UpdateRequest $request, Comment $comment)
    {
        $data = $request->validated();

        // پاسخ‌ها اصلاً content ندارن (نگاه کن به CommentObserver و
        // admin/comment/edit.blade.php)؛ حتی اگه یه‌جوری توی درخواست
        // اومده باشه، برای یه پاسخ نادیده‌ش می‌گیریم.
        if ($comment->isReply()) {
            unset($data['content']);
        }

        $comment->update($data);

        return redirect()->route('admin.comments.index')->with('success', 'با موفقیت ویرایش شد');
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back()->with('success', 'نظر با موفقیت حذف شد');
    }
}
