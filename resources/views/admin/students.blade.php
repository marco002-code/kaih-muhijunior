@extends('layouts.app')

@section('title', 'Akun Siswa & Reset Password')

@section('content')
@php
    $selectedClassroomObj = $classroomId ? $classrooms->firstWhere('id', (int) $classroomId) : null;
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Data &amp; Reset Password Siswa</h1>
        <p class="text-sm text-slate-600">
            Akun siswa berasal dari data induk (login &amp; password default = <strong>No. Induk</strong>).
            Akun guru, wali kelas, BK, dan admin dikelola oleh <strong>sso.muhijunior.id</strong>.
        </p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-slate-600 hover:underline">&larr; Kembali</a>
</div>

{{-- Filter Pencarian & Kelas --}}
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / No. Induk / NISN..."
           class="w-full max-w-xs rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
    <select name="classroom_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Semua Kelas</option>
        @foreach($classrooms as $cls)
            <option value="{{ $cls->id }}" {{ (string) $classroomId === (string) $cls->id ? 'selected' : '' }}>
                {{ $cls->name }}
            </option>
        @endforeach
    </select>
    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
        Filter
    </button>
    @if($search !== '' || $classroomId)
        <a href="{{ route('admin.students.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">
            Reset Filter
        </a>
    @endif
</form>

{{-- Toolbar Bulk Action --}}
<div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-xs">
    <div class="flex flex-wrap items-center gap-2">
        <form id="bulk-reset-form" action="{{ route('admin.students.reset-password-bulk') }}" method="POST"
              onsubmit="return confirmBulkReset()">
            @csrf
            <input type="hidden" name="mode" value="selected">
            <div id="bulk-selected-inputs"></div>
            <button type="submit" id="bulk-reset-btn" disabled
                    class="rounded-lg bg-amber-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-40">
                Reset Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>

        <span class="text-xs text-slate-500">Centang siswa pada tabel untuk reset massal.</span>
    </div>

    @if($selectedClassroomObj)
        <form action="{{ route('admin.students.reset-password-bulk') }}" method="POST"
              onsubmit="return confirm('Reset password SEMUA siswa aktif di kelas {{ $selectedClassroomObj->name }} kembali ke No. Induk?');">
            @csrf
            <input type="hidden" name="mode" value="classroom">
            <input type="hidden" name="classroom_id" value="{{ $selectedClassroomObj->id }}">
            <button type="submit" class="rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                Reset Semua Kelas {{ $selectedClassroomObj->name }}
            </button>
        </form>
    @endif
</div>

<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="w-10 px-4 py-3 text-center">
                    <input id="select-all-students" type="checkbox" onchange="toggleSelectAllStudents(this)"
                           class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                </th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">No. Induk</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase text-slate-500">Nama Siswa</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Kelas</th>
                <th class="px-4 py-3 text-center text-xs font-bold uppercase text-slate-500">Akun Login</th>
                <th class="px-4 py-3 text-right text-xs font-bold uppercase text-slate-500">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($students as $student)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-4 py-2.5 text-center">
                        <input type="checkbox" value="{{ $student->id }}" onchange="updateBulkSelection()"
                               class="student-checkbox h-4 w-4 rounded border-slate-300 text-emerald-600">
                    </td>
                    <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $student->nis }}</td>
                    <td class="px-4 py-2.5 font-medium uppercase text-slate-900">{{ $student->name }}</td>
                    <td class="px-4 py-2.5 text-center">{{ $student->classroom?->name ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-center">
                        @if($student->user && $student->user->is_active)
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">Aktif</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Belum ada</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-right">
                        <form action="{{ route('admin.students.reset-password', $student) }}" method="POST"
                              onsubmit="return confirm('Reset password {{ $student->name }} kembali ke No. Induk ({{ $student->nis }})?');"
                              class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-700">
                                Reset ke No. Induk
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Data siswa tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $students->links() }}
</div>

<script>
    function toggleSelectAllStudents(master) {
        document.querySelectorAll('.student-checkbox').forEach(cb => {
            cb.checked = master.checked;
        });
        updateBulkSelection();
    }

    function updateBulkSelection() {
        const checked = Array.from(document.querySelectorAll('.student-checkbox:checked'));
        const countEl = document.getElementById('selected-count');
        const btn = document.getElementById('bulk-reset-btn');
        const container = document.getElementById('bulk-selected-inputs');

        countEl.textContent = checked.length;
        btn.disabled = checked.length === 0;

        container.innerHTML = '';
        checked.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'student_ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });

        const allBoxes = document.querySelectorAll('.student-checkbox');
        const selectAll = document.getElementById('select-all-students');
        if (selectAll) {
            selectAll.checked = allBoxes.length > 0 && checked.length === allBoxes.length;
        }
    }

    function confirmBulkReset() {
        const count = document.querySelectorAll('.student-checkbox:checked').length;
        if (count === 0) return false;
        return confirm('Reset password ' + count + ' siswa terpilih kembali ke No. Induk masing-masing?');
    }
</script>
@endsection
