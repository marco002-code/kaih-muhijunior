@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@section('content')
@php
    $cardThemes = [
        'bangun_pagi'   => ['bg' => 'bg-amber-50',   'border' => 'border-amber-200',   'badge' => 'bg-amber-500 text-white',   'text' => 'text-amber-900',   'icon' => '🌅'],
        'beribadah'     => ['bg' => 'bg-emerald-50', 'border' => 'border-emerald-200', 'badge' => 'bg-emerald-600 text-white', 'text' => 'text-emerald-900', 'icon' => '🕌'],
        'berolahraga'   => ['bg' => 'bg-sky-50',     'border' => 'border-sky-200',     'badge' => 'bg-sky-600 text-white',     'text' => 'text-sky-900',     'icon' => '🏃'],
        'makan_sehat'   => ['bg' => 'bg-lime-50',    'border' => 'border-lime-200',    'badge' => 'bg-lime-600 text-white',    'text' => 'text-lime-900',    'icon' => '🥗'],
        'gemar_belajar' => ['bg' => 'bg-indigo-50',  'border' => 'border-indigo-200',  'badge' => 'bg-indigo-600 text-white',  'text' => 'text-indigo-900',  'icon' => '📚'],
        'bermasyarakat' => ['bg' => 'bg-rose-50',    'border' => 'border-rose-200',    'badge' => 'bg-rose-500 text-white',    'text' => 'text-rose-900',    'icon' => '🤝'],
        'tidur_cepat'   => ['bg' => 'bg-violet-50',  'border' => 'border-violet-200',  'badge' => 'bg-violet-600 text-white',  'text' => 'text-violet-900',  'icon' => '🌙'],
    ];
    $todayScore = $todayLogs->where('is_completed', true)->count();
    $todayPct = (int) round(($todayScore / 7) * 100);
    $weeklyScore = $weekly['total_score'] ?? 0;
    $weeklyPct = (int) round(($weeklyScore / 49) * 100);
    $dayColumns = $weekly ? array_values($weekly['matrix']) : [];
@endphp

