@extends('layouts.app')

@section('title', 'Dashboard Wali Kelas')

@section('content')
@php
    $chartLabels = [];
    $chartScores = [];
    $chartColors = [];
    $sbCount = 0;
    $bCount = 0;
    $pbCount = 0;

    foreach ($rows as $row) {
        $score = (int) $row['summary']['total_score'];
        $cat = $row['summary']['category'];
        $shortName = strtoupper(\Illuminate\Support\Str::limit($row['student']->name, 16));
        $chartLabels[] = $shortName;
        $chartScores[] = $score;

        if ($cat === 'Sangat Baik') {
            $chartColors[] = '#10b981';
            $sbCount++;
        } elseif ($cat === 'Baik') {
            $chartColors[] = '#0ea5e9';
            $bCount++;
        } else {
            $chartColors[] = '#f43f5e';
            $pbCount++;
        }
    }
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard Wali Kelas</h1>
        <p class="text-sm text-slate-600">
            @if($selectedClassroom)
                Kelas <strong>{{ $selectedClassroom->name }}</strong> &bull;
            @endif
            Pekan ke-{{ $week }}
        </p>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600">
            <span>Kelas</span>
            <select name="classroom_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm font-normal text-slate-800">
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" {{ $selectedClassroom?->id === $cls->id ? 'selected' : '' }}>
                        {{ $cls->name }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600">
            <span>Pekan ke-</span>
            <input type="number" name="week" min="1" value="{{ $week }}" class="w-20 rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-normal text-slate-800">
        </label>
        <button type="submit" class="rounded-xl bg-slate-900 px-3 py-1.5 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
        @if($selectedClassroom)
            <a href="{{ route('export.pdf', ['scope' => 'wali', 'classroom_id' => $selectedClassroom->id, 'week' => $week]) }}" target="_blank"
               class="rounded-xl bg-[#0c2340] px-3 py-1.5 text-xs font-bold text-[#f5c147] hover:bg-[#13385c]">
                Export PDF
            </a>
            <a href="{{ route('export.excel', ['scope' => 'wali', 'classroom_id' => $selectedClassroom->id, 'week' => $week]) }}"
               class="rounded-xl bg-[#2bb69b] px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-600">
                Export Excel
            </a>
        @endif
    </form>
</div>

@if(!$period)
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        Belum ada periode pemantauan KAIH yang aktif.
    </div>
@else
    @if(!empty($rows))
        <div class="mb-6 grid gap-4 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900">Proporsi Kelas {{ $selectedClassroom?->name }}</h2>
                <p class="text-xs text-slate-500">Pekan ke-{{ $week }} ({{ count($rows) }} siswa)</p>
                <div class="relative mx-auto mt-3 h-48 w-48">
                    <canvas id="waliCategoryChart"></canvas>
                </div>
                <div class="mt-3 flex flex-wrap justify-center gap-3 text-[11px] font-semibold text-slate-600">
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Sangat Baik ({{ $sbCount }})</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span> Baik ({{ $bCount }})</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Bimbingan ({{ $pbCount }})</span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-2">
                <h2 class="text-sm font-bold text-slate-900">Grafik Skor Siswa — Kelas {{ $selectedClassroom?->name }}</h2>
                <p class="text-xs text-slate-500">Skor mingguan (maks. 49 poin) per siswa</p>
                <div class="relative mt-3 h-56 w-full">
                    <canvas id="waliScoreChart"></canvas>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
        <script>
            (function () {
                const catCtx = document.getElementById('waliCategoryChart');
                if (catCtx) {
                    new Chart(catCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Sangat Baik', 'Baik', 'Perlu Pembimbingan'],
                            datasets: [{
                                data: [{{ $sbCount }}, {{ $bCount }}, {{ $pbCount }}],
                                backgroundColor: ['#10b981', '#0ea5e9', '#f43f5e'],
                                borderWidth: 2,
                                borderColor: '#ffffff',
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '62%',
                            plugins: { legend: { display: false } },
                        },
                    });
                }

                const scoreCtx = document.getElementById('waliScoreChart');
                if (scoreCtx) {
                    new Chart(scoreCtx, {
                        type: 'bar',
                        data: {
                            labels: @json($chartLabels),
                            datasets: [{
                                label: 'Skor Mingguan',
                                data: @json($chartScores),
                                backgroundColor: @json($chartColors),
                                borderRadius: 6,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 49,
                                    grid: { color: 'rgba(148, 163, 184, 0.2)' },
                                },
                                x: {
                                    grid: { display: false },
                                    ticks: { font: { size: 10 } },
                                },
                            },
                        },
                    });
                }
            })();
        </script>
    @endif

    {{-- Rekap Pekanan Agregat Kelas (Ahad–Sabtu): Jumlah siswa yang mengisi tiap kebiasaan --}}
    @if(!empty($weeklyRecap))
        @php
            $habitThemes = [
                'bangun_pagi'   => ['bg' => 'bg-amber-50',   'text' => 'text-amber-900',   'icon' => '🌅'],
                'beribadah'     => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-900', 'icon' => '🕌'],
                'berolahraga'   => ['bg' => 'bg-sky-50',     'text' => 'text-sky-900',     'icon' => '🏃'],
                'makan_sehat'   => ['bg' => 'bg-lime-50',    'text' => 'text-lime-900',    'icon' => '🥗'],
                'gemar_belajar' => ['bg' => 'bg-indigo-50',  'text' => 'text-indigo-900',  'icon' => '📚'],
                'bermasyarakat' => ['bg' => 'bg-rose-50',    'text' => 'text-rose-900',    'icon' => '🤝'],
                'tidur_cepat'   => ['bg' => 'bg-violet-50',  'text' => 'text-violet-900',  'icon' => '🌙'],
            ];
            $totalSiswaKelas = max(0, (int) $weeklyRecap['total_students']);
        @endphp

        <div class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        Rekap Pekanan Kelas {{ $selectedClassroom?->name }} — Pekan ke-{{ $week }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ \App\Services\KaihReportService::formatDateId($weeklyRecap['range']['start']) }}
                        –
                        {{ \App\Services\KaihReportService::formatDateId($weeklyRecap['range']['end']) }}
                        &bull; Angka menunjukkan <strong>jumlah siswa yang mengisi</strong> dari total {{ $totalSiswaKelas }} siswa aktif.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-700">
                            <th class="border-b border-r border-slate-200 px-3 py-2.5 text-left text-xs font-bold">7 Kebiasaan</th>
                            @foreach($weeklyRecap['days'] as $dayCol)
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
                                <td class="whitespace-nowrap border-r border-slate-200 px-3 py-2.5 text-xs font-bold {{ $habitThemes[$code]['bg'] ?? 'bg-slate-50' }} {{ $habitThemes[$code]['text'] ?? 'text-slate-900' }}">
                                    <span class="mr-1" aria-hidden="true">{{ $habitThemes[$code]['icon'] ?? '' }}</span>{{ $loop->iteration }}. {{ $habit['label'] }}
                                </td>
                                @foreach($weeklyRecap['days'] as $dayCol)
                                    @php
                                        $cnt = (int) ($dayCol['counts'][$code] ?? 0);
                                        $pct = $totalSiswaKelas > 0 ? (int) round(($cnt / $totalSiswaKelas) * 100) : 0;
                                        $badgeClass = $cnt === 0
                                            ? 'bg-slate-100 text-slate-400'
                                            : ($pct >= 75
                                                ? 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-200'
                                                : ($pct >= 40
                                                    ? 'bg-sky-100 text-sky-800 ring-1 ring-sky-200'
                                                    : 'bg-amber-100 text-amber-800 ring-1 ring-amber-200'));
                                    @endphp
                                    <td class="border-r border-slate-200 px-2 py-2.5 text-center last:border-r-0">
                                        <span class="inline-flex min-w-[2.5rem] items-center justify-center rounded-full px-2 py-0.5 text-xs font-bold {{ $badgeClass }}"
                                              title="{{ $cnt }} dari {{ $totalSiswaKelas }} siswa ({{ $pct }}%)">
                                            {{ $cnt }}
                                        </span>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 text-xs font-bold text-slate-700">
                            <td class="border-r border-t border-slate-200 px-3 py-2">Siswa Aktif Mengisi</td>
                            @foreach($weeklyRecap['days'] as $dayCol)
                                <td class="border-r border-t border-slate-200 px-2 py-2 text-center last:border-r-0"
                                    title="{{ $dayCol['total_entries'] }} total ceklist kebiasaan">
                                    {{ $dayCol['active_count'] }}/{{ $totalSiswaKelas }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">NIS</th>
                    <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Nama Siswa</th>
                    <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Skor</th>
                    <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Kategori</th>
                    <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Catatan Wali Kelas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $row)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $row['student']->nis }}</td>
                        <td class="px-4 py-2.5 font-medium uppercase text-slate-900">{{ $row['student']->name }}</td>
                        <td class="px-4 py-2.5 text-center font-bold">{{ $row['summary']['total_score'] }}/49</td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                {{ $row['summary']['category'] === 'Sangat Baik' ? 'bg-emerald-100 text-emerald-800' : ($row['summary']['category'] === 'Baik' ? 'bg-sky-100 text-sky-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ $row['summary']['category'] }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5">
                            <form action="{{ route('wali.note', $row['student']) }}" method="POST" class="flex gap-2">
                                @csrf
                                <input type="hidden" name="week_number" value="{{ $week }}">
                                <input type="text" name="homeroom_note" value="{{ $row['summary']['evaluation']?->homeroom_note }}"
                                       placeholder="Tulis catatan..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-800">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada siswa pada kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
