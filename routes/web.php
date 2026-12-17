<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\RbacController;
use App\Http\Controllers\RecordController;
use Illuminate\Support\Facades\Route;

// Authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated & Role-Protected Routes
Route::middleware(['auth'])->group(function (): void {
    // Accessible to all authenticated roles (admin, secretariat, council)
    Route::middleware('role:admin,secretariat,council')->group(function (): void {
        Route::get('/', [RecordController::class, 'dashboard'])->name('dashboard');
        Route::get('/records', [RecordController::class, 'index'])->name('records.index');
        Route::redirect('/archive', '/records')->name('records.archive');
        Route::get('/reports', [RecordController::class, 'reports'])->name('records.reports');
    });

    // Encoder & Verifier routes (admin, secretariat only — blocked for council)
    // Note: /records/create is registered BEFORE /records/{record} so {record} never captures "create"
    Route::middleware('role:admin,secretariat')->group(function (): void {
        Route::get('/records/create', [RecordController::class, 'create'])->name('records.create');
        Route::post('/records', [RecordController::class, 'store'])->name('records.store');
        Route::post('/records/stage-upload', [RecordController::class, 'stageUpload'])->name('records.stage-upload');
        Route::post('/records/check-duplicate', [RecordController::class, 'checkDuplicate'])->name('records.check-duplicate');
        Route::get('/records/{record}/edit', [RecordController::class, 'edit'])->name('records.edit');
        Route::match(['put', 'patch'], '/records/{record}', [RecordController::class, 'update'])->name('records.update');
        Route::post('/records/{record}/hold', [RecordController::class, 'hold'])->name('records.hold');
        Route::delete('/records/{record}', [RecordController::class, 'destroy'])->name('records.destroy');
        Route::get('/duplicates', [RecordController::class, 'duplicates'])->name('records.duplicates');
    });

    // Document viewing (accessible to all authenticated roles; registered after /records/create)
    Route::middleware('role:admin,secretariat,council')->group(function (): void {
        Route::get('/records/{record}', [RecordController::class, 'show'])->name('records.show');
    });

    // System Administrator exclusive routes (admin only)
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/audit-trail', [RecordController::class, 'auditTrail'])->name('records.audit');
        Route::get('/settings', [RecordController::class, 'settings'])->name('records.settings');
        Route::get('/backup/export', [RecordController::class, 'exportBackup'])->name('records.backup.export');

        Route::get('/rbac', [RbacController::class, 'index'])->name('records.rbac');
        Route::post('/rbac/permissions', [RbacController::class, 'updatePermissions'])->name('records.rbac.update');
        Route::post('/rbac/permissions/reset', [RbacController::class, 'resetPermissions'])->name('records.rbac.reset');
        Route::post('/rbac/users', [RbacController::class, 'storeUser'])->name('rbac.users.store');
        Route::put('/rbac/users/{user}', [RbacController::class, 'updateUser'])->name('rbac.users.update');
        Route::patch('/rbac/users/{user}/toggle-active', [RbacController::class, 'toggleUserActive'])->name('rbac.users.toggle-active');
        Route::delete('/rbac/users/{user}', [RbacController::class, 'destroyUser'])->name('rbac.users.destroy');
    });
});
