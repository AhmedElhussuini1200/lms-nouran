<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Wallet;
use App\Services\Dashboard\PaymentCheckoutService;
use App\Services\Finance\FinanceReportService;
use App\Services\Finance\LedgerService;

class FinanceLedgerTest extends LmsTestCase
{
    protected function invoice(?int $teacherId, string $month = '2026-10', float $amount = 400): Payment
    {
        return Payment::create([
            'student_id' => $this->student->id, 'teacher_id' => $teacherId, 'month' => $month,
            'amount' => $amount, 'paid_amount' => 0, 'created_by' => $this->admin->id,
        ]);
    }

    protected function balance($teacher): float
    {
        return (float) Wallet::for($teacher)->fresh()->balance;
    }

    public function test_one_invoice_per_student_teacher_month(): void
    {
        $payload = ['student_id' => $this->student->id, 'month' => '2026-10', 'amount' => 400];

        $this->loginAs($this->admin)->postJson('/dashboard/payments', $payload + ['teacher_id' => $this->teacher->id], $this->ajaxHeaders())->assertOk();
        $this->loginAs($this->admin)->postJson('/dashboard/payments', $payload + ['teacher_id' => $this->teacher2->id], $this->ajaxHeaders())->assertOk();
        $this->loginAs($this->admin)->postJson('/dashboard/payments', $payload + ['teacher_id' => $this->teacher->id], $this->ajaxHeaders())
            ->assertStatus(422)->assertJsonValidationErrors('month');

        $this->assertEquals(2, Payment::where('student_id', $this->student->id)->where('month', '2026-10')->count());
    }

