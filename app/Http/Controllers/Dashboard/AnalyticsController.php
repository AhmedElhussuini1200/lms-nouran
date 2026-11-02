<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\Payment;
use App\Services\WhatsappService;
use Illuminate\Http\Request;

// التحليلات: الطلاب المتعثرون + تقرير ولي الأمر الشهري
class AnalyticsController extends Controller
{
    public function atRisk(Request $request)
    {
        abort_unless(in_array(auth('admin')->user()->type, ['admin', 'teacher']), 403);
        $students = $this->computeRisk();

        return view('dashboard.analytics.at-risk', compact('students'));
    }

    // تنبيه أولياء أمور المتعثرين واتساب
    public function alertParents(Request $request, WhatsappService $whatsapp)
    {
        abort_unless(auth('admin')->user()->type === 'admin', 403);
        $sent = 0;
        foreach ($this->computeRisk()->where('risk', 'high') as $s) {
            foreach ($s->parents ?? [] as $parent) {
                $whatsapp->send(
                    $parent->phone ?? '',
                    __('تنبيه: مستوى') . ' ' . $s->name . ' ' . __('يحتاج متابعة — متوسط الدرجات') . ': ' . round($s->avg, 1) . ' — ' . __('الغياب') . ': ' . $s->absences,
                    $parent->whatsapp_key ?? '', $parent->id
                );
                $sent++;
            }
        }

        return back()->with('success', __('تم إرسال تنبيهات لعدد') . ': ' . $sent);
    }

    // تقرير ولي الأمر PDF (درجات + حضور + مدفوعات)
    public function parentReport(Admin $student)
    {
        $user = auth('admin')->user();
        abort_unless($user->type === 'admin'
            || ($user->type === 'teacher' && $user->enrolledStudents()->where('admins.id', $student->id)->exists())
            || ($user->type === 'parent' && $user->students()->where('admins.id', $student->id)->exists())
            || ($user->type === 'student' && $user->id === $student->id), 403);

        // المدرس يشوف اللي يخصه من بيانات الطالب بس
        $teacherId = $user->type === 'teacher' ? $user->id : null;
        $results = ExamResult::with('exam:id,title')->where('student_id', $student->id)
            ->when($teacherId, fn ($q) => $q->whereHas('exam', fn ($e) => $e->where('teacher_id', $teacherId)))
            ->latest()->limit(20)->get();
        $absences = Attendance::where('student_id', $student->id)->where('status', 'absent')
            ->when($teacherId, fn ($q) => $q->whereHas('course', fn ($c) => $c->where('teacher_id', $teacherId)))
            ->count();
        $payments = Payment::where('student_id', $student->id)
            ->when($teacherId, fn ($q) => $q->where('teacher_id', $teacherId))
            ->latest()->limit(12)->get();

        $html = view('dashboard.analytics.parent-report-pdf', compact('student', 'results', 'absences', 'payments'))->render();
        $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans']);
        $mpdf->SetDirectionality('rtl');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=parent-report-{$student->id}.pdf",
        ]);
    }

    protected function computeRisk()
    {
        $user = auth('admin')->user();
        $teacherId = $user->type === 'teacher' ? $user->id : null;

        $students = Admin::where('type', 'student')
            ->when($teacherId, fn ($q) => $q->whereIn('id', $user->enrolledStudents()->pluck('admins.id')))
            ->with('parents')->get();

        $averages = ExamResult::whereIn('student_id', $students->pluck('id'))
            ->when($teacherId, fn ($q) => $q->whereHas('exam', fn ($e) => $e->where('teacher_id', $teacherId)))
            ->selectRaw('student_id, AVG(marks_obtained) as average')->groupBy('student_id')->pluck('average', 'student_id');
        $absences = Attendance::whereIn('student_id', $students->pluck('id'))
            ->where('status', 'absent')->where('date', '>=', now()->subDays(30))
            ->when($teacherId, fn ($q) => $q->whereHas('course', fn ($c) => $c->where('teacher_id', $teacherId)))
            ->selectRaw('student_id, COUNT(*) as total')->groupBy('student_id')->pluck('total', 'student_id');

        return $students->map(function ($s) use ($averages, $absences) {
            $s->avg = (float) ($averages[$s->id] ?? 0);
            $s->absences = (int) ($absences[$s->id] ?? 0);
            $s->risk = ($s->avg < 50 || $s->absences >= 3) ? 'high' : (($s->avg < 65 || $s->absences >= 2) ? 'medium' : 'low');
            return $s;
        })->sortBy(fn ($s) => ['high' => 0, 'medium' => 1, 'low' => 2][$s->risk])->values();
    }
}
