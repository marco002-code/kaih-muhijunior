@extends('layouts.app')

@section('title', '7KAIH Muhijunior — Official Landing Page')

@section('content')
{{-- Hero Section (teks resmi dari poster, tanpa menempel gambar) --}}
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-sky-600 via-emerald-600 to-teal-700 px-6 py-12 text-white shadow-lg sm:px-10 sm:py-16">
    <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-amber-300/20 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-16 h-64 w-64 rounded-full bg-sky-300/20 blur-2xl"></div>

    <div class="relative mx-auto max-w-4xl text-center">
        <div class="inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-white/15 px-4 py-1.5 text-xs font-semibold tracking-wider uppercase backdrop-blur-sm">
            <span>Official Landing Page</span>
            <span class="text-amber-300">&bull;</span>
            <span>SMP Muhammadiyah 1 Yogyakarta</span>
        </div>

        <h1 class="mt-5 text-4xl font-extrabold tracking-tight sm:text-6xl">
            <span class="text-amber-300">7KAIH</span> MUHIJUNIOR
        </h1>

        <p class="mt-2 text-sm font-semibold tracking-wide text-sky-100 uppercase sm:text-base">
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
                    Login Guru &amp; Tendik (SSO)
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
            ['num' => '1', 'title' => 'Bangun Pagi', 'desc' => 'Awali hari lebih awal dengan semangat dan disiplin.', 'bg' => 'bg-amber-50', 'border' => 'border-amber-200', 'badge' => 'bg-amber-500 text-white', 'text' => 'text-amber-900'],
            ['num' => '2', 'title' => 'Beribadah', 'desc' => 'Dekatkan diri kepada Allah dan jaga ibadah tepat waktu.', 'bg' => 'bg-emerald-50', 'border' => 'border-emerald-200', 'badge' => 'bg-emerald-600 text-white', 'text' => 'text-emerald-900'],
            ['num' => '3', 'title' => 'Berolahraga', 'desc' => 'Gerakkan tubuh agar tetap sehat, bugar, dan ceria.', 'bg' => 'bg-sky-50', 'border' => 'border-sky-200', 'badge' => 'bg-sky-600 text-white', 'text' => 'text-sky-900'],
            ['num' => '4', 'title' => 'Makan Sehat', 'desc' => 'Pilih makanan bergizi seimbang dan cukup air putih.', 'bg' => 'bg-lime-50', 'border' => 'border-lime-200', 'badge' => 'bg-lime-600 text-white', 'text' => 'text-lime-900'],
            ['num' => '5', 'title' => 'Gemar Belajar', 'desc' => 'Rutin membaca dan mengulang pelajaran setiap hari.', 'bg' => 'bg-indigo-50', 'border' => 'border-indigo-200', 'badge' => 'bg-indigo-600 text-white', 'text' => 'text-indigo-900'],
            ['num' => '6', 'title' => 'Bermasyarakat', 'desc' => 'Bantu orang tua, berbagi, dan peduli lingkungan.', 'bg' => 'bg-rose-50', 'border' => 'border-rose-200', 'badge' => 'bg-rose-500 text-white', 'text' => 'text-rose-900'],
            ['num' => '7', 'title' => 'Tidur Cepat', 'desc' => 'Istirahat cukup agar siap bangun segar esok pagi.', 'bg' => 'bg-violet-50', 'border' => 'border-violet-200', 'badge' => 'bg-violet-600 text-white', 'text' => 'text-violet-900'],
        ] as $item)
            <div class="rounded-2xl border {{ $item['border'] }} {{ $item['bg'] }} p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-sm font-extrabold {{ $item['badge'] }}">
                    {{ $item['num'] }}
                </span>
                <h3 class="mt-3 text-base font-bold {{ $item['text'] }}">{{ $item['title'] }}</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $item['desc'] }}</p>
            </div>
        @endforeach

        {{-- Callout card ke-8 agar grid 4x2 simetris --}}
        <div class="flex flex-col justify-between rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-700 to-teal-700 p-5 text-white shadow-sm">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-300">Tantangan Pekanan</div>
                <h3 class="mt-2 text-lg font-extrabold">Target 40–49 Poin!</h3>
                <p class="mt-1 text-xs leading-relaxed text-emerald-100">
                    Konsisten setiap hari untuk meraih predikat <strong>Sangat Baik</strong> bersama teman sekelasmu.
                </p>
            </div>
            @guest
                <a href="{{ route('student.login') }}" class="mt-4 inline-block rounded-lg bg-amber-400 px-3 py-2 text-center text-xs font-bold text-slate-900 hover:bg-amber-300">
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

{{-- Social Media & Official Info (diambil dari teks poster) --}}
<section class="mt-10 rounded-2xl border border-slate-200 bg-white px-6 py-5 text-center shadow-sm">
    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">
        Kanal Resmi SMP Muhammadiyah 1 Yogyakarta
    </div>
    <div class="mt-3 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs font-medium text-slate-700">
        <span>Facebook: <strong>smpmuh1yogya</strong></span>
        <span>TikTok: <strong>muhijunior</strong></span>
        <span>Instagram: <strong>smpmuh1ykofficial</strong></span>
        <a href="https://smpmuh1-yog.sch.id" target="_blank" rel="noopener" class="text-emerald-700 hover:underline">
            Web: <strong>smpmuh1-yog.sch.id</strong>
        </a>
        <span>YouTube: <strong>SMPMuhammadiyah1Yogyakarta</strong></span>
    </div>
</section>
@endsection
