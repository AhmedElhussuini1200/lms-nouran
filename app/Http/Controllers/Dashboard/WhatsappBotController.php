<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;


// استقبال الواجبات عبر واتساب: يطابق رقم الهاتف مع طالب ثم يسجّل تسليمة
class WhatsappBotController extends Controller
{
    // webhook من البوابة (بدون auth — يتحقق بمفتاح البوابة)
    public function inbound(Request $request, WhatsappService $whatsapp)
    {
        // المفتاح إلزامي في كل البيئات؛ الاستثناء الوحيد: local بدون مفتاح مضبوط (تجارب)
        $key = (string) config('services.whatsapp.gateway_key');
        if ($key === '') {
            abort_unless(app()->isLocal(), 401);
        } else {
            abort_unless(hash_equals($key, (string) $request->header('x-api-key')), 401);
        }

        $request->validate([
            'phone' => ['required', 'string'],
            'text' => ['nullable', 'string'],
            'media_url' => ['nullable', 'url:http,https'],
            'assignment_id' => ['nullable', 'integer'],
        ]);

        $phone = ltrim(preg_replace('/\D/', '', $request->phone), '0');
        $student = Admin::where('type', 'student')
            ->where(function ($q) use ($phone, $request) {
                $q->where('phone', 'like', "%{$phone}%")->orWhere('phone', $request->phone);
            })->first();

        if (! $student) {
            return response()->json(['ok' => false, 'error' => 'student_not_found'], 404);
        }

        // الواجب لازم يكون من صف الطالب حتى لو اتبعت رقمه صريح
        $assignment = Assignment::where('grade', $student->grade)
            ->when($request->assignment_id, fn ($q) => $q->whereKey($request->assignment_id))
            ->latest()->first();

        if (! $assignment) {
            return response()->json(['ok' => false, 'error' => 'no_assignment'], 422);
        }

        $filePath = null;
        if ($request->media_url) {
            try {
                $media = Http::timeout(15)->get($request->media_url);
                if ($media->successful() && str_starts_with((string) $media->header('Content-Type'), 'image/') && strlen($media->body()) <= 8 * 1024 * 1024) {
                    $filePath = 'whatsapp_hw/' . $student->id . '_' . time() . '.jpg';
                    Storage::disk('public')->put($filePath, $media->body());
                }
            } catch (\Throwable) {
            }
        }

        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            ['submission_text' => $request->text ?? '', 'file_path' => $filePath ?? '', 'submitted_at' => now(), 'source' => 'whatsapp']
        );

        notifyAdmin($assignment->teacher_id, __('تسليمة واتساب جديدة'), $student->name . ' - ' . $assignment->title, 'success', route('admin.assignments.show', $assignment->id));
        $whatsapp->send($request->phone, __('تم استلام واجبك بنجاح') . ' ✅ - ' . $assignment->title, '', $student->id);

        return response()->json(['ok' => true, 'submission_id' => $submission->id]);
    }
}
