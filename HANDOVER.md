# HANDOVER — استكمال العمل (آخر تحديث: 2026-09-17)

## ما تم إنجازه (committed)
- إصلاح 5 تستات فاشلة → **47/47 ناجح**
- مايجريشن `2026_09_17_020000_make_optional_lms_fields_nullable` (مطبقة على dev DB)
- OTP عشوائي (`OTP_FIXED_CODE` للـ local فقط)
- إشعار ولي الأمر عند تسليم الواجب + فتح مشاهدة الفيديو له (قراءة فقط)
- دورة نسيان/إعادة كلمة المرور كاملة (راوتات `admin.password.*` + فيوهات + 3 تستات)
- `config/broadcasting.php` + إصلاح `Broadcast::routes` إلى `web + auth:admin`
- تنظيف: حذف `assets/` الجذري، Tailwind v4، إصلاح `dir=`، تكملة `.env.example`

## القادم (مقترح ومعتمد من المستخدم — لم يُنفذ بعد)
1. **فاتورة لكل (طالب + مدرس + شهر)**: حالياً `unique(student_id, month)` يكسر باقات المدرس الثاني. الحل: إضافة `teacher_id`/`created_by` للـ unique + استخدام `current_teacher_id` بدل "أحدث حصة في الصف" في `PaymentCheckoutService::checkoutData` و`GrowthController::teacherCommission`.
2. **العمولة عند الاعتماد فقط**: نقل `teacherCommission` من `applyPayment` إلى `approve`، وبمبلغ الدفعة الجديدة (لا التراكمي)، + عكس القيد في `reject`.
3. **الكوبون مرة واحدة للفاتورة**: ربط coupon↔payment (عمود `coupon_id` أو pivot) ومنع التكرار.
4. **OTP fallback**: عرض الكود على الشاشة في بيئة local عند فشل الواتساب.
5. توثيق: سطر في README أن مشاهدة الفيديو مفتوحة لولي الأمر (قراءة فقط).

## ملاحظات تقنية
- التشغيل: `php artisan test` على MySQL (`lms_testing`).
- الداشبورد Metronic vendored في `public/assets` — لا تفعّل `@vite` فيه.
- دفع الموبايل web-only + اللايف polling (Reverb opt-in).