    public function test_share_posted_on_approval_only_and_on_the_new_amount(): void
    {
        $invoice = $this->invoice($this->teacher->id);
        $checkout = app(PaymentCheckoutService::class);

        $checkout->applyPayment($invoice, 100, $this->student, 'storage/pay_receipts/a.jpg');
        $this->assertEquals(100, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(100, (float) $invoice->fresh()->unverified_amount);
        $this->assertEquals(0, $this->balance($this->teacher));

        $this->loginAs($this->teacher)->post("/dashboard/payments/{$invoice->id}/review", ['decision' => 'approve']);
        $this->assertEquals(10, $this->balance($this->teacher));
        $this->assertTrue($invoice->fresh()->receipt_verified);

        // دفعة تانية: النصيب على الـ 200 الجديدة بس مش على الـ 300 التراكمي
        $checkout->applyPayment($invoice->fresh(), 200, $this->student, 'storage/pay_receipts/b.jpg');
        $this->loginAs($this->teacher)->post("/dashboard/payments/{$invoice->id}/review", ['decision' => 'approve']);
        $this->assertEquals(30, $this->balance($this->teacher));
        $this->assertEquals('partial', $invoice->fresh()->status->slug);
    }

    public function test_rejected_receipt_leaves_no_money_and_no_share(): void
    {
        $invoice = $this->invoice($this->teacher->id);
        app(PaymentCheckoutService::class)->applyPayment($invoice, 150, $this->student, 'storage/pay_receipts/a.jpg');

        $this->loginAs($this->teacher)->post("/dashboard/payments/{$invoice->id}/review", ['decision' => 'reject']);

        $invoice->refresh();
        $this->assertEquals(0, (float) $invoice->paid_amount);
        $this->assertNull($invoice->receipt_image);
        $this->assertEquals('pending', $invoice->status->slug);
        $this->assertEquals(0, $this->balance($this->teacher));
        $this->assertEquals(PaymentTransaction::REJECTED, $invoice->transactions()->first()->status);
    }

    public function test_teacher_cannot_review_or_see_another_teachers_invoice(): void
    {
        $invoice = $this->invoice($this->teacher->id);
        app(PaymentCheckoutService::class)->applyPayment($invoice, 150, $this->student, 'storage/pay_receipts/a.jpg');

        $this->loginAs($this->teacher2)->post("/dashboard/payments/{$invoice->id}/review", ['decision' => 'approve'])->assertStatus(403);
        $this->assertEquals(150, (float) $invoice->fresh()->unverified_amount);

        $this->loginAs($this->teacher2)->get('/dashboard/payments')->assertOk()->assertDontSee('s1@lms.test', false);
        $this->loginAs($this->teacher)->get('/dashboard/payments')->assertOk()->assertSee('s1@lms.test', false);
    }

    public function test_admin_collection_and_correction_go_through_the_ledger(): void
    {
        $invoice = $this->invoice($this->teacher->id);

        $this->loginAs($this->admin)->putJson("/dashboard/payments/{$invoice->id}", ['amount' => 400, 'paid_amount' => 300], $this->ajaxHeaders())->assertOk();
        $this->assertEquals(30, $this->balance($this->teacher));

        // تصحيح بالسالب: حركة عكسية + عكس نصيب المدرس
        $this->loginAs($this->admin)->putJson("/dashboard/payments/{$invoice->id}", ['amount' => 400, 'paid_amount' => 100], $this->ajaxHeaders())->assertOk();

        $this->assertEquals(100, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(10, $this->balance($this->teacher));
        $this->assertEquals([300.0, -200.0], $invoice->transactions()->orderBy('id')->pluck('amount')->map(fn ($a) => (float) $a)->all());
    }

    public function test_invoice_with_money_cannot_be_deleted(): void
    {
        $invoice = $this->invoice($this->teacher->id);
        app(LedgerService::class)->record($invoice, 100, ['source' => 'cash']);

        $this->loginAs($this->admin)->deleteJson("/dashboard/payments/{$invoice->id}", [], $this->ajaxHeaders())->assertStatus(422);
        $this->assertDatabaseHas('payments', ['id' => $invoice->id]);
    }

    public function test_teacher_share_percent_is_configurable_per_teacher(): void
    {
        $this->loginAs($this->admin)->put("/dashboard/finance/teachers/{$this->teacher->id}/share", ['share_percent' => 70])->assertRedirect();
        $invoice = $this->invoice($this->teacher->id);

        app(LedgerService::class)->record($invoice, 200, ['source' => 'cash']);

        $this->assertEquals(140, $this->balance($this->teacher));
    }

    public function test_payout_reduces_balance_and_cannot_exceed_it(): void
    {
        $invoice = $this->invoice($this->teacher->id);
        app(LedgerService::class)->record($invoice, 400, ['source' => 'cash']); // نصيب 40

        $this->loginAs($this->admin)->post("/dashboard/finance/teachers/{$this->teacher->id}/payout", ['amount' => 100]);
        $this->assertEquals(40, $this->balance($this->teacher));

        $this->loginAs($this->admin)->post("/dashboard/finance/teachers/{$this->teacher->id}/payout", ['amount' => 25]);
        $this->assertEquals(15, $this->balance($this->teacher));
    }

    public function test_gateway_payment_posts_share_once(): void
    {
        $invoice = $this->invoice($this->teacher->id);
        $checkout = app(PaymentCheckoutService::class);

        $this->assertTrue($checkout->applyGatewayPayment('paymob', $invoice->id, 'TX-9', 200));
        $this->assertFalse($checkout->applyGatewayPayment('paymob', $invoice->id, 'TX-9', 200));

        $this->assertEquals(200, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(20, $this->balance($this->teacher));
    }

    public function test_treasury_overview_nets_income_shares_and_expenses(): void
    {
        $invoice = $this->invoice($this->teacher->id, date('Y-m'));
        app(LedgerService::class)->record($invoice, 400, ['source' => 'cash']);
        app(PaymentCheckoutService::class)->applyPayment($this->invoice($this->teacher2->id, date('Y-m')), 50, $this->student, 'storage/pay_receipts/a.jpg');
        $this->loginAs($this->admin)->post('/dashboard/finance/expenses', ['title' => 'إيجار', 'amount' => 100, 'spent_on' => date('Y-m-d')])->assertRedirect();

        $overview = app(FinanceReportService::class)->overview(date('Y-m'));

        $this->assertEquals(400, $overview['income']);   // المعلق (50) خارج التحصيل
        $this->assertEquals(50, $overview['pending']);
        $this->assertEquals(40, $overview['shares']);
        $this->assertEquals(100, $overview['expenses']);
        $this->assertEquals(260, $overview['net']);
        $this->assertEquals(1, Expense::count());
        $this->loginAs($this->admin)->get('/dashboard/finance')->assertOk()->assertSee('إيجار');
    }

    public function test_treasury_is_admin_only(): void
    {
        $this->loginAs($this->teacher)->get('/dashboard/finance')->assertStatus(403);
        $this->loginAs($this->teacher)->post("/dashboard/finance/teachers/{$this->teacher->id}/payout", ['amount' => 1])->assertStatus(403);
    }
}
