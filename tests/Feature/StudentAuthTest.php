<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\User;
use App\Services\MasterSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AcademicYear::create([
            'code'      => '2026/2027-GANJIL',
            'year'      => '2026/2027',
            'name'      => '2026/2027 Ganjil',
            'is_active' => true,
        ]);
    }

    public function test_sync_students_creates_local_account_with_default_password_no_induk(): void
    {
        app(MasterSyncService::class)->syncStudents([
            [
                'nipd'            => '2026010',
                'nisn'            => '0012026010',
                'nama'            => 'Ahmad Fauzi',
                'jk'              => 'L',
                'rombel_saat_ini' => '7A',
                'status_siswa'    => 'aktif',
            ],
        ], deactivateMissing: false);

        $student = Student::with('user')->where('nis', '2026010')->first();

        $this->assertNotNull($student);
        $this->assertNotNull($student->user);
        $this->assertEquals(UserRole::Siswa, $student->user->role);
        $this->assertTrue(Hash::check('2026010', $student->user->password));
    }

    public function test_student_can_login_using_no_induk_and_default_password(): void
    {
        $user = User::create([
            'name'            => 'Siti Rahma',
            'email'           => '2026011@siswa.muhijunior.id',
            'identity_number' => '2026011',
            'sso_username'    => '2026011',
            'password'        => Hash::make('2026011'),
            'role'            => UserRole::Siswa,
            'roles'           => ['siswa'],
            'is_active'       => true,
        ]);

        Student::create([
            'user_id'   => $user->id,
            'nis'       => '2026011',
            'name'      => 'Siti Rahma',
            'is_active' => true,
        ]);

        $this->post('/login/siswa', [
            'no_induk' => '2026011',
            'password' => 'salah',
        ])->assertSessionHas('error');
        $this->assertGuest();

        $this->post('/login/siswa', [
            'no_induk' => '2026011',
            'password' => '2026011',
        ])->assertRedirect(route('siswa.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_reset_student_password_back_to_no_induk(): void
    {
        $admin = User::factory()->create([
            'role'      => UserRole::Admin,
            'roles'     => ['admin'],
            'is_active' => true,
        ]);

        $studentUser = User::create([
            'name'            => 'Budi',
            'email'           => '2026012@siswa.muhijunior.id',
            'identity_number' => '2026012',
            'sso_username'    => '2026012',
            'password'        => Hash::make('custom-password-123'),
            'role'            => UserRole::Siswa,
            'roles'           => ['siswa'],
            'is_active'       => true,
        ]);

        $student = Student::create([
            'user_id'   => $studentUser->id,
            'nis'       => '2026012',
            'name'      => 'Budi',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.students.reset-password', $student))
            ->assertRedirect();

        $this->assertTrue(Hash::check('2026012', $studentUser->fresh()->password));
    }

    public function test_admin_can_bulk_reset_student_passwords_by_selection_and_classroom(): void
    {
        $admin = User::factory()->create([
            'role'      => UserRole::Admin,
            'roles'     => ['admin'],
            'is_active' => true,
        ]);

        $year = \App\Models\AcademicYear::where('is_active', true)->first();
        $class7a = \App\Models\Classroom::create([
            'academic_year_id' => $year->id,
            'name'             => 'VII A',
            'grade_level'      => 7,
        ]);

        $u1 = User::create([
            'name' => 'Siswa 1', 'email' => '2026021@siswa.muhijunior.id',
            'identity_number' => '2026021', 'sso_username' => '2026021',
            'password' => Hash::make('custom-1'), 'role' => UserRole::Siswa, 'roles' => ['siswa'], 'is_active' => true,
        ]);
        $s1 = Student::create(['user_id' => $u1->id, 'classroom_id' => $class7a->id, 'nis' => '2026021', 'name' => 'Siswa 1', 'is_active' => true]);

        $u2 = User::create([
            'name' => 'Siswa 2', 'email' => '2026022@siswa.muhijunior.id',
            'identity_number' => '2026022', 'sso_username' => '2026022',
            'password' => Hash::make('custom-2'), 'role' => UserRole::Siswa, 'roles' => ['siswa'], 'is_active' => true,
        ]);
        $s2 = Student::create(['user_id' => $u2->id, 'classroom_id' => $class7a->id, 'nis' => '2026022', 'name' => 'Siswa 2', 'is_active' => true]);

        // Bulk by selected
        $this->actingAs($admin)->post(route('admin.students.reset-password-bulk'), [
            'mode'        => 'selected',
            'student_ids' => [$s1->id],
        ])->assertSessionHas('success');
        $this->assertTrue(Hash::check('2026021', $u1->fresh()->password));
        $this->assertFalse(Hash::check('2026022', $u2->fresh()->password));

        // Bulk by classroom
        $this->actingAs($admin)->post(route('admin.students.reset-password-bulk'), [
            'mode'         => 'classroom',
            'classroom_id' => $class7a->id,
        ])->assertSessionHas('success');
        $this->assertTrue(Hash::check('2026022', $u2->fresh()->password));
    }
}
