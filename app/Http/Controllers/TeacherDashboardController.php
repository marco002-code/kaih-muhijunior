<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\KaihLog;
use App\Models\KaihWeeklyEvaluation;
use App\Models\Student;
use App\Services\KaihReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    public function __construct(protected KaihReportService $reports)
    {
    }

    public function waliDashboard(Request $request): View
    {
        $user = $request->user();
        $period = $this->reports->activePeriod();
        $week = max(1, (int) $request->query('week', $period ? $this->reports->weekNumberForDate($period, now()) : 1));

        $classroomQuery = Classroom::with('homeroomTeacher')->where('is_active', true);
        if (!$user->hasRole('admin')) {
            if ($user->teacher) {
                $classroomQuery->where('homeroom_teacher_id', $user->teacher->id);
            } else {
                $classroomQuery->whereRaw('1 = 0');
            }
        }
        $classrooms = $classroomQuery->orderBy('grade_level')->orderBy('name')->get();

        $selectedClassroomId = (int) $request->query('classroom_id', $classrooms->first()?->id);
        $selectedClassroom = $classrooms->firstWhere('id', $selectedClassroomId) ?? $classrooms->first();

        $rows = [];
        $weeklyRecap = null;
        if ($selectedClassroom && $period) {
            $students = Student::where('classroom_id', $selectedClassroom->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            foreach ($students as $student) {
                $summary = $this->reports->weeklySummary($student, $period, $week);
                $rows[] = [
                    'student' => $student,
                    'summary' => $summary,
                ];
            }

            // Rekap pekanan agregat kelas: jumlah siswa yang mengisi tiap kebiasaan per hari (Ahad-Sabtu)
            $range = $this->reports->weekDateRange($period, $week);
            $studentIds = $students->pluck('id');
            $totalStudents = $students->count();

            $completedLogs = $studentIds->isNotEmpty()
                ? KaihLog::whereIn('student_id', $studentIds)
                    ->where('kaih_period_id', $period->id)
                    ->whereBetween('log_date', [$range['start']->toDateString(), $range['end']->toDateString()])
                    ->where('is_completed', true)
                    ->get(['log_date', 'habit_code', 'student_id'])
                : collect();

            $countsByDayHabit = [];
            $uniqueStudentsByDay = [];
            foreach ($completedLogs as $log) {
                $dateKey = $log->log_date->toDateString();
                $countsByDayHabit[$dateKey][$log->habit_code] = ($countsByDayHabit[$dateKey][$log->habit_code] ?? 0) + 1;
                $uniqueStudentsByDay[$dateKey][$log->student_id] = true;
            }

            $daySummary = [];
            foreach ($range['days'] as $day) {
                $dateKey = $day->toDateString();
                $habitCounts = [];
                $dayTotal = 0;
                foreach (array_keys(KaihReportService::HABITS) as $code) {
                    $cnt = $countsByDayHabit[$dateKey][$code] ?? 0;
                    $habitCounts[$code] = $cnt;
                    $dayTotal += $cnt;
                }

                $daySummary[] = [
                    'date'          => $day,
                    'counts'        => $habitCounts,
                    'total_entries' => $dayTotal,
                    'active_count'  => count($uniqueStudentsByDay[$dateKey] ?? []),
                ];
            }

            $weeklyRecap = [
                'range'          => $range,
                'total_students' => $totalStudents,
                'days'           => $daySummary,
            ];
        }

        return view('wali.dashboard', [
            'period'            => $period,
            'week'              => $week,
            'classrooms'        => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'rows'              => $rows,
            'habits'            => KaihReportService::HABITS,
            'weeklyRecap'       => $weeklyRecap,
        ]);
    }

    public function saveHomeroomNote(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();
        if (!$user->hasRole('admin')) {
            $student->loadMissing('classroom');
            abort_unless(
                $user->teacher && $student->classroom && $student->classroom->homeroom_teacher_id === $user->teacher->id,
                403,
                'Anda hanya dapat memberi catatan pada siswa di kelas perwalian Anda.'
            );
        }

        $validated = $request->validate([
            'week_number'   => ['required', 'integer', 'min:1'],
            'homeroom_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = $this->reports->activePeriod();
        if (!$period) {
            return back()->with('error', 'Belum ada periode KAIH aktif.');
        }

        $eval = $this->reports->refreshWeeklyEvaluation($student, $period, (int) $validated['week_number']);
        $eval->update([
            'homeroom_note' => $validated['homeroom_note'] ?? null,
            'validated_by'  => $request->user()->id,
            'validated_at'  => now(),
        ]);

        return back()->with('success', "Catatan wali kelas untuk {$student->name} disimpan.");
    }

    public function bkDashboard(Request $request): View
    {
        $period = $this->reports->activePeriod();
        $week = max(1, (int) $request->query('week', $period ? $this->reports->weekNumberForDate($period, now()) : 1));

        $priorityList = collect();
        if ($period) {
            $priorityList = KaihWeeklyEvaluation::with(['student.classroom'])
                ->where('kaih_period_id', $period->id)
                ->where('week_number', $week)
                ->where('total_score', '<', 30)
                ->orderBy('total_score')
                ->get();
        }

        return view('bk.dashboard', [
            'period'       => $period,
            'week'         => $week,
            'priorityList' => $priorityList,
        ]);
    }

    public function saveBkNote(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'week_number' => ['required', 'integer', 'min:1'],
            'bk_note'     => ['nullable', 'string', 'max:1000'],
        ]);

        $period = $this->reports->activePeriod();
        if (!$period) {
            return back()->with('error', 'Belum ada periode KAIH aktif.');
        }

        $eval = $this->reports->refreshWeeklyEvaluation($student, $period, (int) $validated['week_number']);
        $eval->update(['bk_note' => $validated['bk_note'] ?? null]);

        return back()->with('success', "Catatan BK untuk {$student->name} disimpan.");
    }

    public function guruDashboard(Request $request): View
    {
        $user = $request->user();
        $period = $this->reports->activePeriod();

        $isSchoolWide = $user->hasRole('admin')
            || $user->hasRole('kepala_sekolah')
            || $user->hasRole('kurikulum');

        $scopeLabel = 'Seluruh Sekolah';
        $classroomIds = null;

        if (!$isSchoolWide && $user->hasRole('wali_kelas')) {
            if ($user->teacher) {
                $managed = Classroom::where('is_active', true)
                    ->where('homeroom_teacher_id', $user->teacher->id)
                    ->orderBy('grade_level')
                    ->orderBy('name')
                    ->get();
                $classroomIds = $managed->pluck('id');
                $scopeLabel = $managed->isNotEmpty()
                    ? 'Kelas Perwalian: ' . $managed->pluck('name')->implode(', ')
                    : 'Belum ada kelas perwalian';
            } else {
                $classroomIds = collect();
                $scopeLabel = 'Akun belum tertaut ke data guru';
            }
        }

        $totalClasses = $classroomIds !== null
            ? $classroomIds->count()
            : Classroom::where('is_active', true)->count();

        $studentQuery = Student::where('is_active', true);
        if ($classroomIds !== null) {
            $studentQuery->whereIn('classroom_id', $classroomIds->isEmpty() ? [-1] : $classroomIds);
        }
        $totalStudents = $studentQuery->count();

        $evalBase = function () use ($period, $classroomIds) {
            if (!$period) {
                return null;
            }
            $query = KaihWeeklyEvaluation::where('kaih_period_id', $period->id);
            if ($classroomIds !== null) {
                $ids = $classroomIds->isEmpty() ? [-1] : $classroomIds;
                $query->whereHas('student', fn ($q) => $q->whereIn('classroom_id', $ids));
            }
            return $query;
        };

        return view('guru.dashboard', [
            'period'         => $period,
            'scopeLabel'     => $scopeLabel,
            'totalStudents'  => $totalStudents,
            'totalClasses'   => $totalClasses,
            'sangatBaik'     => $period ? $evalBase()->where('category', 'Sangat Baik')->count() : 0,
            'baik'           => $period ? $evalBase()->where('category', 'Baik')->count() : 0,
            'perluBimbingan' => $period ? $evalBase()->where('category', 'Perlu Pembimbingan')->count() : 0,
        ]);
    }
}
