@extends('layouts.app')

@section('title', 'Kelola Notifikasi & Info')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kelola Notifikasi Dashboard</h1>
        <p class="text-sm text-slate-600">
            Kirim pesan singkat/pengumuman yang tampil di dashboard user dan dapat ditutup (hilang) oleh masing-masing user.
        </p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-slate-600 hover:underline">&larr; Kembali</a>
</div>

<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="mb-3 text-base font-bold text-slate-900">Buat Notifikasi Baru</h2>
    <form action="{{ route('admin.announcements.store') }}" method="POST" class="space-y-3">
        @csrf
        <div class="grid gap-3 md:grid-cols-3">
            <input type="text" name="title" placeholder="Judul pesan (mis. Info Sertifikat)" required maxlength="150"
                   class="rounded-xl border border-slate-300 px-3 py-2 text-sm md:col-span-1">
            <select name="type" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="info">Info (Biru)</option>
                <option value="success">Sukses / Apresiasi (Hijau)</option>
                <option value="warning">Penting / Peringatan (Kuning)</option>
            </select>
            <select name="target_role" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="all">Semua User</option>
                <option value="siswa">Siswa Saja</option>
                <option value="wali_kelas">Wali Kelas Saja</option>
                <option value="bk">Guru BK Saja</option>
                <option value="guru">Guru Saja</option>
                <option value="admin">Admin Saja</option>
            </select>
        </div>
        <textarea name="message" rows="2" required maxlength="1000"
                  placeholder="Isi pesan singkat yang akan tampil di dashboard user..."
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
        <div class="flex items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-xs font-medium text-slate-600">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                Langsung tampilkan (aktif)
            </label>
            <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                Kirim Notifikasi
            </button>
        </div>
    </form>
</div>

<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Judul &amp; Pesan</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Target</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Tipe</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Status</th>
                <th class="px-4 py-3 text-right text-xs font-bold uppercase text-slate-500">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($announcements as $item)
                <tr class="hover:bg-slate-50/70">
                    <td class="max-w-md px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $item->title }}</div>
                        <div class="mt-0.5 text-xs text-slate-500">{{ $item->message }}</div>
                    </td>
                    <td class="px-4 py-3 text-center text-xs font-medium text-slate-600">{{ $item->target_role }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold
                            {{ $item->type === 'success' ? 'bg-emerald-100 text-emerald-800' : ($item->type === 'warning' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800') }}">
                            {{ $item->type }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($item->is_active)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Aktif</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-500">Non-aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-2">
                            <form action="{{ route('admin.announcements.toggle', $item) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form action="{{ route('admin.announcements.destroy', $item) }}" method="POST"
                                  onsubmit="return confirm('Hapus notifikasi ini?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-rose-700">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada notifikasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
