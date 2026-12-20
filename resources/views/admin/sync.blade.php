@extends('layouts.app')

@section('title', 'Sinkronisasi Data Induk')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Sinkronisasi Data Induk</h1>
        <p class="text-sm text-slate-600">Sumber: <strong>{{ $baseUrl }}</strong></p>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach(['all' => 'Sync Semua', 'teachers' => 'Guru & BK', 'classrooms' => 'Kelas & Wali', 'students' => 'Siswa'] as $entity => $label)
            <form action="{{ route('admin.sync.run') }}" method="POST">
                @csrf
                <input type="hidden" name="entity" value="{{ $entity }}">
                <button type="submit" class="rounded-lg {{ $entity === 'all' ? 'bg-emerald-700 text-white hover:bg-emerald-800' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }} px-3 py-2 text-xs font-semibold">
                    {{ $label }}
                </button>
            </form>
        @endforeach
    </div>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-2.5 text-left font-semibold">Entitas</th>
                <th class="px-4 py-2.5 text-center font-semibold">Status</th>
                <th class="px-4 py-2.5 text-center font-semibold">Created</th>
                <th class="px-4 py-2.5 text-center font-semibold">Updated</th>
                <th class="px-4 py-2.5 text-center font-semibold">Deactivated</th>
                <th class="px-4 py-2.5 text-left font-semibold">Waktu Mulai</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($logs as $log)
                <tr>
                    <td class="px-4 py-2.5 font-medium">{{ $log->entity }}</td>
                    <td class="px-4 py-2.5 text-center">
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                            {{ $log->status === 'success' ? 'bg-emerald-100 text-emerald-800' : ($log->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                            {{ $log->status }}
                        </span>
                    </td>
                    <td class="px-4 py-2.5 text-center">{{ $log->created_count }}</td>
                    <td class="px-4 py-2.5 text-center">{{ $log->updated_count }}</td>
                    <td class="px-4 py-2.5 text-center">{{ $log->deactivated_count }}</td>
                    <td class="px-4 py-2.5 text-xs text-slate-500">{{ $log->started_at?->format('d M Y H:i:s') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat sinkronisasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
