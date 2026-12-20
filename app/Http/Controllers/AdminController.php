<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\KaihPeriod;
use App\Models\KaihWeeklyEvaluation;
use App\Models\Student;
use App\Models\SyncLog;
use App\Models\Teacher;
use App\Models\User;
use App\Services\MasterSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $activePeriod = KaihPeriod::where('is_active', true)->orderByDesc('start_date')->first();

        $gradeStats = [];
        foreach ([7, 8, 9] as $grade) {
            $baseQuery = KaihWeeklyEvaluation::query()
                ->when($activePeriod, fn ($q) => $q->where('kaih_period_id', $activePeriod->id))
                ->whereHas('student.classroom', fn ($q) => $q->where('grade_level', $grade));

            $sangatBaik = (clone $baseQuery)->where('category', 'Sangat Baik')->count();
            $baik = (clone $baseQuery)->where('category', 'Baik')->count();
            $perluBimbingan = (clone $baseQuery)->where('category', 'Perlu Pembimbingan')->count();
            $avgScore = $activePeriod ? round((float) (clone $baseQuery)->avg('total_score'), 1) : 0;

            $gradeStats[$grade] = [
                'label'           => "Kelas {$grade}",
                'sangat_baik'     => $sangatBaik,
                'baik'            => $baik,
                'perlu_bimbingan' => $perluBimbingan,
                'total'           => $sangatBaik + $baik + $perluBimbingan,
                'avg_score'       => $avgScore,
            ];
        }

        return view('admin.dashboard', [
            'activeYear'      => AcademicYear::where('is_active', true)->first(),
            'activePeriod'    => $activePeriod,
            'teachersCount'   => Teacher::where('is_active', true)->count(),
            'bkCount'         => Teacher::where('is_active', true)->where('is_bk', true)->count(),
            'classroomsCount' => Classroom::where('is_active', true)->count(),
            'studentsCount'   => Student::where('is_active', true)->count(),
            'recentSyncs'     => SyncLog::orderByDesc('started_at')->limit(5)->get(),
            'gradeStats'      => $gradeStats,
        ]);
    }

    public function academicYears(): View
    {
        $years = AcademicYear::withCount(['classrooms', 'kaihPeriods'])
            ->orderByDesc('is_active')
            ->orderByDesc('year')
            ->get();

        return view('admin.academic-years', compact('years'));
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code'      => ['required', 'string', 'max:32', 'unique:academic_years,code'],
            'year'      => ['required', 'string', 'max:20'],
            'name'      => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isActive = $request->boolean('is_active');
            if ($isActive) {
                AcademicYear::query()->update(['is_active' => false]);
            }

            AcademicYear::create([
                'code'      => strtoupper(trim($validated['code'])),
                'year'      => trim($validated['year']),
                'name'      => trim($validated['name']),
                'is_active' => $isActive,
            ]);
        });

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function activateAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::query()->update(['is_active' => false]);
            $academicYear->update(['is_active' => true]);
        });

        return back()->with('success', "Tahun ajaran {$academicYear->name} diaktifkan.");
    }

    public function periods(): View
    {
        return view('admin.periods', [
            'periods' => KaihPeriod::with('academicYear')
                ->withCount(['logs', 'weeklyEvaluations'])
                ->orderByDesc('start_date')
                ->get(),
            'years'   => AcademicYear::orderByDesc('is_active')->orderByDesc('year')->get(),
        ]);
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'title'            => ['required', 'string', 'max:120'],
            'start_date'       => ['required', 'date'],
            'end_date'         => ['required', 'date', 'after_or_equal:start_date'],
            'is_active'        => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isActive = $request->boolean('is_active');
            if ($isActive) {
                KaihPeriod::query()->update(['is_active' => false]);
            }

            KaihPeriod::create([
                'academic_year_id' => $validated['academic_year_id'],
                'title'            => trim($validated['title']),
                'start_date'       => $validated['start_date'],
                'end_date'         => $validated['end_date'],
                'is_active'        => $isActive,
            ]);
        });

        return back()->with('success', 'Periode KAIH berhasil ditambahkan.');
    }

    public function activatePeriod(KaihPeriod $period): RedirectResponse
    {
        DB::transaction(function () use ($period) {
            KaihPeriod::query()->update(['is_active' => false]);
            $period->update(['is_active' => true]);
        });

        return back()->with('success', "Periode {$period->title} diaktifkan.");
    }

    public function updatePeriod(Request $request, KaihPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'title'      => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $period->update([
            'title'      => trim($validated['title']),
            'start_date' => $validated['start_date'],
            'end_date'   => $validated['end_date'],
        ]);

        return back()->with('success', "Periode \"{$period->title}\" berhasil diperbarui.");
    }

    public function destroyPeriod(KaihPeriod $period): RedirectResponse
    {
        if ($period->logs()->exists() || $period->weeklyEvaluations()->exists()) {
            return back()->with('error', "Periode \"{$period->title}\" tidak dapat dihapus karena sudah memiliki data pencatatan.");
        }

        $title = $period->title;
        $period->delete();

        return back()->with('success', "Periode \"{$title}\" berhasil dihapus.");
    }

    public function syncIndex(MasterSyncService $syncService): View
    {
        return view('admin.sync', [
            'logs' => SyncLog::orderByDesc('started_at')->limit(20)->get(),
            'baseUrl' => config('induk.base_url'),
        ]);
    }

    public function teachers(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $teachers = Teacher::with(['homeroomClassrooms', 'user'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filter === 'bk', fn ($q) => $q->where('is_bk', true))
            ->when($filter === 'wali', fn ($q) => $q->has('homeroomClassrooms'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.teachers', [
            'teachers' => $teachers,
            'search'   => $search,
            'filter'   => $filter,
        ]);
    }

    public function runSync(Request $request, MasterSyncService $syncService): RedirectResponse
    {
        $entity = $request->input('entity', 'all');

        $result = match ($entity) {
            'academic_years' => $syncService->syncAcademicYears(),
            'teachers'       => $syncService->syncTeachers(),
            'classrooms'     => $syncService->syncClassrooms(),
            'students'       => $syncService->syncStudents(),
            default          => $syncService->syncAll(),
        };

        return back()->with('success', sprintf(
            'Sinkronisasi %s selesai. Created: %d, Updated: %d, Deactivated: %d.',
            $entity,
            $result['created'] ?? 0,
            $result['updated'] ?? 0,
            $result['deactivated'] ?? 0
        ));
    }

    public function students(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $classroomId = $request->query('classroom_id');

        $students = Student::with(['classroom', 'user'])
            ->where('is_active', true)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.students', [
            'students'    => $students,
            'classrooms'  => Classroom::where('is_active', true)->orderBy('grade_level')->orderBy('name')->get(),
            'search'      => $search,
            'classroomId' => $classroomId,
        ]);
    }

    public function resetStudentPassword(Student $student): RedirectResponse
    {
        $noInduk = trim((string) $student->nis);
        abort_if($noInduk === '', 422, 'No. Induk siswa kosong.');

        $result = $this->resetSingleStudentPassword($student);
        abort_unless($result, 403, 'Akun guru/BK/admin dikelola oleh SSO Muhijunior.');

        return back()->with('success', "Password siswa {$student->name} ({$noInduk}) berhasil direset ke No. Induk.");
    }

    public function bulkResetStudentPasswords(Request $request): RedirectResponse
    {
        $mode = (string) $request->input('mode', 'selected');

        if ($mode === 'classroom') {
            $classroomId = (int) $request->input('classroom_id');
            $classroom = Classroom::find($classroomId);
            if (!$classroom) {
                return back()->with('error', 'Pilih kelas terlebih dahulu untuk reset massal per kelas.');
            }

            $students = Student::with('user')
                ->where('classroom_id', $classroom->id)
                ->where('is_active', true)
                ->get();

            $resetCount = 0;
            foreach ($students as $student) {
                if ($this->resetSingleStudentPassword($student)) {
                    $resetCount++;
                }
            }

            return back()->with('success', "Berhasil mereset password {$resetCount} siswa di kelas {$classroom->name} kembali ke No. Induk.");
        }

        $validated = $request->validate([
            'student_ids'   => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Pilih minimal 1 siswa untuk direset.',
        ]);

        $students = Student::with('user')
            ->whereIn('id', $validated['student_ids'])
            ->where('is_active', true)
            ->get();

        $resetCount = 0;
        foreach ($students as $student) {
            if ($this->resetSingleStudentPassword($student)) {
                $resetCount++;
            }
        }

        return back()->with('success', "Berhasil mereset password {$resetCount} siswa terpilih kembali ke No. Induk.");
    }

    protected function resetSingleStudentPassword(Student $student): bool
    {
        $noInduk = trim((string) $student->nis);
        if ($noInduk === '') {
            return false;
        }

        $user = $student->user;
        if (!$user) {
            $email = "{$noInduk}@siswa.muhijunior.id";
            $user = User::where('identity_number', $noInduk)->orWhere('email', $email)->first();

            if (!$user) {
                $user = User::create([
                    'name'            => $student->name,
                    'email'           => $email,
                    'identity_number' => $noInduk,
                    'sso_username'    => $noInduk,
                    'password'        => Hash::make($noInduk),
                    'role'            => UserRole::Siswa,
                    'roles'           => [UserRole::Siswa->value],
                    'is_active'       => $student->is_active,
                ]);
            }

            $student->update(['user_id' => $user->id]);
        }

        // Proteksi: hanya akun siswa yang boleh direset di sini (guru/BK/admin dikelola SSO)
        if ($user->role !== UserRole::Siswa) {
            return false;
        }

        $user->update([
            'password'        => Hash::make($noInduk),
            'identity_number' => $noInduk,
            'sso_username'    => $noInduk,
            'is_active'       => $student->is_active,
        ]);

        return true;
    }

    public function announcements(): View
    {
        return view('admin.announcements', [
            'announcements' => Announcement::orderByDesc('is_active')->orderByDesc('created_at')->get(),
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:150'],
            'message'     => ['required', 'string', 'max:1000'],
            'type'        => ['required', 'in:info,success,warning'],
            'target_role' => ['required', 'in:all,siswa,wali_kelas,bk,guru,admin'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        Announcement::create([
            'title'       => trim($validated['title']),
            'message'     => trim($validated['message']),
            'type'        => $validated['type'],
            'target_role' => $validated['target_role'],
            'is_active'   => $request->boolean('is_active'),
            'created_by'  => $request->user()->id,
        ]);

        return back()->with('success', 'Notifikasi berhasil ditambahkan.');
    }

    public function toggleAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => !$announcement->is_active]);

        return back()->with('success', 'Status notifikasi diperbarui.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }
}
