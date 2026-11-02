<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * الحسابات المنشأة بكلمة مرور افتراضية لازم تغيّرها قبل استخدام الداشبورد.
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('admin')->user();

        if (! $user || ! $user->must_change_password
            || $request->routeIs('admin.admins.profile-info', 'admin.admins.update-profile-password', 'admin.change-language')) {
            return $next($request);
        }

        $message = __('غيّر كلمة المرور الافتراضية للمتابعة');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('admin.admins.profile-info')->with('error_message', $message);
    }
}
