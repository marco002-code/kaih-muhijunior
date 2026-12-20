<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SsoAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $baseUrl = rtrim((string) config('sso.base_url'), '/');
        $clientId = (string) config('sso.client_id');
        $redirectUri = (string) config('sso.redirect_uri');

        if ($clientId === '') {
            return redirect('/')->with('error', 'SSO_CLIENT_ID belum dikonfigurasi pada file .env.');
        }

        $state = Str::random(40);
        $request->session()->put('sso_state', $state);

        $query = http_build_query([
            'client_id'     => $clientId,
            'redirect_uri'  => $redirectUri,
            'response_type' => 'code',
            'scope'         => (string) config('sso.scopes', ''),
            'state'         => $state,
        ]);

        $authorizePath = '/' . ltrim((string) config('sso.endpoints.authorize', '/oauth/authorize'), '/');

        return redirect()->away("{$baseUrl}{$authorizePath}?{$query}");
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('sso_state');
        $receivedState = (string) $request->query('state');

        if ($expectedState === '' || !hash_equals($expectedState, $receivedState)) {
            return redirect('/')->with('error', 'Sesi login SSO tidak valid atau sudah kedaluwarsa.');
        }

        if ($request->filled('error')) {
            return redirect('/')->with('error', 'Login SSO dibatalkan: ' . $request->query('error_description', $request->query('error')));
        }

        $code = (string) $request->query('code');
        if ($code === '') {
            return redirect('/')->with('error', 'Kode otorisasi dari SSO tidak ditemukan.');
        }

        $baseUrl = rtrim((string) config('sso.base_url'), '/');
        $tokenPath = '/' . ltrim((string) config('sso.endpoints.token', '/oauth/token'), '/');
        $userPath = '/' . ltrim((string) config('sso.endpoints.user', '/api/user'), '/');
        $timeout = (int) config('sso.timeout', 15);
        $verifySsl = (bool) config('sso.verify_ssl', true);

        $tokenResponse = Http::asForm()
            ->timeout($timeout)
            ->withOptions(['verify' => $verifySsl])
            ->post("{$baseUrl}{$tokenPath}", [
                'grant_type'    => 'authorization_code',
                'client_id'     => (string) config('sso.client_id'),
                'client_secret' => (string) config('sso.client_secret'),
                'redirect_uri'  => (string) config('sso.redirect_uri'),
                'code'          => $code,
            ]);

        if (!$tokenResponse->successful()) {
            Log::warning('SSO token exchange failed', ['status' => $tokenResponse->status()]);
            return redirect('/')->with('error', 'Gagal menukar token dengan sso.muhijunior.id.');
        }

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if ($accessToken === '') {
            return redirect('/')->with('error', 'Access token tidak diterima dari server SSO.');
        }

        $userResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout($timeout)
            ->withOptions(['verify' => $verifySsl])
            ->get("{$baseUrl}{$userPath}");

        if (!$userResponse->successful()) {
            Log::warning('SSO user fetch failed', ['status' => $userResponse->status()]);
            return redirect('/')->with('error', 'Gagal membaca profil pengguna dari sso.muhijunior.id.');
        }

        $payload = $userResponse->json();
        $profile = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;

        $user = $this->resolveUserFromSso($profile);

        if ($user->role === UserRole::Siswa) {
            return redirect()->route('student.login')
                ->with('error', 'Login siswa menggunakan No. Induk dan password di halaman ini, bukan melalui SSO.');
        }

        if (!$user->is_active) {
            return redirect('/')->with('error', 'Akun Anda berstatus non-aktif.');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->put('sso_access_token', $accessToken);

        return redirect()->intended($this->redirectPathFor($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    protected function resolveUserFromSso(array $profile): User
    {
        $identity = trim((string) (
            $profile['identity_number']
            ?? $profile['nis']
            ?? $profile['nipd']
            ?? $profile['nisn']
            ?? $profile['nbm']
            ?? $profile['nip']
            ?? $profile['nuptk']
            ?? ''
        ));
        $username = trim((string) ($profile['username'] ?? $identity));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $name = trim((string) ($profile['name'] ?? $profile['nama'] ?? $username ?: 'Pengguna SSO'));

        $rawRoleValues = [];
        if (!empty($profile['role'])) {
            $rawRoleValues[] = (string) $profile['role'];
        }
        if (!empty($profile['roles'])) {
            $rawRolesField = is_array($profile['roles']) ? $profile['roles'] : [$profile['roles']];
            foreach ($rawRolesField as $r) {
                $rawRoleValues[] = is_array($r) ? (string) ($r['name'] ?? '') : (string) $r;
            }
        }
        $rawRoleText = strtolower(trim(implode(' ', $rawRoleValues)));

        $role = match (true) {
            str_contains($rawRoleText, 'admin'), str_contains($rawRoleText, 'superadmin'), str_contains($rawRoleText, 'super_admin') => UserRole::Admin,
            str_contains($rawRoleText, 'kepala') => UserRole::KepalaSekolah,
            str_contains($rawRoleText, 'kurikulum') => UserRole::Kurikulum,
            str_contains($rawRoleText, 'bk'), str_contains($rawRoleText, 'konseling') => UserRole::Bk,
            str_contains($rawRoleText, 'wali') => UserRole::WaliKelas,
            str_contains($rawRoleText, 'guru'), str_contains($rawRoleText, 'teacher'), str_contains($rawRoleText, 'ptk') => UserRole::Guru,
            default => UserRole::Siswa,
        };

        $user = null;
        if ($identity !== '') {
            $user = User::where('identity_number', $identity)->first();
        }
        if (!$user && $username !== '') {
            $user = User::where('sso_username', $username)->first();
        }
        if (!$user && $email !== '') {
            $user = User::where('email', $email)->first();
        }

        if (!$user) {
            $fallbackEmail = $email !== ''
                ? $email
                : ($identity !== '' ? "{$identity}@sso.muhijunior.id" : Str::random(12) . '@sso.muhijunior.id');

            $user = User::create([
                'name'            => $name,
                'email'           => $fallbackEmail,
                'identity_number' => $identity !== '' ? $identity : null,
                'sso_username'    => $username !== '' ? $username : null,
                'password'        => Hash::make(Str::random(32)),
                'role'            => $role,
                'roles'           => [$role->value],
                'is_active'       => true,
            ]);
        } else {
            // Cek ulang role utama dari SSO (terutama admin/non-admin)
            $existingRoles = is_array($user->roles) ? $user->roles : [];
            $mergedRoles = array_values(array_unique(array_merge(
                array_filter($existingRoles, fn ($r) => $r !== UserRole::Admin->value),
                [$role->value]
            )));

            $user->update([
                'name'            => $name,
                'identity_number' => $identity !== '' ? $identity : $user->identity_number,
                'sso_username'    => $username !== '' ? $username : $user->sso_username,
                'role'            => $role,
                'roles'           => $mergedRoles,
            ]);
        }

        // Tautkan otomatis ke data master guru hasil sinkronisasi induk.muhijunior.id
        // (Data siswa & login siswa dikelola terpisah dari induk, tidak melalui SSO)
        if ($identity !== '' && $role !== UserRole::Siswa) {
            $teacher = Teacher::where('nip', $identity)
                ->orWhere('nuptk', $identity)
                ->first();
            if ($teacher) {
                if ($teacher->user_id !== $user->id) {
                    $teacher->update(['user_id' => $user->id]);
                }

                // Lengkapi role lokal wali_kelas / bk sesuai penugasan dari data induk
                $roles = is_array($user->roles) ? $user->roles : [];
                if ($teacher->is_bk && !in_array(UserRole::Bk->value, $roles, true)) {
                    $roles[] = UserRole::Bk->value;
                }
                if ($teacher->homeroomClassrooms()->exists() && !in_array(UserRole::WaliKelas->value, $roles, true)) {
                    $roles[] = UserRole::WaliKelas->value;
                }
                if ($roles !== ($user->roles ?? [])) {
                    $user->update(['roles' => array_values(array_unique($roles))]);
                }
            }
        }

        return $user;
    }

    protected function redirectPathFor(User $user): string
    {
        return match ($user->role) {
            UserRole::Admin => '/admin/dashboard',
            UserRole::Bk => '/bk/dashboard',
            UserRole::WaliKelas => '/wali-kelas/dashboard',
            UserRole::Guru, UserRole::KepalaSekolah, UserRole::Kurikulum => '/guru/dashboard',
            default => '/siswa/dashboard',
        };
    }
}
