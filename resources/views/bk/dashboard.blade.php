@extends('layouts.app')

@section('title', 'Dashboard Guru BK')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard Guru BK</h1>
        <p class="text-sm text-slate-600">Daftar prioritas siswa kategori <strong>Perlu Pembimbingan (&lt; 30 poin)</strong> — Pekan ke-{{ $week }}.</p>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600">
            <span>Pekan ke-</span>
            <input type="number" name="week" min="1" value="{{ $week }}" class="w-20 rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-normal text-slate-800">
        </label>
        <button type="submit" class="rounded-xl bg-slate-900 px-3 py-1.5 text-sm font-medium text-white">Filter</button>
        <a href="{{ route('export.pdf', ['scope' => 'bk', 'week' => $week]) }}" target="_blank"
           class="rounded-xl bg-[#0c2340] px-3 py-1.5 text-xs font-bold text-[#f5c147] hover:bg-[#13385c]">
            Export PDF
        </a>
        <a href="{{ route('export.excel', ['scope' => 'bk', 'week' => $week]) }}"
           class="rounded-xl bg-[#2bb69b] px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-600">
            Export Excel
        </a>
    </form>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-2.5 text-left font-semibold">Siswa</th>
                <th class="px-4 py-2.5 text-center font-semibold">Kelas</th>
                <th class="px-4 py-2.5 text-center font-semibold">Skor</th>
                <th class="px-4 py-2.5 text-left font-semibold">Catatan Pembimbingan BK</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($priorityList as $eval)
                <tr>
                    <td class="px-4 py-2.5 font-medium uppercase">{{ $eval->student->name }}</td>
                    <td class="px-4 py-2.5 text-center">{{ $eval->student->classroom?->name ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-center font-bold text-rose-700">{{ $eval->total_score }}/49</td>
                    <td class="px-4 py-2.5">
                        <form action="{{ route('bk.note', $eval->student) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="week_number" value="{{ $week }}">
                            <input type="text" name="bk_note" value="{{ $eval->bk_note }}"
                                   placeholder="Catatan tindak lanjut BK..." class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="rounded bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white">Simpan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Tidak ada siswa kategori Perlu Pembimbingan minggu ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
