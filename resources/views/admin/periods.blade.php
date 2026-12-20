@extends('layouts.app')

@section('title', 'Periode KAIH')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Periode Pemantauan KAIH</h1>
    <p class="text-sm text-slate-600">Atur rentang tanggal pelaksanaan pencatatan 7 KAIH. Periode yang sudah memiliki data otomatis terkunci.</p>
</div>

<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="mb-3 text-base font-bold text-slate-900">Tambah Periode</h2>
    <form action="{{ route('admin.periods.store') }}" method="POST" class="grid gap-3 md:grid-cols-5">
        @csrf
        <select name="academic_year_id" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach($years as $year)
                <option value="{{ $year->id }}" {{ $year->is_active ? 'selected' : '' }}>{{ $year->name }}</option>
            @endforeach
        </select>
        <input type="text" name="title" placeholder="Judul Periode KAIH" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <input type="date" name="start_date" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="end_date" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <div class="flex items-center gap-3 md:col-span-5">
            <label class="flex items-center gap-1.5 text-sm">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                Jadikan aktif
            </label>
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                Simpan Periode
            </button>
        </div>
    </form>
</div>

<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Judul</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Tahun Ajaran</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Rentang Tanggal</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Status</th>
                <th class="px-4 py-3 text-right text-xs font-bold uppercase text-slate-500">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($periods as $period)
                @php
                    $hasData = ($period->logs_count > 0) || ($period->weekly_evaluations_count > 0);
                @endphp
                <tr class="hover:bg-slate-50/70">
                    <td class="px-4 py-2.5 font-medium text-slate-900">{{ $period->title }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $period->academicYear?->name }}</td>
                    <td class="px-4 py-2.5 text-slate-600">
                        {{ \App\Services\KaihReportService::formatDateId($period->start_date) }}
                        –
                        {{ \App\Services\KaihReportService::formatDateId($period->end_date) }}
                    </td>
                    <td class="px-4 py-2.5 text-center">
                        @if($period->is_active)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Aktif</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">Non-aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-right">
                        <div class="inline-flex items-center gap-2">
                            <button type="button"
                                    onclick="openEditPeriodModal({{ $period->id }}, {{ Js::from($period->title) }}, '{{ $period->start_date->format('Y-m-d') }}', '{{ $period->end_date->format('Y-m-d') }}')"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Edit
                            </button>

                            @if(!$period->is_active)
                                <form action="{{ route('admin.periods.activate', $period) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1 text-xs font-semibold text-white hover:bg-slate-700">
                                        Aktifkan
                                    </button>
                                </form>
                            @endif

                            @if($hasData)
                                <span class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800"
                                      title="Sudah ada {{ $period->logs_count }} catatan &amp; {{ $period->weekly_evaluations_count }} evaluasi — tidak dapat dihapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                                    </svg>
                                    Terkunci
                                </span>
                            @else
                                <form action="{{ route('admin.periods.destroy', $period) }}" method="POST"
                                      onsubmit="return confirm('Hapus periode &quot;{{ $period->title }}&quot;?');"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1 text-xs font-semibold text-white hover:bg-rose-700">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada periode KAIH.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Modal Edit Periode --}}
<div id="edit-period-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"
     onclick="if (event.target === this) closeEditPeriodModal()">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-900">Edit Periode KAIH</h2>
            <button type="button" onclick="closeEditPeriodModal()" class="text-slate-400 hover:text-slate-700">&times;</button>
        </div>

        <form id="edit-period-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit-period-title" class="block text-xs font-semibold text-slate-700">Judul Periode</label>
                <input id="edit-period-title" type="text" name="title" required maxlength="120"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit-period-start" class="block text-xs font-semibold text-slate-700">Tanggal Mulai</label>
                    <input id="edit-period-start" type="date" name="start_date" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="edit-period-end" class="block text-xs font-semibold text-slate-700">Tanggal Selesai</label>
                    <input id="edit-period-end" type="date" name="end_date" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditPeriodModal()"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditPeriodModal(id, title, startDate, endDate) {
        const modal = document.getElementById('edit-period-modal');
        document.getElementById('edit-period-form').action = '{{ url('/admin/periode') }}/' + id;
        document.getElementById('edit-period-title').value = title;
        document.getElementById('edit-period-start').value = startDate;
        document.getElementById('edit-period-end').value = endDate;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeEditPeriodModal() {
        const modal = document.getElementById('edit-period-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeEditPeriodModal();
    });
</script>
@endsection