{{-- Greeting Hero (palet warna logo 7 KAIH Muhijunior) --}}
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0c2340] via-[#13406d] to-[#1d857b] px-6 py-7 text-white shadow-md sm:px-8">
    <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-[#f5c147]/20 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-16 left-10 h-40 w-40 rounded-full bg-[#1e88c9]/20 blur-2xl"></div>

    <div class="relative flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-wide backdrop-blur-sm">
                {{ \App\Services\KaihReportService::dayNameId($today) }}, {{ \App\Services\KaihReportService::formatDateId($today) }}
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight uppercase sm:text-3xl">
                Halo, {{ $student?->name ?? auth()->user()->name }}!
            </h1>
            <p class="mt-1 text-sm text-emerald-50">
                @if($student)
                    No. Induk <strong>{{ $student->nis }}</strong> &bull; Kelas <strong>{{ $student->classroom?->name ?? '-' }}</strong>
                @else
                    Profil siswa belum tertaut dengan akun ini.
                @endif
            </p>
        </div>

        <a href="{{ route('siswa.log') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-slate-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-amber-300">
            <span>Catat 7 KAIH Hari Ini</span>
            <span>&rarr;</span>
        </a>
    </div>
</section>

@if(!$period)
    <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
        Belum ada periode pemantauan KAIH yang aktif. Silakan hubungi admin.
    </div>
@else
    {{-- KPI Progress Cards --}}
    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Periode Aktif</span>
                <span class="rounded-lg bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Aktif</span>
            </div>
            <div class="mt-2 text-base font-bold text-slate-900">{{ $period->title }}</div>
            <div class="mt-1 text-xs text-slate-500">
                {{ \App\Services\KaihReportService::formatDateId($period->start_date) }} – {{ \App\Services\KaihReportService::formatDateId($period->end_date) }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Progres Hari Ini</span>
                <span class="text-xs font-bold text-emerald-700">{{ $todayPct }}%</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-3xl font-extrabold text-emerald-700">{{ $todayScore }}</span>
                <span class="text-sm font-medium text-slate-400">/ 7 kebiasaan</span>
            </div>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all" style="width: {{ $todayPct }}%"></div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Minggu ke-{{ $weekly['week_number'] ?? 1 }}</span>
                @if($weekly)
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold
                        {{ $weekly['category'] === 'Sangat Baik' ? 'bg-emerald-100 text-emerald-800' : ($weekly['category'] === 'Baik' ? 'bg-sky-100 text-sky-800' : 'bg-rose-100 text-rose-800') }}">
                        {{ $weekly['category'] }}
                    </span>
                @endif
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-3xl font-extrabold text-slate-900">{{ $weeklyScore }}</span>
                <span class="text-sm font-medium text-slate-400">/ 49 poin</span>
            </div>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-500 transition-all" style="width: {{ $weeklyPct }}%"></div>
            </div>
        </div>
    </div>

    {{-- Segmented Tabs --}}
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
            <button type="button" id="tab-btn-today" onclick="switchSiswaTab('today')"
                    class="rounded-lg bg-[#0c2340] px-4 py-2 text-xs font-bold text-[#f5c147] transition">
                Hari Ini
            </button>
            <button type="button" id="tab-btn-weekly" onclick="switchSiswaTab('weekly')"
                    class="rounded-lg px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900">
                Rekap Pekanan
            </button>
        </div>

        @if($student && $weekly)
            <a href="{{ route('siswa.report', ['week' => $weekly['week_number']]) }}"
               class="text-xs font-semibold text-emerald-700 hover:underline">
                Halaman Cetak / Ganti Minggu &rarr;
            </a>
        @endif
    </div>

    {{-- Tab: Hari Ini --}}
    <div id="tab-panel-today" class="mt-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Status 7 Kebiasaan Hari Ini</h2>
            <span class="text-xs text-slate-500">{{ $todayScore }} dari 7 selesai</span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($habits as $code => $habit)
                @php
                    $done = optional($todayLogs->get($code))->is_completed;
                    $theme = $cardThemes[$code] ?? ['bg' => 'bg-slate-50', 'border' => 'border-slate-200', 'badge' => 'bg-slate-600 text-white', 'text' => 'text-slate-900'];
                @endphp
                <div class="flex items-center justify-between rounded-xl border px-3.5 py-3 transition hover:-translate-y-0.5 hover:shadow-sm {{ $done ? $theme['border'] . ' ' . $theme['bg'] : 'border-slate-200 bg-slate-50/70' }}">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-[11px] font-bold {{ $done ? $theme['badge'] : 'bg-slate-200 text-slate-500' }}">
                            {{ $done ? '✓' : $loop->iteration }}
                        </span>
                        <span class="text-xs font-bold {{ $done ? $theme['text'] : 'text-slate-600' }}">
                            <span class="mr-1" aria-hidden="true">{{ $theme['icon'] ?? '' }}</span>{{ $habit['label'] }}
                        </span>
                    </div>
                    <span class="text-[10px] font-bold uppercase {{ $done ? 'text-emerald-700' : 'text-slate-400' }}">
                        {{ $done ? 'Selesai' : 'Belum' }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tab: Rekap Pekanan (Ahad - Sabtu) --}}
    <div id="tab-panel-weekly" class="mt-4 hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-sm font-bold text-slate-900">Rekap Pekanan — Minggu ke-{{ $weekly['week_number'] ?? 1 }}</h2>
            @if($weekly)
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ \App\Services\KaihReportService::formatDateId($weekly['range']['start']) }}
                    –
                    {{ \App\Services\KaihReportService::formatDateId($weekly['range']['end']) }}
                    &bull; Sorot ceklist hijau untuk melihat jam, durasi, atau catatan.
                </p>
            @endif
        </div>

        @if(!empty($dayColumns))
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-700">
                            <th class="border-b border-r border-slate-200 px-3 py-2.5 text-left text-xs font-bold">7 Kebiasaan</th>
                            @foreach($dayColumns as $dayCol)
                                <th class="border-b border-r border-slate-200 px-2 py-2 text-center last:border-r-0">
                                    <div class="text-xs font-bold">{{ \App\Services\KaihReportService::dayNameId($dayCol['date']) }}</div>
                                    <div class="text-[10px] font-normal text-slate-500">
                                        {{ \App\Services\KaihReportService::formatDateId($dayCol['date']) }}
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($habits as $code => $habit)
                            <tr class="border-b border-slate-100 last:border-b-0">
                                <td class="whitespace-nowrap border-r border-slate-200 px-3 py-2.5 text-xs font-bold {{ $cardThemes[$code]['bg'] ?? 'bg-slate-50' }} {{ $cardThemes[$code]['text'] ?? 'text-slate-900' }}">
                                    <span class="mr-1" aria-hidden="true">{{ $cardThemes[$code]['icon'] ?? '' }}</span>{{ $loop->iteration }}. {{ $habit['label'] }}
                                </td>
                                @foreach($dayColumns as $dayCol)
                                    @php
                                        $log = $dayCol['logs']->get($code);
                                        $done = (bool) $log?->is_completed;
                                        $details = [];
                                        if ($log?->time_value) $details[] = 'Jam: ' . $log->time_value;
                                        if ($log?->duration_minutes) $details[] = 'Durasi: ' . $log->duration_minutes . ' menit';
                                        if ($log?->notes) $details[] = 'Catatan: ' . $log->notes;
                                        $tooltipText = !empty($details) ? implode(' | ', $details) : ($done ? 'Selesai' : 'Belum dicatat');
                                    @endphp
                                    <td class="border-r border-slate-200 px-2 py-2.5 text-center last:border-r-0">
                                        @if($done)
                                            <div class="group relative inline-flex cursor-help items-center justify-center" title="{{ $tooltipText }}">
                                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-sm font-extrabold text-emerald-700 ring-1 ring-emerald-300 transition group-hover:scale-110">
                                                    ✓
                                                </span>
                                                <div class="pointer-events-none invisible absolute bottom-full left-1/2 z-20 mb-2 w-44 -translate-x-1/2 rounded-lg bg-slate-900 px-2.5 py-1.5 text-left text-[11px] leading-snug text-white opacity-0 shadow-lg transition group-hover:visible group-hover:opacity-100">
                                                    <div class="font-semibold text-emerald-300">{{ $habit['label'] }}</div>
                                                    @if($log?->time_value)<div>Jam: {{ $log->time_value }}</div>@endif
                                                    @if($log?->duration_minutes)<div>Durasi: {{ $log->duration_minutes }} menit</div>@endif
                                                    @if($log?->notes)<div class="text-slate-200">{{ $log->notes }}</div>@endif
                                                    @if(!$log?->time_value && !$log?->duration_minutes && !$log?->notes)<div class="text-slate-300">Selesai dicatat</div>@endif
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
                            <td class="border-r border-t border-slate-200 px-3 py-2">Skor Harian</td>
                            @foreach($dayColumns as $dayCol)
                                <td class="border-r border-t border-slate-200 px-2 py-2 text-center last:border-r-0">
                                    {{ $dayCol['score'] }}/7
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <p class="text-sm text-slate-500">Data rekap pekanan belum tersedia.</p>
        @endif
    </div>

    <script>
        function switchSiswaTab(tab) {
            const isToday = tab === 'today';
            document.getElementById('tab-panel-today').classList.toggle('hidden', !isToday);
            document.getElementById('tab-panel-weekly').classList.toggle('hidden', isToday);

            const activeClass = 'rounded-lg bg-[#0c2340] px-4 py-2 text-xs font-bold text-[#f5c147] transition';
            const idleClass = 'rounded-lg px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900';

            document.getElementById('tab-btn-today').className = isToday ? activeClass : idleClass;
            document.getElementById('tab-btn-weekly').className = isToday ? idleClass : activeClass;
        }
    </script>
