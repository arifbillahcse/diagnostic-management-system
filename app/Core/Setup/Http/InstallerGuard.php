<?php

declare(strict_types=1);

namespace App\Core\Setup\Http;

use App\Core\Setup\InstallState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens the installer only while it is needed, and gives it a world that needs
 * no database: sessions and the cache in files, and the installer's own key.
 * Once the software is installed, the installer is simply not there (404).
 */
final class InstallerGuard
{
    public function __construct(private readonly InstallState $state) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->state->needed(), 404);

        config([
            'session.driver' => 'file',
            'cache.default' => 'file',
            'app.debug' => false,
        ]);

        if (blank(config('app.key'))) {
            config(['app.key' => $this->state->key()]);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
