<?php

use App\Enums\UserRole;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\SsoAuthController;
use App\Http\Controllers\Auth\StudentAuthController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Login Siswa menggunakan No. Induk (username & password default = No. Induk dari data induk)
Route::get('/login/siswa', [StudentAuthController::class, 'showLoginForm'])->name('student.login');
Route::post('/login/siswa', [StudentAuthController::class, 'login'])->name('student.login.submit');

// Autentikasi terpusat melalui sso.muhijunior.id (khusus guru, wali kelas, BK, tendik, admin)
Route::get('/login', [SsoAuthController::class, 'redirect'])->name('login');
Route::get('/auth/sso/redirect', [SsoAuthController::class, 'redirect'])->name('sso.redirect');
Route::get('/auth/sso/callback', [SsoAuthController::class, 'callback'])->name('sso.callback');
Route::post('/logout', [SsoAuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return match (auth()->user()->role) {
            UserRole::Admin => redirect()->route('admin.dashboard'),
            UserRole::Bk => redirect()->route('bk.dashboard'),
            UserRole::WaliKelas => redirect()->route('wali.dashboard'),
            UserRole::Guru, UserRole::KepalaSekolah, UserRole::Kurikulum => redirect()->route('guru.dashboard'),
            default => redirect()->route('siswa.dashboard'),
        };
    })->name('dashboard');

    Route::get('/kaih-photos/{log}', [PhotoController::class, 'show'])->name('kaih.photo');

    // Export Laporan PDF (dengan grafik & statistik) & Excel (Admin, BK, Wali Kelas)
    Route::middleware('role:admin,bk,wali_kelas')->prefix('export')->name('export.')->group(function () {
        Route::get('/excel', [ExportController::class, 'excel'])->name('excel');
        Route::get('/pdf', [ExportController::class, 'pdf'])->name('pdf');
    });

    // Siswa
    Route::middleware('role:siswa')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
        Route::get('/log/{date?}', [StudentController::class, 'logForm'])->name('log');
        Route::post('/log', [StudentController::class, 'storeLog'])->name('log.store');
        Route::get('/laporan/mingguan/{week}', [StudentController::class, 'weeklyReport'])->name('report');
    });

    // Wali Kelas
    Route::middleware('role:wali_kelas')->prefix('wali-kelas')->name('wali.')->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'waliDashboard'])->name('dashboard');
        Route::post('/siswa/{student}/note', [TeacherDashboardController::class, 'saveHomeroomNote'])->name('note');
    });

    // Guru BK
    Route::middleware('role:bk')->prefix('bk')->name('bk.')->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'bkDashboard'])->name('dashboard');
        Route::post('/siswa/{student}/note', [TeacherDashboardController::class, 'saveBkNote'])->name('note');
    });

    // Guru / Wali Kelas / Kepala Sekolah / Kurikulum (wali kelas otomatis dibatasi ke kelas perwaliannya)
    Route::middleware('role:guru,wali_kelas,kepala_sekolah,kurikulum')->prefix('guru')->name('guru.')->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'guruDashboard'])->name('dashboard');
    });

    // Admin (Tahun Ajaran, Periode KAIH, Sinkronisasi Data Induk)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        Route::get('/tahun-ajaran', [AdminController::class, 'academicYears'])->name('academic-years.index');
        Route::post('/tahun-ajaran', [AdminController::class, 'storeAcademicYear'])->name('academic-years.store');
        Route::post('/tahun-ajaran/{academicYear}/activate', [AdminController::class, 'activateAcademicYear'])->name('academic-years.activate');

        Route::get('/periode', [AdminController::class, 'periods'])->name('periods.index');
        Route::post('/periode', [AdminController::class, 'storePeriod'])->name('periods.store');
        Route::put('/periode/{period}', [AdminController::class, 'updatePeriod'])->name('periods.update');
        Route::post('/periode/{period}/activate', [AdminController::class, 'activatePeriod'])->name('periods.activate');
        Route::delete('/periode/{period}', [AdminController::class, 'destroyPeriod'])->name('periods.destroy');

        Route::get('/sync', [AdminController::class, 'syncIndex'])->name('sync.index');
        Route::post('/sync', [AdminController::class, 'runSync'])->name('sync.run');

        Route::get('/guru', [AdminController::class, 'teachers'])->name('teachers.index');

        Route::get('/siswa', [AdminController::class, 'students'])->name('students.index');
        Route::post('/siswa/reset-password-bulk', [AdminController::class, 'bulkResetStudentPasswords'])->name('students.reset-password-bulk');
        Route::post('/siswa/{student}/reset-password', [AdminController::class, 'resetStudentPassword'])->name('students.reset-password');

        Route::get('/notifikasi', [AdminController::class, 'announcements'])->name('announcements.index');
        Route::post('/notifikasi', [AdminController::class, 'storeAnnouncement'])->name('announcements.store');
        Route::post('/notifikasi/{announcement}/toggle', [AdminController::class, 'toggleAnnouncement'])->name('announcements.toggle');
        Route::delete('/notifikasi/{announcement}', [AdminController::class, 'destroyAnnouncement'])->name('announcements.destroy');
    });
});
