<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ولي الأمر يفتح بيانات أبنائه بس: أي صفحة برا القائمة دي ممنوعة عليه،
 * والمحتوى نفسه بيتفلتر بأبنائه في canAccessContent / limitToChildrenContent.
 */
class LimitParentAccess
{
    protected const ALLOWED = [
        'admin.index',
        'admin.admins.profile-info', 'admin.admins.update-profile-*', 'admin.admins.change-mode', 'admin.change-language',
        'admin.notifications.*', 'admin.save-token',
        'admin.payments.index', 'admin.payments.coupon', 'admin.onlinepay.*',
        'admin.certificates.*', 'admin.analytics.parent',
        'admin.courses.index', 'admin.courses.show', 'admin.courses.calendar', 'admin.courses.events',
        'admin.videos.index', 'admin.videos.show',
        'admin.assignments.index', 'admin.assignments.show',
        'admin.exams.index', 'admin.exams.show',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('admin')->user()?->type === 'parent') {
            abort_unless($request->routeIs(...self::ALLOWED), 403, __('غير مصرح لك'));
        }

        return $next($request);
    }
}
