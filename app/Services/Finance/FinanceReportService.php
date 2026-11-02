<?php

namespace App\Services\Finance;

use App\Models\Admin;
use App\Models\Expense;
use App\Models\PaymentTransaction;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Carbon\Carbon;

// أرقام الخزنة لشهر: كلها مقروءة من الدفتر (الحركات المعتمدة) مش من أرصدة الفواتير
class FinanceReportService
{
    public function __construct(protected LedgerService $ledger) {}

    public function overview(string $month): array
    {
        [$from, $to] = $this->range($month);

        $income = (float) PaymentTransaction::where('status', PaymentTransaction::APPROVED)
            ->whereBetween('approved_at', [$from, $to])->sum('amount');
        $pending = (float) PaymentTransaction::where('status', PaymentTransaction::PENDING)->sum('amount');
        $shares = $this->sharesQuery($from, $to)->where('type', 'share')->sum('amount')
            - $this->sharesQuery($from, $to)->where('type', 'share_reversal')->sum('amount');
        $expenses = (float) Expense::whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])->sum('amount');
        $payouts = (float) WalletTransaction::where('type', 'payout')->whereBetween('created_at', [$from, $to])->sum('amount');

        return [
            'income' => round($income, 2),
            'pending' => round($pending, 2),
            'shares' => round((float) $shares, 2),
            'expenses' => round($expenses, 2),
            'payouts' => round($payouts, 2),
            'net' => round($income - (float) $shares - $expenses, 2),
        ];
    }

    public function teachers(string $month)
    {
        [$from, $to] = $this->range($month);
        $wallets = Wallet::pluck('balance', 'admin_id');

        return Admin::where('type', 'teacher')->orderBy('name')->get(['id', 'name', 'brand_name', 'subject', 'share_percent'])
            ->map(function (Admin $t) use ($from, $to, $wallets) {
                $collected = (float) PaymentTransaction::where('status', PaymentTransaction::APPROVED)
                    ->whereBetween('approved_at', [$from, $to])
                    ->whereHas('payment', fn ($q) => $q->where('teacher_id', $t->id))->sum('amount');
                $wallet = Wallet::where('admin_id', $t->id)->first();
                $share = $wallet ? $this->sharesQuery($from, $to)->where('wallet_id', $wallet->id)->where('type', 'share')->sum('amount')
                    - $this->sharesQuery($from, $to)->where('wallet_id', $wallet->id)->where('type', 'share_reversal')->sum('amount') : 0;

                return [
                    'teacher' => $t,
                    'percent' => $this->ledger->sharePercentFor($t),
                    'collected' => round($collected, 2),
                    'share' => round((float) $share, 2),
                    'balance' => round((float) ($wallets[$t->id] ?? 0), 2),
                ];
            });
    }

    public function expenses(string $month)
    {
        [$from, $to] = $this->range($month);

        return Expense::whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])->orderByDesc('spent_on')->orderByDesc('id')->get();
    }

    protected function sharesQuery(Carbon $from, Carbon $to)
    {
        return WalletTransaction::whereBetween('created_at', [$from, $to]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function range(string $month): array
    {
        $from = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();

        return [$from, $from->copy()->endOfMonth()];
    }
}
