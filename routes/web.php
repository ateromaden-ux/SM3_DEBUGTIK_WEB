<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Api\RekapGrafikApiController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KelolaKuisController;
use App\Http\Controllers\KuisTikController;
use App\Http\Controllers\MateriBelajarController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\RekapNilaiController;
use App\Http\Controllers\SuperAdminController;
use App\Models\MateriBelajar;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

// Admin Auth Routes
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Auth Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

// Route Super Admin
Route::middleware(['superadmin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::post('/tambah-guru', [AdminController::class, 'storeGuru'])->name('admin.store-guru');
    Route::put('/guru/{guru}/password', [AdminController::class, 'updatePassword'])->name('admin.guru.password');
    Route::get('/kelola-guru', [SuperAdminController::class, 'index'])->name('admin.guru.index');
    Route::post('/kelola-guru', [SuperAdminController::class, 'store'])->name('admin.guru.store');
    Route::delete('/kelola-guru/{guru}', [SuperAdminController::class, 'destroy'])->name('admin.guru.destroy');
});

Route::middleware('auth:guru')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kelola-kuis', [KelolaKuisController::class, 'index'])->name('kelola-kuis');
    Route::post('/kelola-kuis', [KelolaKuisController::class, 'store'])->name('kelola-kuis.store');
    Route::delete('/kelola-kuis/{settings}', [KelolaKuisController::class, 'destroy'])->name('kelola-kuis.destroy');
    Route::get('/rekap-nilai', [RekapNilaiController::class, 'index'])->name('rekap-nilai');
    Route::get('/rekap-nilai/export', [RekapNilaiController::class, 'export'])->name('rekap-nilai.export');
    // Redirect /kelola-materi to unified dashboard with tab
    Route::get('/kelola-materi', function () {
        return redirect('/dashboard?tab=kelola-materi');
    })->name('kelola.materi.redirect');

    Route::get('/api/rekap/grafik', RekapGrafikApiController::class)->name('api.rekap.grafik');
    Route::get('/rekap/grafik', RekapGrafikApiController::class);
    Route::prefix('api/kelola-materi')->group(function () {
        Route::get('/check', [MateriBelajarController::class, 'checkDuplicate'])->name('kelola.materi.check');
        Route::get('/metrics', [MateriBelajarController::class, 'getMetrics'])->name('kelola.materi.metrics');
        Route::post('/', [MateriBelajarController::class, 'store'])->name('kelola.materi.store');
        Route::put('/{materi}', [MateriBelajarController::class, 'update'])->name('kelola.materi.update');
        Route::delete('/{materi}', [MateriBelajarController::class, 'destroy'])->name('kelola.materi.destroy');
    });

    // Lampiran materi di dashboard guru
    Route::get('/api/attachment/materi/{materi}', [AttachmentController::class, 'getByMateri'])->name('api.attachment.materi.get');
    Route::post('/api/attachment/materi/{materi}', [AttachmentController::class, 'storeMateri'])->name('api.attachment.materi.store');
    Route::get('/api/attachment/{attachment}/view', [AttachmentController::class, 'viewMateri'])->name('api.attachment.materi.view');
    Route::get('/api/attachment/{attachment}/download', [AttachmentController::class, 'downloadMateri'])->name('api.attachment.materi.download');
    Route::delete('/api/attachment/{attachment}', [AttachmentController::class, 'destroy'])->name('api.attachment.destroy');

    // Lampiran soal di editor kuis guru
    Route::get('/api/attachment/soal/{soal}', [AttachmentController::class, 'getBySoal'])->name('api.attachment.soal.get');
    Route::post('/api/attachment/soal/{soal}', [AttachmentController::class, 'storeSoal'])->name('api.attachment.soal.store');

    // API CRUD & Pengaturan Soal Kuis (web editor guru - session & CSRF)
    Route::prefix('api/kuis')->group(function () {
        Route::get('/', [KuisTikController::class, 'index'])->name('api.kuis.index');
        Route::post('/', [KuisTikController::class, 'store'])->name('api.kuis.store');
        Route::get('/check-id', [KuisTikController::class, 'checkId'])->name('api.kuis.check-id');
        Route::post('/settings', [KuisTikController::class, 'updateSettings'])->name('api.kuis.settings');
        Route::post('/publish/{settings}', [KuisTikController::class, 'publish'])->name('api.kuis.publish');
        Route::post('/unpublish/{settings}', [KuisTikController::class, 'unpublish'])->name('api.kuis.unpublish');
        Route::put('/{kuis}', [KuisTikController::class, 'update'])->name('api.kuis.update');
        Route::delete('/{kuis}', [KuisTikController::class, 'destroy'])->name('api.kuis.destroy');
    });

    // Halaman fullpage kelola soal kuis
    Route::get('/kuis/{settings}', [KuisTikController::class, 'showPage'])->name('kuis.page');
    Route::post('/kuis/publish/{settings}', [KuisTikController::class, 'publish'])->name('kuis.publish');
    Route::post('/kuis/unpublish/{settings}', [KuisTikController::class, 'unpublish'])->name('kuis.unpublish');
    Route::get('/kuis-play/{materi}', function (MateriBelajar $materi) {
        $materi->load([
            'kuis' => fn ($query) => $query->orderBy('urutan'),
            'kuisSettings',
        ]);
        $acakSoal = (bool) ($materi->kuisSettings?->acak_soal ?? false);
        $acakJawaban = (bool) ($materi->kuisSettings?->acak_jawaban ?? false);

        return view('kuis.play', compact('materi', 'acakSoal', 'acakJawaban'));
    })->name('kuis.play');
    Route::post('/logout', function () {
        Auth::guard('guru')->logout();

        return redirect('/');
    })->name('logout');

    // Pengaturan
    Route::post('/pengaturan/profil', [PengaturanController::class, 'updateProfil'])->name('pengaturan.profil');
    Route::post('/pengaturan/password', [PengaturanController::class, 'updatePassword'])->name('pengaturan.password');
});
