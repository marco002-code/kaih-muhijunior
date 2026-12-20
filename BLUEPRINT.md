# Blueprint Teknis Aplikasi KAIH Muhijunior (Ekosistem Laravel)

Dokumen ini merupakan rancangan teknis lengkap untuk membangun aplikasi pencatatan **7 Kebiasaan Anak Indonesia Hebat (KAIH) Muhijunior** jenjang SMP menggunakan ekosistem **Laravel 11/12**, dengan integrasi **sinkronisasi data induk** dari `induk.muhijunior.id` (all siswa, all guru, pemetaan kelas, wali kelas, dan guru BK).

## Ringkasan Konfigurasi Domain

| Peran | Domain / URL | Keterangan |
| :--- | :--- | :--- |
| **Aplikasi Utama** | `https://kaih.muhijunior.id` | Portal siswa, guru, wali kelas, guru BK, dan admin KAIH Muhijunior |
| **Sumber Data Induk (Sync)** | `https://induk.muhijunior.id` | API sumber kebenaran (*Source of Truth*) untuk master siswa, guru, kelas, wali kelas, dan BK |

```env
APP_NAME="KAIH Muhijunior"
APP_URL=https://kaih.muhijunior.id

INDUK_BASE_URL=https://induk.muhijunior.id
INDUK_API_KEY=
INDUK_BEARER_TOKEN=
INDUK_TIMEOUT=30
INDUK_VERIFY_SSL=true
INDUK_DEFAULT_PASSWORD=muhijunior123
```

### Endpoint `induk.muhijunior.id` (Acuan Riil)
API `induk.muhijunior.id` bersifat **publik tanpa API key / bearer token** (opsional token tetap didukung jika suatu saat diaktifkan).

| Modul | Endpoint Utama | Catatan |
| :--- | :--- | :--- |
| Guru / PTK | `GET /api/ptk/guru` | Berisi `uuid`, `nama`, `nbm`, `jk`, `jenis_ptk`, `status_ptk`, `email`, `metadata` |
| Tenaga Kependidikan | `GET /api/ptk/tendik` | Opsional |
| Peserta Didik | `GET /api/peserta-didik` | **Cursor pagination** via `links.next`; filter `status_siswa` aktif |
| Rombel / Kelas | `GET /api/v1/classes` | Fallback: ekstraksi `rombel_saat_ini` dari `/api/peserta-didik` + katalog wali kelas 2025/2026 & 2026/2027 |
| Tahun Ajaran | `GET /api/v1/academic-years` | Fallback: `2026/2027` (aktif) & `2025/2026` |

---

## 1. Arsitektur & Tech Stack

| Lapisan | Rekomendasi Teknologi | Alasan Utama |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 11 / 12 (PHP 8.2+) | Ekosistem stabil, *scheduler*, *queue*, dan *policy* bawaan |
| **Database** | MySQL 8+ / PostgreSQL 15+ | Relasi kuat, *unique constraint*, indeks cepat untuk rekap mingguan |
| **Frontend / UI** | Livewire 3 + Tailwind CSS (atau Blade + Alpine.js) | Ringan di ponsel siswa, *real-time* tanpa kompleksitas SPA terpisah |
| **Role & Permission** | `spatie/laravel-permission` | Manajemen *role* fleksibel (`admin`, `guru`, `wali_kelas`, `bk`, `siswa`) |
| **PDF / Cetak Laporan** | `barryvdh/laravel-dompdf` | Cetak Instrumen Monitoring Mingguan KAIH sesuai format resmi SMP |
| **Ekspor Excel/CSV** | `maatwebsite/excel` | Rekap nilai dan capaian per kelas/angkatan |
| **Kompresi & Media** | `intervention/image` (v3) + Browser `canvas` resize | Hemat ruang *storage* saat siswa mengunggah foto aktivitas KAIH |
| **Queue & Scheduler** | Laravel Queue (Database/Redis) + Cron Job | Sinkronisasi data induk & proses kompresi tanpa membuat aplikasi lambat |

---

## 2. Arsitektur Sinkronisasi Data Induk (Master Sync)

Aplikasi **KAIH Muhijunior** (`kaih.muhijunior.id`) **tidak menjadi sumber kebenaran utama (Source of Truth)** untuk data identitas. Seluruh data master (`all siswa`, `all guru`, `kelas`, `wali kelas`, `guru bk`) diambil dari **`induk.muhijunior.id`**.

