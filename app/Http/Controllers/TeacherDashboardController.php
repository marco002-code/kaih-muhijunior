<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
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
        }

        return view('wali.dashboard', [
            'period'            => $period,
            'week'              => $week,
            'classrooms'        => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'rows'              => $rows,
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

    public function guruDashboard(): View
    {
        $period = $this->reports->activePeriod();

        return view('guru.dashboard', [
            'period'        => $period,
            'totalStudents' => Student::where('is_active', true)->count(),
            'totalClasses'  => Classroom::where('is_active', true)->count(),
            'sangatBaik'    => $period ? KaihWeeklyEvaluation::where('kaih_period_id', $period->id)->where('category', 'Sangat Baik')->count() : 0,
            'baik'          => $period ? KaihWeeklyEvaluation::where('kaih_period_id', $period->id)->where('category', 'Baik')->count() : 0,
            'perluBimbingan'=> $period ? KaihWeeklyEvaluation::where('kaih_period_id', $period->id)->where('category', 'Perlu Pembimbingan')->count() : 0,
        ]);
    }
}
