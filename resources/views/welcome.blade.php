@extends('layouts.app')

@section('title', 'KAIH Muhijunior')

@section('content')
{{-- Hero Section (palet warna selaras logo resmi 7 KAIH Muhijunior) --}}
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0c2340] via-[#123861] to-[#176f73] px-6 py-12 text-white shadow-lg sm:px-10 sm:py-16">
    <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-[#f5c147]/15 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-16 h-64 w-64 rounded-full bg-[#1e88c9]/25 blur-2xl"></div>

    <div class="relative mx-auto max-w-4xl text-center">
        <img src="{{ asset('images/logo-kaih.jpg') }}" alt="Logo Gerakan Tujuh Kebiasaan Anak Indonesia Hebat — Muhijunior"
             class="mx-auto mb-5 h-28 w-28 rounded-full border-4 border-[#f5c147] object-cover shadow-xl sm:h-32 sm:w-32">

        <div class="inline-flex flex-wrap items-center justify-center gap-2 rounded-full border border-[#f5c147]/40 bg-white/10 px-4 py-1.5 text-xs font-semibold tracking-wider uppercase backdrop-blur-sm">
            <span class="text-[#f5c147]">KAIH Muhijunior</span>
            <span class="text-white/50">&bull;</span>
            <span>SMP Muhammadiyah 1 Yogyakarta</span>
        </div>

        <h1 class="mt-5 text-4xl font-extrabold tracking-tight sm:text-6xl">
            <span class="text-[#f5c147]">7KAIH</span> MUHIJUNIOR
        </h1>

        <p class="mt-2 text-sm font-semibold tracking-wide text-[#7edbd0] uppercase sm:text-base">
            School of Creative People &bull; Islamic Smart School
        </p>

        <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-white/90 sm:text-lg">
            Yuk bangun kebiasaan hebat setiap hari! Catat progresmu dalam <strong>1 menit</strong> setiap pagi atau malam,
            kumpulkan skor mingguan hingga <strong>49 poin</strong>, dan jadilah generasi Muhijunior yang sehat, cerdas, dan berakhlak mulia.
        </p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="rounded-xl bg-amber-400 px-7 py-3.5 text-sm font-bold text-slate-900 shadow-lg transition hover:bg-amber-300">
                    Buka Dashboard Saya &rarr;
                </a>
            @else
                <a href="{{ route('student.login') }}"
                   class="rounded-xl bg-amber-400 px-7 py-3.5 text-sm font-bold text-slate-900 shadow-lg transition hover:bg-amber-300">
                    Login Siswa (No. Induk)
                </a>
                <a href="{{ route('sso.redirect') }}"
                   class="rounded-xl border border-white/60 bg-white/10 px-7 py-3.5 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20">
                    Login Wali Kelas &amp; Guru (SSO)
                </a>
            @endauth
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-4 text-xs font-medium text-sky-100">
            <span>✓ Mudah &amp; cepat di HP</span>
            <span>✓ Ceklist harian 7 kebiasaan</span>
            <span>✓ Rekap pekanan Ahad–Sabtu</span>
        </div>
    </div>
</section>

{{-- Video Section --}}
<section class="mt-10 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <div class="mx-auto max-w-3xl text-center">
        <span class="inline-block rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">
            Video Inspirasi 7KAIH
        </span>
        <h2 class="mt-3 text-2xl font-bold text-slate-900">
            Kenali 7 Kebiasaan Anak Indonesia Hebat
        </h2>
        <p class="mt-1.5 text-sm text-slate-600">
            Tonton video singkat ini sebelum mulai mencatat kebiasaan hebatmu hari ini!
        </p>
    </div>

    <div class="mx-auto mt-6 max-w-4xl overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 shadow-md">
        <div class="relative aspect-video w-full">
            <iframe
                src="https://www.youtube.com/embed/qX2QSHDuuvM"
                title="Video 7 Kebiasaan Anak Indonesia Hebat — KAIH Muhijunior"
                class="h-full w-full"
                frameborder="0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen>
            </iframe>
        </div>
    </div>
</section>

{{-- 7 Kebiasaan Cards (warna serasi dengan halaman pencatatan siswa) --}}
<section class="mt-10">
    <div class="text-center">
        <h2 class="text-2xl font-bold text-slate-900">7 Kebiasaan yang Kita Bangun Bersama</h2>
        <p class="mt-1 text-sm text-slate-600">Setiap kebiasaan bernilai <strong>1 poin</strong> per hari — maksimal <strong>49 poin</strong> setiap pekan!</p>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([
            ['num' => '1', 'icon' => '🌅', 'title' => 'Bangun Pagi', 'desc' => 'Awali hari lebih awal dengan semangat dan disiplin.', 'bg' => 'bg-amber-50', 'border' => 'border-amber-200', 'badge' => 'bg-amber-500 text-white', 'text' => 'text-amber-900'],
            ['num' => '2', 'icon' => '🕌', 'title' => 'Beribadah', 'desc' => 'Dekatkan diri kepada Allah dan jaga ibadah tepat waktu.', 'bg' => 'bg-emerald-50', 'border' => 'border-emerald-200', 'badge' => 'bg-emerald-600 text-white', 'text' => 'text-emerald-900'],
            ['num' => '3', 'icon' => '🏃', 'title' => 'Berolahraga', 'desc' => 'Gerakkan tubuh agar tetap sehat, bugar, dan ceria.', 'bg' => 'bg-sky-50', 'border' => 'border-sky-200', 'badge' => 'bg-sky-600 text-white', 'text' => 'text-sky-900'],
            ['num' => '4', 'icon' => '🥗', 'title' => 'Makan Sehat', 'desc' => 'Pilih makanan bergizi seimbang dan cukup air putih.', 'bg' => 'bg-lime-50', 'border' => 'border-lime-200', 'badge' => 'bg-lime-600 text-white', 'text' => 'text-lime-900'],
            ['num' => '5', 'icon' => '📚', 'title' => 'Gemar Belajar', 'desc' => 'Rutin membaca dan mengulang pelajaran setiap hari.', 'bg' => 'bg-indigo-50', 'border' => 'border-indigo-200', 'badge' => 'bg-indigo-600 text-white', 'text' => 'text-indigo-900'],
            ['num' => '6', 'icon' => '🤝', 'title' => 'Bermasyarakat', 'desc' => 'Bantu orang tua, berbagi, dan peduli lingkungan.', 'bg' => 'bg-rose-50', 'border' => 'border-rose-200', 'badge' => 'bg-rose-500 text-white', 'text' => 'text-rose-900'],
            ['num' => '7', 'icon' => '🌙', 'title' => 'Tidur Cepat', 'desc' => 'Istirahat cukup agar siap bangun segar esok pagi.', 'bg' => 'bg-violet-50', 'border' => 'border-violet-200', 'badge' => 'bg-violet-600 text-white', 'text' => 'text-violet-900'],
        ] as $item)
            <div class="rounded-2xl border {{ $item['border'] }} {{ $item['bg'] }} p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-sm font-extrabold {{ $item['badge'] }}">
                        {{ $item['num'] }}
                    </span>
                    <span class="text-2xl leading-none" aria-hidden="true">{{ $item['icon'] }}</span>
                </div>
                <h3 class="mt-3 text-base font-bold {{ $item['text'] }}">{{ $item['title'] }}</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $item['desc'] }}</p>
            </div>
        @endforeach

        {{-- Callout card ke-8 agar grid 4x2 simetris --}}
        <div class="flex flex-col justify-between rounded-2xl border border-[#f5c147]/40 bg-gradient-to-br from-[#0c2340] to-[#176f73] p-5 text-white shadow-sm">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-[#f5c147]">Tantangan Pekanan</div>
                <h3 class="mt-2 text-lg font-extrabold">Target 40–49 Poin!</h3>
                <p class="mt-1 text-xs leading-relaxed text-sky-100">
                    Konsisten setiap hari untuk meraih predikat <strong>Sangat Baik</strong> bersama teman sekelasmu.
                </p>
            </div>
            @guest
                <a href="{{ route('student.login') }}" class="mt-4 inline-block rounded-lg bg-[#f5c147] px-3 py-2 text-center text-xs font-bold text-[#0c2340] hover:bg-amber-300">
                    Mulai Catat Sekarang
                </a>
            @endguest
        </div>
    </div>
</section>

{{-- Target Capaian Mingguan & 3 Langkah Mudah --}}
<section class="mt-10 grid gap-6 md:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="text-lg font-bold text-slate-900">Cara Mudah Mengisi</h3>
        <ol class="mt-4 space-y-3 text-sm text-slate-600">
            <li class="flex items-start gap-3">
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">1</span>
                <span>Klik <strong>Login Siswa</strong> lalu masukkan <strong>No. Induk</strong> sebagai username dan password default.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">2</span>
                <span>Centang kebiasaan yang sudah dilakukan hari ini, tambahkan jam/catatan singkat jika perlu.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">3</span>
                <span>Simpan dan pantau perkembanganmu di tab <strong>Rekap Pekanan (Ahad–Sabtu)</strong>.</span>
            </li>
        </ol>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="text-lg font-bold text-slate-900">Kategori Skor Mingguan</h3>
        <div class="mt-4 space-y-2.5 text-sm">
            <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                <span class="font-bold text-emerald-900">Sangat Baik</span>
                <span class="rounded-full bg-emerald-600 px-3 py-0.5 text-xs font-bold text-white">40 – 49 Poin</span>
            </div>
            <div class="flex items-center justify-between rounded-xl border border-sky-200 bg-sky-50 px-4 py-3">
                <span class="font-bold text-sky-900">Baik</span>
                <span class="rounded-full bg-sky-600 px-3 py-0.5 text-xs font-bold text-white">30 – 39 Poin</span>
            </div>
            <div class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
                <span class="font-bold text-rose-900">Perlu Pembimbingan</span>
                <span class="rounded-full bg-rose-500 px-3 py-0.5 text-xs font-bold text-white">&lt; 30 Poin</span>
            </div>
        </div>
    </div>
</section>

{{-- Social Media & Official Info (ikon SVG & link aktif) --}}
<section class="mt-10 rounded-2xl border border-slate-200 bg-white px-6 py-6 text-center shadow-sm">
    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">
        Kanal Resmi SMP Muhammadiyah 1 Yogyakarta
    </div>
    <div class="mt-4 flex flex-wrap items-center justify-center gap-3 text-xs font-semibold">
        {{-- Facebook --}}
        <a href="https://www.facebook.com/smpmuh1yogya" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2 text-blue-800 transition hover:-translate-y-0.5 hover:bg-blue-100 hover:shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 text-blue-600">
                <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/>
            </svg>
            <span>smpmuh1yogya</span>
        </a>

        {{-- TikTok --}}
        <a href="https://www.tiktok.com/@muhijunior" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-slate-800 transition hover:-translate-y-0.5 hover:bg-slate-100 hover:shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 text-slate-900">
                <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/>
            </svg>
            <span>muhijunior</span>
        </a>

        {{-- Instagram --}}
        <a href="https://www.instagram.com/smpmuh1ykofficial" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-2 rounded-xl border border-pink-200 bg-pink-50 px-3.5 py-2 text-pink-800 transition hover:-translate-y-0.5 hover:bg-pink-100 hover:shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 text-pink-600">
                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zm0 10.162a3.999 3.999 0 1 1 0-7.998 3.999 3.999 0 0 1 0 7.998zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/>
            </svg>
            <span>smpmuh1ykofficial</span>
        </a>

        {{-- Website --}}
        <a href="https://smpmuh1-yog.sch.id" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-emerald-800 transition hover:-translate-y-0.5 hover:bg-emerald-100 hover:shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 text-emerald-600">
                <circle cx="12" cy="12" r="10"/>
                <path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
            </svg>
            <span>smpmuh1-yog.sch.id</span>
        </a>

        {{-- YouTube --}}
        <a href="https://www.youtube.com/@SMPMuhammadiyah1Yogyakarta" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-red-800 transition hover:-translate-y-0.5 hover:bg-red-100 hover:shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 text-red-600">
                <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
            </svg>
            <span>SMPMuhammadiyah1Yogyakarta</span>
        </a>
    </div>
</section>
@endsection