### Prinsip Sinkronisasi
1. **Idempotent (`updateOrCreate` / `upsert`):** Menjalankan sinkronisasi berkali-kali tidak akan menggandakan data siswa/guru.
2. **Soft Disable (`is_active = false`):** Jika siswa mutasi/lulus atau guru pindah, data **tidak dihapus** agar histori log KAIH tetap utuh untuk audit laporan.
3. **Key Stabil:**
   * Siswa: gunakan `external_id` atau `nis` (dan simpan `nisn`).
   * Guru: gunakan `external_id` atau `nip` / `nuptk`.
   * Kelas/Rombel: gunakan `external_id` atau kombinasi `tahun_ajaran + nama_kelas`.
4. **Penetapan Role Otomatis saat Sync:**
   * Setiap guru yang disinkronkan mendapat role dasar `guru`.
   * Jika tercatat sebagai wali kelas pada suatu rombel aktif, otomatis diberi/disinkronkan role `wali_kelas` dan relasi `homeroom_class_id`.
   * Jika jabatan/penugasan dari data induk adalah Guru BK, otomatis diberi role `bk` dan dipetakan ke kelas binaan (`bk_class_assignments`).

---

## 3. Desain Skema Database (Migrations Ringkas)

### 3.1 Tabel Master Hasil Sinkronisasi (`induk.muhijunior.id`)
```php
// 1. academic_years (Tahun Ajaran / Semester)
Schema::create('academic_years', function (Blueprint $table) {
    $table->id();
    $table->string('code', 20)->unique(); // contoh: 2026/2027-GANJIL
    $table->string('name', 100);
    $table->boolean('is_active')->default(false);
    $table->timestamps();
});

// 2. classrooms (Rombel / Kelas)
Schema::create('classrooms', function (Blueprint $table) {
    $table->id();
    $table->string('external_id', 64)->nullable()->unique();
    $table->foreignId('academic_year_id')->constrained();
    $table->string('name', 32); // contoh: VII-A, VIII-B
    $table->unsignedTinyInteger('grade_level'); // 7, 8, 9
    $table->unsignedBigInteger('homeroom_teacher_id')->nullable(); // relasi ke teachers.id
    $table->boolean('is_active')->default(true);
    $table->timestamp('synced_at')->nullable();
    $table->timestamps();
});

// 3. teachers (All Guru: Mapel, Wali Kelas, BK)
Schema::create('teachers', function (Blueprint $table) {
    $table->id();
    $table->string('external_id', 64)->nullable()->unique();
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->string('nip', 32)->nullable()->unique();
    $table->string('nuptk', 32)->nullable()->unique();
    $table->string('name', 150);
    $table->string('email', 150)->nullable();
    $table->string('phone', 32)->nullable();
    $table->boolean('is_bk')->default(false);
    $table->boolean('is_active')->default(true);
    $table->timestamp('synced_at')->nullable();
    $table->timestamps();
});

// 4. bk_class_assignments (Guru BK dapat membina banyak kelas)
Schema::create('bk_class_assignments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
    $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
    $table->unique(['teacher_id', 'classroom_id']);
});

// 5. students (All Siswa)
Schema::create('students', function (Blueprint $table) {
    $table->id();
    $table->string('external_id', 64)->nullable()->unique();
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
    $table->string('nis', 32)->unique();
    $table->string('nisn', 32)->nullable()->unique();
    $table->string('name', 150);
    $table->enum('gender', ['L', 'P'])->nullable();
    $table->date('birth_date')->nullable(); // opsi verifikasi PIN/tgl lahir
    $table->string('parent_name', 150)->nullable();
    $table->string('parent_phone', 32)->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamp('synced_at')->nullable();
    $table->timestamps();
});
```

