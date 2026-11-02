<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Expense;
use App\Services\Finance\FinanceReportService;
use App\Services\Finance\LedgerService;
use Illuminate\Http\Request;

// الخزنة: إيراد الشهر + أنصبة المدرسين وصرفها + المصروفات + الصافي (الإدارة فقط — role:admin على الراوت)
class FinanceController extends Controller
{
    public function index(Request $request, FinanceReportService $report)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->month) ? $request->month : date('Y-m');

        return view('dashboard.finance.index', [
            'month' => $month,
            'overview' => $report->overview($month),
            'teachers' => $report->teachers($month),
            'expenses' => $report->expenses($month),
        ]);
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'spent_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        Expense::create($data + ['created_by' => auth('admin')->id()]);

        return back()->with('success', __('تم تسجيل المصروف'));
    }

    public function destroyExpense(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', __('تم حذف المصروف'));
    }

    public function payout(Request $request, Admin $teacher, LedgerService $ledger)
    {
        abort_unless($teacher->type === 'teacher', 404);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $ledger->payout($teacher, (float) $data['amount'], auth('admin')->user(), $data['note'] ?? null)) {
            return back()->with('error_message', __('المبلغ أكبر من رصيد المدرس المستحق'));
        }
        notifyAdmin($teacher->id, __('تم صرف مستحقات'), $data['amount'].' '.__('ج'), 'success', route('admin.wallet'));

        return back()->with('success', __('تم صرف المستحقات'));
    }

    public function share(Request $request, Admin $teacher)
    {
        abort_unless($teacher->type === 'teacher', 404);
        $data = $request->validate(['share_percent' => ['nullable', 'numeric', 'min:0', 'max:100']]);
        // خارج fillable عمداً — يتغير من الخزنة فقط
        $teacher->forceFill(['share_percent' => $data['share_percent'] ?? null])->save();

        return back()->with('success', __('تم تحديث نسبة المدرس — تسري على التحصيلات الجديدة'));
    }
}
