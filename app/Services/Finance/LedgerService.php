<?php

namespace App\Services\Finance;

use App\Models\Admin;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Status;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

/**
 * المصدر الوحيد لحركة الفلوس: أي تحصيل/تعديل/اعتماد/رفض/صرف يمر من هنا.
 * أرصدة الفاتورة (paid_amount, status...) مشتقة من payment_transactions ولا تتعدل مباشرة.
 */
class LedgerService
{
    /** تسجيل حركة على فاتورة. الحركة المعتمدة ترحّل نصيب المدرس فوراً، والمعلقة عند اعتمادها. */
    public function record(Payment $invoice, float $amount, array $attrs = []): PaymentTransaction
    {
        return DB::transaction(function () use ($invoice, $amount, $attrs) {
            $invoice = $this->lock($invoice);
            $status = $attrs['status'] ?? PaymentTransaction::APPROVED;
            $tx = $invoice->transactions()->create(array_merge($attrs, [
                'amount' => round($amount, 2),
                'status' => $status,
                'approved_at' => $status === PaymentTransaction::APPROVED ? now() : null,
            ]));
            if ($status === PaymentTransaction::APPROVED) {
                $this->postShare($invoice, $tx);
            }
            $this->recalculate($invoice);

            return $tx;
        });
    }

    /** اعتماد كل الإيصالات المعلقة على الفاتورة — يرجع عددها. */
    public function approvePending(Payment $invoice, Admin $by): int
    {
        return DB::transaction(function () use ($invoice, $by) {
            $invoice = $this->lock($invoice);
            $pending = $invoice->transactions()->where('status', PaymentTransaction::PENDING)->get();
            foreach ($pending as $tx) {
                $tx->update(['status' => PaymentTransaction::APPROVED, 'reviewed_by' => $by->id, 'approved_at' => now()]);
                $this->postShare($invoice, $tx);
            }
            $this->recalculate($invoice);

            return $pending->count();
        });
    }

    /** رفض الإيصالات المعلقة: المبلغ يخرج من المدفوع، ومفيش نصيب اترحّل أصلاً فلا عكس. */
    public function rejectPending(Payment $invoice, Admin $by): int
    {
        return DB::transaction(function () use ($invoice, $by) {
            $invoice = $this->lock($invoice);
            $count = $invoice->transactions()->where('status', PaymentTransaction::PENDING)
                ->update(['status' => PaymentTransaction::REJECTED, 'reviewed_by' => $by->id, 'updated_at' => now()]);
            $this->recalculate($invoice);

            return $count;
        });
    }

    /** إعادة اشتقاق أرصدة الفاتورة وحالتها من الحركات. */
    public function recalculate(Payment $invoice): Payment
    {
        $live = $invoice->transactions()->where('status', '!=', PaymentTransaction::REJECTED)->orderBy('id')->get();
        $pending = $live->where('status', PaymentTransaction::PENDING);
        $approved = $live->where('status', PaymentTransaction::APPROVED);
        $paid = round((float) $live->sum('amount'), 2);
        $amount = (float) $invoice->amount;

        $slug = Status::PENDING;
        if ($amount > 0 && $paid >= $amount) {
            $slug = Status::PAID;
        } elseif ($paid > 0) {
            $slug = Status::PARTIAL;
        }

        $last = $live->last();
        $lastPayer = $live->whereNotNull('paid_by')->last();
        $invoice->forceFill([
            'paid_amount' => max(0, $paid),
            'unverified_amount' => round((float) $pending->sum('amount'), 2),
            'receipt_image' => $live->whereNotNull('receipt_image')->last()?->receipt_image,
            'receipt_verified' => $pending->isEmpty() && $approved->isNotEmpty(),
            'verified_by' => $approved->whereNotNull('reviewed_by')->last()?->reviewed_by,
            'paid_at' => $last?->created_at,
            'paid_by' => $lastPayer?->paid_by ?? $invoice->paid_by,
            'payer_name' => $lastPayer?->payer_name ?? $invoice->payer_name,
            'status_id' => Status::idFor($slug),
        ])->save();

        return $invoice;
    }

    public function sharePercentFor(Admin $teacher): float
    {
        return (float) ($teacher->share_percent ?? config('lms.teacher_share_percent', 10));
    }

    /** صرف مستحقات لمدرس من محفظته. يرجع false لو الرصيد لا يكفي. */
    public function payout(Admin $teacher, float $amount, Admin $by, ?string $note = null): bool
    {
        return DB::transaction(function () use ($teacher, $amount, $by, $note) {
            $wallet = $this->lockWallet($teacher);
            if ($amount <= 0 || (float) $wallet->balance < $amount) {
                return false;
            }
            $wallet->decrement('balance', $amount);
            $wallet->transactions()->create([
                'kind' => 'debit', 'type' => 'payout', 'amount' => $amount,
                'reason' => $note ?: __('صرف مستحقات'), 'created_by' => $by->id,
            ]);

            return true;
        });
    }

    /** ترحيل نصيب المدرس من حركة معتمدة (أو عكسه لو الحركة تصحيح بالسالب) — مرة واحدة لكل حركة. */
    protected function postShare(Payment $invoice, PaymentTransaction $tx): void
    {
        $teacherId = $invoice->resolveTeacherId();
        $teacher = $teacherId ? Admin::where('type', 'teacher')->find($teacherId) : null;
        if (! $teacher) {
            return;
        }
        $share = round((float) $tx->amount * $this->sharePercentFor($teacher) / 100, 2);
        if ($share == 0.0) {
            return;
        }
        $type = $share > 0 ? 'share' : 'share_reversal';
        if (WalletTransaction::where('payment_transaction_id', $tx->id)->where('type', $type)->exists()) {
            return;
        }

        $wallet = $this->lockWallet($teacher);
        $wallet->increment('balance', $share); // السالب يخصم، والرصيد ممكن ينزل تحت الصفر لو المدرس اتصرفله قبل التصحيح
        $wallet->transactions()->create([
            'kind' => $share > 0 ? 'credit' : 'debit', 'type' => $type, 'amount' => abs($share),
            'payment_transaction_id' => $tx->id,
            'reason' => __('نصيب من فاتورة').' #'.$invoice->id.' ('.$invoice->month.')',
        ]);
    }

    protected function lock(Payment $invoice): Payment
    {
        return Payment::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
    }

    protected function lockWallet(Admin $teacher): Wallet
    {
        return Wallet::whereKey(Wallet::for($teacher)->id)->lockForUpdate()->firstOrFail();
    }
}
