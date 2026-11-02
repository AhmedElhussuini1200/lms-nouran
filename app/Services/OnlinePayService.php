<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;

/**
 * بوابات الدفع المصرية: Paymob + Fawry
 * تعمل حقيقياً عند ضبط المفاتيح، وإلا تُرجع وضع mock.
 */
class OnlinePayService
{
    public function paymobIntention(Payment $payment): ?string
    {
        $key = config('services.onlinepay.paymob_key');
        if (! $key) {
            return null; // mock
        }

        try {
            // Paymob Intention API (v1)
            $res = Http::withToken($key)->timeout(20)->post('https://accept.paymob.com/v1/intention/', [
                'amount' => (int) ((float) $payment->remaining * 100),
                'currency' => 'EGP',
                'merchant_order_id' => 'PAY-' . $payment->id . '-' . time(),
                'billing_data' => [
                    'first_name' => $payment->student->name ?? 'student',
                    'email' => $payment->student->email ?? 'student@lms.local',
                    'phone_number' => $payment->student->phone ?? '+201000000000',
                ],
            ]);
            $clientSecret = $res->json('client_secret');

            return $clientSecret ? 'https://accept.paymob.com/unifiedcheckout/?publicKey=' . config('services.onlinepay.paymob_public') . '&clientSecret=' . $clientSecret : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function fawryCharge(Payment $payment): ?array
    {
        $key = config('services.onlinepay.fawry_key');
        if (! $key) {
            return null; // mock
        }

        try {
            $merchant = config('services.onlinepay.fawry_merchant');
            $ref = 'PAY-' . $payment->id . '-' . time();
            $signature = hash('sha256', $merchant . $ref . number_format((float) $payment->remaining, 2, '.', '') . $key);
            $res = Http::timeout(20)->post('https://www.atfawry.com/ECommerceWebService/rest/payments/charge', [
                'merchantCode' => $merchant,
                'merchantRefNum' => $ref,
                'paymentAmount' => (float) $payment->remaining,
                'signature' => $signature,
                'customer' => ['name' => $payment->student->name ?? '', 'mobile' => $payment->student->phone ?? ''],
            ]);

            return $res->successful() ? $res->json() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    // التحقق من callback (HMAC حسب البوابة)
    public function verifyCallback(string $provider, array $payload): bool
    {
        if ($provider === 'paymob') {
            $hmac = $payload['hmac'] ?? '';
            $secret = config('services.onlinepay.paymob_hmac') ?? '';
            if (! $secret || ! $hmac) {
                return false;
            }
            $keys = ['amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction', 'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment', 'is_voided', 'order.id', 'owner', 'pending', 'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success'];
            $obj = $payload['obj'] ?? [];
            $concatenated = implode('', array_map(function ($k) use ($obj) {
                $v = data_get($obj, $k, '');

                return is_bool($v) ? ($v ? 'true' : 'false') : (string) $v;
            }, $keys));

            return hash_equals(hash_hmac('sha512', $concatenated, $secret), strtolower((string) $hmac));
        }

        if ($provider === 'fawry') {
            $key = config('services.onlinepay.fawry_key') ?? '';
            $sig = $payload['signature'] ?? $payload['messageSignature'] ?? '';
            if (! $key || ! $sig) {
                return false;
            }
            $expected = hash('sha256', ($payload['merchantRefNumber'] ?? '') . ($payload['orderAmount'] ?? '') . $key);

            return hash_equals($expected, $sig);
        }

        return false;
    }

    /**
     * يستخرج من callback موثّق: رقم الفاتورة + مرجع العملية عند البوابة + المبلغ + هل نجحت.
     * مرجع التاجر بصيغة PAY-{payment_id}-{time} (نفس اللي بنبعته في paymobIntention/fawryCharge).
     *
     * @return array{payment_id: int, gateway_ref: string, amount: float, success: bool}|null
     */
    public function parseCallback(string $provider, array $payload): ?array
    {
        if ($provider === 'paymob') {
            $obj = $payload['obj'] ?? [];
            $merchantRef = (string) data_get($obj, 'order.merchant_order_id', '');
            $gatewayRef = (string) data_get($obj, 'id', '');
            $amount = ((float) data_get($obj, 'amount_cents', 0)) / 100;
            $success = filter_var(data_get($obj, 'success'), FILTER_VALIDATE_BOOLEAN)
                && ! filter_var(data_get($obj, 'pending'), FILTER_VALIDATE_BOOLEAN)
                && ! filter_var(data_get($obj, 'is_refunded'), FILTER_VALIDATE_BOOLEAN)
                && ! filter_var(data_get($obj, 'is_voided'), FILTER_VALIDATE_BOOLEAN);
        } else {
            $merchantRef = (string) ($payload['merchantRefNumber'] ?? '');
            $gatewayRef = (string) ($payload['fawryRefNumber'] ?? $payload['referenceNumber'] ?? '');
            $amount = (float) ($payload['orderAmount'] ?? 0);
            $success = strtoupper((string) ($payload['orderStatus'] ?? '')) === 'PAID';
        }

        if (! preg_match('/^PAY-(\d+)-\d+$/', $merchantRef, $m) || $gatewayRef === '') {
            return null;
        }

        return ['payment_id' => (int) $m[1], 'gateway_ref' => $gatewayRef, 'amount' => $amount, 'success' => $success];
    }
}
