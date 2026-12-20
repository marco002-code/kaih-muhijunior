<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SsoAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sso.base_url'      => 'https://sso.muhijunior.id',
            'sso.client_id'     => 'test-client-id',
            'sso.client_secret' => 'test-client-secret',
            'sso.redirect_uri'  => 'https://kaih.muhijunior.id/auth/sso/callback',
        ]);
    }

    public function test_redirect_sends_user_to_sso_authorize_endpoint_with_state(): void
    {
        $response = $this->get(route('sso.redirect'));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://sso.muhijunior.id/oauth/authorize?', $location);
        $this->assertStringContainsString('client_id=test-client-id', $location);
        $this->assertStringContainsString('response_type=code', $location);
        $this->assertNotEmpty(session('sso_state'));
    }

    public function test_callback_rejects_student_role_and_redirects_to_student_login(): void
    {
        Http::fake([
            'https://sso.muhijunior.id/oauth/token' => Http::response([
                'access_token' => 'fake-access-token',
                'token_type'   => 'Bearer',
            ], 200),
            'https://sso.muhijunior.id/api/user' => Http::response([
                'name'            => 'Budi Santoso',
                'email'           => '2026001@siswa.muhijunior.id',
                'identity_number' => '2026001',
                'role'            => 'siswa',
            ], 200),
        ]);

        $response = $this->withSession(['sso_state' => 'valid-state'])
            ->get(route('sso.callback', ['code' => 'auth-code-123', 'state' => 'valid-state']));

        $response->assertRedirect(route('student.login'));
        $this->assertGuest();
    }

    public function test_callback_authenticates_teacher_and_links_teacher_record(): void
    {
        $teacher = Teacher::create([
            'nip'       => '1589828',
            'name'      => 'Guru BK',
            'email'     => 'bk@muhijunior.id',
            'is_bk'     => true,
            'is_active' => true,
        ]);

        Http::fake([
            'https://sso.muhijunior.id/oauth/token' => Http::response([
                'access_token' => 'fake-teacher-token',
            ], 200),
            'https://sso.muhijunior.id/api/user' => Http::response([
                'data' => [
                    'name'            => 'Guru BK',
                    'email'           => 'bk@muhijunior.id',
                    'identity_number' => '1589828',
                    'role'            => 'bk',
                ],
            ], 200),
        ]);

        $response = $this->withSession(['sso_state' => 'state-guru'])
            ->get(route('sso.callback', ['code' => 'code-guru', 'state' => 'state-guru']));

        $response->assertRedirect('/bk/dashboard');
        $this->assertAuthenticated();
        $this->assertEquals(UserRole::Bk, auth()->user()->role);
        $this->assertEquals(auth()->id(), $teacher->fresh()->user_id);
    }

    public function test_callback_detects_admin_role_from_sso_roles_array(): void
    {
        Http::fake([
            'https://sso.muhijunior.id/oauth/token' => Http::response([
                'access_token' => 'fake-admin-token',
            ], 200),
            'https://sso.muhijunior.id/api/user' => Http::response([
                'name'            => 'Admin SSO',
                'email'           => 'admin@muhijunior.id',
                'identity_number' => '888001',
                'roles'           => ['guru', 'admin'],
            ], 200),
        ]);

        $response = $this->withSession(['sso_state' => 'state-admin'])
            ->get(route('sso.callback', ['code' => 'code-admin', 'state' => 'state-admin']));

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
        $this->assertEquals(UserRole::Admin, auth()->user()->role);
        $this->assertTrue(auth()->user()->hasRole('admin'));
    }

    public function test_callback_rejects_invalid_state(): void
    {
        $response = $this->withSession(['sso_state' => 'expected-state'])
            ->get(route('sso.callback', ['code' => 'abc', 'state' => 'wrong-state']));

        $response->assertRedirect('/');
        $this->assertGuest();
    }
}
