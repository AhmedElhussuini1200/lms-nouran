<?php

namespace App\Services\Dashboard;

use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Services\Finance\LedgerService;
use App\Services\OnlinePayService;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * منطق الدفع أونلاين: checkout + OTP + اعتماد — الكنترولر رفيع.
 */
class PaymentCheckoutService
{
    public function __construct(
        protected OnlinePayService $gateway,
        protected WhatsappService $whatsapp,
        protected LedgerService $ledger,
    ) {}

    public function checkoutData(Payment $payment, string $provider): array
    {
        $realUrl = $provider === 'paymob' ? $this->gateway->paymobIntention($payment) : null;
        $fawry = $provider === 'fawry' ? $this->gateway->fawryCharge($payment) : null;

        $payment->update([
            'provider' => $provider,
            'transaction_ref' => strtoupper($provider) . '-' . date('Ym') . '-' . $payment->id . '-' . random_int(1000, 9999),
        ]);

        $payment->loadMissing('student');
        // مدرس الفاتورة نفسها؛ الفواتير القديمة بدون مدرس ترجع لأحدث حصة في الصف
        $teacher = $payment->teacher ?? Course::where('grade', $payment->student->grade ?? null)
            ->with('teacher:id,name,brand_name,pay_methods,pay_details,monthly_classes,price_per_class')
            ->latest()->first()?->teacher;

        return [
            'payment' => $payment,
            'provider' => $provider,
            'gatewayUrl' => $realUrl ?? ($fawry['paymentUrl'] ?? null),
            'teacher' => $teacher,
        ];
    }

    // false لو الكود ما وصلش — في غير الإنتاج نكمل عادي (الواتساب غالباً مقفول)
    public function sendOtp(Payment $payment, float $amount, $user, ?string $receiptPath = null): bool
    {
        // كود عشوائي دائماً — للتجارب فقط يمكن تثبيته عبر OTP_FIXED_CODE، ومستحيل في الإنتاج
        $fixed = app()->isProduction() ? null : config('app.otp_fixed_code');
        $code = $fixed ?: (string) random_int(100000, 999999);
        Cache::put($this->otpKey($payment, $user), [
            'hash' => hash('sha256', $code),
            'amount' => $amount,
            'receipt' => $receiptPath,
            'tries' => 0,
        ], now()->addMinutes(5));

        $sent = $this->whatsapp->send(
            $user->phone,
            __('كود تأكيد الدفع') . ': ' . $code . ' — ' . $amount . ' ج (' . __('صالح 5 دقائق') . ')',
            $user->whatsapp_key ?? '',
            $user->id,
            sensitive: true
        );

        return $sent || ! app()->isProduction();
    }

    /** @return array{ok: bool, error?: string, remaining?: int} */
    public function checkOtp(Payment $payment, string $code, $user): array
    {
        $key = $this->otpKey($payment, $user);
        $data = Cache::get($key);
        if (! $data) {
            return ['ok' => false, 'error' => __('الكود انتهت صلاحيته — اطلب كود جديد')];
        }
        if (($data['tries'] ?? 0) >= 5) {
            Cache::forget($key);

            return ['ok' => false, 'error' => __('محاولات كتير غلط — اطلب كود جديد')];
        }
        if (! hash_equals($data['hash'], hash('sha256', $code))) {
            $data['tries']++;
            Cache::put($key, $data, now()->addMinutes(5));

            return ['ok' => false, 'error' => __('الكود غلط — فاضل') . ' ' . (5 - $data['tries']) . ' ' . __('محاولات')];
        }
        Cache::forget($key);

        return ['ok' => true, 'amount' => $data['amount'], 'receipt' => $data['receipt'] ?? null];
    }

    // دفعة بإيصال: تتسجل معلقة لحد اعتماد المدرس/الإدارة — نصيب المدرس يترحّل عند الاعتماد فقط
    public function applyPayment(Payment $payment, float $amount, $user, ?string $receipt = null): Payment
    {
        $this->ledger->record($payment, $amount, [
            'status' => PaymentTransaction::PENDING,
            'source' => 'receipt',
            'method' => $payment->method,
            'receipt_image' => $receipt,
            'paid_by' => $user->id,
            'payer_name' => $user->name,
            'created_by' => $user->id,
        ]);
        $payment->refresh();

        $payment->loadMissing('student.parents');
        foreach ($payment->student->parents ?? [] as $parent) {
            notifyAdmin($parent->id, __('تم استلام دفعة'), $payment->student->name . ' - ' . $amount . ' ج', 'success', route('admin.payments.index'));
            $this->whatsapp->send(
                $parent->phone ?? '',
                __('تم استلام دفعة') . ': ' . $amount . ' ج - ' . __('المرجع') . ': ' . ($payment->transaction_ref ?? '-'),
                $parent->whatsapp_key ?? '',
                $parent->id
            );
        }

        return $payment;
    }

    /**
     * تسجيل دفعة مؤكدة من البوابة — مرة واحدة فقط لكل عملية (gateway_ref) مهما اتكرر الـ callback.
     * دفعة البوابة موثّقة بذاتها فلا تحتاج اعتماد إيصال.
     */
    public function applyGatewayPayment(string $provider, int $paymentId, string $gatewayRef, float $amount): bool
    {
        return DB::transaction(function () use ($provider, $paymentId, $gatewayRef, $amount) {
            $payment = Payment::whereKey($paymentId)->lockForUpdate()->first();
            if (! $payment) {
                return false;
            }

            $inserted = DB::table('payment_gateway_events')->insertOrIgnore([
                'provider' => $provider,
                'gateway_ref' => $gatewayRef,
                'payment_id' => $payment->id,
                'amount' => $amount,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if (! $inserted) {
                return false;
            }

            $payment->update(['provider' => $provider]);
            $this->ledger->record($payment, $amount, [
                'source' => 'gateway', 'method' => 'card', 'gateway_ref' => $gatewayRef,
                'note' => $provider,
            ]);

            return true;
        });
    }

    protected function otpKey(Payment $payment, $user): string
    {
        return "pay_otp:{$payment->id}:{$user->id}";
    }

    // اعتماد الإيصالات المعلقة من المدرس/الإدارة
    public function approve(Payment $payment, $user): Payment
    {
        $this->ledger->approvePending($payment, $user);
        $payment->refresh()->loadMissing('student');
        notifyAdmin($payment->student_id, __('تم اعتماد دفعتك'), $payment->month . ' - ' . $payment->paid_amount . ' ج', 'success', route('admin.payments.index'));

        return $payment;
    }

    // رفض الإيصالات المعلقة: المبلغ المعلق يخرج من المدفوع
    public function reject(Payment $payment, $user): Payment
    {
        $this->ledger->rejectPending($payment, $user);
        $payment->refresh()->loadMissing('student');
        notifyAdmin($payment->student_id, __('تم رفض إيصال الدفع'), $payment->month . ' - ' . __('أعد رفع إيصال صحيح'), 'warning', route('admin.payments.index'));

        return $payment;
    }
}