### 3.2 Tabel Operasional KAIH Muhijunior
```php
// 6. kaih_periods (Periode Pemantauan KAIH)
Schema::create('kaih_periods', function (Blueprint $table) {
    $table->id();
    $table->foreignId('academic_year_id')->constrained();
    $table->string('title', 120); // contoh: KAIH Semester Ganjil 2026/2027
    $table->date('start_date');
    $table->date('end_date');
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});

// 7. kaih_logs (Pencatatan Harian 7 Kebiasaan)
Schema::create('kaih_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_id')->constrained()->cascadeOnDelete();
    $table->foreignId('kaih_period_id')->constrained()->cascadeOnDelete();
    $table->date('log_date');
    $table->enum('habit_code', [
        'bangun_pagi',
        'beribadah',
        'berolahraga',
        'makan_sehat',
        'gemar_belajar',
        'bermasyarakat',
        'tidur_cepat',
    ]);
    $table->boolean('is_completed')->default(true);
    $table->string('time_value', 16)->nullable(); // mis. 04:45 atau 21:15
    $table->unsignedSmallInteger('duration_minutes')->nullable();
    $table->text('notes')->nullable();
    $table->string('photo_path')->nullable();
    $table->enum('review_status', ['submitted', 'reviewed', 'flagged'])->default('submitted');
    $table->timestamps();

    $table->unique(['student_id', 'log_date', 'habit_code']);
    $table->index(['kaih_period_id', 'log_date']);
});

// 8. kaih_weekly_evaluations (Catatan Evaluasi Mingguan Orang Tua / Wali Kelas / BK)
Schema::create('kaih_weekly_evaluations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_id')->constrained()->cascadeOnDelete();
    $table->foreignId('kaih_period_id')->constrained()->cascadeOnDelete();
    $table->unsignedTinyInteger('week_number'); // Minggu ke-1, ke-2, dst.
    $table->unsignedTinyInteger('total_score')->default(0); // Maks 49
    $table->enum('category', ['Sangat Baik', 'Baik', 'Perlu Pembimbingan']);
    $table->text('parent_note')->nullable();
    $table->text('homeroom_note')->nullable();
    $table->text('bk_note')->nullable();
    $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('validated_at')->nullable();
    $table->timestamps();

    $table->unique(['student_id', 'kaih_period_id', 'week_number']);
});

// 9. sync_logs (Audit Log Sinkronisasi)
Schema::create('sync_logs', function (Blueprint $table) {
    $table->id();
    $table->string('entity', 32); // all, students, teachers, classrooms
    $table->enum('status', ['running', 'success', 'failed']);
    $table->unsignedInteger('created_count')->default(0);
    $table->unsignedInteger('updated_count')->default(0);
    $table->unsignedInteger('deactivated_count')->default(0);
    $table->text('error_message')->nullable();
    $table->timestamp('started_at');
    $table->timestamp('finished_at')->nullable();
});
```

---

## 4. Matriks Hak Akses (Role & Policy)

| Role | Akses Data | Hak Aksi Utama |
| :--- | :--- | :--- |
| **`admin`** | Semua data | Kelola periode KAIH, pemicu sinkronisasi manual dari `induk.muhijunior.id`, lihat `sync_logs`, kelola akun |
| **`siswa`** | Hanya data dirinya sendiri | Login via NIS (+ tanggal lahir/PIN), catat KAIH harian, unggah foto, cetak laporan pribadi |
| **`wali_kelas`** | Hanya siswa di kelas perwaliannya (`homeroom_teacher_id`) | Pantau progres mingguan kelas, beri catatan evaluasi, validasi & ekspor PDF/Excel per kelas |
| **`bk`** | Siswa di kelas binaannya (`bk_class_assignments`) | Fokus memantau siswa kategori **Perlu Pembimbingan (`< 30`)**, tambah catatan pembimbingan BK |
| **`guru`** | Ringkasan/baca terbatas (opsional) | Melihat rekap umum atau status ketercapaian sekolah jika diizinkan |

---

## 5. Autentikasi Siswa Berbasis NIS

Alur login dibuat sederhana bagi murid SMP namun tetap aman:
1. **Endpoint Login Siswa (`/login/siswa`):** Input `NIS` dan `Tanggal Lahir` (format `DDMMYYYY` atau *date picker*) — atau `PIN` 6 digit yang dapat direset oleh Wali Kelas/Admin.
2. Saat siswa pertama kali login:
   * Sistem memvalidasi ke tabel `students` (`is_active = true`).
   * Jika `user_id` pada tabel `students` masih kosong, otomatis buat akun di tabel `users` dan tautkan role `siswa`.
3. Terapkan `RateLimiter` (maksimal 5 percobaan per menit per NIS/IP) agar NIS tidak mudah ditebak.

---

## 6. Perintah Sinkronisasi Data Induk (Artisan Command)

Letakkan logika pengambilan data API dari `induk.muhijunior.id` pada `app/Services/MasterSyncService.php` lalu panggil melalui perintah Artisan agar bisa dijalankan **manual** maupun **terjadwal (cron)**.

