@extends('layouts.app')

@section('title', 'Rekapan Mingguan 7 KAIH')

@section('content')
@php
    $rowColors = [
        'bangun_pagi'   => 'bg-amber-50 text-amber-900',
        'beribadah'     => 'bg-emerald-50 text-emerald-900',
        'berolahraga'   => 'bg-sky-50 text-sky-900',
        'makan_sehat'   => 'bg-lime-50 text-lime-900',
        'gemar_belajar' => 'bg-indigo-50 text-indigo-900',
        'bermasyarakat' => 'bg-rose-50 text-rose-900',
        'tidur_cepat'   => 'bg-violet-50 text-violet-900',
    ];
    $dayColumns = array_values($summary['matrix']);
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Rekapan Mingguan — Minggu ke-{{ $summary['week_number'] }}</h1>
        <p class="text-sm text-slate-600">
            <span class="font-semibold uppercase">{{ $student->name }}</span> ({{ $student->classroom?->name ?? '-' }}) &bull;
            {{ \App\Services\KaihReportService::formatDateId($summary['range']['start']) }}
            –
            {{ \App\Services\KaihReportService::formatDateId($summary['range']['end']) }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 print:hidden">
        @if($summary['week_number'] > 1)
            <a href="{{ route('siswa.report', ['week' => $summary['week_number'] - 1]) }}"
               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                &larr; Minggu {{ $summary['week_number'] - 1 }}
            </a>
        @endif
        @if($summary['week_number'] < $totalWeeks)
            <a href="{{ route('siswa.report', ['week' => $summary['week_number'] + 1]) }}"
               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Minggu {{ $summary['week_number'] + 1 }} &rarr;
            </a>
        @endif
        <button onclick="window.print()" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">
            Cetak
        </button>
    </div>
</div>

<div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
    <div class="rounded-lg border border-slate-200 bg-white px-4 py-2.5">
        Total Skor: <strong class="text-emerald-700">{{ $summary['total_score'] }} / 49</strong>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white px-4 py-2.5">
        Kategori:
        <strong class="{{ $summary['category'] === 'Sangat Baik' ? 'text-emerald-700' : ($summary['category'] === 'Baik' ? 'text-sky-700' : 'text-rose-700') }}">
            {{ $summary['category'] }}
        </strong>
    </div>
    <div class="text-xs text-slate-500">
        Sorot tanda ceklist hijau untuk melihat jam, durasi, atau catatan.
    </div>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full border-collapse text-sm">
        <thead>
            <tr class="bg-slate-100 text-slate-700">
                <th class="border-b border-r border-slate-200 px-4 py-3 text-left font-bold">7 Kebiasaan</th>
                @foreach($dayColumns as $dayCol)
                    <th class="border-b border-r border-slate-200 px-2.5 py-2.5 text-center last:border-r-0">
                        <div class="font-bold">{{ \App\Services\KaihReportService::dayNameId($dayCol['date']) }}</div>
                        <div class="mt-0.5 text-[11px] font-normal text-slate-500">
                            {{ \App\Services\KaihReportService::formatDateId($dayCol['date']) }}
                        </div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($habits as $code => $habit)
                <tr class="border-b border-slate-100 last:border-b-0">
                    <td class="whitespace-nowrap border-r border-slate-200 px-4 py-3 text-xs font-bold {{ $rowColors[$code] ?? 'bg-slate-50' }}">
                        {{ $loop->iteration }}. {{ $habit['label'] }}
                    </td>
                    @foreach($dayColumns as $dayCol)
                        @php
                            $log = $dayCol['logs']->get($code);
                            $done = (bool) $log?->is_completed;
                            $details = [];
                            if ($log?->time_value) {
                                $details[] = 'Jam: ' . $log->time_value;
                            }
                            if ($log?->duration_minutes) {
                                $details[] = 'Durasi: ' . $log->duration_minutes . ' menit';
                            }
                            if ($log?->notes) {
                                $details[] = 'Catatan: ' . $log->notes;
                            }
                            $tooltipText = !empty($details) ? implode(' | ', $details) : ($done ? 'Selesai (tanpa catatan)' : 'Belum dicatat');
                        @endphp
                        <td class="border-r border-slate-200 px-2 py-3 text-center last:border-r-0">
                            @if($done)
                                <div class="group relative inline-flex cursor-help items-center justify-center" title="{{ $tooltipText }}">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-base font-extrabold text-emerald-700 ring-1 ring-emerald-300">
                                        ✓
                                    </span>
                                    <div class="pointer-events-none invisible absolute bottom-full left-1/2 z-20 mb-2 w-48 -translate-x-1/2 rounded-lg bg-slate-900 px-3 py-2 text-left text-[11px] leading-snug text-white opacity-0 shadow-lg transition group-hover:visible group-hover:opacity-100">
                                        <div class="font-semibold text-emerald-300">{{ $habit['label'] }}</div>
                                        @if($log?->time_value)
                                            <div class="mt-0.5">Jam: {{ $log->time_value }}</div>
                                        @endif
                                        @if($log?->duration_minutes)
                                            <div>Durasi: {{ $log->duration_minutes }} menit</div>
                                        @endif
                                        @if($log?->notes)
                                            <div class="mt-0.5 text-slate-200">{{ $log->notes }}</div>
                                        @endif
                                        @if(!$log?->time_value && !$log?->duration_minutes && !$log?->notes)
                                            <div class="text-slate-300">Selesai dicatat</div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <span class="text-slate-300" title="{{ $tooltipText }}">–</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 text-xs font-bold text-slate-700">
                <td class="border-r border-t border-slate-200 px-4 py-2.5">Skor Harian</td>
                @foreach($dayColumns as $dayCol)
                    <td class="border-r border-t border-slate-200 px-2 py-2.5 text-center last:border-r-0">
                        {{ $dayCol['score'] }}/7
                    </td>
                @endforeach
            </tr>
        </tfoot>
    </table>
</div>

@if($summary['evaluation'])
    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900">Catatan Wali Kelas</h3>
            <p class="mt-1 text-sm text-slate-600">{{ $summary['evaluation']->homeroom_note ?: 'Belum ada catatan.' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900">Catatan Guru BK</h3>
            <p class="mt-1 text-sm text-slate-600">{{ $summary['evaluation']->bk_note ?: 'Belum ada catatan.' }}</p>
        </div>
    </div>
@endif
@endsection
