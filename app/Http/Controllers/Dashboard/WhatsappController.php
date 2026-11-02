<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Admin;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\WhatsappService;

class WhatsappController extends Controller
{
    protected $whatsapp;

    public function __construct(WhatsappService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    public function index(Request $request)
    {
        abort_unless(in_array(auth('admin')->user()->type, ['admin', 'teacher']), 403);

        $query = Admin::whereNotNull('phone')->orderBy('name')
            ->when($this->teacherRecipients(), fn ($q, $ids) => $q->whereIn('id', $ids));
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }
        $users = $query->get(['id', 'name', 'phone', 'type']);

        $templates = \App\Models\WhatsappTemplate::orderBy('id')->get()->pluck('body', 'title')->toArray();

        $prefillUser = $request->get('user');
        $prefillMsg = $request->get('message', '');

        $gateway = null;
        if (config('services.whatsapp.provider') === 'gateway' && auth('admin')->user()->type === 'admin') {
            $gateway = app(WhatsappService::class)->gatewayStatus();
        }

        return view('dashboard.whatsapp.index', compact('users', 'templates', 'prefillUser', 'prefillMsg', 'gateway'));
    }

    public function logs(Request $request)
    {
        abort_unless(in_array(auth('admin')->user()->type, ['admin', 'teacher']), 403);

        $me = auth('admin')->user();
        $query = \App\Models\WhatsappLog::with(['recipient:id,name', 'sender:id,name'])
            ->when($me->type === 'teacher', fn ($q) => $q->where('sent_by', $me->id))
            ->orderByDesc('id');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $logs = $query->paginate(20);

        return view('dashboard.whatsapp.logs', compact('logs'));
    }

    public function send(Request $request)
    {        abort_unless(in_array(auth('admin')->user()->type, ['admin', 'teacher']), 403);

        $data = $request->validate([
            'admin_ids' => ['required', 'array', 'min:1'],
            'admin_ids.*' => ['exists:admins,id'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $sent = 0;
        $failed = 0;
        $recipients = $this->teacherRecipients();
        abort_if($recipients && collect($data['admin_ids'])->diff($recipients)->isNotEmpty(), 403);

        foreach (Admin::whereIn('id', $data['admin_ids'])->get() as $user) {
            // رسالة محددة لو السبب عدم وجود مفتاح CallMeBot
            if (config('services.whatsapp.provider') === 'callmebot'
                && empty($user->whatsapp_key)
                && empty(config('services.whatsapp.callmebot_apikey'))) {
                $failed++;
                continue;
            }

            $this->whatsapp->send($user->phone ?? '', $data['message'], $user->whatsapp_key ?? '', $user->id)
                ? $sent++ : $failed++;
        }

        $message = __('تم الإرسال إلى') . " {$sent}" . ($failed ? ' — ' . __('فشل') . ": {$failed}" : '');

        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->back()->with($failed && !$sent ? 'error_message' : 'success', $message);
    }

    // البوابة على localhost: المتصفح ياخد الـ QR والحالة من هنا، والمفتاح يفضل على السيرفر
    public function gatewayQr()
    {
        $png = $this->whatsapp->gatewayQr();
        abort_unless($png, 404);

        return response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store']);
    }

    public function gatewayStatus()
    {
        return response()->json($this->whatsapp->gatewayStatus());
    }

    // طلاب المدرس وأولياء أمورهم — null للإدارة (الكل)
    protected function teacherRecipients(): ?\Illuminate\Support\Collection
    {
        $me = auth('admin')->user();
        if ($me->type !== 'teacher') {
            return null;
        }
        $students = $me->enrolledStudents()->pluck('admins.id');
        $parents = \Illuminate\Support\Facades\DB::table('student_parent')->whereIn('student_id', $students)->pluck('parent_id');

        return $students->merge($parents)->unique()->values();
    }
}
