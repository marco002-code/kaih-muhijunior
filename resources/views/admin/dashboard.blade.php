@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0c2340] via-[#123861] to-[#176f73] px-6 py-7 text-white shadow-md sm:px-8">
    <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-[#f5c147]/20 blur-2xl"></div>
    <div class="relative flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="inline-block rounded-full border border-[#f5c147]/40 bg-white/10 px-3 py-1 text-[11px] font-semibold tracking-wide text-[#f5c147]">
                Panel Administrator
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                Selamat datang, {{ auth()->user()->name }}
            </h1>
            <p class="mt-1 text-sm text-sky-100">
                Kelola tahun ajaran, periode KAIH, reset password siswa, dan sinkronisasi data induk.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('export.pdf') }}" target="_blank"
               class="rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur-sm transition hover:bg-white/20">
                Export PDF (Grafik)
            </a>
            <a href="{{ route('export.excel') }}"
               class="rounded-xl bg-[#2bb69b] px-4 py-2.5 text-xs font-bold text-white shadow transition hover:bg-teal-500">
                Export Excel
            </a>
            <a href="{{ route('admin.sync.index') }}"
               class="rounded-xl bg-[#f5c147] px-4 py-2.5 text-xs font-bold text-[#0c2340] shadow transition hover:bg-amber-300">
                Sinkronisasi Data Induk
            </a>
        </div>
    </div>
</section>

<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <a href="{{ route('admin.academic-years.index') }}" class="group block rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun Ajaran</span>
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs font-bold text-emerald-700">TA</span>
        </div>
        <div class="mt-3 text-lg font-extrabold text-emerald-700 group-hover:underline">{{ $activeYear?->name ?? 'Belum diset' }}</div>
    </a>

    <a href="{{ route('admin.periods.index') }}" class="group block rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Periode Aktif</span>
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 text-xs font-bold text-sky-700">PR</span>
        </div>
        <div class="mt-3 text-base font-bold text-slate-900 group-hover:text-sky-700">{{ $activePeriod?->title ?? 'Belum diset' }}</div>
    </a>

    <a href="{{ route('admin.teachers.index') }}" class="group block rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Guru &amp; BK</span>
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-700">GR</span>
        </div>
        <div class="mt-3 text-2xl font-extrabold text-slate-900 group-hover:text-indigo-700">
            {{ $teachersCount }} <span class="text-xs font-medium text-slate-500">({{ $bkCount }} Guru BK)</span>
        </div>
        <div class="mt-1 text-[11px] font-semibold text-indigo-600 opacity-0 transition group-hover:opacity-100">Lihat semua guru &rarr;</div>
    </a>

    <a href="{{ route('admin.students.index') }}" class="group block rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kelas &amp; Siswa</span>
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-xs font-bold text-amber-700">SW</span>
        </div>
        <div class="mt-3 text-2xl font-extrabold text-slate-900 group-hover:text-amber-700">
            {{ $classroomsCount }} <span class="text-xs font-medium text-slate-500">kelas / {{ $studentsCount }} siswa</span>
        </div>
        <div class="mt-1 text-[11px] font-semibold text-amber-600 opacity-0 transition group-hover:opacity-100">Lihat semua siswa &rarr;</div>
    </a>
</div>

<div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
    <a href="{{ route('admin.academic-years.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md">
        <div class="text-xs font-bold uppercase tracking-wide text-emerald-700">Master</div>
        <h2 class="mt-1 font-bold text-slate-900 group-hover:text-emerald-700">Tahun Ajaran</h2>
        <p class="mt-1 text-xs text-slate-500">Tambah &amp; aktifkan tahun ajaran / semester.</p>
    </a>
    <a href="{{ route('admin.periods.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md">
        <div class="text-xs font-bold uppercase tracking-wide text-sky-700">Jadwal</div>
        <h2 class="mt-1 font-bold text-slate-900 group-hover:text-sky-700">Periode KAIH</h2>
        <p class="mt-1 text-xs text-slate-500">Atur rentang tanggal pelaksanaan 7 KAIH.</p>
    </a>
    <a href="{{ route('admin.students.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md">
        <div class="text-xs font-bold uppercase tracking-wide text-amber-700">Akun</div>
        <h2 class="mt-1 font-bold text-slate-900 group-hover:text-amber-700">Reset Siswa</h2>
        <p class="mt-1 text-xs text-slate-500">Reset password siswa kembali ke No. Induk.</p>
    </a>
    <a href="{{ route('admin.sync.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md">
        <div class="text-xs font-bold uppercase tracking-wide text-indigo-700">Integrasi</div>
        <h2 class="mt-1 font-bold text-slate-900 group-hover:text-indigo-700">Data Induk</h2>
        <p class="mt-1 text-xs text-slate-500">Tarik data guru, kelas &amp; siswa terbaru.</p>
    </a>
</div>

{{-- Grafik Capaian KAIH per Jenjang (Kelas 7, 8, 9) --}}
<div class="mt-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">Grafik Capaian KAIH per Jenjang</h2>
            <p class="text-xs text-slate-500">
                Perbandingan kategori evaluasi Kelas 7, Kelas 8, dan Kelas 9
                @if($activePeriod) &bull; {{ $activePeriod->title }} @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-3 text-[11px] font-semibold text-slate-600">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Sangat Baik</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span> Baik</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Perlu Bimbingan</span>
        </div>
    </div>

    <div class="relative h-64 w-full">
        <canvas id="adminGradeChart"></canvas>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        @foreach($gradeStats as $stat)
            <div class="rounded-xl border border-slate-100 bg-slate-50/80 px-4 py-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800">{{ $stat['label'] }}</span>
                    <span class="font-semibold text-emerald-700">Rata-rata: {{ $stat['avg_score'] }}/49</span>
                </div>
                <div class="mt-1 text-slate-500">
                    {{ $stat['total'] }} evaluasi &bull;
                    {{ $stat['sangat_baik'] }} Sangat Baik &bull;
                    {{ $stat['baik'] }} Baik &bull;
                    {{ $stat['perlu_bimbingan'] }} Bimbingan
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="mt-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">Aktivitas Sinkronisasi Terakhir</h2>
        <a href="{{ route('admin.sync.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat semua &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-xs">
            <thead>
                <tr class="text-left text-slate-500">
                    <th class="py-2 pr-4 font-semibold">Entitas</th>
                    <th class="py-2 pr-4 font-semibold">Status</th>
                    <th class="py-2 pr-4 font-semibold">Created</th>
                    <th class="py-2 pr-4 font-semibold">Updated</th>
                    <th class="py-2 font-semibold">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($recentSyncs as $log)
                    <tr>
                        <td class="py-2.5 pr-4 font-semibold text-slate-800">{{ $log->entity }}</td>
                        <td class="py-2.5 pr-4">
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $log->status === 'success' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td class="py-2.5 pr-4">{{ $log->created_count }}</td>
                        <td class="py-2.5 pr-4">{{ $log->updated_count }}</td>
                        <td class="py-2.5 text-slate-500">{{ $log->started_at ? \App\Services\KaihReportService::formatDateId($log->started_at) . ' ' . $log->started_at->format('H:i') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-center text-slate-400">Belum ada riwayat sinkronisasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const ctx = document.getElementById('adminGradeChart');
        if (!ctx) return;
        const stats = @json(array_values($gradeStats));

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: stats.map(s => s.label),
                datasets: [
                    {
                        label: 'Sangat Baik (40-49)',
                        data: stats.map(s => s.sangat_baik),
                        backgroundColor: '#10b981',
                        borderRadius: 6,
                    },
                    {
                        label: 'Baik (30-39)',
                        data: stats.map(s => s.baik),
                        backgroundColor: '#0ea5e9',
                        borderRadius: 6,
                    },
                    {
                        label: 'Perlu Pembimbingan (<30)',
                        data: stats.map(s => s.perlu_bimbingan),
                        backgroundColor: '#f43f5e',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(148, 163, 184, 0.2)' },
                    },
                    x: {
                        grid: { display: false },
                    },
                },
            },
        });
    })();
</script>
@endsection
