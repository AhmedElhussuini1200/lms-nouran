<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'title',
        'description',
        'grade',
        'teacher_id',
        'subject',
        'scheduled_at',
        'price',
        'qr_token',
        'is_live',
        'live_url',
        'live_started_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'live_started_at' => 'datetime',
            'is_live' => 'boolean',
            'price' => 'decimal:2',
        ];
    }

    public function teacher()
    {
        return $this->belongsTo(Admin::class, 'teacher_id');
    }

    /**
     * الحصص اللي تظهر للمستخدم: الطالب حصص صفه من مدرسيه المدفوعة،
     * وولي الأمر نفس اللي أبناؤه يشوفوه — الإدارة والمدرس الفلترة عندهم في الـ Repository.
     */
    public function scopeVisibleTo($query, Admin $user)
    {
        if ($user->type === 'student') {
            $query->where('grade', $user->grade)->paidBy($user);
            $enrolled = $user->enrolledTeachers()->pluck('admins.id');
            $query->when($enrolled->isNotEmpty(), fn ($q) => $q->whereIn('teacher_id', $enrolled));
        }
        if ($user->type === 'parent') {
            $user->limitToChildrenContent($query, fn ($q, $child) => $q->paidBy($child));
        }

        return $query;
    }

    /**
     * يستبعد حصص شهر عليه فاتورة غير مسددة لنفس المدرس.
     * المعلق مراجعته مش محسوب مدفوع، وشهر بلا فاتورة مفتوح (مفيش مستحق عليه).
     */
    public function scopePaidBy($query, Admin $student)
    {
        $unpaid = Payment::where('student_id', $student->id)->whereNotNull('teacher_id')
            ->whereRaw('paid_amount - unverified_amount < amount')->get(['teacher_id', 'month']);

        foreach ($unpaid as $invoice) {
            $query->whereRaw(
                "NOT (courses.teacher_id <=> ? AND DATE_FORMAT(COALESCE(courses.scheduled_at, ?), '%Y-%m') = ?)",
                [$invoice->teacher_id, now()->toDateTimeString(), $invoice->month]
            );
        }

        return $query;
    }

    public function isLockedFor(Admin $student): bool
    {
        return ! static::whereKey($this->id)->paidBy($student)->exists();
    }

    public function liveMessages()
    {
        return $this->hasMany(LiveMessage::class, 'course_id')->latest()->limit(50);
    }

    // واجب الحصة + امتحان الحصة
    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'course_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'course_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'course_id');
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
