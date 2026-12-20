@extends('layouts.app')

@section('title', 'Ringkasan Guru')

@section('content')
@php
    $totalEval = max(1, $sangatBaik + $baik + $perluBimbingan);
    $sbPct = (int) round(($sangatBaik / $totalEval) * 100);
    $bPct  = (int) round(($baik / $totalEval) * 100);
    $pbPct = (int) round(($perluBimbingan / $totalEval) * 100);
@endphp

<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0c2340] via-[#13406d] to-[#1d857b] px-6 py-7 text-white shadow-md sm:px-8">
    <div class="relative">
        <span class="inline-block rounded-full border border-[#f5c147]/40 bg-white/10 px-3 py-1 text-[11px] font-semibold text-[#f5c147]">
            {{ $scopeLabel ?? 'Ringkasan Sekolah' }}
        </span>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
            Capaian KAIH Muhijunior
        </h1>
        <p class="mt-1 text-sm text-sky-100">
            Periode: <strong>{{ $period?->title ?? 'Belum ada periode aktif' }}</strong>
            &bull; Cakupan: <strong>{{ $scopeLabel ?? 'Seluruh Sekolah' }}</strong>
        </p>
    </div>
</section>

<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Kelas Dipantau</div>
        <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $totalClasses }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Siswa Dipantau</div>
        <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $totalStudents }}</div>
    </div>
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-emerald-700">Sangat Baik</div>
        <div class="mt-2 text-3xl font-extrabold text-emerald-800">{{ $sangatBaik }}</div>
    </div>
    <div class="rounded-2xl border border-sky-200 bg-sky-50 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-sky-700">Baik</div>
        <div class="mt-2 text-3xl font-extrabold text-sky-800">{{ $baik }}</div>
    </div>
    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-rose-700">Perlu Bimbingan</div>
        <div class="mt-2 text-3xl font-extrabold text-rose-800">{{ $perluBimbingan }}</div>
    </div>
</div>

<div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">Proporsi Kategori Evaluasi</h2>
        <span class="text-xs text-slate-500">{{ $sangatBaik + $baik + $perluBimbingan }} evaluasi tercatat</span>
    </div>
    <div class="flex h-4 w-full overflow-hidden rounded-full bg-slate-100">
        @if($sangatBaik + $baik + $perluBimbingan > 0)
            <div class="bg-emerald-500 transition-all" style="width: {{ $sbPct }}%" title="Sangat Baik: {{ $sbPct }}%"></div>
            <div class="bg-sky-500 transition-all" style="width: {{ $bPct }}%" title="Baik: {{ $bPct }}%"></div>
            <div class="bg-rose-500 transition-all" style="width: {{ $pbPct }}%" title="Perlu Pembimbingan: {{ $pbPct }}%"></div>
        @endif
    </div>
    <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-600">
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Sangat Baik ({{ $sbPct }}%)</span>
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span> Baik ({{ $bPct }}%)</span>
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Perlu Pembimbingan ({{ $pbPct }}%)</span>
    </div>
</div>
@endsection
