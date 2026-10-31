<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $unreadMessagesCount = Contact::where('is_read', false)->count();

        // کاربرانی که اطلاعات یا عکس پروفایلشون رو عوض کردن و منتظر بررسی‌ان
        $pendingUsersCount = User::where('profile_review_status', User::PROFILE_REVIEW_PENDING)->count();

        return view('admin.dashboard.index', compact('unreadMessagesCount', 'pendingUsersCount'));
    }
}
