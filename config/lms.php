<?php

return [
    // نسبة المدرس الافتراضية من كل تحصيل معتمد (%) — تتغير لكل مدرس من صفحة الخزنة
    'teacher_share_percent' => (float) env('LMS_TEACHER_SHARE_PERCENT', 10),
];
