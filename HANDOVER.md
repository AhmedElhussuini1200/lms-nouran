# HANDOVER — استكمال العمل (آخر تحديث: 2026-10-09)

## ما تم في جلسة 2026-10-09 (غير معمول له commit)
- **أمان**: صلاحية + مرة واحدة للكوبون، callback البوابة يسجل على الفاتورة الصحيحة مرة واحدة، استثناء الـ webhooks من CSRF، مفتاح بوابة الواتساب إلزامي، throttle على الدخول.
- **الماليات على دفتر حركات** (`payment_transactions`): أرصدة الفاتورة مشتقة منه عبر `App\Services\Finance\LedgerService` — لا تعدّل `paid_amount` مباشرة.
  - فاتورة لكل (طالب + مدرس + شهر) — عمود `payments.teacher_id`.
  - نصيب المدرس يترحّل لمحفظته عند الاعتماد فقط وعلى مبلغ الحركة؛ التصحيح بالسالب يعكسه.
  - النسبة: `admins.share_percent` لكل مدرس، والافتراضي `config/lms.php` (10%).
  - المدرس يشوف ويعتمد فواتيره فقط (`PaymentPolicy::review`).
  - صفحة الخزنة `/dashboard/finance` (إدارة): تحصيل معتمد، أنصبة، مصروفات، صافي، صرف مستحقات.
- **الواجهة**: هيكل جديد (`dashboard/partials/master|aside|header|footer` + `public/assets/css/lms-shell.css`)، القائمة من `App\Support\DashboardNav` حسب الدور، لوحة المدرس اتكتبت من جديد، صفحات الدخول على `auth/layout`.
- التستات: **65/65** (`PaymentSecurityTest`, `FinanceLedgerTest` جداد).

## ما تم في جلسة 2026-10-30 — تجهيز الإنتاج (غير معمول له commit)
- **صلاحيات**: السلة `role:admin`؛ `Admin::canAccessContent()` هو مرجع الوصول للمحتوى (الطالب: الصف + المدرسين المسجل معاهم، وبدون أي تسجيل يفضل على الصف)؛ البث والتعليقات والتقارير والمتعثرين والواتساب معزولين بالمدرس.
- **حسابات**: `EnsureAccountActive` (الحظر فوري للجلسة والتوكن)، `must_change_password` + `EnsurePasswordChanged` للحسابات بكلمة افتراضية، الدخول واستعادة كلمة المرور لا يكشفان وجود الإيميل.
- **الدفع**: OTP لا يتثبت ولا يتسجل نصه في الإنتاج، وفشل الإرسال يظهر للمستخدم، throttle على confirm/verify، خطأ DB في الـ webhook يرجع 500.
- **البوابة**: `127.0.0.1` ومفتاح إلزامي؛ الداشبورد ياخد QR/الحالة عبر `whatsapp/gateway/*` (إدارة فقط).
- **بنية**: migration لـ `personal_access_tokens`، seeders آمنة، `config/trustedproxy.php`، `Africa/Cairo`، `composer.json` مثبت على `platform.php=8.4.0`، الدليل `docs/deployment.md` و`.env.production.example`.
- **قاعدة الدفع**: `Course::visibleTo($user)` مرجع ظهور الحصص (قوائم، تقويم، داشبورد، API، AI، تذكيرات)، و`isLockedFor` للفتح المباشر/البث/QR. الحصة تتقفل لو فاتورة (طالب + مدرس + شهر الحصة) غير مسددة بالكامل بمبلغ معتمد؛ المعلق والجزئي لا يفتحان، وشهر بلا فاتورة مفتوح. الفيديو والواجب والامتحان غير مقفولين بالدفع.
- **ولي الأمر**: `LimitParentAccess` قائمة مسموحات (أي صفحة جديدة ممنوعة عليه لحد ما تتضاف)، والمحتوى يتفلتر بأبنائه عبر `limitToChildrenContent`.
- التستات: **99/99** (`ProductionHardeningTest`). `composer audit` و`npm audit` نضاف.

## القادم
1. تجربة Paymob/Fawry على بوابة حقيقية (التستات تحاكي الـ payload فقط؛ توقيع Fawry لم يُراجع). refund من البوابة لسه لا يُعكس على الدفتر.
2. نقل الإيصالات لـ disk خاص.
3. نقل إرسال الواتساب للـ queue، وتغيير كلمة المرور من الموبايل API.
4. تنظيف: ملفات `*.backup` في `resources/views`، `routes/tes`، `resources/views/auth/userLogin.blade.php`، بقايا المشروع القديم في `dashboard_functions.php`، مجلد `lang/` الجذري غير مستخدم (التطبيق يقرأ `resources/lang`).
5. OTP fallback على الشاشة في local عند فشل الواتساب.

## ملاحظات تقنية
- التشغيل: `php artisan test` على MySQL (`lms_testing`).
- بعد أي تعديل راوتات لو فيه route cache: `php artisan route:clear`.
- الداشبورد Metronic vendored في `public/assets` — لا تفعّل `@vite` فيه. لون الهوية يغذّي متغيرات Metronic (`--bs-primary`) من `master.blade.php`.
- دفع الموبايل web-only + اللايف polling (Reverb opt-in).