```php
// app/Console/Commands/SyncMasterData.php
namespace App\Console\Commands;

use App\Services\MasterSyncService;
use Illuminate\Console\Command;

class SyncMasterData extends Command
{
    protected $signature = 'kaih:sync-master {--entity=all : all|classrooms|teachers|students}';
    protected $description = 'Sinkronisasi data induk dari induk.muhijunior.id (guru, wali kelas, BK, kelas, dan siswa)';

    public function handle(MasterSyncService $syncService): int
    {
        $entity = $this->option('entity');
        $this->info("Memulai sinkronisasi data induk dari induk.muhijunior.id: {$entity}");

        $result = match ($entity) {
            'classrooms' => $syncService->syncClassrooms(),
            'teachers'   => $syncService->syncTeachers(),
            'students'   => $syncService->syncStudents(),
            default      => $syncService->syncAll(),
        };

        $this->info("Selesai. Created: {$result['created']}, Updated: {$result['updated']}");
        return self::SUCCESS;
    }
}
```

### Penjadwalan Otomatis (`routes/console.php`)
```php
use Illuminate\Support\Facades\Schedule;

// Sinkronisasi harian setiap pukul 02.00 WIB agar data kelas/siswa selalu mutakhir
Schedule::command('kaih:sync-master --entity=all')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
```

---

## 7. Logika Penilaian & Cetak Laporan Mingguan (SMP)

Gunakan *Helper/Service* khusus (`app/Services/KaihReportService.php`) agar perhitungan konsisten di layar Dashboard maupun PDF:

* **Rentang Hari:** Senin s.d. Minggu pada `week_number` dalam `kaih_period`.
* **Skor Harian:** Maksimal **7 poin** (1 poin per kebiasaan yang berstatus `is_completed = true`).
* **Skor Mingguan:** Maksimal **49 poin**.
* **Kategori Capaian Otomatis:**
  * `40 – 49` poin: **Sangat Baik**
  * `30 – 39` poin: **Baik**
  * `< 30` poin: **Perlu Pembimbingan** *(otomatis muncul pada daftar prioritas Dashboard Guru BK)*

---

## 8. Rekomendasi Struktur Rute (`routes/web.php`)

```text
/login                          -> Login Guru / Admin / Wali Kelas / BK
/login/siswa                    -> Login Siswa menggunakan NIS (+ Tgl Lahir / PIN)

/siswa/dashboard                -> Ringkasan hari ini & progres kalender KAIH
/siswa/log/{date?}              -> Form pencatatan 7KAIH + unggah foto terkompresi
/siswa/laporan/mingguan/{week}  -> Pratinjau & cetak PDF Instrumen Monitoring KAIH

/wali-kelas/dashboard           -> Progres siswa di kelas perwalian
/wali-kelas/siswa/{student}     -> Detail log & foto siswa + input evaluasi mingguan
/wali-kelas/laporan/export      -> Ekspor PDF massal / Excel rekap kelas

/bk/dashboard                   -> Daftar prioritas siswa kategori < 30 poin (kelas binaan)
/bk/siswa/{student}             -> Histori pembimbingan & input catatan BK

/admin/periode                  -> CRUD periode pemantauan KAIH (start_date, end_date)
/admin/sync                     -> Tombol sinkronisasi manual ke induk.muhijunior.id & riwayat sync_logs
```

---

## 9. Checklist Keamanan & Kesiapan Produksi
- [ ] Konfigurasi `APP_URL=https://kaih.muhijunior.id` dan `INDUK_BASE_URL=https://induk.muhijunior.id` di `.env` (jangan di-hardcode).
- [ ] Simpan `INDUK_BEARER_TOKEN` / `INDUK_API_KEY` (opsional) di `.env` dan pastikan komunikasi ke `induk.muhijunior.id` menggunakan HTTPS.
- [ ] Aktifkan *resize* foto di sisi browser (maks. lebar `1024px`, kualitas `75%`) sebelum dikirim ke server.
- [ ] Pastikan `storage/app/public/kaih-photos` tidak dapat diakses sembarangan; sebaiknya gunakan **private disk** dan *signed URL* / *controller policy* agar foto siswa hanya bisa dilihat oleh siswa bersangkutan, wali kelasnya, guru BK binaannya, dan admin.
- [ ] Tambahkan *backup* database otomatis harian.
