<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'student_id', 'teacher_id', 'paid_by', 'payer_name', 'month', 'amount', 'paid_amount',
        'status_id', 'method', 'notes', 'created_by',
        'receipt_image', 'receipt_verified', 'verified_by', 'unverified_amount',
        'provider', 'transaction_ref', 'receipt_path', 'paid_at', 'coupon_id',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'receipt_verified' => 'boolean', 'paid_at' => 'datetime'];
    }

    public function student()
    {
        return $this->belongsTo(Admin::class, 'student_id');
    }

    // اللي دفع فعلاً (قد يكون ولي الأمر) — الفاتورة تفضل باسم الطالب
    public function payer()
    {
        return $this->belongsTo(Admin::class, 'paid_by');
    }

    public function getPayerLabelAttribute(): string
    {
        if ($this->payer) {
            return $this->payer->name . ($this->payer->type === 'parent' ? ' (' . __('ولي أمر') . ')' : '');
        }

        return $this->payer_name ?: '—';
    }

    public function teacher()
    {
        return $this->belongsTo(Admin::class, 'teacher_id');
    }

    public function transactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    // مدرس الفاتورة؛ للفواتير القديمة بدون مدرس: المدرس الحالي للطالب أو مدرسه الوحيد
    public function resolveTeacherId(): ?int
    {
        if ($this->teacher_id) {
            return (int) $this->teacher_id;
        }
        $student = $this->student;
        if (! $student) {
            return null;
        }
        if ($student->current_teacher_id) {
            return (int) $student->current_teacher_id;
        }
        $enrolled = $student->enrolledTeachers()->pluck('admins.id');

        return $enrolled->count() === 1 ? (int) $enrolled->first() : null;
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function getRemainingAttribute()
    {
        return (float) $this->amount - (float) $this->paid_amount;
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->remaining <= 0 && (float) $this->amount > 0;
    }
}
