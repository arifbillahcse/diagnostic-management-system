<?php

declare(strict_types=1);

namespace App\Core\Setup\Actions;

use App\Core\Setup\EnvFile;
use App\Core\Setup\InstallState;
use App\Core\Tenancy\Clinic;
use App\Core\Tenancy\ClinicDomain;
use App\Core\Tenancy\ClinicProvisioner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * The installation itself, in one place: use the control database, build its
 * tables, make the first clinic with its owner (the same code as the
 * clinic:create command), and only then write the .env file and lock the
 * installer. If anything fails before that, no .env is written and the
 * installer stays open, so the person can correct the details and try again.
 */
final class RunInstall
{
    public function __construct(private readonly InstallState $state) {}

    /**
     * @param  array<string, string>  $in  the details typed in the installer
     * @return array{backup_passphrase: string, domain: string}
     */
    public function handle(array $in, string $appUrl): array
    {
        if ($this->state->completed()) {
            throw new RuntimeException('This copy is already installed.');
        }

        @set_time_limit(300);

        // Work out everything that goes into .env first: a problem there must stop
        // the install before any database is touched.
        $passphrase = Str::random(32);
        $settings = $this->settings($in, $appUrl, $passphrase);
        EnvFile::fromConfig()->assertWritable($settings);

        $this->state->markInProgress();
        $this->useControlDatabase($in);

        $output = new BufferedOutput;

        if (Artisan::call('migrate', ['--force' => true], $output) !== 0) {
            throw new RuntimeException('The database tables could not be built: '.mb_substr(trim($output->fetch()), -300));
        }

        // A clinic left by an earlier try that stopped after making it is used as it is.
        $madeEarlier = Clinic::count() === 1 && ClinicDomain::where('domain', ClinicDomain::normalize($in['domain']))->exists();

        if (! $madeEarlier) {
            app(ClinicProvisioner::class)->provision(
                $in['clinic_name'],
                $in['domain'],
                $in['owner_name'],
                $in['owner_email'],
                $in['owner_password'],
                null,
                $this->blankToNull($in['clinic_db'] ?? null),
                $this->blankToNull($in['clinic_db_user'] ?? null),
                $this->blankToNull($in['clinic_db_password'] ?? null),
            );
        }

        EnvFile::fromConfig()->write($settings);

        $this->state->markCompleted();

        return ['backup_passphrase' => $passphrase, 'domain' => $in['domain']];
    }

    /**
     * @param  array<string, string|null>  $in
     * @return array<string, string>
     */
    private function settings(array $in, string $appUrl, string $passphrase): array
    {
        return [
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => $appUrl,
            'APP_KEY' => $this->state->key(),
            'DB_HOST' => (string) ($in['db_host'] ?? ''),
            'DB_PORT' => (string) ($in['db_port'] ?? ''),
            'DB_DATABASE' => (string) ($in['db_name'] ?? ''),
            'DB_USERNAME' => (string) ($in['db_user'] ?? ''),
            'DB_PASSWORD' => (string) ($in['db_password'] ?? ''),
            'SESSION_SECURE_COOKIE' => str_starts_with($appUrl, 'https://') ? 'true' : 'false',
            'DMS_PORTAL_UPDATES' => 'false',
            'BACKUP_PATH' => storage_path('app/backups'),
            'BACKUP_PASSPHRASE' => $passphrase,
        ];
    }

    /** @param array<string, string> $in */
    private function useControlDatabase(array $in): void
    {
        config([
            'database.connections.control.host' => (string) ($in['db_host'] ?? ''),
            'database.connections.control.port' => (string) ($in['db_port'] ?? ''),
            'database.connections.control.database' => (string) ($in['db_name'] ?? ''),
            'database.connections.control.username' => (string) ($in['db_user'] ?? ''),
            'database.connections.control.password' => (string) ($in['db_password'] ?? ''),
        ]);

        DB::purge('control');
    }

    private function blankToNull(?string $value): ?string
    {
        return filled($value) ? $value : null;
    }
}
