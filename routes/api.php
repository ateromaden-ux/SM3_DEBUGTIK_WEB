<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\KuisApiController;
use App\Http\Controllers\Api\LabApiController;
use App\Http\Controllers\Api\MateriApiController;
use App\Http\Controllers\Api\PdfReaderApiController;
use App\Http\Controllers\Api\StudentAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — DebugTIK Mobile App
|--------------------------------------------------------------------------
|
| Semua route di sini otomatis prefix /api/ dari bootstrap/app.php
|
| Auth flow:
|   1. POST /api/auth/register  → dapat token
|   2. POST /api/auth/login     → dapat token
|   3. Request selanjutnya pakai: Authorization: Bearer {token}
|
*/

// ── PUBLIC: tidak butuh token (dengan throttle) ────────────────────────────
Route::prefix('auth')->middleware('throttle:60,1')->group(function () {
    Route::post('/register', [AuthApiController::class, 'register'])->name('api.auth.register');
    Route::post('/login', [AuthApiController::class, 'login'])->name('api.auth.login');

    // Forgot Password Flow (Publik karena belum punya token)
    Route::post('/forgot-password', [AuthApiController::class, 'forgotPassword'])->name('api.auth.forgot-password');
    Route::post('/verify-otp', [AuthApiController::class, 'verifyOtp'])->name('api.auth.verify-otp');
    Route::post('/reset-password', [AuthApiController::class, 'resetPassword'])->name('api.auth.reset-password');
});

// ── STUDENT AUTH: khusus akun siswa (tabel students) ──────────────────────
Route::prefix('student')->middleware('throttle:60,1')->group(function () {
    Route::post('/auth/register', [StudentAuthController::class, 'register'])->name('api.student.auth.register');
    Route::post('/auth/login', [StudentAuthController::class, 'login'])->name('api.student.auth.login');
    Route::post('/auth/google', [StudentAuthController::class, 'googleLogin'])->name('api.student.auth.google');
    Route::post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword'])->name('api.student.auth.forgot-password');
    Route::post('/auth/verify-otp', [AuthApiController::class, 'verifyOtp'])->name('api.student.auth.verify-otp');
    Route::post('/auth/reset-password', [AuthApiController::class, 'resetPassword'])->name('api.student.auth.reset-password');
});

// ── GURU AUTH: akun yang dibuat Super Admin (tabel gurus) ─────────────────
Route::prefix('guru')->middleware('throttle:60,1')->group(function () {
    Route::post('/auth/login', [AuthApiController::class, 'guruLogin'])
        ->name('api.guru.auth.login');
});

Route::prefix('student')->middleware('api.auth')->group(function () {
    Route::get('/auth/me', [StudentAuthController::class, 'me'])->name('api.student.auth.me');
    Route::post('/auth/logout', [StudentAuthController::class, 'logout'])->name('api.student.auth.logout');
    Route::put('/auth/profile', [StudentAuthController::class, 'updateProfile'])->name('api.student.auth.profile');
    Route::post('/auth/profile/photo', [StudentAuthController::class, 'uploadPhoto'])->name('api.student.auth.photo');
    Route::put('/auth/password', [StudentAuthController::class, 'changePassword'])->name('api.student.auth.password');
    Route::get('/auth/progres-belajar', [StudentAuthController::class, 'progresBelajar'])->name('api.student.auth.progres-belajar');
    Route::get('/auth/leaderboard', [StudentAuthController::class, 'leaderboard'])->name('api.student.auth.leaderboard');
});

// ── PROTECTED: butuh token (semua role) ───────────────────────────────────
Route::get('/kuis/gambar/{attachment}', [KuisApiController::class, 'image'])
    ->whereNumber('attachment')
    ->name('api.kuis.image');

Route::middleware('api.auth')->group(function () {

    // Auth utilities
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.auth.logout');
        Route::get('/me', [AuthApiController::class, 'me'])->name('api.auth.me');
        Route::put('/profile', [AuthApiController::class, 'updateProfile'])->name('api.auth.profile');
        Route::post('/profile/photo', [AuthApiController::class, 'uploadPhoto'])->name('api.auth.profile.photo');
        Route::put('/password', [AuthApiController::class, 'changePassword'])->name('api.auth.password');
    });

    // ── Konten untuk siswa ─────────────────────────────────────────────────
    // Materi belajar (hanya yang published)
    Route::get('/materi', [MateriApiController::class, 'index'])->name('api.materi.index');
    Route::get('/materi/{materi}', [MateriApiController::class, 'show'])
        ->whereNumber('materi')
        ->name('api.materi.show');
    Route::get('/materi/{materi}/attachments/{attachment}', [MateriApiController::class, 'viewAttachment'])
        ->whereNumber('materi')
        ->whereNumber('attachment')
        ->name('api.materi.attachments.view');
    Route::get('/materi/{materi}/attachments/{attachment}/download', [MateriApiController::class, 'downloadAttachment'])
        ->whereNumber('materi')
        ->whereNumber('attachment')
        ->name('api.materi.attachments.download');

    // ── Pembaca Modul (PDF Reader) & Progres Baca ─────────────────────────
    Route::get('/materi/{materi}/progres-baca', [PdfReaderApiController::class, 'listProgres'])
        ->whereNumber('materi')
        ->name('api.materi.progres-baca');
    Route::get('/materi/{materi}/pdf/{attachment}', [PdfReaderApiController::class, 'view'])
        ->whereNumber('materi')
        ->whereNumber('attachment')
        ->name('api.materi.pdf.view');
    Route::get('/materi/{materi}/pdf/{attachment}/download', [PdfReaderApiController::class, 'download'])
        ->whereNumber('materi')
        ->whereNumber('attachment')
        ->name('api.materi.pdf.download');
    Route::put('/materi/{materi}/pdf/{attachment}/progres', [PdfReaderApiController::class, 'updateProgres'])
        ->whereNumber('materi')
        ->whereNumber('attachment')
        ->name('api.materi.pdf.progres');

    // ── Kuis per materi (hanya yang published) untuk siswa ────────────────
    Route::get('/kuis/daftar', [KuisApiController::class, 'daftar'])
        ->name('api.kuis.daftar');
    Route::get('/kuis/rekap', [KuisApiController::class, 'rekap'])
        ->name('api.kuis.rekap');
    Route::get('/kuis/{identifier}/review', [KuisApiController::class, 'review'])
        ->name('api.kuis.review');
    Route::get('/kuis/{identifier}', [KuisApiController::class, 'show'])
        ->name('api.kuis.show');
    Route::post('/kuis/{identifier}/feedback', [KuisApiController::class, 'feedback'])
        ->name('api.kuis.feedback');
    Route::post('/kuis/{identifier}/submit', [KuisApiController::class, 'submit'])
        ->name('api.kuis.submit');

    // Lab Praktik
    Route::get('/lab/{materi}', [LabApiController::class, 'getLab'])
        ->whereNumber('materi')
        ->name('api.lab.get');
    Route::post('/lab/{materi}/submit', [LabApiController::class, 'submitLab'])
        ->whereNumber('materi')
        ->name('api.lab.submit');
});
