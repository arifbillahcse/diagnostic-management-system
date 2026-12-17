<?php

use App\Core\Http\SecurityHeaders;
use App\Core\Setup\Http\RedirectToInstaller;
use App\Core\Tenancy\Http\EnsureSessionBelongsToClinic;
use App\Core\Tenancy\Http\ResolveClinic;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // The installer has its own small middleware stack: before the first
        // install there is no database and no clinic to resolve.
        then: function (): void {
            Route::group([], base_path('routes/install.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Every web request belongs to a clinic. The clinic is resolved
        // before anything else, and the session is tied to it afterwards.
        $middleware->redirectGuestsTo('/login');

        // Before the first install every address, the Filament screens included, leads to the installer.
        $middleware->prepend(RedirectToInstaller::class);

        $middleware->web(
            prepend: [SecurityHeaders::class, ResolveClinic::class],
            append: [EnsureSessionBelongsToClinic::class],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
