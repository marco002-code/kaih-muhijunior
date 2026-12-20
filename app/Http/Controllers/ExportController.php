<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\KaihWeeklyEvaluation;
use App\Models\Student;
use App\Services\KaihReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(protected KaihReportService $reports)
    {
    }

    public function excel(Request $request): StreamedResponse
    {
        $data = $this->gatherReportData($request);
        $filename = 'rekap-kaih-' . $data['slug'] . '-minggu-' . $data['week'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung membaca karakter & kolom dengan rapi
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN 7 KAIH MUHIJUNIOR — SMP MUHAMMADIYAH 1 YOGYAKARTA']);
            fputcsv($out, ['Cakupan', $data['scopeTitle']]);
            fputcsv($out, ['Periode', $data['period'] ? $data['period']->title : '-']);
            fputcsv($out, ['Minggu ke', $data['week']]);
            fputcsv($out, ['Tanggal Cetak', KaihReportService::formatDateId(now())]);
            fputcsv($out, []);

            fputcsv($out, ['No', 'No. Induk', 'Nama Siswa', 'Kelas', 'Skor', 'Maks', 'Kategori', 'Catatan Wali Kelas', 'Catatan BK']);

            foreach ($data['rows'] as $i => $row) {
                fputcsv($out, [
                    $i + 1,
                    $row['nis'],
                    strtoupper($row['name']),
                    $row['classroom'],
                    $row['score'],
                    49,
                    $row['category'],
                    $row['homeroom_note'] ?? '',
                    $row['bk_note'] ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function pdf(Request $request): View
    {
        $data = $this->gatherReportData($request);
        return view('exports.pdf-report', $data);
    }

    protected function gatherReportData(Request $request): array
    {
        $user = $request->user();
        $period = $this->reports->activePeriod();
        $week = max(1, (int) $request->query('week', $period ? $this->reports->weekNumberForDate($period, now()) : 1));
        $mode = (string) $request->query('scope', '');

        $isAdmin = $user->hasRole('admin');
        $isBk = !$isAdmin && ($mode === 'bk' || ($user->hasRole('bk') && $mode !== 'wali'));
        $isWali = !$isAdmin && !$isBk;

        $scopeTitle = 'Seluruh Sekolah';
        $slug = 'sekolah';
        $rows = [];
        $chartBars = [];

        if ($period) {
            if ($isAdmin && $mode !== 'bk' && !$request->filled('classroom_id')) {
                $evals = KaihWeeklyEvaluation::with('student.classroom')
                    ->where('kaih_period_id', $period->id)
                    ->where('week_number', $week)
                    ->orderByDesc('total_score')
                    ->get();

                $rows = $this->mapEvaluations($evals);

                foreach ([7, 8, 9] as $grade) {
                    $gradeEvals = $evals->filter(fn ($e) => (int) $e->student?->classroom?->grade_level === $grade);
                    $chartBars[] = [
                        'label' => "Kelas {$grade}",
                        'value' => $gradeEvals->isNotEmpty() ? round((float) $gradeEvals->avg('total_score'), 1) : 0,
                        'max'   => 49,
                        'color' => $grade === 7 ? '#1e88c9' : ($grade === 8 ? '#2bb69b' : '#f5c147'),
                        'note'  => $gradeEvals->count() . ' siswa',
                    ];
                }
            } elseif ($isBk || ($isAdmin && $mode === 'bk')) {
                $scopeTitle = 'Prioritas Guru BK (Skor < 30)';
                $slug = 'bk-prioritas';

                $evals = KaihWeeklyEvaluation::with('student.classroom')
                    ->where('kaih_period_id', $period->id)
                    ->where('week_number', $week)
                    ->where('total_score', '<', 30)
                    ->orderBy('total_score')
                    ->get();

                $rows = $this->mapEvaluations($evals);

                foreach ($evals->take(12) as $e) {
                    $chartBars[] = [
                        'label' => strtoupper(\Illuminate\Support\Str::limit($e->student->name, 14)),
                        'value' => (int) $e->total_score,
                        'max'   => 49,
                        'color' => '#f43f5e',
                        'note'  => $e->student->classroom?->name ?? '-',
                    ];
                }
            } else {
                // Wali kelas (strictly own classroom) or Admin filtered by classroom_id
                $classroomQuery = Classroom::where('is_active', true);
                if (!$isAdmin) {
                    if ($user->teacher) {
                        $classroomQuery->where('homeroom_teacher_id', $user->teacher->id);
                    } else {
                        $classroomQuery->whereRaw('1 = 0');
                    }
                }
                $classrooms = $classroomQuery->orderBy('grade_level')->orderBy('name')->get();
                $classroom = $request->filled('classroom_id')
                    ? ($classrooms->firstWhere('id', (int) $request->query('classroom_id')) ?? $classrooms->first())
                    : $classrooms->first();

                if ($classroom) {
                    $scopeTitle = 'Kelas ' . $classroom->name;
                    $slug = 'kelas-' . strtolower(str_replace(' ', '-', $classroom->name));

                    $students = Student::where('classroom_id', $classroom->id)
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get();

                    foreach ($students as $student) {
                        $summary = $this->reports->weeklySummary($student, $period, $week);
                        $rows[] = [
                            'nis'           => $student->nis,
                            'name'          => strtoupper($student->name),
                            'classroom'     => $classroom->name,
                            'score'         => (int) $summary['total_score'],
                            'category'      => $summary['category'],
                            'homeroom_note' => $summary['evaluation']?->homeroom_note,
                            'bk_note'       => $summary['evaluation']?->bk_note,
                        ];

                        $chartBars[] = [
                            'label' => strtoupper(\Illuminate\Support\Str::limit($student->name, 14)),
                            'value' => (int) $summary['total_score'],
                            'max'   => 49,
                            'color' => $summary['category'] === 'Sangat Baik'
                                ? '#10b981'
                                : ($summary['category'] === 'Baik' ? '#0ea5e9' : '#f43f5e'),
                            'note'  => $summary['category'],
                        ];
                    }
                } else {
                    $scopeTitle = 'Belum ada kelas perwalian';
                    $slug = 'kosong';
                }
            }
        }

        $scores = array_column($rows, 'score');
        $total = count($rows);
        $sbCount = count(array_filter($rows, fn ($r) => $r['category'] === 'Sangat Baik'));
        $bCount = count(array_filter($rows, fn ($r) => $r['category'] === 'Baik'));
        $pbCount = count(array_filter($rows, fn ($r) => $r['category'] === 'Perlu Pembimbingan'));
        $avgScore = $total > 0 ? round(array_sum($scores) / $total, 1) : 0;

        return [
            'user'       => $user,
            'period'     => $period,
            'week'       => $week,
            'scopeTitle' => $scopeTitle,
            'slug'       => $slug,
            'rows'       => $rows,
            'chartBars'  => array_slice($chartBars, 0, 20),
            'stats'      => [
                'total'           => $total,
                'avg_score'       => $avgScore,
                'sangat_baik'     => $sbCount,
                'baik'            => $bCount,
                'perlu_bimbingan' => $pbCount,
            ],
            'printedAt'  => KaihReportService::formatDateId(now()),
        ];
    }

    /**
     * @param Collection<int, KaihWeeklyEvaluation> $evals
     */
    protected function mapEvaluations(Collection $evals): array
    {
        return $evals->map(function (KaihWeeklyEvaluation $e) {
            return [
                'nis'           => $e->student?->nis ?? '-',
                'name'          => strtoupper($e->student?->name ?? '-'),
                'classroom'     => $e->student?->classroom?->name ?? '-',
                'score'         => (int) $e->total_score,
                'category'      => $e->category,
                'homeroom_note' => $e->homeroom_note,
                'bk_note'       => $e->bk_note,
            ];
        })->values()->all();
    }
}
