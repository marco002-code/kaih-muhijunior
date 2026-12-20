<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\KaihPeriod;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaihWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected AcademicYear $year;
    protected KaihPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        $this->year = AcademicYear::create([
            'code'      => '2026/2027-GANJIL',
            'year'      => '2026/2027',
            'name'      => '2026/2027 Ganjil',
            'is_active' => true,
        ]);

        $this->period = KaihPeriod::create([
            'academic_year_id' => $this->year->id,
            'title'            => 'KAIH Semester Ganjil 2026/2027',
            'start_date'       => now()->startOfWeek()->toDateString(),
            'end_date'         => now()->startOfWeek()->addDays(27)->toDateString(),
            'is_active'        => true,
        ]);
    }

    public function test_role_middleware_blocks_unauthorized_access(): void
    {
        $studentUser = User::factory()->create([
            'role'      => UserRole::Siswa,
            'roles'     => ['siswa'],
            'is_active' => true,
        ]);

        $this->actingAs($studentUser)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($studentUser)->get('/admin/tahun-ajaran')->assertForbidden();
        $this->actingAs($studentUser)->get('/bk/dashboard')->assertForbidden();
        $this->actingAs($studentUser)->get('/wali-kelas/dashboard')->assertForbidden();
        $this->actingAs($studentUser)->get('/siswa/dashboard')->assertOk();
    }

    public function test_admin_can_create_and_activate_academic_year(): void
    {
        $admin = User::factory()->create([
            'role'      => UserRole::Admin,
            'roles'     => ['admin'],
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/admin/tahun-ajaran', [
            'code'      => '2026/2027-GENAP',
            'year'      => '2026/2027',
            'name'      => '2026/2027 Genap',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('academic_years', ['code' => '2026/2027-GENAP', 'is_active' => true]);
        $this->assertDatabaseHas('academic_years', ['code' => '2026/2027-GANJIL', 'is_active' => false]);
    }

    public function test_student_can_submit_daily_kaih_log_and_update_weekly_score(): void
    {
        $classroom = Classroom::create([
            'academic_year_id' => $this->year->id,
            'name'             => 'VII A',
            'grade_level'      => 7,
        ]);

        $studentUser = User::factory()->create([
            'role'      => UserRole::Siswa,
            'roles'     => ['siswa'],
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id'      => $studentUser->id,
            'classroom_id' => $classroom->id,
            'nis'          => '2026001',
            'name'         => 'Siswa Rajin',
            'is_active'    => true,
        ]);

        $logDate = now()->startOfWeek()->toDateString();

        $response = $this->actingAs($studentUser)->post('/siswa/log', [
            'log_date' => $logDate,
            'habits'   => [
                'bangun_pagi'   => ['is_completed' => '1', 'time_value' => '04:45'],
                'beribadah'     => ['is_completed' => '1'],
                'berolahraga'   => ['is_completed' => '1', 'duration_minutes' => 30],
                'makan_sehat'   => ['is_completed' => '1'],
                'gemar_belajar' => ['is_completed' => '1', 'duration_minutes' => 60],
                'bermasyarakat' => ['is_completed' => '1'],
                'tidur_cepat'   => ['is_completed' => '1', 'time_value' => '21:15'],
            ],
        ]);

        $response->assertRedirect('/siswa/dashboard');
        $response->assertSessionHas('kaih_saved', [
            'date'       => $logDate,
            'date_label' => \App\Services\KaihReportService::formatDateId($logDate),
            'score'      => 7,
            'total'      => 7,
        ]);

        $this->actingAs($studentUser)
            ->get('/siswa/laporan/mingguan/1')
            ->assertOk()
            ->assertSee('Ahad')
            ->assertSee('Sabtu')
            ->assertSee('Bangun Pagi')
            ->assertSee('04:45');

        $this->assertDatabaseHas('kaih_weekly_evaluations', [
            'student_id'     => $student->id,
            'kaih_period_id' => $this->period->id,
            'week_number'    => 1,
            'total_score'    => 7,
            'category'       => 'Perlu Pembimbingan',
        ]);
    }

    public function test_bk_and_wali_kelas_can_save_evaluation_notes(): void
    {
        $waliUser = User::factory()->create(['role' => UserRole::WaliKelas, 'roles' => ['wali_kelas'], 'is_active' => true]);
        $waliTeacher = Teacher::create(['user_id' => $waliUser->id, 'nip' => '111', 'name' => 'Wali VII A', 'is_active' => true]);
        $classroom = Classroom::create([
            'academic_year_id'    => $this->year->id,
            'name'                => 'VII A',
            'grade_level'         => 7,
            'homeroom_teacher_id' => $waliTeacher->id,
        ]);
        $student = Student::create(['classroom_id' => $classroom->id, 'nis' => '2026002', 'name' => 'Siswa B', 'is_active' => true]);

        $bkUser = User::factory()->create(['role' => UserRole::Bk, 'roles' => ['bk'], 'is_active' => true]);
        Teacher::create(['user_id' => $bkUser->id, 'nip' => '222', 'name' => 'Guru BK', 'is_bk' => true, 'is_active' => true]);

        $this->actingAs($waliUser)->post("/wali-kelas/siswa/{$student->id}/note", [
            'week_number'   => 1,
            'homeroom_note' => 'Tingkatkan konsistensi.',
        ])->assertRedirect();

        $this->actingAs($bkUser)->post("/bk/siswa/{$student->id}/note", [
            'week_number' => 1,
            'bk_note'     => 'Sudah dijadwalkan pendampingan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('kaih_weekly_evaluations', [
            'student_id'    => $student->id,
            'homeroom_note' => 'Tingkatkan konsistensi.',
            'bk_note'       => 'Sudah dijadwalkan pendampingan.',
        ]);
    }

    public function test_wali_kelas_is_restricted_to_own_assigned_classroom(): void
    {
        $waliUser = User::factory()->create(['role' => UserRole::WaliKelas, 'roles' => ['wali_kelas'], 'is_active' => true]);
        $waliTeacher = Teacher::create(['user_id' => $waliUser->id, 'nip' => '333', 'name' => 'Wali VII A', 'is_active' => true]);

        $classA = Classroom::create([
            'academic_year_id'    => $this->year->id,
            'name'                => 'VII A',
            'grade_level'         => 7,
            'homeroom_teacher_id' => $waliTeacher->id,
        ]);
        $classB = Classroom::create([
            'academic_year_id' => $this->year->id,
            'name'             => 'VII B',
            'grade_level'      => 7,
        ]);

        Student::create(['classroom_id' => $classA->id, 'nis' => '2026101', 'name' => 'Siswa Kelas A', 'is_active' => true]);
        $studentB = Student::create(['classroom_id' => $classB->id, 'nis' => '2026102', 'name' => 'Siswa Kelas B', 'is_active' => true]);

        // Mencoba akses classroom_id kelas B tetap hanya menampilkan kelas A
        $this->actingAs($waliUser)
            ->get("/wali-kelas/dashboard?classroom_id={$classB->id}")
            ->assertOk()
            ->assertSee('Siswa Kelas A')
            ->assertDontSee('Siswa Kelas B');

        // Mencoba simpan catatan ke siswa kelas B harus 403
        $this->actingAs($waliUser)
            ->post("/wali-kelas/siswa/{$studentB->id}/note", [
                'week_number'   => 1,
                'homeroom_note' => 'Seharusnya ditolak',
            ])
            ->assertForbidden();

        // Wali kelas tanpa record teacher tidak boleh melihat kelas mana pun
        $unlinkedWali = User::factory()->create(['role' => UserRole::WaliKelas, 'roles' => ['wali_kelas'], 'is_active' => true]);
        $this->actingAs($unlinkedWali)
            ->get('/wali-kelas/dashboard')
            ->assertOk()
            ->assertDontSee('Siswa Kelas A')
            ->assertDontSee('Siswa Kelas B');

        // Ringkasan (/guru/dashboard) untuk wali kelas hanya menghitung kelas & siswa perwaliannya
        $this->actingAs($waliUser)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Kelas Perwalian: VII A');
    }

    public function test_admin_can_delete_empty_period_but_locked_period_is_protected(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'roles' => ['admin'], 'is_active' => true]);

        $emptyPeriod = KaihPeriod::create([
            'academic_year_id' => $this->year->id,
            'title'            => 'Periode Kosong',
            'start_date'       => '2027-02-01',
            'end_date'         => '2027-02-28',
            'is_active'        => false,
        ]);

        // Tambah 1 evaluasi pada $this->period sehingga terkunci
        $student = Student::create(['nis' => '2026999', 'name' => 'Siswa Lock', 'is_active' => true]);
        \App\Models\KaihWeeklyEvaluation::create([
            'student_id'     => $student->id,
            'kaih_period_id' => $this->period->id,
            'week_number'    => 1,
            'total_score'    => 10,
            'category'       => 'Perlu Pembimbingan',
        ]);

        $this->actingAs($admin)
            ->get('/admin/periode')
            ->assertOk()
            ->assertSee('Terkunci');

        $this->actingAs($admin)
            ->delete("/admin/periode/{$this->period->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('kaih_periods', ['id' => $this->period->id]);

        $this->actingAs($admin)
            ->delete("/admin/periode/{$emptyPeriod->id}")
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('kaih_periods', ['id' => $emptyPeriod->id]);

        // Edit judul dan rentang tanggal periode
        $this->actingAs($admin)
            ->put("/admin/periode/{$this->period->id}", [
                'title'      => 'KAIH Semester Ganjil Revisi',
                'start_date' => '2026-12-01',
                'end_date'   => '2027-02-15',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kaih_periods', [
            'id'    => $this->period->id,
            'title' => 'KAIH Semester Ganjil Revisi',
        ]);
        $this->assertEquals('2027-02-15', $this->period->fresh()->end_date->format('Y-m-d'));
    }

    public function test_admin_can_manage_announcements_and_users_see_targeted_notif(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'roles' => ['admin'], 'is_active' => true]);
        $student = User::factory()->create(['role' => UserRole::Siswa, 'roles' => ['siswa'], 'is_active' => true]);

        $this->actingAs($admin)->post('/admin/notifikasi', [
            'title'       => 'Sertifikat Segera Hadir',
            'message'     => 'Desain sertifikat akan dirilis awal Januari.',
            'type'        => 'info',
            'target_role' => 'siswa',
            'is_active'   => '1',
        ])->assertRedirect();

        $this->actingAs($student)
            ->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Sertifikat Segera Hadir');
    }

    public function test_admin_bk_and_wali_kelas_can_export_pdf_and_excel_with_role_scoping(): void
    {
        $studentUser = User::factory()->create(['role' => UserRole::Siswa, 'roles' => ['siswa'], 'is_active' => true]);
        $this->actingAs($studentUser)->get('/export/excel')->assertForbidden();
        $this->actingAs($studentUser)->get('/export/pdf')->assertForbidden();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'roles' => ['admin'], 'is_active' => true]);
        $bk = User::factory()->create(['role' => UserRole::Bk, 'roles' => ['bk'], 'is_active' => true]);
        $wali = User::factory()->create(['role' => UserRole::WaliKelas, 'roles' => ['wali_kelas'], 'is_active' => true]);
        $waliTeacher = Teacher::create(['user_id' => $wali->id, 'nip' => '555', 'name' => 'Wali Export', 'is_active' => true]);

        $classA = Classroom::create(['academic_year_id' => $this->year->id, 'name' => 'VII A', 'grade_level' => 7, 'homeroom_teacher_id' => $waliTeacher->id]);
        $classB = Classroom::create(['academic_year_id' => $this->year->id, 'name' => 'VII B', 'grade_level' => 7]);
        Student::create(['classroom_id' => $classA->id, 'nis' => '2026501', 'name' => 'Siswa Alpha', 'is_active' => true]);
        Student::create(['classroom_id' => $classB->id, 'nis' => '2026502', 'name' => 'Siswa Beta', 'is_active' => true]);

        $this->actingAs($admin)->get('/export/excel?week=1')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($admin)->get('/export/pdf?week=1')->assertOk()->assertSee('Distribusi Kategori Capaian');

        $this->actingAs($bk)->get('/export/excel?scope=bk&week=1')->assertOk();
        $this->actingAs($bk)->get('/export/pdf?scope=bk&week=1')->assertOk()->assertSee('Prioritas Guru BK');

        // Wali kelas hanya boleh melihat siswa kelasnya sendiri meskipun classroom_id kelas B dikirim
        $waliPdf = $this->actingAs($wali)->get("/export/pdf?scope=wali&classroom_id={$classB->id}&week=1");
        $waliPdf->assertOk()
            ->assertSee('SISWA ALPHA')
            ->assertDontSee('SISWA BETA')
            ->assertSee('<svg', false);
    }

    public function test_indonesian_date_format(): void
    {
        $this->assertEquals('1 Januari 2026', \App\Services\KaihReportService::formatDateId('2026-01-01'));
    }
}
