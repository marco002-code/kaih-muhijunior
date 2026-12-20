<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\MasterSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MasterSyncTest extends TestCase
{
    use RefreshDatabase;

    protected AcademicYear $academicYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->academicYear = AcademicYear::create([
            'code'      => '2026/2027-GANJIL',
            'year'      => '2026/2027',
            'name'      => '2026/2027 Ganjil',
            'is_active' => true,
        ]);
    }

    public function test_check_connection_returns_online_without_api_key(): void
    {
        Http::fake([
            'https://induk.muhijunior.id/api/ptk/guru*' => Http::response([
                'data' => [
                    ['nama' => 'Guru Test', 'nbm' => '123456'],
                ],
            ], 200),
        ]);

        $status = app(MasterSyncService::class)->checkConnection(forceRefresh: true);

        $this->assertTrue($status['connected']);
        $this->assertEquals('online', $status['status']);
    }

    public function test_sync_teachers_maps_roles_and_bk_flag(): void
    {
        Http::fake([
            'https://induk.muhijunior.id/api/ptk/guru*' => Http::response([
                'data' => [
                    [
                        'uuid'       => 'uuid-ks',
                        'nama'       => 'Pak Kepala',
                        'nbm'        => '999001',
                        'jenis_ptk'  => 'Guru - Kepala Sekolah',
                        'status_ptk' => 'Aktif',
                        'email'      => 'kepala@muhijunior.id',
                    ],
                    [
                        'uuid'       => 'uuid-bk',
                        'nama'       => 'Bu Konselor',
                        'nbm'        => '999002',
                        'jenis_ptk'  => 'Guru Bimbingan dan Konseling',
                        'status_ptk' => 'Aktif',
                        'email'      => 'bk@muhijunior.id',
                    ],
                    [
                        'uuid'       => 'uuid-guru',
                        'nama'       => 'Hugeng Seto Pranowo',
                        'nbm'        => '1589828',
                        'jenis_ptk'  => 'Guru',
                        'status_ptk' => 'Aktif',
                        'email'      => 'hugeng@muhijunior.id',
                    ],
                ],
            ], 200),
        ]);

        $result = app(MasterSyncService::class)->syncTeachers();

        $this->assertTrue($result['success']);
        $this->assertEquals(3, $result['created']);

        $this->assertEquals(UserRole::KepalaSekolah, User::where('identity_number', '999001')->first()?->role);
        $this->assertEquals(UserRole::Bk, User::where('identity_number', '999002')->first()?->role);
        $this->assertTrue(Teacher::where('nip', '999002')->first()?->is_bk);
        $this->assertEquals(UserRole::Guru, User::where('identity_number', '1589828')->first()?->role);
    }

    public function test_sync_classrooms_preserves_homeroom_and_falls_back_to_students_endpoint(): void
    {
        $teacher = Teacher::create([
            'name'  => 'Wali Kelas VII B',
            'nip'   => '12345678',
            'email' => 'wali@muhijunior.id',
        ]);

        $classroom = Classroom::create([
            'academic_year_id'    => $this->academicYear->id,
            'name'                => 'VII B',
            'grade_level'         => 7,
            'homeroom_teacher_id' => $teacher->id,
        ]);

        Http::fake([
            'https://induk.muhijunior.id/api/v1/classes*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/classes*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/rombel*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/peserta-didik*' => Http::response([
                'data' => [
                    ['nama' => 'Siswa 1', 'rombel_saat_ini' => 'VII-B'],
                    ['nama' => 'Siswa 2', 'rombel_saat_ini' => '8A'],
                ],
                'links' => ['next' => null],
            ], 200),
        ]);

        $result = app(MasterSyncService::class)->syncClassrooms();

        $this->assertTrue($result['success']);
        $this->assertEquals($teacher->id, $classroom->fresh()->homeroom_teacher_id);
        $this->assertDatabaseHas('classrooms', ['name' => 'VIII A', 'grade_level' => 8]);
    }

    public function test_sync_students_uses_cursor_pagination_and_soft_disables_missing(): void
    {
        $class7a = Classroom::create([
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'VII A',
            'grade_level'      => 7,
        ]);

        Student::create([
            'nis'          => '000999',
            'name'         => 'Siswa Mutasi',
            'classroom_id' => $class7a->id,
            'is_active'    => true,
        ]);

        Http::fake([
            'https://induk.muhijunior.id/api/peserta-didik?page=2' => Http::response([
                'data' => [
                    [
                        'nipd'            => '1002',
                        'nisn'            => '001002',
                        'nama'            => 'Siti Aminah',
                        'jk'              => 'P',
                        'rombel_saat_ini' => '7A',
                        'status_siswa'    => 'aktif',
                    ],
                ],
                'links' => ['next' => null],
            ], 200),
            'https://induk.muhijunior.id/api/peserta-didik' => Http::response([
                'data' => [
                    [
                        'nipd'            => '1001',
                        'nisn'            => '001001',
                        'nama'            => 'Budi Santoso',
                        'jk'              => 'L',
                        'rombel_saat_ini' => 'VII-A',
                        'status_siswa'    => 'aktif',
                    ],
                ],
                'links' => ['next' => 'https://induk.muhijunior.id/api/peserta-didik?page=2'],
            ], 200),
        ]);

        $result = app(MasterSyncService::class)->syncStudents();

        $this->assertTrue($result['success']);
        $this->assertEquals(2, $result['created']);
        $this->assertEquals(1, $result['deactivated']);

        $this->assertDatabaseHas('students', ['nis' => '1001', 'classroom_id' => $class7a->id, 'is_active' => true]);
        $this->assertDatabaseHas('students', ['nis' => '1002', 'classroom_id' => $class7a->id, 'is_active' => true]);
        $this->assertDatabaseHas('students', ['nis' => '000999', 'is_active' => false]);
    }

    public function test_sync_master_command_runs_successfully(): void
    {
        Http::fake([
            'https://induk.muhijunior.id/api/v1/academic-years*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/academic-years*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/ptk/guru*' => Http::response(['data' => []], 200),
            'https://induk.muhijunior.id/api/v1/classes*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/classes*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/rombel*' => Http::response([], 404),
            'https://induk.muhijunior.id/api/peserta-didik*' => Http::response(['data' => [], 'links' => ['next' => null]], 200),
        ]);

        $this->artisan('kaih:sync-master --entity=all')
            ->assertExitCode(0);

        $this->assertDatabaseHas('sync_logs', ['entity' => 'all', 'status' => 'success']);
    }

    public function test_normalize_class_name_handles_various_formats(): void
    {
        $this->assertEquals('VII A', MasterSyncService::normalizeClassName('7A'));
        $this->assertEquals('VII A', MasterSyncService::normalizeClassName('7 A'));
        $this->assertEquals('VII A', MasterSyncService::normalizeClassName('Kelas 7A'));
        $this->assertEquals('VII A', MasterSyncService::normalizeClassName('VII-A'));
        $this->assertEquals('VIII B', MasterSyncService::normalizeClassName('8B'));
        $this->assertEquals('IX C', MasterSyncService::normalizeClassName('9C'));
    }
}
