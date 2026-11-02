<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Course;
use App\Models\Question;
use App\Models\ExamResult;
use Illuminate\Http\Request;
use App\Models\AssignmentSubmission;
use Illuminate\Support\Facades\Auth;

/**
 * عزل المدرسين: كل مدرس يشوف ويدير المحتوى بتاعه بس.
 * - admin: كل الصلاحيات
 * - teacher: المحتوى اللي teacher_id بتاعه فقط
 * - student: محتوى صفه من المدرسين المسجل معاهم، والحصة بعد سداد فاتورة شهرها
 * - parent: محتوى أبنائه فقط
 */
class EnsureOwnsContent
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('admin')->user();

        if (!$user || $user->type === 'admin') {
            return $next($request);
        }

        $model = $request->route('video')
            ?? $request->route('course')
            ?? $request->route('assignment')
            ?? $request->route('exam')
            ?? $request->route('question')
            ?? $request->route('submission')
            ?? $request->route('result');

        // index/create/store: مفيش موديل — الفلترة في الـ Repository
        if (!$model) {
            return $next($request);
        }

        $content = match (true) {
            $model instanceof Question => $model->exam,
            $model instanceof AssignmentSubmission => $model->assignment,
            $model instanceof ExamResult => $model->exam,
            default => $model,
        };

        // حصة مقفولة بالدفع: نودّيه يسدد بدل صفحة 403
        if ($user->type === 'student' && $content instanceof Course && $content->isLockedFor($user)
            && ! $request->expectsJson() && $request->isMethod('get')) {
            return redirect()->route('admin.payments.index')->with('error_message', __('سدد فاتورة الشهر عشان تفتح الحصة'));
        }

        abort_unless($user->canAccessContent($content), 403, __('غير مصرح لك'));

        return $next($request);
    }
}
