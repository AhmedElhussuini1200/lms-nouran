<?php

namespace App\Services\Dashboard;

use App\Models\Admin;
use App\Models\Payment;
use Illuminate\Http\Request;
use App\Services\WhatsappService;
use App\Services\Finance\LedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Repositories\Dashboard\Contracts\PaymentRepositoryInterface;

class PaymentService
{
    protected $paymentRepository;
    protected $whatsapp;

    public function __construct(PaymentRepositoryInterface $paymentRepository, WhatsappService $whatsapp, protected LedgerService $ledger)
    {
        $this->paymentRepository = $paymentRepository;
        $this->whatsapp = $whatsapp;
    }

    public function index(Request $request)
    {
        $user = auth('admin')->user();
        abort_unless(in_array($user->type, ['admin', 'teacher', 'student', 'parent']), 403);

        $payments = $this->paymentRepository->index($request);
        $summary = in_array($user->type, ['admin', 'teacher'])
            ? $this->paymentRepository->monthlySummary($request->get('year', date('Y')))
            : null;

        return view('dashboard.payments.index', compact('payments', 'summary'));
    }

    public function create()
    {
        $this->authorizeManage();
        $students = Admin::where('type', 'student')->orderBy('name')->get(['id', 'name', 'grade']);
        $grades = ['1_secondary' => __('الأول الثانوي'), '2_secondary' => __('الثاني الثانوي'), '3_secondary' => __('الثالث الثانوي')];

        $teachers = Admin::where('type', 'teacher')->orderBy('name')->get(['id', 'name', 'brand_name', 'subject']);

        return view('dashboard.payments.create', compact('students', 'grades', 'teachers'));
    }

    public function store(Request $request)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'student_id' => ['required', 'exists:admins,id'],
            'teacher_id' => ['nullable', Rule::exists('admins', 'id')->where('type', 'teacher')],
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'amount' => ['required', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', 'in:cash,vodafone,instapay,card'],
            'payer_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
        $paidNow = (float) ($data['paid_amount'] ?? 0);
        $data['paid_amount'] = 0; // المدفوع يتسجل كحركة في الدفتر بعد إنشاء الفاتورة
        $data['teacher_id'] = $data['teacher_id'] ?? null;
        $data['created_by'] = auth('admin')->id();

        // منع الفاتورة المكررة برسالة واضحة بدل خطأ SQL
        // فاتورة واحدة لكل (طالب + مدرس + شهر)
        $exists = Payment::where('student_id', $data['student_id'])->where('month', $data['month'])
            ->where(fn ($q) => $data['teacher_id'] ? $q->where('teacher_id', $data['teacher_id']) : $q->whereNull('teacher_id'))
            ->first();
        if ($exists) {
            if ($request->ajax()) {
                return response()->json([
                    'message' => __('توجد فاتورة لهذا الطالب مع نفس المدرس في نفس الشهر'),
                    'errors' => ['month' => [__('توجد فاتورة لهذا الطالب في نفس الشهر — تم فتحها للتعديل')]],
                    'url' => route('admin.payments.edit', $exists->id),
                ], 422);
            }

            return redirect()->route('admin.payments.edit', $exists->id)
                ->with('success', __('توجد فاتورة لهذا الطالب في نفس الشهر — تم فتحها للتعديل'));
        }

        $payment = DB::transaction(function () use ($data, $paidNow) {
            $payment = $this->paymentRepository->store($data);
            if ($paidNow > 0) {
                $this->ledger->record($payment, $paidNow, [
                    'source' => 'cash', 'method' => $data['method'] ?? 'cash',
                    'payer_name' => $data['payer_name'] ?? null, 'created_by' => auth('admin')->id(),
                ]);
            }

            return $payment->refresh();
        });
        $this->notifyPayment($payment, __('فاتورة شهر جديد'));

        if ($request->ajax()) {
            return response()->json(['message' => __('تم إنشاء الفاتورة'), 'url' => route('admin.payments.index', ['month' => $payment->month])]);
        }

        return redirect()->route('admin.payments.index', ['month' => $payment->month])->with('success', __('تم إنشاء الفاتورة'));
    }

