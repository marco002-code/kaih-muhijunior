@extends('layouts.app')

@section('title', 'Data Guru & BK')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Data Seluruh Guru &amp; BK</h1>
        <p class="text-sm text-slate-600">
            Data hasil sinkronisasi <strong>induk.muhijunior.id</strong>. Login &amp; reset password guru/BK dikelola oleh <strong>sso.muhijunior.id</strong>.
        </p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-slate-600 hover:underline">&larr; Kembali</a>
</div>

<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / NIP / email..."
           class="w-full max-w-xs rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
    <select name="filter" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua Guru</option>
        <option value="bk" {{ $filter === 'bk' ? 'selected' : '' }}>Guru BK</option>
        <option value="wali" {{ $filter === 'wali' ? 'selected' : '' }}>Wali Kelas</option>
    </select>
    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
        Filter
    </button>
</form>

<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">NIP / NBM</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Nama Guru</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Email</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Peran / Tugas</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($teachers as $teacher)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $teacher->nip ?: '-' }}</td>
                    <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $teacher->name }}</td>
                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $teacher->email ?: '-' }}</td>
                    <td class="px-4 py-2.5 text-center">
                        <div class="flex flex-wrap items-center justify-center gap-1">
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">Guru</span>
                            @if($teacher->is_bk)
                                <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-800">BK</span>
                            @endif
                            @foreach($teacher->homeroomClassrooms as $cls)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">
                                    Wali {{ $cls->name }}
                                </span>
                            @endforeach
                        </div>
                    </td>
                    <td class="px-4 py-2.5 text-center">
                        @if($teacher->is_active)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Aktif</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-500">Non-aktif</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Data guru tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $teachers->links() }}
</div>
@endsection
