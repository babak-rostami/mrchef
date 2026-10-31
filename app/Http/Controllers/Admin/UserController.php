<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\adminUser\UpdateRequest;
use App\Models\User;
use App\Services\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * مدیریت کاربران توی پنل ادمین. دسترسی: میدلور role:admin روی گروه روت‌ها +
 * can:manage روی خودِ گروه users (UserPolicy::manage).
 *
 * نظرات یه کاربر توی صفحه‌ی جدا نیست؛ لینک «نظرات کاربر» به
 * admin.comments.index?user={id} میره (همون صفحه‌ی مدیریت نظرات، با فیلتر کاربر).
 */
class UserController extends Controller
{
    public function __construct(private UserAdminService $users) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => $this->textFilter($request, 'q', 100),
            'review' => $this->choiceFilter($request, 'review', ['pending', 'reviewed']),
            'verified' => $this->choiceFilter($request, 'verified', ['verified', 'unverified']),
        ];

        return view('admin.user.index', [
            'users' => $this->users->paginate($filters),
            'filters' => $filters,
            'pendingCount' => $this->users->pendingCount(),
        ]);
    }

    public function show(User $user): View
    {
        $user->load('roles:id,name')->loadCount('comments');

        return view('admin.user.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $yes_no_options = [
            ['value' => 1, 'label' => 'تأییدشده'],
            ['value' => 0, 'label' => 'تأییدنشده'],
        ];

        $review_options = [
            ['value' => 0, 'label' => 'بررسی‌شده'],
            ['value' => 1, 'label' => 'در انتظار بررسی'],
        ];

        return view('admin.user.edit', compact('user', 'yes_no_options', 'review_options'));
    }

    public function update(UpdateRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->validated());

        return redirect()->route('admin.users.show', $user->id)->with('success', 'اطلاعات کاربر با موفقیت ذخیره شد.');
    }

    public function approve(User $user): RedirectResponse
    {
        if (! $this->users->approve($user)) {
            return redirect()->back()->with('info', 'این کاربر در صف بررسی نبود.');
        }

        return redirect()->back()->with('success', 'اطلاعات کاربر تأیید شد.');
    }

    public function destroyAvatar(User $user): RedirectResponse
    {
        if (! $this->users->removeAvatar($user)) {
            return redirect()->back()->with('info', 'این کاربر تصویر پروفایل نداشت.');
        }

        return redirect()->back()->with('success', 'تصویر پروفایل کاربر حذف شد.');
    }

    /** مقدار رشته‌ای فیلتر؛ آرایه یا مقدار غیرمنتظره نادیده گرفته میشه */
    private function textFilter(Request $request, string $key, int $maxLength): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
    }

    /** فقط مقدارهای مجاز؛ بقیه = بدون فیلتر */
    private function choiceFilter(Request $request, string $key, array $allowed): string
    {
        $value = $request->query($key);

        return is_string($value) && in_array($value, $allowed, true) ? $value : '';
    }
}