@endif

@if(session('kaih_saved'))
    @php $saved = session('kaih_saved'); @endphp
    <div id="kaih-appreciation-modal"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
         onclick="if (event.target === this) this.remove()">
        <div class="w-full max-w-md rounded-3xl bg-white p-7 text-center shadow-2xl">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-3xl">
                🎉
            </div>
            <h2 class="mt-4 text-xl font-extrabold text-slate-900">
                Hebat! Pencatatan Hari Ini Selesai
            </h2>
            <p class="mt-2 text-sm text-slate-600">
                Terima kasih sudah mencatat 7 KAIH untuk tanggal <strong>{{ $saved['date_label'] ?? \App\Services\KaihReportService::formatDateId($saved['date']) }}</strong>.
                Capaian kamu: <strong class="text-emerald-700">{{ $saved['score'] }} / {{ $saved['total'] }}</strong> kebiasaan.
            </p>
            <p class="mt-2 text-sm font-semibold text-emerald-700">
                Tetap semangat dan sampai jumpa di pencatatan besok pagi!
            </p>
            <button type="button"
                    onclick="document.getElementById('kaih-appreciation-modal').remove()"
                    class="mt-6 w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow transition hover:bg-emerald-700">
                Oke, Sampai Besok!
            </button>
        </div>
    </div>
    <script>
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('kaih-appreciation-modal');
                if (modal) modal.remove();
            }
        });
    </script>
@endif
@endsection
