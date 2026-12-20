<?php

namespace App\Services;

use App\Models\KaihLog;
use App\Models\KaihPeriod;
use App\Models\KaihWeeklyEvaluation;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class KaihReportService
{
    public const HABITS = [
        'bangun_pagi'   => ['label' => 'Bangun Pagi', 'desc' => 'Bangun tepat waktu & siap beraktivitas', 'needs_time' => true, 'needs_duration' => false],
        'beribadah'     => ['label' => 'Beribadah', 'desc' => 'Melaksanakan ibadah wajib & sunnah tepat waktu', 'needs_time' => false, 'needs_duration' => false],
        'berolahraga'   => ['label' => 'Berolahraga', 'desc' => 'Aktivitas fisik / olahraga harian', 'needs_time' => false, 'needs_duration' => true],
        'makan_sehat'   => ['label' => 'Makan Sehat & Bergizi', 'desc' => 'Konsumsi makanan bergizi seimbang', 'needs_time' => false, 'needs_duration' => false],
        'gemar_belajar' => ['label' => 'Gemar Belajar', 'desc' => 'Membaca, mengerjakan tugas, atau mengulang pelajaran', 'needs_time' => false, 'needs_duration' => true],
        'bermasyarakat' => ['label' => 'Bermasyarakat', 'desc' => 'Membantu orang tua, berbagi, atau kegiatan positif', 'needs_time' => false, 'needs_duration' => false],
        'tidur_cepat'   => ['label' => 'Tidur Cepat', 'desc' => 'Istirahat cukup & tidak begadang', 'needs_time' => true, 'needs_duration' => false],
    ];

    public const MONTHS_ID = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const DAYS_ID = [
        0 => 'Ahad',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public static function formatDateId(Carbon|string $date): string
    {
        $c = $date instanceof Carbon ? $date : Carbon::parse($date);
        $month = self::MONTHS_ID[(int) $c->format('n')] ?? $c->format('F');
        return $c->format('j') . ' ' . $month . ' ' . $c->format('Y');
    }

    public static function dayNameId(Carbon|string $date): string
    {
        $c = $date instanceof Carbon ? $date : Carbon::parse($date);
        return self::DAYS_ID[(int) $c->dayOfWeek] ?? $c->format('l');
    }

    public function activePeriod(): ?KaihPeriod
    {
        return KaihPeriod::with('academicYear')
            ->where('is_active', true)
            ->orderByDesc('start_date')
            ->first();
    }

    public function categorizeScore(int $score): string
    {
        if ($score >= 40) {
            return 'Sangat Baik';
        }
        if ($score >= 30) {
            return 'Baik';
        }
        return 'Perlu Pembimbingan';
    }

    /**
     * Hitung rentang tanggal Ahad s.d. Sabtu untuk minggu ke-$weekNumber dalam periode.
     *
     * @return array{start: Carbon, end: Carbon, days: array<int, Carbon>}
     */
    public function weekDateRange(KaihPeriod $period, int $weekNumber): array
    {
        $weekNumber = max(1, $weekNumber);
        $periodStart = Carbon::parse($period->start_date)->startOfDay();
        // Geser ke Ahad (dayOfWeek = 0) pada awal minggu pertama
        $firstSunday = $periodStart->copy()->subDays($periodStart->dayOfWeek);

        $start = $firstSunday->copy()->addDays(($weekNumber - 1) * 7);
        $end = $start->copy()->addDays(6);

        $days = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $days[] = $cursor->copy();
            $cursor->addDay();
        }

        return [
            'start' => $start,
            'end'   => $end,
            'days'  => $days,
        ];
    }

    public function totalWeeks(KaihPeriod $period): int
    {
        $periodStart = Carbon::parse($period->start_date)->startOfDay();
        $firstSunday = $periodStart->copy()->subDays($periodStart->dayOfWeek);
        $periodEnd = Carbon::parse($period->end_date)->startOfDay();
        $days = $firstSunday->diffInDays($periodEnd) + 1;
        return max(1, (int) ceil($days / 7));
    }

    /**
     * Ringkasan skor mingguan seorang siswa pada minggu tertentu.
     */
    public function weeklySummary(Student $student, KaihPeriod $period, int $weekNumber): array
    {
        $range = $this->weekDateRange($period, $weekNumber);

        /** @var Collection<int, KaihLog> $logs */
        $logs = KaihLog::where('student_id', $student->id)
            ->where('kaih_period_id', $period->id)
            ->whereBetween('log_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->get();

        $matrix = [];
        $totalScore = 0;

        foreach ($range['days'] as $day) {
            $dateKey = $day->toDateString();
            $dayLogs = $logs->filter(fn (KaihLog $l) => $l->log_date->toDateString() === $dateKey)->keyBy('habit_code');
            $dayScore = $dayLogs->where('is_completed', true)->count();
            $totalScore += $dayScore;

            $matrix[$dateKey] = [
                'date'  => $day,
                'score' => $dayScore,
                'logs'  => $dayLogs,
            ];
        }

        $evaluation = KaihWeeklyEvaluation::where('student_id', $student->id)
            ->where('kaih_period_id', $period->id)
            ->where('week_number', $weekNumber)
            ->first();

        return [
            'week_number' => $weekNumber,
            'range'       => $range,
            'total_score' => $totalScore,
            'max_score'   => 49,
            'category'    => $this->categorizeScore($totalScore),
            'matrix'      => $matrix,
            'evaluation'  => $evaluation,
        ];
    }

    /**
     * Sinkronkan total_score & kategori pada tabel kaih_weekly_evaluations.
     */
    public function refreshWeeklyEvaluation(Student $student, KaihPeriod $period, int $weekNumber): KaihWeeklyEvaluation
    {
        $summary = $this->weeklySummary($student, $period, $weekNumber);

        return KaihWeeklyEvaluation::updateOrCreate(
            [
                'student_id'     => $student->id,
                'kaih_period_id' => $period->id,
                'week_number'    => $weekNumber,
            ],
            [
                'total_score' => $summary['total_score'],
                'category'    => $summary['category'],
            ]
        );
    }

    public function weekNumberForDate(KaihPeriod $period, Carbon $date): int
    {
        $periodStart = Carbon::parse($period->start_date)->startOfDay();
        $firstSunday = $periodStart->copy()->subDays($periodStart->dayOfWeek);
        $diff = max(0, $firstSunday->diffInDays($date->copy()->startOfDay(), false));
        return (int) floor($diff / 7) + 1;
    }
}
