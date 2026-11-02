<?php

namespace Tests\Feature;

use App\Imports\StudentsImport;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Payment;
use App\Models\Video;
use App\Models\WhatsappLog;
use App\Services\Dashboard\PaymentCheckoutService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ProductionHardeningTest extends LmsTestCase
{
    // ---------- سلة المحذوفات ----------

    public function test_only_admin_can_use_trash(): void
    {
        $this->teacher2->delete();

        $this->loginAs($this->student)->get("/dashboard/trash/Admin/{$this->teacher2->id}")->assertForbidden();
        $this->loginAs($this->teacher)->delete("/dashboard/trash/Admin/{$this->teacher2->id}")->assertForbidden();
        $this->assertSoftDeleted('admins', ['id' => $this->teacher2->id]);

        $this->loginAs($this->admin)->get("/dashboard/trash/Admin/{$this->teacher2->id}")->assertOk();
        $this->assertNotSoftDeleted('admins', ['id' => $this->teacher2->id]);
    }

    // ---------- رفع الملفات ----------

    public function test_teacher_cannot_upload_php_as_assignment_file(): void
    {
        Storage::fake('public');

        $this->loginAs($this->teacher)->post('/dashboard/assignments', [
            'title' => 'up', 'grade' => '1_secondary',
            'file' => UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;'),
        ], $this->ajaxHeaders())->assertStatus(422);

        $this->assertDatabaseMissing('assignments', ['title' => 'up']);
    }

    public function test_image_helper_ignores_client_extension(): void
    {
        Storage::fake('public');

        // ملف حقيقي (مش fake): صورة صالحة باسم php — الامتداد لازم يطلع من المحتوى
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, UploadedFile::fake()->image('a.png')->getContent());
        $polyglot = new UploadedFile($path, 'shell.php', 'image/png', null, true);

        $this->assertMatchesRegularExpression('/^lms_\d+_\w{16}\.png$/', uploadImageToDirectory($polyglot, 'Video'));
        @unlink($path);
    }

    // ---------- العزل بين المدرسين ----------

    public function test_live_is_limited_to_course_owner_and_its_students(): void
    {
        $course = Course::create(['title' => 'c', 'grade' => '1_secondary', 'teacher_id' => $this->teacher->id, 'is_live' => true]);
        $other = $this->makeUser('s2@lms.test', 'student', '2_secondary');

        $this->loginAs($this->teacher2)->post("/dashboard/live/{$course->id}/stop")->assertForbidden();
        $this->assertTrue((bool) $course->fresh()->is_live);

        $this->loginAs($other)->get("/dashboard/live/{$course->id}")->assertForbidden();
        $this->loginAs($other)->get("/dashboard/live/{$course->id}/feed")->assertForbidden();
        $this->loginAs($this->student)->get("/dashboard/live/{$course->id}")->assertOk();
        $this->loginAs($this->teacher)->post("/dashboard/live/{$course->id}/stop")->assertRedirect();
    }

    public function test_enrolled_student_cannot_reach_other_teachers_content(): void
    {
        $this->student->enrolledTeachers()->attach($this->teacher->id);
        $mine = Video::create(['title' => 'a', 'grade' => '1_secondary', 'teacher_id' => $this->teacher->id, 'video_url' => 'https://example.com/a']);
        $other = Video::create(['title' => 'b', 'grade' => '1_secondary', 'teacher_id' => $this->teacher2->id, 'video_url' => 'https://example.com/b']);

        $this->loginAs($this->student)->get("/dashboard/videos/{$mine->id}")->assertOk();
        $this->loginAs($this->student)->get("/dashboard/videos/{$other->id}")->assertForbidden();
        $this->loginAs($this->student)->getJson("/dashboard/video/{$other->id}/comments")->assertForbidden();
    }

    public function test_parent_report_needs_enrollment_and_hides_other_teachers_data(): void
    {
        $this->loginAs($this->teacher2)->get("/dashboard/analytics/parent/{$this->student->id}")->assertForbidden();

        $this->student->enrolledTeachers()->attach($this->teacher->id);
        $this->loginAs($this->teacher)->get("/dashboard/analytics/parent/{$this->student->id}")->assertOk();
    }

    public function test_at_risk_shows_only_teachers_students(): void
    {
        $mine = $this->makeUser('mine@lms.test', 'student', '1_secondary');
        $mine->enrolledTeachers()->attach($this->teacher->id);

        $res = $this->loginAs($this->teacher)->get('/dashboard/analytics/at-risk')->assertOk();

        $res->assertSee('mine@lms.test');
        $res->assertDontSee('s1@lms.test');
    }

    public function test_grades_and_attendance_exports_are_scoped_to_teacher(): void
    {
        $exam = fn ($teacher, $title) => Exam::create([
            'title' => $title, 'grade' => '1_secondary', 'teacher_id' => $teacher->id,
            'exam_date' => now(), 'duration_minutes' => 30, 'total_marks' => 100,
        ]);
        ExamResult::create(['exam_id' => $exam($this->teacher, 'mine')->id, 'student_id' => $this->student->id, 'marks_obtained' => 90, 'submitted_at' => now()]);
        ExamResult::create(['exam_id' => $exam($this->teacher2, 'theirs')->id, 'student_id' => $this->student->id, 'marks_obtained' => 50, 'submitted_at' => now()]);

        $titles = fn ($user) => $this->xlsxColumn($this->loginAs($user)->get('/dashboard/reports/grades.xlsx'), 'exam');

        $this->assertSame(['mine'], $titles($this->teacher));
        $this->assertEqualsCanonicalizing(['mine', 'theirs'], $titles($this->admin));

        $course = Course::create(['title' => 'theirs', 'grade' => '1_secondary', 'teacher_id' => $this->teacher2->id]);
        Attendance::create(['course_id' => $course->id, 'student_id' => $this->student->id, 'date' => today(), 'status' => 'absent']);

        $this->assertSame([], $this->xlsxColumn($this->loginAs($this->teacher)->get('/dashboard/reports/attendance.xlsx'), 'course'));
    }

    protected function xlsxColumn($response, string $column): array
    {
        $response->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'report') . '.xlsx';
        ob_start();
        $response->baseResponse->sendContent();
        file_put_contents($path, ob_get_clean());

        try {
            return (new \Rap2hpoutre\FastExcel\FastExcel)->import($path)->pluck($column)->all();
        } catch (\Throwable) {
            return []; // ملف بدون صفوف
        } finally {
            @unlink($path);
        }
    }

    public function test_teacher_whatsapp_reaches_only_own_students_and_their_parents(): void
    {
        $this->student->enrolledTeachers()->attach($this->teacher->id);
        $stranger = $this->makeUser('far@lms.test', 'student', '1_secondary');

        $this->loginAs($this->teacher)->post('/dashboard/whatsapp/send', ['admin_ids' => [$stranger->id], 'message' => 'x'])->assertForbidden();
        $this->loginAs($this->teacher)->post('/dashboard/whatsapp/send', ['admin_ids' => [$this->parent->id], 'message' => 'x'])->assertRedirect();

        $page = $this->loginAs($this->teacher)->get('/dashboard/whatsapp')->assertOk();
        $page->assertSee('s1@lms.test');
        $page->assertDontSee('far@lms.test');
    }

    public function test_teacher_sees_only_own_whatsapp_logs(): void
    {
        WhatsappLog::create(['phone' => '201000000000', 'message' => 'secret-of-other', 'provider' => 'log', 'status' => 'sent', 'sent_by' => $this->teacher2->id]);

        $this->loginAs($this->teacher)->get('/dashboard/whatsapp/logs')->assertOk()->assertDontSee('secret-of-other');
        $this->loginAs($this->admin)->get('/dashboard/whatsapp/logs')->assertOk()->assertSee('secret-of-other');
    }

    public function test_gateway_proxy_is_admin_only(): void
    {
        $this->loginAs($this->teacher)->get('/dashboard/whatsapp/gateway/status')->assertForbidden();
        $this->loginAs($this->teacher)->get('/dashboard/whatsapp/gateway/qr')->assertForbidden();
    }

    // ---------- الحظر و API ----------

    public function test_blocked_user_loses_open_session(): void
    {
        $this->student->update(['is_blocked' => 1]);

        $this->loginAs($this->student->fresh())->get('/dashboard')->assertRedirect(route('admin.login-form'));
        $this->assertGuest('admin');
    }

    public function test_api_login_works_on_fresh_database_and_blocked_token_dies(): void
    {
        $token = $this->postJson('/api/login', ['email' => 's1@lms.test', 'password' => 'password'])
            ->assertOk()->json('token');

        $this->withHeader('Authorization', "Bearer $token")->getJson('/api/me')->assertOk();

        $this->student->update(['is_blocked' => 1]);
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer $token")->getJson('/api/me')->assertForbidden();
        $this->assertSame(0, $this->student->tokens()->count());
    }

    public function test_api_scopes_content_by_enrollment(): void
    {
        $this->student->enrolledTeachers()->attach($this->teacher->id);
        Video::create(['title' => 'mine', 'grade' => '1_secondary', 'teacher_id' => $this->teacher->id, 'video_url' => 'https://example.com/a']);
        Video::create(['title' => 'other', 'grade' => '1_secondary', 'teacher_id' => $this->teacher2->id, 'video_url' => 'https://example.com/b']);

        $this->actingAs($this->student, 'sanctum')->getJson('/api/videos')->assertOk()
            ->assertSee('mine')->assertDontSee('"other"', false);
    }

    // ---------- كلمات المرور والدخول ----------

    public function test_quick_add_creates_student_that_must_change_password(): void
    {
        $this->loginAs($this->admin)->post('/dashboard/admins-quick', ['rows' => [[
            'name' => 'x', 'email' => 'quick@lms.test', 'grade' => '1_secondary',
        ]]])->assertRedirect();

        $this->assertTrue((bool) Admin::where('email', 'quick@lms.test')->value('must_change_password'));
    }

    public function test_default_password_forces_change_before_dashboard(): void
    {
        $this->student->update(['must_change_password' => true]);
        $user = $this->student->fresh();

        $this->loginAs($user)->get('/dashboard')->assertRedirect(route('admin.admins.profile-info'));
        $this->loginAs($user)->get(route('admin.admins.profile-info'))->assertOk();

        $this->loginAs($user)->put(route('admin.admins.update-profile-password'), [
            'current_password' => 'password', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ]);

        $this->assertFalse((bool) $user->fresh()->must_change_password);
        $this->loginAs($user->fresh())->get('/dashboard')->assertOk();
    }

    public function test_login_does_not_reveal_whether_email_exists(): void
    {
        $unknown = $this->from('/admin/login')->post('/admin/login', ['email' => 'nobody@lms.test', 'password' => 'x']);
        $known = $this->from('/admin/login')->post('/admin/login', ['email' => 's1@lms.test', 'password' => 'x']);

        $this->assertSame(session('errors')?->keys(), ['password']);
        $unknown->assertRedirect();
        $known->assertRedirect();
    }

    public function test_forgot_password_answers_the_same_for_unknown_email(): void
    {
        $this->post('/admin/forgot-password', ['email' => 'nobody@lms.test'])->assertSessionHas('success');
    }

    // ---------- OTP ----------

    protected function invoice(): Payment
    {
        return Payment::create([
            'student_id' => $this->student->id, 'teacher_id' => $this->teacher->id,
            'month' => now()->format('Y-m'), 'amount' => 500, 'paid_amount' => 0,
            'status_id' => \App\Models\Status::first()?->id,
        ]);
    }

    public function test_otp_failure_is_reported_in_production_and_code_is_never_logged(): void
    {
        $this->app['env'] = 'production';
        config(['app.otp_fixed_code' => '111111', 'services.whatsapp.enabled' => false]);
        $payment = $this->invoice();

        $sent = app(PaymentCheckoutService::class)->sendOtp($payment, 100, $this->student);

        $this->assertFalse($sent);
        $this->assertSame('[redacted]', WhatsappLog::latest('id')->value('message'));

        // الكود الثابت متجاهل في الإنتاج
        $data = Cache::get("pay_otp:{$payment->id}:{$this->student->id}");
        $this->assertNotSame(hash('sha256', '111111'), $data['hash']);
    }

    public function test_verify_otp_is_rate_limited(): void
    {
        $payment = $this->invoice();

        $codes = [];
        for ($i = 0; $i < 11; $i++) {
            $codes[] = $this->loginAs($this->student)->post(route('admin.onlinepay.verify', $payment->id), ['code' => '000000'])->status();
        }

        $this->assertSame(429, end($codes));
    }

    public function test_ai_is_rate_limited(): void
    {
        $codes = [];
        for ($i = 0; $i < 21; $i++) {
            $codes[] = $this->loginAs($this->student)->postJson('/dashboard/ai/ask', ['question' => 'سؤال'])->status();
        }

        $this->assertSame(429, end($codes));
    }

    // ---------- الـ webhooks ----------

    public function test_webhook_db_failure_returns_500_so_gateway_retries(): void
    {
        $this->withoutExceptionHandling([\Illuminate\Database\QueryException::class]);
        config(['services.onlinepay.paymob_hmac' => 'secret']);

        $this->mock(\App\Services\OnlinePayService::class, function ($m) {
            $m->shouldReceive('verifyCallback')->andReturn(true);
            $m->shouldReceive('parseCallback')->andThrow(new \Illuminate\Database\QueryException('mysql', 'select 1', [], new \Exception('down')));
        });

        $this->post('/dashboard/payments/callback/paymob', [])->assertStatus(500);
    }

    // ---------- ولي الأمر: بيانات ابنه بس ----------

    public function test_parent_is_kept_to_childs_pages(): void
    {
        $course = Course::create(['title' => 'c', 'grade' => '1_secondary', 'teacher_id' => $this->teacher->id]);

        foreach (['/dashboard/leaderboard', '/dashboard/ai', "/dashboard/live/{$course->id}", '/dashboard/payments/monthly-pdf'] as $url) {
            $this->loginAs($this->parent)->get($url)->assertForbidden();
        }
        $this->loginAs($this->parent)->postJson("/dashboard/course/{$course->id}/comments", ['body' => 'x'])->assertForbidden();
        $this->loginAs($this->parent)->postJson("/dashboard/live/{$course->id}/message", ['message' => 'x'])->assertForbidden();

        $this->loginAs($this->parent)->get('/dashboard')->assertOk();
        $this->loginAs($this->parent)->get('/dashboard/payments')->assertOk();
    }

    public function test_parent_cannot_open_report_of_other_student(): void
    {
        $other = $this->makeUser('s2@lms.test', 'student', '1_secondary');

        $this->loginAs($this->parent)->get("/dashboard/analytics/parent/{$other->id}")->assertForbidden();
        $this->loginAs($this->parent)->get("/dashboard/analytics/parent/{$this->student->id}")->assertOk();
    }

    public function test_parent_lists_contain_only_content_of_childs_teachers(): void
    {
        $this->student->enrolledTeachers()->attach($this->teacher->id);
        Video::create(['title' => 'child-video', 'grade' => '1_secondary', 'teacher_id' => $this->teacher->id, 'video_url' => 'https://example.com/a']);
        Video::create(['title' => 'other-video', 'grade' => '1_secondary', 'teacher_id' => $this->teacher2->id, 'video_url' => 'https://example.com/b']);

        $this->loginAs($this->parent)->get('/dashboard/videos')->assertOk()
            ->assertSee('child-video')->assertDontSee('other-video');
    }

    // ---------- الحصة تظهر بعد الدفع ----------

    protected function monthCourse(string $title = 'حصة-الشهر'): Course
    {
        return Course::create(['title' => $title, 'grade' => '1_secondary', 'teacher_id' => $this->teacher->id, 'scheduled_at' => now()->addHour()]);
    }

    public function test_unpaid_student_does_not_see_course_anywhere(): void
    {
        $course = $this->monthCourse();
        $this->invoice();

        $this->loginAs($this->student)->get('/dashboard/courses')->assertOk()->assertDontSee('حصة-الشهر');
        $this->loginAs($this->student)->get('/dashboard')->assertOk()->assertDontSee('حصة-الشهر');
        $this->loginAs($this->student)->get('/dashboard/courses-events')->assertOk()->assertDontSee('حصة-الشهر', false);
        $this->loginAs($this->student)->get("/dashboard/courses/{$course->id}")->assertRedirect(route('admin.payments.index'));
        $this->loginAs($this->student)->get("/dashboard/live/{$course->id}/feed", ['Accept' => 'application/json'])->assertForbidden();

        $this->actingAs($this->student, 'sanctum')->getJson('/api/courses')->assertOk()->assertJsonCount(0, 'data');

        // ولي الأمر نفس الحكم
        $this->loginAs($this->parent)->get('/dashboard/courses')->assertOk()->assertDontSee('حصة-الشهر');
        $this->loginAs($this->parent)->get("/dashboard/courses/{$course->id}")->assertForbidden();
    }

    public function test_course_appears_only_after_payment_is_approved(): void
    {
        $course = $this->monthCourse();
        $invoice = $this->invoice();
        $ledger = app(\App\Services\Finance\LedgerService::class);

        // جزء من المبلغ → مقفولة
        $ledger->record($invoice, 200, ['source' => 'manual']);
        $this->assertTrue($course->isLockedFor($this->student));

        // الباقي بإيصال لسه ما اتراجعش → مقفولة
        $ledger->record($invoice, 300, ['source' => 'receipt', 'status' => \App\Models\PaymentTransaction::PENDING]);
        $this->assertTrue($course->isLockedFor($this->student));

        $ledger->approvePending($invoice, $this->teacher);
        $this->assertFalse($course->isLockedFor($this->student));
        $this->loginAs($this->student)->get("/dashboard/courses/{$course->id}")->assertOk();
    }

    public function test_invoice_of_one_teacher_or_month_does_not_lock_others(): void
    {
        $this->invoice();

        $otherTeacher = Course::create(['title' => 'o', 'grade' => '1_secondary', 'teacher_id' => $this->teacher2->id, 'scheduled_at' => now()]);
        $nextMonth = Course::create(['title' => 'n', 'grade' => '1_secondary', 'teacher_id' => $this->teacher->id, 'scheduled_at' => now()->addMonthNoOverflow()]);

        $this->assertFalse($otherTeacher->isLockedFor($this->student));
        $this->assertFalse($nextMonth->isLockedFor($this->student));
    }

    public function test_course_page_opens_for_each_role(): void
    {
        $course = $this->monthCourse();

        foreach ([$this->admin, $this->teacher, $this->student, $this->parent] as $user) {
            $this->loginAs($user)->get("/dashboard/courses/{$course->id}")->assertOk();
        }
    }

    public function test_locked_course_cannot_be_attended_by_qr(): void
    {
        $course = $this->monthCourse();
        $course->update(['qr_token' => 'tok']);
        $this->invoice();

        $this->loginAs($this->student)->get('/dashboard/attendance/scan/tok')->assertForbidden();
    }

    public function test_reminder_skips_locked_course(): void
    {
        $this->monthCourse();
        $invoice = $this->invoice();

        $this->artisan('lms:remind')->assertSuccessful();
        $this->assertDatabaseMissing('notifications', ['admin_id' => $this->student->id, 'title' => __('حصة اليوم')]);

        app(\App\Services\Finance\LedgerService::class)->record($invoice, 500, ['source' => 'manual']);

        $this->artisan('lms:remind')->assertSuccessful();
        $this->assertDatabaseHas('notifications', ['admin_id' => $this->student->id, 'title' => __('حصة اليوم')]);
    }

    // ---------- الـ seeders ----------

    public function test_owner_seeder_refuses_weak_password_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(\RuntimeException::class);
        (new \Database\Seeders\OwnerSeeder)->run();
    }

    public function test_owner_seeder_keeps_existing_password(): void
    {
        $seeder = new \Database\Seeders\OwnerSeeder;
        $seeder->run();
        $owner = Admin::where('email', 'ahmedsuperadmin@lms.com')->first();
        $owner->update(['password' => 'changed-by-owner']);

        $seeder->run();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('changed-by-owner', $owner->fresh()->password));
    }

    public function test_production_seed_creates_no_demo_accounts(): void
    {
        $this->app['env'] = 'production';
        putenv('OWNER_PASSWORD=a-long-enough-password');
        $_ENV['OWNER_PASSWORD'] = $_SERVER['OWNER_PASSWORD'] = 'a-long-enough-password';

        try {
            (new \Database\Seeders\DatabaseSeeder)->setContainer($this->app)->run();
        } finally {
            putenv('OWNER_PASSWORD');
            unset($_ENV['OWNER_PASSWORD'], $_SERVER['OWNER_PASSWORD']);
        }

        $this->assertDatabaseHas('admins', ['email' => 'ahmedsuperadmin@lms.com']);
        $this->assertDatabaseMissing('admins', ['email' => 'teacher@lms.com']);
    }
}
