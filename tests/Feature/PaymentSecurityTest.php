<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Payment;

class PaymentSecurityTest extends LmsTestCase
{
    protected function invoice(int $studentId, string $month = '2026-10', float $amount = 400): Payment
    {
        return Payment::create([
            'student_id' => $studentId, 'month' => $month,
            'amount' => $amount, 'paid_amount' => 0, 'created_by' => $this->admin->id,
        ]);
    }

    protected function paymobPayload(Payment $payment, string $txId, int $cents, bool $success = true): array
    {
        $obj = [
            'amount_cents' => $cents, 'created_at' => '2026-10-09T10:00:00', 'currency' => 'EGP',
            'error_occured' => false, 'has_parent_transaction' => false, 'id' => $txId, 'integration_id' => 1,
            'is_3d_secure' => true, 'is_auth' => false, 'is_capture' => false, 'is_refunded' => false,
            'is_standalone_payment' => true, 'is_voided' => false,
            'order' => ['id' => 555, 'merchant_order_id' => 'PAY-'.$payment->id.'-1760000000'],
            'owner' => 9, 'pending' => false,
            'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
            'success' => $success,
        ];
        $keys = ['amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction', 'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment', 'is_voided', 'order.id', 'owner', 'pending', 'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success'];
        $concat = implode('', array_map(function ($k) use ($obj) {
            $v = data_get($obj, $k);

            return is_bool($v) ? ($v ? 'true' : 'false') : (string) $v;
        }, $keys));

        return ['obj' => $obj, 'hmac' => hash_hmac('sha512', $concat, 'test-hmac')];
    }

    public function test_student_cannot_apply_coupon_to_someone_elses_invoice(): void
    {
        $other = $this->makeUser('s9@lms.test', 'student', '2_secondary');
        $payment = $this->invoice($other->id);
        Coupon::create(['code' => 'OFF50', 'kind' => 'percent', 'value' => 50]);

        $this->loginAs($this->student)->post("/dashboard/payments/{$payment->id}/coupon", ['code' => 'OFF50'])
            ->assertStatus(403);
        $this->assertEquals(400, (float) $payment->fresh()->amount);
    }

    public function test_coupon_applies_once_per_invoice(): void
    {
        $payment = $this->invoice($this->student->id);
        $coupon = Coupon::create(['code' => 'OFF50', 'kind' => 'percent', 'value' => 50]);

        $this->loginAs($this->student)->post("/dashboard/payments/{$payment->id}/coupon", ['code' => 'OFF50']);
        $this->loginAs($this->student)->post("/dashboard/payments/{$payment->id}/coupon", ['code' => 'OFF50']);

        $this->assertEquals(200, (float) $payment->fresh()->amount);
        $this->assertEquals($coupon->id, $payment->fresh()->coupon_id);
        $this->assertEquals(1, $coupon->fresh()->used_count);
    }

    public function test_gateway_callback_credits_the_right_invoice_once(): void
    {
        config(['services.onlinepay.paymob_hmac' => 'test-hmac']);
        $target = $this->invoice($this->student->id, '2026-10');
        $newer = $this->invoice($this->student->id, '2026-11');
        $payload = $this->paymobPayload($target, 'TX-1', 15000);

        $this->postJson('/dashboard/payments/callback/paymob', $payload)->assertOk()->assertJson(['applied' => true]);
        // إعادة إرسال نفس العملية من البوابة
        $this->postJson('/dashboard/payments/callback/paymob', $payload)->assertOk()->assertJson(['applied' => false]);

        $this->assertEquals(150, (float) $target->fresh()->paid_amount);
        $this->assertEquals('partial', $target->fresh()->status->slug);
        $this->assertEquals(0, (float) $newer->fresh()->paid_amount);
    }

    public function test_failed_gateway_transaction_is_not_credited(): void
    {
        config(['services.onlinepay.paymob_hmac' => 'test-hmac']);
        $payment = $this->invoice($this->student->id);

        $this->postJson('/dashboard/payments/callback/paymob', $this->paymobPayload($payment, 'TX-2', 15000, false))
            ->assertOk()->assertJson(['applied' => false]);
        $this->assertEquals(0, (float) $payment->fresh()->paid_amount);
    }

    public function test_gateway_callback_with_bad_signature_rejected(): void
    {
        config(['services.onlinepay.paymob_hmac' => 'test-hmac']);
        $payment = $this->invoice($this->student->id);
        $payload = $this->paymobPayload($payment, 'TX-3', 15000);
        $payload['obj']['amount_cents'] = 40000;

        $this->postJson('/dashboard/payments/callback/paymob', $payload)->assertStatus(403);
        $this->assertEquals(0, (float) $payment->fresh()->paid_amount);
    }

    public function test_whatsapp_webhook_requires_gateway_key(): void
    {
        config(['services.whatsapp.gateway_key' => 'secret']);

        $this->postJson('/dashboard/whatsapp/inbound', ['phone' => '01000000000'])->assertStatus(401);
        $this->postJson('/dashboard/whatsapp/inbound', ['phone' => '01000000000'], ['x-api-key' => 'wrong'])->assertStatus(401);

        config(['services.whatsapp.gateway_key' => null]);
        $this->postJson('/dashboard/whatsapp/inbound', ['phone' => '01000000000'])->assertStatus(401);
    }

    public function test_login_is_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/admin/login', ['email' => 'admin@lms.test', 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => 'admin@lms.test', 'password' => 'wrong'])->assertStatus(429);
    }
}
