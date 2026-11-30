<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * اختبارات أمان تسجيل الدخول: كلمة مرور خاطئة، حد المحاولات، تجديد الجلسة، الحسابات الموقوفة.
 */
class LoginSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;
    protected string $email;

    protected function setUp(): void
    {
        parent::setUp();

        $this->email = 'login_' . uniqid() . '@example.com';
        $this->user = User::create([
            'name'                 => 'Login Tester',
            'email'                => $this->email,
            'password'             => bcrypt('correct-password'),
            'status'               => 1,
            'permission_group_id'  => 1,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        RateLimiter::clear(strtolower($this->email) . '|127.0.0.1');
    }

    public function test_successful_login_regenerates_session_and_does_not_store_password_hash()
    {
        $this->startSession();
        $oldSessionId = session()->getId();

        $response = $this->post('/system/login', [
            'email'    => $this->email,
            'password' => 'correct-password',
            '_token'   => csrf_token(),
        ]);

        $response->assertStatus(200)->assertJson(['status' => true]);
        $this->assertNotEquals($oldSessionId, session()->getId(), 'يجب تجديد معرّف الجلسة بعد الدخول');
        $this->assertNull(session('user'), 'يجب ألا تُخزن بيانات المستخدم وكلمة المرور المشفرة في الجلسة');
        $this->assertTrue(auth('user')->check());
    }

    public function test_wrong_password_is_rejected()
    {
        $this->startSession();

        $this->post('/system/login', [
            'email'    => $this->email,
            'password' => 'wrong-password',
            '_token'   => csrf_token(),
        ])->assertStatus(400)->assertJson(['status' => false]);
    }

    public function test_login_is_throttled_after_five_failed_attempts()
    {
        $this->startSession();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/system/login', [
                'email'    => $this->email,
                'password' => 'wrong-password',
                '_token'   => csrf_token(),
            ])->assertStatus(400);
        }

        // حتى كلمة المرور الصحيحة تُرفض أثناء فترة الإيقاف
        $this->post('/system/login', [
            'email'    => $this->email,
            'password' => 'correct-password',
            '_token'   => csrf_token(),
        ])->assertStatus(429);
    }

    public function test_inactive_user_cannot_login()
    {
        $this->user->update(['status' => 0]);
        $this->startSession();

        $this->post('/system/login', [
            'email'    => $this->email,
            'password' => 'correct-password',
            '_token'   => csrf_token(),
        ])->assertStatus(400);
    }

    public function test_logout_requires_post_and_ends_session()
    {
        $this->startSession();
        $this->post('/system/login', [
            'email'    => $this->email,
            'password' => 'correct-password',
            '_token'   => csrf_token(),
        ])->assertStatus(200);

        // تسجيل الخروج عبر GET غير مسموح (يمنع إخراج المستخدم من رابط خارجي)
        $this->get('/system/logout')->assertStatus(405);

        $this->post('/system/logout', ['_token' => csrf_token()])->assertRedirect('/system/login');
        $this->assertFalse(auth('user')->check());
    }
}
