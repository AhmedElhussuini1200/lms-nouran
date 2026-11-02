<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Payment;

class PaymentPolicy
{
    // الطالب فاتورته — ولي الأمر فواتير أبنائه — المدرس فواتيره هو فقط — الإدارة الكل (Gate::before)
    public function pay(Admin $user, Payment $payment): bool
    {
        if ($user->type === 'teacher') {
            return $this->review($user, $payment);
        }
        if ($user->type === 'student') {
            return $payment->student_id === $user->id;
        }
        if ($user->type === 'parent') {
            return $user->students()->where('admins.id', $payment->student_id)->exists();
        }

        return false;
    }

    public function view(Admin $user, Payment $payment): bool
    {
        return $this->pay($user, $payment);
    }

    // اعتماد/رفض الإيصالات: مدرس الفاتورة فقط
    public function review(Admin $user, Payment $payment): bool
    {
        return $user->type === 'teacher' && (int) $payment->teacher_id === (int) $user->id;
    }
}
