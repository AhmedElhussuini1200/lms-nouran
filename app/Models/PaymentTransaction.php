<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// حركة تحصيل على فاتورة — لا تتعدل بعد التسجيل غير حالتها (pending → approved/rejected)
class PaymentTransaction extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = [
        'payment_id', 'amount', 'method', 'source', 'status', 'receipt_image', 'gateway_ref',
        'paid_by', 'payer_name', 'created_by', 'reviewed_by', 'approved_at', 'note',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function payer()
    {
        return $this->belongsTo(Admin::class, 'paid_by');
    }
}
