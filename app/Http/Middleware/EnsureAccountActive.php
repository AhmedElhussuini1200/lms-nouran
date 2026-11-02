<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * الحظر يسري فوراً: الجلسة المفتوحة تتقفل، وتوكن الموبايل يتمسح.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('sanctum') ?? Auth::guard('admin')->user();

        if (! $user || ! $user->is_blocked) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            $user->currentAccessToken()?->delete();

            return response()->json(['message' => __('Your account has been banned by the administration')], 403);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login-form')->with('error_message', __('Your account has been banned by the administration'));
    }
}
