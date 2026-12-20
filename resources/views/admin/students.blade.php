@extends('layouts.app')

@section('title', 'Akun Siswa & Reset Password')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Data &amp; Reset Password Siswa</h1>
    <p class="text-sm text-slate-600">
        Akun siswa berasal dari data induk (login &amp; password default = <strong>No. Induk</strong>).
        Akun guru, wali kelas, BK, dan admin dikelola oleh <strong>sso.muhijunior.id</strong> dan tidak direset dari sini.
    </p>
</div>

<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / No. Induk / NISN..."
           class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
    <select name="classroom_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Semua Kelas</option>
        @foreach($classrooms as $cls)
            <option value="{{ $cls->id }}" {{ (string) $classroomId === (string) $cls->id ? 'selected' : '' }}>
                {{ $cls->name }}
            </option>
        @endforeach
    </select>
    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
        Filter
    </button>
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-2.5 text-left font-semibold">No. Induk</th>
                <th class="px-4 py-2.5 text-left font-semibold">Nama Siswa</th>
                <th class="px-4 py-2.5 text-center font-semibold">Kelas</th>
                <th class="px-4 py-2.5 text-center font-semibold">Akun Login</th>
                <th class="px-4 py-2.5 text-right font-semibold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($students as $student)
                <tr>
                    <td class="px-4 py-2.5 font-mono text-xs">{{ $student->nis }}</td>
                    <td class="px-4 py-2.5 font-medium">{{ $student->name }}</td>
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
                            <button type="submit" class="rounded bg-amber-600 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-700">
                                Reset ke No. Induk
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Data siswa tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $students->links() }}
</div>
@endsection
