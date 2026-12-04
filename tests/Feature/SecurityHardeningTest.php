<?php

namespace Tests\Feature;

use App\Http\Requests\RegisterCitizenRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_security_headers_are_applied_to_html_and_redirects(): void
    {
        $login = $this->get('/login');
        $login->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->assertHeader('X-XSS-Protection', '0');

        $csp = (string) $login->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);

        $redirect = $this->get('/admin/users');
        $redirect->assertRedirect('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_authenticated_responses_default_to_no_store_cache_control(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_registration_captcha_is_invalidated_after_three_failed_attempts(): void
    {
        $this->withSession([
            'registration_captcha' => [
                'hash' => Hash::make('ABC234'),
                'expires' => now()->addMinutes(5)->timestamp,
                'attempts' => 0,
            ],
        ]);

        $this->postJson('/register/captcha/check', ['captcha' => 'WRONG1'])->assertOk()->assertJson(['valid' => false]);
        $this->postJson('/register/captcha/check', ['captcha' => 'WRONG2'])->assertOk()->assertJson(['valid' => false]);
        $this->assertTrue(session()->has('registration_captcha'));

        $this->postJson('/register/captcha/check', ['captcha' => 'WRONG3'])->assertOk()->assertJson(['valid' => false]);
        $this->assertFalse(session()->has('registration_captcha'));

        $this->postJson('/register/captcha/check', ['captcha' => 'ABC234'])->assertOk()->assertJson(['valid' => false]);
    }

    public function test_employee_password_reset_requires_complexity(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $token = Password::createToken($employee);

        $this->post('/reset-password', [
            'email' => $employee->email,
            'token' => $token,
            'password' => 'alllowercaseonly12',
            'password_confirmation' => 'alllowercaseonly12',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_creating_employee_requires_strong_password_complexity(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post('/admin/employees', [
            'name' => 'موظف اختبار',
            'username' => 'emp_weak_pw',
            'email' => 'emp_weak_pw@example.test',
            'role' => 'employee',
            'is_active' => 1,
            'report_scope' => 'none',
            'can_export_reports' => 0,
            'password' => 'simplepassword123',
            'password_confirmation' => 'simplepassword123',
        ])->assertSessionHasErrors('password');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['identifier' => 'nobody@example.test', 'password' => 'WrongPass123!']);
        }

        $this->post('/login', ['identifier' => 'nobody@example.test', 'password' => 'WrongPass123!'])
            ->assertStatus(429);
    }

    public function test_remote_activation_rejects_spoofed_image_payload(): void
    {
        $citizen = User::factory()->create([
            'role' => 'citizen',
            'is_active' => true,
            'registration_status' => 'pending_activation',
        ]);

        $fakeImage = UploadedFile::fake()->createWithContent('evil.png', 'not-a-real-png-image');

        $this->actingAs($citizen)->post('/citizen/account/activation/documents', [
            'document_kind' => 'birth_certificate',
            'no_physical_card' => '1',
            'selfie_capture_acknowledged' => '1',
            'declaration' => '1',
            'front' => $fakeImage,
            'selfie' => $fakeImage,
        ])->assertSessionHasErrors(['front', 'selfie']);
    }
}
