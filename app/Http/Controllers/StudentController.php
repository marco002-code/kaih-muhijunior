<?php

namespace App\Http\Controllers;

use App\Models\KaihLog;
use App\Models\Student;
use App\Services\KaihReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(protected KaihReportService $reports)
    {
    }

    public function dashboard(Request $request): View
    {
        $student = $this->resolveStudent($request);
        $period = $this->reports->activePeriod();
        $today = now()->toDateString();

        $todayLogs = collect();
        $weekly = null;
        $totalWeeks = 1;

        if ($student && $period) {
            $todayLogs = KaihLog::where('student_id', $student->id)
                ->where('kaih_period_id', $period->id)
                ->whereDate('log_date', $today)
                ->get()
                ->keyBy('habit_code');

            $currentWeek = $this->reports->weekNumberForDate($period, now());
            $totalWeeks = $this->reports->totalWeeks($period);
            $weekly = $this->reports->weeklySummary($student, $period, min($currentWeek, $totalWeeks));
        }

        return view('siswa.dashboard', [
            'student'    => $student,
            'period'     => $period,
            'habits'     => KaihReportService::HABITS,
            'today'      => $today,
            'todayLogs'  => $todayLogs,
            'weekly'     => $weekly,
            'totalWeeks' => $totalWeeks,
        ]);
    }

    public function logForm(Request $request, ?string $date = null): View
    {
        $student = $this->resolveStudent($request);
        $period = $this->reports->activePeriod();
        $selectedDate = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();

        $existingLogs = collect();
        if ($student && $period) {
            $existingLogs = KaihLog::where('student_id', $student->id)
                ->where('kaih_period_id', $period->id)
                ->whereDate('log_date', $selectedDate)
                ->get()
                ->keyBy('habit_code');
        }

        return view('siswa.log', [
            'student'      => $student,
            'period'       => $period,
            'selectedDate' => $selectedDate,
            'habits'       => KaihReportService::HABITS,
            'existingLogs' => $existingLogs,
        ]);
    }

    public function storeLog(Request $request): RedirectResponse
    {
        $student = $this->resolveStudent($request);
        $period = $this->reports->activePeriod();

        if (!$student) {
            return back()->with('error', 'Data siswa belum tertaut dengan akun ini. Hubungi admin untuk sinkronisasi.');
        }
        if (!$period) {
            return back()->with('error', 'Belum ada periode KAIH aktif.');
        }

        $validated = $request->validate([
            'log_date' => ['required', 'date'],
            'habits'   => ['nullable', 'array'],
            'habits.*.is_completed'     => ['nullable'],
            'habits.*.time_value'       => ['nullable', 'string', 'max:16'],
            'habits.*.duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'habits.*.notes'            => ['nullable', 'string', 'max:1000'],
            'habits.*.photo'            => ['nullable', 'image', 'max:4096'],
        ]);

        $logDate = Carbon::parse($validated['log_date'])->toDateString();
        $inputHabits = $request->input('habits', []);

        foreach (array_keys(KaihReportService::HABITS) as $code) {
            $data = $inputHabits[$code] ?? [];
            $isCompleted = !empty($data['is_completed']);

            $existing = KaihLog::where('student_id', $student->id)
                ->whereDate('log_date', $logDate)
                ->where('habit_code', $code)
                ->first();

            $photoPath = $existing?->photo_path;
            if ($request->hasFile("habits.{$code}.photo")) {
                $newPath = $this->storeCompressedPhoto(
                    $request->file("habits.{$code}.photo"),
                    "kaih-photos/{$student->id}/{$logDate}"
                );
                if ($photoPath) {
                    Storage::disk('local')->delete($photoPath);
                }
                $photoPath = $newPath;
            }

            KaihLog::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'log_date'   => $logDate,
                    'habit_code' => $code,
                ],
                [
                    'kaih_period_id'   => $period->id,
                    'is_completed'     => $isCompleted,
                    'time_value'       => $data['time_value'] ?? null,
                    'duration_minutes' => isset($data['duration_minutes']) && $data['duration_minutes'] !== ''
                        ? (int) $data['duration_minutes']
                        : null,
                    'notes'            => $data['notes'] ?? null,
                    'photo_path'       => $photoPath,
                    'review_status'    => $existing?->review_status ?? 'submitted',
                ]
            );
        }

        $weekNumber = $this->reports->weekNumberForDate($period, Carbon::parse($logDate));
        $this->reports->refreshWeeklyEvaluation($student, $period, $weekNumber);

        $todayScore = KaihLog::where('student_id', $student->id)
            ->where('kaih_period_id', $period->id)
            ->whereDate('log_date', $logDate)
            ->where('is_completed', true)
            ->count();

        return redirect()
            ->route('siswa.dashboard')
            ->with('success', 'Catatan 7 KAIH tanggal ' . KaihReportService::formatDateId($logDate) . ' berhasil disimpan.')
            ->with('kaih_saved', [
                'date'       => $logDate,
                'date_label' => KaihReportService::formatDateId($logDate),
                'score'      => $todayScore,
                'total'      => 7,
            ]);
    }

    public function weeklyReport(Request $request, int $week): View|\Illuminate\Http\RedirectResponse
    {
        $student = $this->resolveStudent($request);
        $period = $this->reports->activePeriod();

        if (!$student) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Data siswa belum tertaut dengan akun ini.');
        }

        if (!$period) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Belum ada periode pemantauan KAIH yang aktif.');
        }

        $summary = $this->reports->weeklySummary($student, $period, $week);

        return view('siswa.report', [
            'student'    => $student,
            'period'     => $period,
            'habits'     => KaihReportService::HABITS,
            'summary'    => $summary,
            'totalWeeks' => $this->reports->totalWeeks($period),
        ]);
    }

    protected function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return $user->student()->with('classroom')->first();
    }

    /**
     * Kompres foto menjadi JPEG lossy sangat ringan (maks. 640px, kualitas 45)
     * menggunakan GD sebagai fallback jika browser belum mengompres.
     */
    protected function storeCompressedPhoto(\Illuminate\Http\UploadedFile $file, string $directory): string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return $file->store($directory, 'local');
        }

        $raw = @file_get_contents($file->getRealPath());
        $src = $raw !== false ? @imagecreatefromstring($raw) : false;
        if (!$src) {
            return $file->store($directory, 'local');
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $maxDim = 640;

        if ($width > $maxDim || $height > $maxDim) {
            if ($width > $height) {
                $newWidth = $maxDim;
                $newHeight = (int) round(($height * $maxDim) / $width);
            } else {
                $newHeight = $maxDim;
                $newWidth = (int) round(($width * $maxDim) / $height);
            }
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($dst, null, 45);
        $jpegData = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        if ($jpegData === false || $jpegData === '') {
            return $file->store($directory, 'local');
        }

        $path = trim($directory, '/') . '/' . \Illuminate\Support\Str::random(24) . '.jpg';
        Storage::disk('local')->put($path, $jpegData);

        return $path;
    }
}
