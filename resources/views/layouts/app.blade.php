<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KAIH Muhijunior') — 7 Kebiasaan Anak Indonesia Hebat</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-kaih.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-kaih.jpg') }}">
    <meta name="description" content="Portal pencatatan dan pemantauan 7 Kebiasaan Anak Indonesia Hebat — SMP Muhammadiyah 1 Yogyakarta. School of Creative People • Islamic Smart School.">

    {{-- Open Graph / WhatsApp / Social Media Preview --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="KAIH Muhijunior">
    <meta property="og:title" content="@yield('og_title', 'KAIH Muhijunior — SMP Muhammadiyah 1 Yogyakarta')">
    <meta property="og:description" content="@yield('og_description', 'Portal pencatatan harian 7 Kebiasaan Anak Indonesia Hebat. School of Creative People • Islamic Smart School.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/og-kaih-muhijunior.jpg') }}">
    <meta property="og:image:type" content="image/jpeg">

    {{-- Twitter / X Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', 'KAIH Muhijunior — SMP Muhammadiyah 1 Yogyakarta')">
    <meta name="twitter:description" content="@yield('og_description', 'Portal pencatatan harian 7 Kebiasaan Anak Indonesia Hebat. School of Creative People • Islamic Smart School.')">
    <meta name="twitter:image" content="{{ asset('images/og-kaih-muhijunior.jpg') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background-image: radial-gradient(circle at 1px 1px, rgba(15, 23, 42, 0.04) 1px, transparent 0);
            background-size: 24px 24px;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="sticky top-0 z-40 border-b border-emerald-600/10 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="/" class="flex items-center gap-2.5 font-extrabold tracking-tight text-slate-900">
                <img src="{{ asset('images/logo-kaih.jpg') }}" alt="Logo 7 KAIH Muhijunior"
                     class="h-9 w-9 rounded-full object-cover shadow-sm ring-1 ring-slate-200">
                <span class="leading-tight">
                    <span class="block text-sm font-extrabold">KAIH Muhijunior</span>
                    <span class="hidden text-[10px] font-medium text-slate-500 sm:block">SMP Muhammadiyah 1 Yogyakarta</span>
                </span>
            </a>

            @auth
                <nav class="hidden items-center gap-1 text-xs font-semibold md:flex">
                    @if(auth()->user()->hasRole('siswa'))
                        <a href="{{ route('siswa.dashboard') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('siswa.dashboard') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('siswa.log') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('siswa.log*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Catat Harian
                        </a>
                        <a href="{{ route('siswa.report', ['week' => 1]) }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('siswa.report') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Rekap Pekanan
                        </a>
                    @endif
                    @if(auth()->user()->hasRole('wali_kelas') || auth()->user()->hasRole('admin'))
                        <a href="{{ route('wali.dashboard') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('wali.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Wali Kelas
                        </a>
                    @endif
                    @if(auth()->user()->hasRole('bk') || auth()->user()->hasRole('admin'))
                        <a href="{{ route('bk.dashboard') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('bk.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            BK
                        </a>
                    @endif
                    @if(auth()->user()->hasRole('guru') || auth()->user()->hasRole('kepala_sekolah') || auth()->user()->hasRole('kurikulum') || auth()->user()->hasRole('admin'))
                        <a href="{{ route('guru.dashboard') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('guru.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Ringkasan
                        </a>
                    @endif
                    @if(auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.dashboard') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Admin
                        </a>
                        <a href="{{ route('admin.academic-years.index') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('admin.academic-years.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Tahun Ajaran
                        </a>
                        <a href="{{ route('admin.periods.index') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('admin.periods.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Periode
                        </a>
                        <a href="{{ route('admin.students.index') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('admin.students.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Reset Siswa
                        </a>
                        <a href="{{ route('admin.sync.index') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('admin.sync.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Sync
                        </a>
                        <a href="{{ route('admin.announcements.index') }}"
                           class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('admin.announcements.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            Notif
                        </a>
                    @endif
                </nav>

                <div class="flex items-center gap-2.5">
                    <div class="hidden items-center gap-2 rounded-full border border-slate-200 bg-slate-50 py-1 pl-1 pr-3 sm:flex">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-600 text-[11px] font-bold text-white">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <div class="text-left leading-tight">
                            <div class="max-w-[140px] truncate text-xs font-semibold text-slate-800">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-slate-500">{{ auth()->user()->role?->label() }}</div>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                            Keluar
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6 sm:py-8">
        @auth
            @if(!empty($activeKaihPeriod))
                <div class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200/80 bg-emerald-50/80 px-4 py-2.5 text-xs text-emerald-900 shadow-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="font-semibold uppercase tracking-wide text-emerald-700">Periode Aktif:</span>
                        <strong class="text-emerald-950">{{ $activeKaihPeriod->title }}</strong>
                    </div>
                    <span class="font-medium text-emerald-800">
                        {{ \App\Services\KaihReportService::formatDateId($activeKaihPeriod->start_date) }}
                        –
                        {{ \App\Services\KaihReportService::formatDateId($activeKaihPeriod->end_date) }}
                    </span>
                </div>
            @else
                <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-medium text-amber-800">
                    Belum ada periode pemantauan KAIH yang aktif.
                </div>
            @endif

            @if(!empty($activeAnnouncements) && $activeAnnouncements->isNotEmpty())
                <div class="mb-5 space-y-2">
                    @foreach($activeAnnouncements as $notif)
                        @php
                            $notifKey = 'kaih_dismissed_notif_' . $notif->id . '_' . optional($notif->updated_at)->timestamp;
                            $notifStyle = match ($notif->type) {
                                'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
                                default   => 'border-sky-200 bg-sky-50 text-sky-900',
                            };
                        @endphp
                        <div data-notif-key="{{ $notifKey }}"
                             class="kaih-dismissible-notif hidden items-start justify-between gap-3 rounded-xl border px-4 py-3 text-xs shadow-xs {{ $notifStyle }}">
                            <div>
                                <div class="font-bold">{{ $notif->title }}</div>
                                <p class="mt-0.5 leading-relaxed opacity-90">{{ $notif->message }}</p>
                            </div>
                            <button type="button" onclick="dismissKaihNotif('{{ $notifKey }}', this)"
                                    class="shrink-0 rounded-md px-2 py-0.5 text-base font-bold leading-none opacity-60 hover:bg-black/5 hover:opacity-100"
                                    title="Tutup pesan">&times;</button>
                        </div>
                    @endforeach
                </div>
                <script>
                    (function () {
                        document.querySelectorAll('.kaih-dismissible-notif').forEach(el => {
                            const key = el.getAttribute('data-notif-key');
                            if (!localStorage.getItem(key)) {
                                el.classList.remove('hidden');
                                el.classList.add('flex');
                            }
                        });
                    })();
                    function dismissKaihNotif(key, btn) {
                        try { localStorage.setItem(key, '1'); } catch (e) {}
                        const box = btn.closest('.kaih-dismissible-notif');
                        if (box) box.remove();
                    }
                </script>
            @endif
        @endauth

        @if(session('success'))
            <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm">
                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[11px] font-bold text-white">✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 shadow-sm">
                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-600 text-[11px] font-bold text-white">!</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-14 border-t border-slate-200/80 bg-white/60 py-6 text-center text-xs text-slate-500">
        <span class="font-semibold text-slate-700">KAIH Muhijunior</span> &bull; School of Creative People &bull; Islamic Smart School
    </footer>
</body>
</html>
