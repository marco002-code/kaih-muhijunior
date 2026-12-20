@extends('layouts.app')

@section('title', 'Manajemen Tahun Ajaran')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Manajemen Tahun Ajaran</h1>
    <p class="text-sm text-slate-600">Kelola tahun ajaran aktif untuk kelas dan periode KAIH.</p>
</div>

<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="mb-3 text-base font-bold text-slate-900">Tambah Tahun Ajaran</h2>
    <form action="{{ route('admin.academic-years.store') }}" method="POST" class="grid gap-3 md:grid-cols-4">
        @csrf
        <input type="text" name="code" placeholder="Kode (2026/2027-GENAP)" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="year" placeholder="Tahun (2026/2027)" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="name" placeholder="Nama (2026/2027 Genap)" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <div class="flex items-center gap-3">
            <label class="flex items-center gap-1.5 text-sm">
                <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300">
                Aktif
            </label>
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                Simpan
            </button>
        </div>
    </form>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-2.5 text-left font-semibold">Kode</th>
                <th class="px-4 py-2.5 text-left font-semibold">Tahun</th>
                <th class="px-4 py-2.5 text-left font-semibold">Nama</th>
                <th class="px-4 py-2.5 text-center font-semibold">Kelas</th>
                <th class="px-4 py-2.5 text-center font-semibold">Periode</th>
                <th class="px-4 py-2.5 text-center font-semibold">Status</th>
                <th class="px-4 py-2.5 text-right font-semibold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($years as $year)
                <tr>
                    <td class="px-4 py-2.5 font-mono text-xs">{{ $year->code }}</td>
                    <td class="px-4 py-2.5">{{ $year->year }}</td>
                    <td class="px-4 py-2.5 font-medium">{{ $year->name }}</td>
                    <td class="px-4 py-2.5 text-center">{{ $year->classrooms_count }}</td>
                    <td class="px-4 py-2.5 text-center">{{ $year->kaih_periods_count }}</td>
                    <td class="px-4 py-2.5 text-center">
                        @if($year->is_active)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Aktif</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">Non-aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-right">
                        @if(!$year->is_active)
                            <form action="{{ route('admin.academic-years.activate', $year) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="rounded bg-slate-900 px-3 py-1 text-xs font-medium text-white hover:bg-slate-700">
                                    Aktifkan
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
