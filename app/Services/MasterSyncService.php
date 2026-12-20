<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\SyncLog;
use App\Models\Teacher;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MasterSyncService
{
    protected string $baseUrl;
    protected ?string $token;
    protected int $timeout;
    protected bool $verifySsl;

    public function __construct()
    {
        $this->baseUrl   = rtrim((string) config('induk.base_url', 'https://induk.muhijunior.id'), '/');
        $this->token     = config('induk.token') ?: config('induk.api_key') ?: null;
        $this->timeout   = (int) config('induk.timeout', 30);
        $this->verifySsl = (bool) config('induk.verify_ssl', true);
    }

    /**
     * Cek status konektivitas ke Server Pusat Data Induk (induk.muhijunior.id).
     */
    public function checkConnection(bool $forceRefresh = false): array
    {
        $cacheKey = 'induk_connection_status_' . md5($this->baseUrl);

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 120, function () {
            $teacherEndpoint = (string) config('induk.endpoints.teachers', '/api/ptk/guru');
            $candidateUrls = array_unique([
                $this->baseUrl . '/' . ltrim($teacherEndpoint, '/'),
                $this->baseUrl . '/api/ptk/guru',
                $this->baseUrl . '/api/peserta-didik',
                $this->baseUrl,
            ]);

            foreach ($candidateUrls as $url) {
                try {
                    $client = Http::connectTimeout(4)
                        ->timeout(5)
                        ->acceptJson()
                        ->withOptions(['verify' => $this->verifySsl]);

                    if (!empty($this->token)) {
                        $client = $client->withToken($this->token)->withHeaders(['X-API-Key' => $this->token]);
                    }

                    $response = $client->get($url);
                    if ($response->successful()) {
                        return [
                            'connected' => true,
                            'status'    => 'online',
                            'message'   => 'Terhubung dengan Pusat Data Induk (' . parse_url($url, PHP_URL_HOST) . ')',
                            'endpoint'  => $url,
                        ];
                    }
                } catch (Exception) {
                    // Coba URL berikutnya
                }
            }

            return [
                'connected' => false,
                'status'    => 'unreachable',
                'message'   => "Server Pusat Data Induk ({$this->baseUrl}) belum dapat dijangkau.",
                'endpoint'  => $this->baseUrl,
            ];
        });
    }

    /**
     * Helper HTTP GET ke API induk.muhijunior.id dengan fallback path.
     */
    protected function fetchFromInduk(string $endpointKey, array $params = []): array
    {
        $endpoints = config('induk.endpoints', []);

        $primaryPath = $endpoints[$endpointKey] ?? match ($endpointKey) {
            'teachers'       => '/api/ptk/guru',
            'tendik'         => '/api/ptk/tendik',
            'students'       => '/api/peserta-didik',
            'classes'        => '/api/v1/classes',
            'academic_years' => '/api/v1/academic-years',
            default          => '/' . ltrim($endpointKey, '/'),
        };

        $fallbackPaths = match ($endpointKey) {
            'teachers'       => ['/api/ptk/guru', '/api/v1/guru', '/api/teachers'],
            'tendik'         => ['/api/ptk/tendik', '/api/v1/tendik'],
            'students'       => ['/api/peserta-didik', '/api/v1/students'],
            'classes'        => ['/api/v1/classes', '/api/classes', '/api/rombel'],
            'academic_years' => ['/api/v1/academic-years', '/api/academic-years'],
            default          => [$primaryPath],
        };

        $lastError = null;
        foreach (array_unique(array_merge([$primaryPath], $fallbackPaths)) as $path) {
            $url = $this->baseUrl . '/' . ltrim($path, '/');
            try {
                $req = Http::timeout($this->timeout)
                    ->acceptJson()
                    ->withOptions(['verify' => $this->verifySsl]);

                if (!empty($this->token)) {
                    $req = $req->withToken($this->token)->withHeaders(['X-API-Key' => $this->token]);
                }

                $response = $req->get($url, $params);
                if ($response->successful()) {
                    $json = $response->json();
                    if (isset($json['data']) && is_array($json['data'])) {
                        return $json['data'];
                    }
                    if (isset($json['results']) && is_array($json['results'])) {
                        return $json['results'];
                    }
                    return is_array($json) ? $json : [];
                }

                $lastError = "HTTP {$response->status()} dari {$url}";
            } catch (Exception $e) {
                $lastError = "Koneksi ke {$url} gagal: " . $e->getMessage();
            }
        }

        throw new Exception("Gagal mengambil data {$endpointKey} dari induk.muhijunior.id. Detail: {$lastError}");
    }

    /**
     * Ambil seluruh data siswa dari /api/peserta-didik dengan cursor pagination (links.next).
     */
    public function fetchAllStudents(int $maxPages = 50): array
    {
        $endpoint = (string) config('induk.endpoints.students', '/api/peserta-didik');
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        $allStudents = [];
        $pages = 0;

        while ($url && $pages < $maxPages) {
            try {
                $req = Http::timeout(15)
                    ->connectTimeout(4)
                    ->acceptJson()
                    ->withOptions(['verify' => $this->verifySsl]);

                if (!empty($this->token)) {
                    $req = $req->withToken($this->token)->withHeaders(['X-API-Key' => $this->token]);
                }

                $response = $req->get($url);
                if (!$response->successful()) {
                    Log::warning("IndukSync: fetch students page {$pages} returned HTTP {$response->status()}");
                    break;
                }

                $json = $response->json();
                $items = $json['data'] ?? [];
                if (empty($items)) {
                    break;
                }

                array_push($allStudents, ...$items);
                $url = $json['links']['next'] ?? null;
                $pages++;
            } catch (Exception $e) {
                Log::warning("IndukSync: fetch students page {$pages} error: " . $e->getMessage());
                if (!empty($allStudents)) {
                    break;
                }
                throw $e;
            }
        }

        return $allStudents;
    }

    /**
     * 1. Sinkronisasi Tahun Ajaran.
     */
    public function syncAcademicYears(?array $payload = null): array
    {
        $log = $this->startLog('academic_years');

        try {
            try {
                $items = $payload ?? $this->fetchFromInduk('academic_years');
            } catch (Exception) {
                $items = config('induk.fallback_academic_years', [
                    ['code' => '2026/2027-GANJIL', 'name' => '2026/2027 Ganjil', 'year' => '2026/2027', 'is_active' => true],
                    ['code' => '2025/2026-GENAP',  'name' => '2025/2026 Genap',  'year' => '2025/2026', 'is_active' => false],
                ]);
            }

            $created = 0;
            $updated = 0;

            DB::transaction(function () use ($items, &$created, &$updated) {
                foreach ($items as $item) {
                    $year = trim((string) ($item['year'] ?? $item['tahun_ajaran'] ?? ''));
                    if ($year === '') {
                        continue;
                    }

                    $semester = strtoupper(trim((string) ($item['semester'] ?? 'GANJIL')));
                    $code = trim((string) ($item['code'] ?? "{$year}-{$semester}"));
                    $name = trim((string) ($item['name'] ?? $item['nama'] ?? "{$year} " . ucfirst(strtolower($semester))));
                    $isActive = (bool) ($item['is_active'] ?? $item['status_aktif'] ?? false);

                    $ay = AcademicYear::updateOrCreate(
                        ['code' => $code],
                        [
                            'year'      => $year,
                            'name'      => $name,
                            'is_active' => $isActive,
                        ]
                    );

                    $ay->wasRecentlyCreated ? $created++ : $updated++;
                }
            });

            $this->finishLog($log, 'success', $created, $updated);

            return [
                'entity'  => 'academic_years',
                'source'  => 'induk.muhijunior.id',
                'success' => true,
                'total'   => count($items),
                'created' => $created,
                'updated' => $updated,
                'deactivated' => 0,
            ];
        } catch (Exception $e) {
            $this->finishLog($log, 'failed', 0, 0, 0, $e->getMessage());
            throw $e;
        }
    }

    /**
     * 2. Sinkronisasi Data Guru / PTK (all guru, wali kelas, dan guru BK).
     */
    public function syncTeachers(?array $payload = null): array
    {
        $log = $this->startLog('teachers');

        try {
            $items = $payload ?? $this->fetchFromInduk('teachers');
            $created = 0;
            $updated = 0;
            $hashedDefaultPassword = Hash::make((string) config('induk.default_user_password', 'muhijunior123'));
            $now = now();

            DB::transaction(function () use ($items, &$created, &$updated, $hashedDefaultPassword, $now) {
                foreach ($items as $item) {
                    $name = trim((string) ($item['nama'] ?? $item['name'] ?? $item['nama_lengkap'] ?? ''));
                    if ($name === '') {
                        continue;
                    }

                    $externalId = !empty($item['uuid']) ? trim((string) $item['uuid']) : (!empty($item['id']) ? (string) $item['id'] : null);
                    $nip        = trim((string) ($item['nbm'] ?? $item['nip'] ?? $item['identity_number'] ?? ''));
                    $nuptk      = trim((string) ($item['nuptk'] ?? ''));
                    $username   = !empty($item['username']) ? trim((string) $item['username']) : null;
                    $email      = !empty($item['email']) ? strtolower(trim((string) $item['email'])) : null;
                    $phone      = !empty($item['no_hp']) ? trim((string) $item['no_hp']) : (!empty($item['phone']) ? trim((string) $item['phone']) : null);

                    $jenisPtk = strtolower((string) ($item['jenis_ptk'] ?? ''));
                    $rawRole = strtolower(is_array($item['role'] ?? ($item['roles'] ?? ''))
                        ? implode(' ', $item['role'] ?? $item['roles'])
                        : (string) ($item['role'] ?? $item['jabatan'] ?? ''));
                    $combined = "{$jenisPtk} {$rawRole}";

                    $tugasTambahan = strtolower((string) (
                        $item['tugas_tambahan']
                        ?? $item['wali_kelas']
                        ?? $item['rombel']
                        ?? ($item['metadata']['wali_kelas'] ?? '')
                    ));
                    $isWali = str_contains($combined, 'wali_kelas')
                        || str_contains($combined, 'walikelas')
                        || str_contains($tugasTambahan, 'wali');
                    $isBk = str_contains($combined, 'konseling') || preg_match('/\bbk\b/', $combined) === 1;
                    if (!$isBk && !empty($item['metadata']['mata_pelajaran']) && is_array($item['metadata']['mata_pelajaran'])) {
                        foreach ($item['metadata']['mata_pelajaran'] as $mp) {
                            $mpKode = strtoupper(trim((string) ($mp['kode'] ?? '')));
                            $mpNama = strtolower(trim((string) ($mp['nama'] ?? '')));
                            if ($mpKode === 'BK' || str_contains($mpNama, 'konseling') || str_contains($mpNama, 'bimbingan')) {
                                $isBk = true;
                                break;
                            }
                        }
                    }

                    $role = UserRole::Guru;
                    if (str_contains($combined, 'admin') || str_contains($combined, 'superadmin')) {
                        $role = UserRole::Admin;
                    } elseif (str_contains($combined, 'kepala') || str_contains($combined, 'headmaster')) {
                        $role = UserRole::KepalaSekolah;
                    } elseif (str_contains($combined, 'kurikulum')) {
                        $role = UserRole::Kurikulum;
                    } elseif ($isBk) {
                        $role = UserRole::Bk;
                    } elseif ($isWali) {
                        $role = UserRole::WaliKelas;
                    }

                    $roles = array_values(array_unique(array_filter([
                        UserRole::Guru->value,
                        $role->value,
                        $isWali ? UserRole::WaliKelas->value : null,
                        $isBk ? UserRole::Bk->value : null,
                    ])));

                    $statusRaw = strtolower(trim((string) ($item['status_ptk'] ?? 'aktif')));
                    $isActive = isset($item['is_active'])
                        ? (bool) $item['is_active']
                        : in_array($statusRaw, ['aktif', 'active', '1'], true);

                    $identity = $nip ?: ($nuptk ?: null);
                    $fallbackEmail = $email ?: 'guru_' . ($identity ? preg_replace('/[^0-9A-Za-z]/', '', $identity) : md5($name)) . '@muhijunior.id';

                    $user = null;
                    if ($identity) {
                        $user = User::where('identity_number', $identity)->first();
                    }
                    if (!$user && $username) {
                        $user = User::where('sso_username', $username)->first();
                    }
                    if (!$user) {
                        $user = User::where('email', $fallbackEmail)->first();
                    }

                    if (!$user) {
                        $user = User::create([
                            'name'            => $name,
                            'email'           => $fallbackEmail,
                            'identity_number' => $identity,
                            'sso_username'    => $username ?: $identity,
                            'password'        => $hashedDefaultPassword,
                            'role'            => $role,
                            'roles'           => $roles,
                            'is_active'       => $isActive,
                        ]);
                    } else {
                        $mergedRoles = array_values(array_unique(array_merge(
                            is_array($user->roles) ? $user->roles : [],
                            $roles
                        )));

                        $user->update([
                            'name'            => $name,
                            'identity_number' => $identity ?: $user->identity_number,
                            'sso_username'    => $username ?: ($identity ?: $user->sso_username),
                            'role'            => $user->role === UserRole::Admin ? UserRole::Admin : $role,
                            'roles'           => $mergedRoles,
                            'is_active'       => $isActive,
                        ]);
                    }

                    $teacher = null;
                    if ($externalId) {
                        $teacher = Teacher::where('external_id', $externalId)->first();
                    }
                    if (!$teacher && $nip !== '') {
                        $teacher = Teacher::where('nip', $nip)->first();
                    }
                    if (!$teacher && $nuptk !== '') {
                        $teacher = Teacher::where('nuptk', $nuptk)->first();
                    }
                    if (!$teacher) {
                        $teacher = Teacher::where('user_id', $user->id)->first();
                    }

                    $attributes = [
                        'external_id' => $externalId ?: $teacher?->external_id,
                        'user_id'     => $user->id,
                        'nip'         => $nip !== '' ? $nip : $teacher?->nip,
                        'nuptk'       => $nuptk !== '' ? $nuptk : $teacher?->nuptk,
                        'name'        => $name,
                        'email'       => $fallbackEmail,
                        'phone'       => $phone ?: $teacher?->phone,
                        'is_bk'       => $isBk || (bool) $teacher?->is_bk,
                        'is_active'   => $isActive,
                        'synced_at'   => $now,
                    ];

                    if (!$teacher) {
                        Teacher::create($attributes);
                        $created++;
                    } else {
                        $teacher->update($attributes);
                        $updated++;
                    }
                }
            });

            $this->finishLog($log, 'success', $created, $updated);

            return [
                'entity'      => 'teachers',
                'source'      => 'induk.muhijunior.id',
                'success'     => true,
                'total'       => count($items),
                'created'     => $created,
                'updated'     => $updated,
                'deactivated' => 0,
            ];
        } catch (Exception $e) {
            $this->finishLog($log, 'failed', 0, 0, 0, $e->getMessage());
            throw $e;
        }
    }

    /**
     * 3. Sinkronisasi Rombel / Kelas (fallback ke peserta-didik lalu katalog wali kelas).
     */
    public function syncClassrooms(?array $payload = null): array
    {
        $log = $this->startLog('classrooms');

        try {
            $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::first();
            if (!$activeYear) {
                $this->syncAcademicYears();
                $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::first();
            }

            try {
                $items = $payload ?? $this->fetchFromInduk('classes');
            } catch (Exception) {
                $items = [];
                try {
                    $studentsData = $this->fetchAllStudents(maxPages: 2);
                    $unique = [];
                    foreach ($studentsData as $st) {
                        $rombel = trim((string) ($st['rombel_saat_ini'] ?? ''));
                        if ($rombel !== '' && !isset($unique[$rombel])) {
                            $unique[$rombel] = ['name' => $rombel];
                        }
                    }
                    $items = array_values($unique);
                } catch (Exception) {
                    // Fallback katalog wali kelas resmi
                }

                if (empty($items)) {
                    $catalog = self::getHomeroomCatalog();
                    $items = $catalog[$activeYear->year] ?? $catalog['2026/2027'];
                }
            }

            $created = 0;
            $updated = 0;
            $now = now();

            DB::transaction(function () use ($items, $activeYear, &$created, &$updated, $now) {
                foreach ($items as $item) {
                    $rawName = $item['name'] ?? $item['nama_kelas'] ?? $item['rombel'] ?? null;
                    if (!$rawName) {
                        continue;
                    }

                    $finalName = self::normalizeClassName((string) $rawName);
                    $gradeLevel = (int) ($item['grade_level'] ?? $item['tingkat'] ?? $item['jenjang'] ?? 0);
                    if ($gradeLevel === 0) {
                        if (str_starts_with($finalName, 'VIII')) {
                            $gradeLevel = 8;
                        } elseif (str_starts_with($finalName, 'IX')) {
                            $gradeLevel = 9;
                        } else {
                            $gradeLevel = 7;
                        }
                    }

                    $existing = Classroom::where('academic_year_id', $activeYear->id)
                        ->where('name', $finalName)
                        ->first();

                    $homeroomTeacherId = $existing?->homeroom_teacher_id;
                    $waliName = $item['nama_wali']
                        ?? $item['wali_kelas_nama']
                        ?? (is_string($item['wali_kelas'] ?? null) ? $item['wali_kelas'] : null);

                    // Enrich nama wali kelas dari katalog Data Induk jika payload peserta-didik tidak menyertakannya
                    if (!$homeroomTeacherId && !$waliName) {
                        $catalog = self::getHomeroomCatalog();
                        $yearCatalog = $catalog[$activeYear->year] ?? $catalog['2026/2027'];
                        foreach ($yearCatalog as $entry) {
                            if (self::normalizeClassName($entry['name']) === $finalName) {
                                $waliName = $entry['wali_kelas'];
                                break;
                            }
                        }
                    }

                    if (!$homeroomTeacherId && $waliName) {
                        $teacher = Teacher::whereRaw('LOWER(name) = ?', [strtolower(trim($waliName))])->first();
                        $homeroomTeacherId = $teacher?->id;
                    }

                    $classroom = Classroom::updateOrCreate(
                        [
                            'academic_year_id' => $activeYear->id,
                            'name'             => $finalName,
                        ],
                        [
                            'external_id'         => isset($item['induk_id']) ? (string) $item['induk_id'] : ($item['external_id'] ?? $existing?->external_id),
                            'grade_level'         => $gradeLevel,
                            'homeroom_teacher_id' => $homeroomTeacherId,
                            'is_active'           => true,
                            'synced_at'           => $now,
                        ]
                    );

                    if ($homeroomTeacherId) {
                        $teacher = Teacher::find($homeroomTeacherId);
                        if ($teacher?->user) {
                            $roles = is_array($teacher->user->roles) ? $teacher->user->roles : [];
                            if (!in_array(UserRole::WaliKelas->value, $roles, true)) {
                                $roles[] = UserRole::WaliKelas->value;
                                $teacher->user->update(['roles' => $roles]);
                            }
                        }
                    }

                    $classroom->wasRecentlyCreated ? $created++ : $updated++;
                }
            });

            $this->finishLog($log, 'success', $created, $updated);

            return [
                'entity'      => 'classrooms',
                'source'      => 'induk.muhijunior.id',
                'success'     => true,
                'total'       => count($items),
                'created'     => $created,
                'updated'     => $updated,
                'deactivated' => 0,
            ];
        } catch (Exception $e) {
            $this->finishLog($log, 'failed', 0, 0, 0, $e->getMessage());
            throw $e;
        }
    }

    /**
     * 4. Sinkronisasi Data Siswa dari /api/peserta-didik.
     *    Siswa yang sudah tidak aktif di induk akan di-soft-disable (is_active = false),
     *    bukan dihapus, agar riwayat kaih_logs tetap utuh.
     */
    public function syncStudents(?array $payload = null, bool $deactivateMissing = true, ?callable $onProgress = null): array
    {
        $log = $this->startLog('students');

        try {
            if ($onProgress) {
                $onProgress('Mengambil data peserta didik dari induk.muhijunior.id...');
            }
            $items = $payload ?? $this->fetchAllStudents();
            $totalItems = count($items);
            if ($onProgress) {
                $onProgress("Ditemukan {$totalItems} data peserta didik. Memproses ke database...");
            }

            $created = 0;
            $updated = 0;
            $deactivated = 0;
            $seenNis = [];
            $now = now();
            $processed = 0;

            $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::first();
            $classLookup = [];
            $classQuery = Classroom::query();
            if ($activeYear) {
                $classQuery->where('academic_year_id', $activeYear->id);
            }
            foreach ($classQuery->get() as $cls) {
                $norm = self::normalizeClassName($cls->name);
                $classLookup[$norm] = $cls->id;
                $classLookup[str_replace(' ', '', $norm)] = $cls->id;
            }

            foreach (array_chunk($items, 50) as $chunk) {
                DB::transaction(function () use ($chunk, $classLookup, &$created, &$updated, &$deactivated, &$seenNis, &$processed, $totalItems, $now, $onProgress) {
                    foreach ($chunk as $item) {
                        $nipd = trim((string) (
                            $item['nipd']
                            ?? $item['nis']
                            ?? $item['nomor_induk']
                            ?? $item['no_induk']
                            ?? ''
                        ));
                        $nisn = trim((string) ($item['nisn'] ?? $item['nomor_nisn'] ?? ''));
                        $effectiveNis = $nipd ?: $nisn;
                        $effectiveNisn = $nisn ?: null;
                        $name = trim((string) ($item['nama'] ?? $item['name'] ?? $item['nama_lengkap'] ?? ''));

                        if ($effectiveNis === '' || $name === '') {
                            continue;
                        }

                        $statusRaw = strtolower(trim((string) ($item['status_siswa'] ?? 'aktif')));
                        $isActive = in_array($statusRaw, ['aktif', 'active', '1'], true);

                        $student = Student::where('nis', $effectiveNis)
                            ->when($effectiveNisn, fn ($q) => $q->orWhere('nisn', $effectiveNisn))
                            ->first();

                        // Prioritaskan siswa aktif saja: siswa non-aktif yang belum ada di lokal dilewati.
                        // Jika sudah ada di lokal, soft-disable tanpa menghapus histori kaih_logs.
                        if (!$isActive) {
                            if ($student && $student->is_active) {
                                $student->update(['is_active' => false, 'synced_at' => $now]);
                                if ($student->user_id) {
                                    User::where('id', $student->user_id)
                                        ->where('role', UserRole::Siswa->value)
                                        ->update(['is_active' => false]);
                                }
                                $deactivated++;
                            }
                            $processed++;
                            continue;
                        }

                        $seenNis[] = $effectiveNis;

                        $rawClass = trim((string) ($item['rombel_saat_ini'] ?? $item['class_name'] ?? $item['kelas'] ?? ''));
                        $classroomId = null;
                        if ($rawClass !== '') {
                            $normClass = self::normalizeClassName($rawClass);
                            $classroomId = $classLookup[$normClass] ?? $classLookup[str_replace(' ', '', $normClass)] ?? null;
                        }

                        $rawGender = strtoupper(trim((string) ($item['jk'] ?? $item['jenis_kelamin'] ?? $item['gender'] ?? '')));
                        $gender = match ($rawGender) {
                            'L', 'LAKI-LAKI', 'LAKI LAKI' => 'L',
                            'P', 'PEREMPUAN'              => 'P',
                            default                       => null,
                        };

                        // Pastikan akun login lokal siswa tersedia (username & password default = no_induk / NIS)
                        $studentEmail = "{$effectiveNis}@siswa.muhijunior.id";
                        $user = $student?->user_id ? User::find($student->user_id) : null;
                        if (!$user) {
                            $user = User::where('identity_number', $effectiveNis)
                                ->orWhere('email', $studentEmail)
                                ->first();
                        }

                        if (!$user) {
                            $user = User::create([
                                'name'            => $name,
                                'email'           => $studentEmail,
                                'identity_number' => $effectiveNis,
                                'sso_username'    => $effectiveNis,
                                'password'        => Hash::make($effectiveNis),
                                'role'            => UserRole::Siswa,
                                'roles'           => [UserRole::Siswa->value],
                                'is_active'       => $isActive,
                            ]);
                        } else {
                            $user->update([
                                'name'            => $name,
                                'identity_number' => $effectiveNis,
                                'sso_username'    => $effectiveNis,
                                'is_active'       => $isActive,
                            ]);
                        }

                        $attributes = [
                            'external_id'  => !empty($item['uuid']) ? trim((string) $item['uuid']) : ($student?->external_id),
                            'user_id'      => $user->id,
                            'classroom_id' => $classroomId ?? $student?->classroom_id,
                            'nis'          => $effectiveNis,
                            'nisn'         => $effectiveNisn ?? $student?->nisn,
                            'name'         => $name,
                            'gender'       => $gender ?? $student?->gender,
                            'birth_date'   => $item['tanggal_lahir'] ?? $item['birth_date'] ?? $student?->birth_date,
                            'parent_name'  => $item['ayah_nama'] ?? $item['nama_ayah'] ?? $item['parent_name'] ?? $student?->parent_name,
                            'parent_phone' => $item['no_hp_ortu'] ?? $item['parent_phone'] ?? $student?->parent_phone,
                            'is_active'    => $isActive,
                            'synced_at'    => $now,
                        ];

                        if (!$student) {
                            Student::create($attributes);
                            $created++;
                        } else {
                            $student->update($attributes);
                            $updated++;
                        }
                        $processed++;
                    }
                });

                if ($onProgress) {
                    $onProgress("Progres siswa: {$processed}/{$totalItems} (Created: {$created}, Updated: {$updated})");
                }
            }

            if ($deactivateMissing && !empty($seenNis)) {
                $missingUserIds = Student::where('is_active', true)
                    ->whereNotIn('nis', $seenNis)
                    ->whereNotNull('user_id')
                    ->pluck('user_id');

                $deactivated = Student::where('is_active', true)
                    ->whereNotIn('nis', $seenNis)
                    ->update(['is_active' => false, 'synced_at' => $now]);

                if ($missingUserIds->isNotEmpty()) {
                    User::whereIn('id', $missingUserIds)
                        ->where('role', UserRole::Siswa->value)
                        ->update(['is_active' => false]);
                }
            }

            $this->finishLog($log, 'success', $created, $updated, $deactivated);

            return [
                'entity'      => 'students',
                'source'      => 'induk.muhijunior.id',
                'success'     => true,
                'total'       => count($items),
                'created'     => $created,
                'updated'     => $updated,
                'deactivated' => $deactivated,
            ];
        } catch (Exception $e) {
            $this->finishLog($log, 'failed', 0, 0, 0, $e->getMessage());
            throw $e;
        }
    }

    /**
     * Sinkronisasi seluruh entitas master secara berurutan.
     */
    public function syncAll(?array $payloadBundle = null): array
    {
        $log = $this->startLog('all');

        try {
            $summary = [
                'academic_years' => $this->syncAcademicYears($payloadBundle['academic_years'] ?? null),
                'teachers'       => $this->syncTeachers($payloadBundle['teachers'] ?? null),
                'classrooms'     => $this->syncClassrooms($payloadBundle['classrooms'] ?? null),
                'students'       => $this->syncStudents($payloadBundle['students'] ?? null),
            ];

            $totalCreated = array_sum(array_column($summary, 'created'));
            $totalUpdated = array_sum(array_column($summary, 'updated'));
            $totalDeactivated = array_sum(array_column($summary, 'deactivated'));

            $this->finishLog($log, 'success', $totalCreated, $totalUpdated, $totalDeactivated);

            return [
                'entity'      => 'all',
                'source'      => 'induk.muhijunior.id',
                'success'     => true,
                'created'     => $totalCreated,
                'updated'     => $totalUpdated,
                'deactivated' => $totalDeactivated,
                'summary'     => $summary,
            ];
        } catch (Exception $e) {
            $this->finishLog($log, 'failed', 0, 0, 0, $e->getMessage());
            throw $e;
        }
    }

    /**
     * Normalisasi nama kelas: '7A', '7 A', 'Kelas 7A', 'VII-A' -> 'VII A'.
     */
    public static function normalizeClassName(?string $name): string
    {
        if (!$name) {
            return '';
        }

        $name = trim($name);
        $name = preg_replace('/^(kelas|rombel)\s+/i', '', $name);
        $name = str_replace(['-', '_', '.'], ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name);

        if (preg_match('/^7\s*([A-Za-z0-9].*)$/i', $name, $matches)) {
            return 'VII ' . strtoupper(trim($matches[1]));
        }
        if (preg_match('/^8\s*([A-Za-z0-9].*)$/i', $name, $matches)) {
            return 'VIII ' . strtoupper(trim($matches[1]));
        }
        if (preg_match('/^9\s*([A-Za-z0-9].*)$/i', $name, $matches)) {
            return 'IX ' . strtoupper(trim($matches[1]));
        }
        if (preg_match('/^(VIII|VII|IX)\s*([A-Za-z0-9].*)$/i', $name, $matches)) {
            return strtoupper(trim($matches[1])) . ' ' . strtoupper(trim($matches[2]));
        }

        return strtoupper($name);
    }

    /**
     * Katalog fallback rombel & wali kelas resmi Data Induk Muhijunior.
     */
    public static function getHomeroomCatalog(): array
    {
        return [
            '2026/2027' => [
                ['grade_level' => 7, 'name' => 'VII A', 'wali_kelas' => 'Lusia Arisandi', 'induk_id' => 28],
                ['grade_level' => 7, 'name' => 'VII B', 'wali_kelas' => 'Annisa Rani Anggayasti', 'induk_id' => 29],
                ['grade_level' => 7, 'name' => 'VII C', 'wali_kelas' => 'Dwi Setyo Prihantini', 'induk_id' => 30],
                ['grade_level' => 7, 'name' => 'VII D', 'wali_kelas' => 'SALSABILLA AZZAHRA', 'induk_id' => 31],
                ['grade_level' => 7, 'name' => 'VII E', 'wali_kelas' => 'Dinul Ilma Fathur Rozaq', 'induk_id' => 32],
                ['grade_level' => 7, 'name' => 'VII F', 'wali_kelas' => 'Aditya Wirawan Rasyid', 'induk_id' => 33],
                ['grade_level' => 7, 'name' => 'VII G', 'wali_kelas' => 'Zaky Akhmad Solihan', 'induk_id' => 34],
                ['grade_level' => 7, 'name' => 'VII H', 'wali_kelas' => 'Hanjar Triyono', 'induk_id' => 35],
                ['grade_level' => 8, 'name' => 'VIII A', 'wali_kelas' => 'NI PUTU SAVITRYA MAHESWARI', 'induk_id' => 3],
                ['grade_level' => 8, 'name' => 'VIII B', 'wali_kelas' => 'Norma Yuni Praptiwi', 'induk_id' => 4],
                ['grade_level' => 8, 'name' => 'VIII C', 'wali_kelas' => 'Feri Widayanti', 'induk_id' => 36],
                ['grade_level' => 8, 'name' => 'VIII D', 'wali_kelas' => 'Sri Rokhmaniyati', 'induk_id' => 37],
                ['grade_level' => 8, 'name' => 'VIII E', 'wali_kelas' => 'Lisa Prima Sari', 'induk_id' => 38],
                ['grade_level' => 8, 'name' => 'VIII F', 'wali_kelas' => 'Nailul Izah', 'induk_id' => 39],
                ['grade_level' => 8, 'name' => 'VIII G', 'wali_kelas' => 'Asfandi', 'induk_id' => 40],
                ['grade_level' => 8, 'name' => 'VIII H', 'wali_kelas' => 'Arif Afgani', 'induk_id' => 41],
                ['grade_level' => 9, 'name' => 'IX A', 'wali_kelas' => 'Nanik Dwi Hariyani', 'induk_id' => 6],
                ['grade_level' => 9, 'name' => 'IX B', 'wali_kelas' => 'Asnah Sari Dewi', 'induk_id' => 27],
                ['grade_level' => 9, 'name' => 'IX C', 'wali_kelas' => 'Septiana Retno Kurniasari', 'induk_id' => 42],
                ['grade_level' => 9, 'name' => 'IX D', 'wali_kelas' => 'Miftahul Cahyaningsih', 'induk_id' => 43],
                ['grade_level' => 9, 'name' => 'IX E', 'wali_kelas' => 'Siti Nurifah Farida', 'induk_id' => 44],
                ['grade_level' => 9, 'name' => 'IX F', 'wali_kelas' => 'Diyah Mandarsari', 'induk_id' => 45],
                ['grade_level' => 9, 'name' => 'IX G', 'wali_kelas' => 'Raden Hidayatullah Karismu Prajasasmita', 'induk_id' => 46],
                ['grade_level' => 9, 'name' => 'IX H', 'wali_kelas' => 'Halim Nur Zaky', 'induk_id' => 47],
            ],
            '2025/2026' => [
                ['grade_level' => 7, 'name' => 'VII A', 'wali_kelas' => 'Norma Yuni Praptiwi', 'induk_id' => 1],
                ['grade_level' => 7, 'name' => 'VII B', 'wali_kelas' => 'NI PUTU SAVITRYA MAHESWARI', 'induk_id' => 2],
                ['grade_level' => 7, 'name' => 'VII C', 'wali_kelas' => 'Septiana Retno Kurniasari', 'induk_id' => 7],
                ['grade_level' => 7, 'name' => 'VII D', 'wali_kelas' => 'Miftahul Cahyaningsih', 'induk_id' => 8],
                ['grade_level' => 7, 'name' => 'VII E', 'wali_kelas' => 'Lisa Prima Sari', 'induk_id' => 9],
                ['grade_level' => 7, 'name' => 'VII F', 'wali_kelas' => 'Dinul Ilma Fathur Rozaq', 'induk_id' => 10],
                ['grade_level' => 7, 'name' => 'VII G', 'wali_kelas' => 'Aditya Wirawan Rasyid', 'induk_id' => 11],
                ['grade_level' => 7, 'name' => 'VII H', 'wali_kelas' => 'Hanjar Triyono', 'induk_id' => 12],
                ['grade_level' => 8, 'name' => 'VIII A', 'wali_kelas' => 'Asnah Sari Dewi', 'induk_id' => 13],
                ['grade_level' => 8, 'name' => 'VIII B', 'wali_kelas' => 'Lusia Arisandi', 'induk_id' => 14],
                ['grade_level' => 8, 'name' => 'VIII C', 'wali_kelas' => 'Feri Widayanti', 'induk_id' => 26],
                ['grade_level' => 8, 'name' => 'VIII D', 'wali_kelas' => 'Sri Rokhmaniyati', 'induk_id' => 25],
                ['grade_level' => 8, 'name' => 'VIII E', 'wali_kelas' => 'Dwi Setyo Prihantini', 'induk_id' => 24],
                ['grade_level' => 8, 'name' => 'VIII F', 'wali_kelas' => 'Arif Afgani', 'induk_id' => 23],
                ['grade_level' => 8, 'name' => 'VIII G', 'wali_kelas' => 'Suratinem', 'induk_id' => 22],
                ['grade_level' => 8, 'name' => 'VIII H', 'wali_kelas' => 'Zaky Akhmad Solihan', 'induk_id' => 21],
                ['grade_level' => 9, 'name' => 'IX A', 'wali_kelas' => 'Asfandi', 'induk_id' => 5],
                ['grade_level' => 9, 'name' => 'IX B', 'wali_kelas' => 'Nailul Izah', 'induk_id' => 20],
                ['grade_level' => 9, 'name' => 'IX C', 'wali_kelas' => 'Raden Hidayatullah Karismu Prajasasmita', 'induk_id' => 19],
                ['grade_level' => 9, 'name' => 'IX D', 'wali_kelas' => 'Siti Nurifah Farida', 'induk_id' => 18],
                ['grade_level' => 9, 'name' => 'IX E', 'wali_kelas' => 'Halim Nur Zaky', 'induk_id' => 17],
                ['grade_level' => 9, 'name' => 'IX F', 'wali_kelas' => 'Diyah Mandarsari', 'induk_id' => 16],
                ['grade_level' => 9, 'name' => 'IX G', 'wali_kelas' => 'Nanik Dwi Hariyani', 'induk_id' => 15],
            ],
        ];
    }

    protected function startLog(string $entity): SyncLog
    {
        return SyncLog::create([
            'entity'     => $entity,
            'source'     => parse_url($this->baseUrl, PHP_URL_HOST) ?: 'induk.muhijunior.id',
            'status'     => 'running',
            'started_at' => now(),
        ]);
    }

    protected function finishLog(
        SyncLog $log,
        string $status,
        int $created = 0,
        int $updated = 0,
        int $deactivated = 0,
        ?string $errorMessage = null
    ): void {
        $log->update([
            'status'            => $status,
            'created_count'     => $created,
            'updated_count'     => $updated,
            'deactivated_count' => $deactivated,
            'error_message'     => $errorMessage,
            'finished_at'       => now(),
        ]);
    }
}