    public function edit(Payment $payment)
    {
        $this->authorizeManage();

        $payment->load(['teacher:id,name,brand_name', 'transactions' => fn ($q) => $q->latest('id')]);

        return view('dashboard.payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', 'in:cash,vodafone,instapay,card'],
            'payer_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        // "إجمالي المدفوع" الجديد يتحول لحركة بالفرق: موجب = تحصيل، سالب = تصحيح (ويعكس نصيب المدرس)
        $newPaid = array_key_exists('paid_amount', $data) && $data['paid_amount'] !== null ? (float) $data['paid_amount'] : null;
        unset($data['paid_amount']);

        DB::transaction(function () use ($payment, $data, $newPaid) {
            $payment->update($data);
            $delta = $newPaid === null ? 0.0 : round($newPaid - (float) $payment->fresh()->paid_amount, 2);
            if ($delta != 0.0) {
                $this->ledger->record($payment, $delta, [
                    'source' => $delta > 0 ? 'cash' : 'adjustment',
                    'method' => $data['method'] ?? $payment->method ?? 'cash',
                    'payer_name' => $delta > 0 ? ($data['payer_name'] ?? null) : null,
                    'created_by' => auth('admin')->id(),
                ]);
            } else {
                $this->ledger->recalculate($payment); // تغيير المطلوب يغيّر الحالة
            }
        });

        $this->notifyPayment($payment->fresh(), __('تحديث مدفوعات'));

        if ($request->ajax()) {
            return response()->json(['message' => __('تم تحديث الفاتورة'), 'url' => route('admin.payments.index', ['month' => $payment->month])]);
        }

        return redirect()->route('admin.payments.index', ['month' => $payment->month])->with('success', __('تم تحديث الفاتورة'));
    }

    public function destroy(Request $request, Payment $payment)
    {
        $this->authorizeManage();
        // فاتورة عليها حركات فلوس ما تتمسحش — التصحيح يكون بحركة عكسية عشان الدفتر يفضل سليم
        if ($payment->transactions()->where('status', '!=', 'rejected')->exists()) {
            $message = __('لا يمكن حذف فاتورة عليها مدفوعات — صفّر المدفوع أولاً');
            if ($request->ajax()) {
                return response()->json(['message' => $message, 'errors' => ['payment' => [$message]]], 422);
            }

            return back()->with('error_message', $message);
        }
        $this->paymentRepository->destroy($payment);

        if ($request->ajax()) {
            return response()->json(['message' => __('تم حذف الفاتورة'), 'url' => route('admin.payments.index')]);
        }

        return redirect()->route('admin.payments.index')->with('success', __('تم حذف الفاتورة'));
    }

    public function monthlyPdf(Request $request)
    {
        $this->authorizeManage();
        $month = $request->get('month', date('Y-m'));
        $payments = Payment::with(['student:id,name,grade', 'status'])->where('month', $month)->orderBy('student_id')->get();

        $html = view('dashboard.payments.monthly-pdf', compact('payments', 'month'))->render();
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'default_font' => 'dejavusans',
        ]);
        $mpdf->SetDirectionality('rtl');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=payments-{$month}.pdf",
        ]);
    }

    protected function authorizeManage(): void
    {
        // الحسابات المالية للأدمن فقط — منعاً لتضارب المدرسين
        abort_unless(auth('admin')->user()->type === 'admin', 403);
    }

    protected function notifyPayment(Payment $payment, string $title): void
    {
        $payment->loadMissing(['student.parents', 'status']);
        $msg = $payment->month . ' - ' . __('المطلوب') . ': ' . $payment->amount . ' - ' . __('المدفوع') . ': ' . $payment->paid_amount;
        $link = route('admin.payments.index', ['month' => $payment->month]);
        notifyAdmin($payment->student_id, $title, $msg, 'info', $link);
        foreach ($payment->student->parents ?? [] as $parent) {
            notifyAdmin($parent->id, $title . ' - ' . $payment->student->name, $msg, 'warning', $link);
            // واتساب ولي الأمر بالفاتورة والتحصيل
            $this->whatsapp->send(
                $parent->phone ?? '',
                $title . ' - ' . $payment->student->name . ' - ' . $msg,
                $parent->whatsapp_key ?? '',
                $parent->id
            );
        }
    }
}
