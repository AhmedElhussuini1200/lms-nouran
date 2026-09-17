<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class AuthTest extends LmsTestCase
{
    public function test_guest_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_page_loads(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_admin_can_login(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@lms.test',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonPath('url', route('admin.index'));
        $this->assertAuthenticatedAs($this->admin, 'admin');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@lms.test',
            'password' => 'wrong',
        ]);

        $response->assertRedirect();
        $this->assertGuest('admin');
    }

    public function test_blocked_user_cannot_login(): void
    {
        $this->student->update(['is_blocked' => 1]);

        $response = $this->post('/admin/login', [
            'email' => 's1@lms.test',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertGuest('admin');
    }

    public function test_each_role_sees_own_dashboard(): void
    {
        foreach (['admin' => $this->admin, 'teacher' => $this->teacher, 'student' => $this->student, 'parent' => $this->parent] as $type => $user) {
            $this->loginAs($user)->get('/dashboard')->assertOk();
        }
    }

    public function test_forgot_password_pages_load(): void
    {
        $this->get('/admin/forgot-password')->assertOk();
        $this->get('/admin/reset-password/fake-token')->assertOk();
    }

    public function test_password_reset_full_cycle(): void
    {
        Notification::fake();

        $this->post('/admin/forgot-password', ['email' => 's1@lms.test'])
            ->assertRedirect();

        Notification::assertSentTo($this->student, ResetPassword::class);

        $token = null;
        Notification::assertSentTo($this->student, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        $this->post('/admin/reset-password', [
            'token' => $token,
            'email' => 's1@lms.test',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('admin.login-form'));

        $this->assertTrue(Hash::check('new-password-123', $this->student->fresh()->password));

        // الدخول بالباسورد الجديدة يعمل
        $this->post('/admin/login', ['email' => 's1@lms.test', 'password' => 'new-password-123'])
            ->assertOk();
    }

    public function test_reset_fails_with_invalid_token(): void
    {
        $this->post('/admin/reset-password', [
            'token' => 'invalid-token',
            'email' => 's1@lms.test',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('password', $this->student->fresh()->password));
    }
}
