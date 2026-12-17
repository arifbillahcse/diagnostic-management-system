<?php

declare(strict_types=1);

namespace App\Core\Setup\Http;

use App\Core\Setup\InstallState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Until the software is installed, every address leads to the installer (except the installer itself and the health check). */
final class RedirectToInstaller
{
    public function __construct(private readonly InstallState $state) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->state->needed() && ! $request->is('install', 'install/*', 'up')) {
            return redirect('/install');
        }

        return $next($request);
    }
}
