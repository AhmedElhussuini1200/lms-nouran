<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Payment;
use App\Models\Referral;
use App\Models\StudentPoint;
use App\Models\Wallet;
use App\Services\Finance\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

// كوبونات + إحالات + محافظ
class GrowthController extends Controller
{
    // استخدام كوبون على فاتورة
    public function applyCoupon(Request $request, Payment $payment, LedgerService $ledger)
    {
        Gate::forUser(auth('admin')->user())->authorize('pay', $payment);
        $request->validate(['code' => ['required', 'string']]);

        // قفل الصفين معاً: كوبون واحد للفاتورة، والعدّاد ما يتخطاش max_uses مع الطلبات المتزامنة
        [$error, $discount] = DB::transaction(function () use ($request, $payment, $ledger) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->coupon_id) {
                return [__('تم استخدام كوبون على هذه الفاتورة من قبل'), 0];
            }
            $coupon = Coupon::where('code', $request->code)->lockForUpdate()->first();
            if (! $coupon || ! $coupon->isValid()) {
                return [__('كود غير صالح أو منتهي'), 0];
            }
            $discount = $coupon->discountFor((float) $payment->amount);
            $payment->update(['amount' => max(0, (float) $payment->amount - $discount), 'coupon_id' => $coupon->id]);
            $coupon->increment('used_count');
            $ledger->recalculate($payment); // الخصم ممكن يخلّي الفاتورة مدفوعة بالكامل

            return [null, $discount];
        });

        if ($error) {
            return back()->with('error_message', $error);
        }

        return back()->with('success', __('تم تطبيق خصم') . ': ' . $discount . ' ج');
    }

    // تسجيل إحالة: طالب يدعو طالب (بكود = id الداعي)
    public function refer(Request $request)
    {
        $request->validate(['referrer_id' => ['required', 'exists:admins,id']]);
        $user = auth('admin')->user();
        abort_unless($user->type === 'student', 403);
        $referrer = Admin::findOrFail($request->referrer_id);
        abort_if($referrer->id === $user->id, 422);

        $ref = Referral::firstOrCreate(
            ['referrer_id' => $referrer->id, 'referred_id' => $user->id],
            ['bonus_points' => 20, 'awarded' => false]
        );
        if (! $ref->awarded) {
            StudentPoint::create(['student_id' => $referrer->id, 'points' => $ref->bonus_points, 'reason' => 'referral']);
            $ref->update(['awarded' => true]);
        }

        return back()->with('success', __('تم تسجيل الإحالة ومنح النقاط'));
    }

    // محفظتي
    public function wallet()
    {
        $wallet = Wallet::for(auth('admin')->user());
        $txs = $wallet->transactions()->latest()->limit(30)->get();

        return view('dashboard.growth.wallet', compact('wallet', 'txs'));
    }
}
