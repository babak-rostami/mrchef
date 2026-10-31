<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UserMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if ($user) {
            return $next($request);
        }

        // درخواست AJAX (آپلود تصویر، ارسال ایمیل فعال‌سازی و ...) ریدایرکت نمی‌خواد؛
        // اگه ریدایرکت بشه axios صفحه‌ی خانه رو «موفق» می‌بینه. JS با ۴۰۱ پیام مناسب نشون میده.
        if ($request->expectsJson()) {
            return response()->json(['message' => 'برای ادامه وارد حساب کاربری خود شوید.'], 401);
        }

        return redirect()->route('home')->with('error', 'وارد حساب کاربری خود شوید');
    }
}
