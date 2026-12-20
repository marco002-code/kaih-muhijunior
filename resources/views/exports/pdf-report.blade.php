<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan PDF KAIH Muhijunior — {{ $scopeTitle }} (Minggu ke-{{ $week }})</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-kaih.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    @php
        $total = max(1, (int) $stats['total']);
        $sbPct = (int) round(($stats['sangat_baik'] / $total) * 100);
        $bPct  = (int) round(($stats['baik'] / $total) * 100);
        $pbPct = (int) round(($stats['perlu_bimbingan'] / $total) * 100);
    @endphp

    {{-- Toolbar (hilang saat cetak / simpan PDF) --}}
    <div class="sticky top-0 z-30 border-b border-slate-200 bg-[#0c2340] px-4 py-3 text-white print:hidden">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-2">
            <div class="text-xs font-semibold text-sky-100">
                Pratinjau Laporan PDF — klik <strong class="text-[#f5c147]">Cetak / Simpan PDF</strong> lalu pilih <em>Save as PDF</em>.
            </div>
            <div class="flex gap-2">
                <button type="button" onclick="window.close()" class="rounded-lg border border-white/25 px-3 py-1.5 text-xs font-semibold hover:bg-white/10">
                    Tutup
                </button>
                <button type="button" onclick="window.print()" class="rounded-lg bg-[#f5c147] px-4 py-1.5 text-xs font-bold text-[#0c2340] hover:bg-amber-300">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </div>

    <div class="mx-auto my-6 max-w-4xl rounded-2xl bg-white p-8 shadow-md print:my-0 print:max-w-none print:rounded-none print:p-0 print:shadow-none">
        {{-- Kop Laporan --}}
        <header class="flex items-center justify-between gap-4 border-b-4 border-[#0c2340] pb-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo-kaih.jpg') }}" alt="Logo KAIH Muhijunior"
                     class="h-16 w-16 rounded-full border-2 border-[#f5c147] object-cover">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-[#1e88c9]">SMP Muhammadiyah 1 Yogyakarta</div>
                    <h1 class="text-xl font-extrabold text-[#0c2340]">LAPORAN 7 KAIH MUHIJUNIOR</h1>
                    <p class="text-xs text-slate-600">
                        Cakupan: <strong>{{ $scopeTitle }}</strong> &bull;
                        Minggu ke-<strong>{{ $week }}</strong> &bull;
                        Periode: <strong>{{ $period?->title ?? '-' }}</strong>
                    </p>
                </div>
            </div>
            <div class="text-right text-[11px] text-slate-500">
                <div>Tanggal Cetak</div>
                <div class="font-bold text-slate-800">{{ $printedAt }}</div>
            </div>
        </header>

        {{-- Statistik Ringkasan --}}
        <section class="mt-5 grid grid-cols-5 gap-2.5 text-center">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <div class="text-[10px] font-bold uppercase text-slate-500">Total Siswa</div>
                <div class="mt-1 text-xl font-extrabold text-[#0c2340]">{{ $stats['total'] }}</div>
            </div>
            <div class="rounded-xl border border-[#f5c147]/50 bg-amber-50 p-3">
                <div class="text-[10px] font-bold uppercase text-amber-800">Rata-rata</div>
                <div class="mt-1 text-xl font-extrabold text-amber-900">{{ $stats['avg_score'] }}<span class="text-xs font-normal">/49</span></div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                <div class="text-[10px] font-bold uppercase text-emerald-700">Sangat Baik</div>
                <div class="mt-1 text-xl font-extrabold text-emerald-800">{{ $stats['sangat_baik'] }}</div>
            </div>
            <div class="rounded-xl border border-sky-200 bg-sky-50 p-3">
                <div class="text-[10px] font-bold uppercase text-sky-700">Baik</div>
                <div class="mt-1 text-xl font-extrabold text-sky-800">{{ $stats['baik'] }}</div>
            </div>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                <div class="text-[10px] font-bold uppercase text-rose-700">Bimbingan</div>
                <div class="mt-1 text-xl font-extrabold text-rose-800">{{ $stats['perlu_bimbingan'] }}</div>
            </div>
        </section>

        {{-- Bar Proporsi Kategori (vektor tajam di PDF) --}}
        <section class="mt-5 rounded-xl border border-slate-200 p-4">
            <h2 class="text-xs font-bold uppercase tracking-wide text-[#0c2340]">Distribusi Kategori Capaian</h2>
            <div class="mt-2.5 flex h-5 w-full overflow-hidden rounded-full bg-slate-100">
                @if($stats['total'] > 0)
                    @if($sbPct > 0)<div class="bg-emerald-500" style="width: {{ $sbPct }}%"></div>@endif
                    @if($bPct > 0)<div class="bg-sky-500" style="width: {{ $bPct }}%"></div>@endif
                    @if($pbPct > 0)<div class="bg-rose-500" style="width: {{ $pbPct }}%"></div>@endif
                @endif
            </div>
            <div class="mt-2 flex flex-wrap gap-4 text-[11px] font-semibold text-slate-600">
                <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Sangat Baik: {{ $stats['sangat_baik'] }} ({{ $sbPct }}%)</span>
                <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-sky-500"></span>Baik: {{ $stats['baik'] }} ({{ $bPct }}%)</span>
                <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-rose-500"></span>Perlu Pembimbingan: {{ $stats['perlu_bimbingan'] }} ({{ $pbPct }}%)</span>
            </div>
        </section>

        {{-- Grafik Batang Vektor (SVG Inline — selalu tajam saat di-export ke PDF) --}}
        @if(!empty($chartBars))
            @php
                $barCount = count($chartBars);
                $svgW = 720;
                $svgH = 220;
                $padL = 36;
                $padB = 48;
                $padT = 18;
                $plotW = $svgW - $padL - 16;
                $plotH = $svgH - $padT - $padB;
                $slotW = $plotW / max(1, $barCount);
                $barW = min(56, $slotW * 0.62);
            @endphp
            <section class="mt-4 rounded-xl border border-slate-200 p-4">
                <h2 class="mb-2 text-xs font-bold uppercase tracking-wide text-[#0c2340]">
                    Grafik Skor Mingguan (Maks. 49 Poin)
                    @if(str_starts_with($scopeTitle, 'Kelas '))
                        <span class="font-normal normal-case text-slate-500">— sumbu X menunjukkan nomor urut absen sesuai tabel</span>
                    @endif
                </h2>
                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full" role="img" aria-label="Grafik Skor KAIH">
                    @foreach([0, 15, 30, 40, 49] as $tick)
                        @php $y = $padT + $plotH - ($tick / 49) * $plotH; @endphp
                        <line x1="{{ $padL }}" y1="{{ $y }}" x2="{{ $svgW - 12 }}" y2="{{ $y }}" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="3,3" />
                        <text x="{{ $padL - 6 }}" y="{{ $y + 3 }}" text-anchor="end" font-size="9" fill="#64748b">{{ $tick }}</text>
                    @endforeach

                    @foreach($chartBars as $i => $bar)
                        @php
                            $val = min(49, max(0, (float) $bar['value']));
                            $bh = ($val / 49) * $plotH;
                            $bx = $padL + ($i * $slotW) + (($slotW - $barW) / 2);
                            $by = $padT + $plotH - $bh;
                            $cx = $bx + ($barW / 2);
                        @endphp
                        <rect x="{{ $bx }}" y="{{ $by }}" width="{{ $barW }}" height="{{ $bh }}" rx="4" fill="{{ $bar['color'] }}" />
                        <text x="{{ $cx }}" y="{{ max(12, $by - 4) }}" text-anchor="middle" font-size="9" font-weight="700" fill="#0f172a">{{ $bar['value'] }}</text>
                        <text x="{{ $cx }}" y="{{ $padT + $plotH + 14 }}" text-anchor="middle" font-size="8.5" font-weight="600" fill="#334155">
                            {{ \Illuminate\Support\Str::limit($bar['label'], 12) }}
                        </text>
                        @if(!empty($bar['note']))
                            <text x="{{ $cx }}" y="{{ $padT + $plotH + 26 }}" text-anchor="middle" font-size="7.5" fill="#64748b">
                                {{ \Illuminate\Support\Str::limit($bar['note'], 12) }}
                            </text>
                        @endif
                    @endforeach
                </svg>
            </section>
        @endif

        {{-- Tabel Data Siswa --}}
        <section class="mt-5">
            <h2 class="mb-2 text-xs font-bold uppercase tracking-wide text-[#0c2340]">Rekap Detail Siswa</h2>
            <table class="min-w-full border-collapse border border-slate-200 text-xs">
                <thead>
                    <tr class="bg-[#0c2340] text-white">
                        <th class="border border-slate-300 px-2 py-2 text-center">No</th>
                        <th class="border border-slate-300 px-2 py-2 text-left">No. Induk</th>
                        <th class="border border-slate-300 px-2 py-2 text-left">Nama Siswa</th>
                        <th class="border border-slate-300 px-2 py-2 text-center">Kelas</th>
                        <th class="border border-slate-300 px-2 py-2 text-center">Skor</th>
                        <th class="border border-slate-300 px-2 py-2 text-center">Kategori</th>
                        <th class="border border-slate-300 px-2 py-2 text-left">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $i => $row)
                        <tr class="{{ $i % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                            <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $i + 1 }}</td>
                            <td class="border border-slate-200 px-2 py-1.5 font-mono">{{ $row['nis'] }}</td>
                            <td class="border border-slate-200 px-2 py-1.5 font-semibold uppercase">{{ $row['name'] }}</td>
                            <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $row['classroom'] }}</td>
                            <td class="border border-slate-200 px-2 py-1.5 text-center font-bold">{{ $row['score'] }}/49</td>
                            <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $row['category'] }}</td>
                            <td class="border border-slate-200 px-2 py-1.5 text-slate-600">
                                {{ trim(implode(' | ', array_filter([$row['homeroom_note'] ?? '', $row['bk_note'] ?? '']))) ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="border border-slate-200 px-4 py-6 text-center text-slate-400">
                                Belum ada data evaluasi untuk cakupan &amp; minggu ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        {{-- Tanda Tangan --}}
        <footer class="mt-8 flex justify-end">
            <div class="w-56 text-center text-xs">
                <div>Yogyakarta, {{ $printedAt }}</div>
                <div class="mt-1 font-semibold text-slate-700">{{ $user->role?->label() ?? 'Petugas' }}</div>
                <div class="mt-14 border-t border-slate-400 pt-1 font-bold uppercase text-[#0c2340]">
                    {{ $user->name }}
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
