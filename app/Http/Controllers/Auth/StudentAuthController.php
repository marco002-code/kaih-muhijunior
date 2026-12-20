<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentAuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.student-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_induk' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'max:100'],
        ]);

        $noInduk = trim($validated['no_induk']);
        $throttleKey = Str::lower($noInduk) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput(['no_induk' => $noInduk])
                ->with('error', "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.");
        }

        $student = Student::with('user')
            ->where('nis', $noInduk)
            ->where('is_active', true)
            ->first();

        $user = $student?->user;

        if (
            !$student
            || !$user
            || !$user->is_active
            || $user->role !== UserRole::Siswa
            || !Hash::check($validated['password'], $user->password)
        ) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withInput(['no_induk' => $noInduk])
                ->with('error', 'No. Induk atau password tidak sesuai.');
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, remember: $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('siswa.dashboard'));
    }
}
