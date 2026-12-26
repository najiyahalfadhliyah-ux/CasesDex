<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\PublicCaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SuspectController;
use App\Http\Controllers\TimelineEventController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Landing page publik: tamu lihat halaman, yang sudah login langsung ke dashboard
Route::get('/', [PublicCaseController::class, 'home'])->name('home');

// Arsip publik: hanya baca, tanpa login. Hanya kasus lebih dari 6 bulan (scope publiclyVisible).
Route::get('/public-cases', [PublicCaseController::class, 'index'])->name('public-cases.index');
Route::get('/public-cases/{caseNumber}', [PublicCaseController::class, 'show'])->name('public-cases.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Kasus: hak akses admin/petugas diatur CaseRecordPolicy, bukan middleware role
    Route::resource('cases', CaseController::class);
    Route::patch('/cases/{case}/status', [CaseController::class, 'updateStatus'])->name('cases.status');

    // Arsip kasus: semua peran melihat daftar (disaring visibleTo); arsip/buka arsip khusus admin lewat CaseRecordPolicy::archive
    Route::get('/archives', [ArchiveController::class, 'index'])->name('archives.index');
    Route::post('/cases/{case}/archive', [ArchiveController::class, 'store'])->name('cases.archive');
    Route::delete('/cases/{case}/archive', [ArchiveController::class, 'destroy'])->name('cases.unarchive');

    // Barang bukti: tambah di bawah kasus, sisanya langsung /evidence/{id}. Hak akses lewat EvidencePolicy.
    Route::resource('cases.evidence', EvidenceController::class)->shallow()->only(['create', 'store', 'show', 'edit', 'update']);
    // Unduh hanya lewat signed URL yang kedaluwarsa; {hashCheck} = versi unggah ulang, wajib milik bukti ini (scopeBindings)
    Route::get('/evidence/{evidence}/download/{hashCheck?}', [EvidenceController::class, 'download'])
        ->middleware('signed')->scopeBindings()->name('evidence.download');
    Route::post('/evidence/{evidence}/reupload', [EvidenceController::class, 'reupload'])->name('evidence.reupload');

    // Pihak terkait (tampil di detail kasus) dan kronologi. Hak akses lewat CaseItemPolicy / CaseRecordPolicy.
    Route::resource('cases.suspects', SuspectController::class)->shallow()->only(['create', 'store', 'edit', 'update']);
    Route::patch('/suspects/{suspect}/toggle-active', [SuspectController::class, 'toggleActive'])->name('suspects.toggle-active');
    Route::resource('cases.timeline-events', TimelineEventController::class)->shallow()->only(['index', 'create', 'store', 'edit', 'update']);
    Route::patch('/timeline-events/{timeline_event}/toggle-active', [TimelineEventController::class, 'toggleActive'])->name('timeline-events.toggle-active');
    Route::patch('/cases/{case}/analysis', [CaseController::class, 'updateAnalysis'])->name('cases.analysis');
    Route::post('/evidence/{evidence}/hash-check', [EvidenceController::class, 'checkHash'])->name('evidence.hash-check');
    Route::patch('/evidence/{evidence}/toggle-active', [EvidenceController::class, 'toggleActive'])->name('evidence.toggle-active');

    // Pengaturan akun sendiri (semua peran)
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    // Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin-test', fn () => 'Halaman khusus admin')->name('admin.test');

        // Manajemen pengguna: tanpa destroy, akun dinonaktifkan bukan dihapus
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        // Riwayat aktivitas: hanya lihat. Sengaja tidak ada route ubah/hapus (append-only).
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});