@extends('layouts.app')

@section('title', 'Login Siswa')

@section('content')
<div class="mx-auto max-w-md py-8">
    <div class="rounded-2xl border border-[#0c2340]/15 bg-white p-6 shadow-md">
        <img src="{{ asset('images/logo-kaih.jpg') }}" alt="Logo 7 KAIH Muhijunior"
             class="mx-auto mb-3 h-20 w-20 rounded-full border-2 border-[#f5c147] object-cover shadow">
        <h1 class="text-center text-xl font-extrabold text-[#0c2340]">Login Siswa KAIH Muhijunior</h1>
        <p class="mt-1 text-center text-xs text-slate-500">
            Gunakan <strong>No. Induk</strong> sebagai username dan password default.
            Jika lupa password, silakan minta reset kepada Admin.
        </p>

        <form action="{{ route('student.login.submit') }}" method="POST" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="no_induk" class="block text-sm font-medium text-slate-700">No. Induk (NIS)</label>
                <input id="no_induk" type="text" name="no_induk" value="{{ old('no_induk') }}" required autofocus
                       placeholder="Contoh: 2026001"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1e88c9] focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                <input id="password" type="password" name="password" required
                       placeholder="Default: No. Induk"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1e88c9] focus:outline-none">
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="w-full rounded-xl bg-[#0c2340] px-4 py-2.5 text-sm font-bold text-[#f5c147] shadow transition hover:bg-[#13385c]">
                Masuk sebagai Siswa
            </button>
        </form>

        <div class="mt-5 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
            Guru, Wali Kelas, BK, atau Admin?
            <a href="{{ route('sso.redirect') }}" class="font-semibold text-[#1e88c9] hover:underline">
                Masuk via SSO Muhijunior
            </a>
        </div>
    </div>
</div>
@endsection
