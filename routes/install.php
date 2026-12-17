<?php

use App\Core\Setup\Http\InstallerController;
use App\Core\Setup\Http\InstallerGuard;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// The first-time installer. It answers only while the software is not
// installed (InstallerGuard), and works without a database.
Route::prefix('install')->middleware([
    InstallerGuard::class,
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->group(function (): void {
    Route::get('/', [InstallerController::class, 'welcome'])->name('install.welcome');
    Route::post('/code', [InstallerController::class, 'code'])->name('install.code');
    Route::get('/database', [InstallerController::class, 'database'])->name('install.database');
    Route::post('/database', [InstallerController::class, 'saveDatabase'])->name('install.database.save');
    Route::get('/clinic', [InstallerController::class, 'clinic'])->name('install.clinic');
    Route::post('/run', [InstallerController::class, 'install'])->name('install.run');
});
