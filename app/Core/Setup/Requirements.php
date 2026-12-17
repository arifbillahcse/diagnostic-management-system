<?php

declare(strict_types=1);

namespace App\Core\Setup;

/** What this server must have before the software can run, as a list the installer shows. */
final class Requirements
{
    private const EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'iconv', 'intl', 'json', 'libxml', 'mbstring', 'openssl', 'pcre', 'phar', 'session', 'tokenizer', 'xml', 'xmlreader', 'xmlwriter', 'zip'];

    /** @return list<array{label: string, ok: bool, fix: string}> */
    public function checks(): array
    {
        $checks = [[
            'label' => 'PHP 8.3 or newer (this server runs '.PHP_VERSION.')',
            'ok' => PHP_VERSION_ID >= 80300,
            'fix' => 'In cPanel, open MultiPHP Manager and choose PHP 8.3 or newer for this domain.',
        ]];

        $extensions = self::EXTENSIONS;

        if (config('database.connections.control.driver') !== 'sqlite') {
            $extensions[] = 'pdo_mysql';
        }

        foreach ($extensions as $extension) {
            $checks[] = [
                'label' => "PHP extension: {$extension}",
                'ok' => extension_loaded($extension),
                'fix' => 'In cPanel, open Select PHP Version, then Extensions, and tick '.$extension.'. If there is no such page, ask the hosting company to enable it.',
            ];
        }

        $env = (string) config('dms.install.env');

        $checks[] = [
            'label' => 'The project folder can be written to (for the .env file)',
            'ok' => is_file($env) ? is_writable($env) : is_writable(dirname($env)),
            'fix' => 'In cPanel File Manager, set the permissions of the project folder to 755 (and make sure you own it).',
        ];

        foreach (['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $folder) {
            $checks[] = [
                'label' => "The {$folder} folder can be written to",
                'ok' => is_dir(base_path($folder)) && is_writable(base_path($folder)),
                'fix' => "In cPanel File Manager, set the permissions of {$folder} to 775 (including the files inside it).",
            ];
        }

        return $checks;
    }

    public function passes(): bool
    {
        foreach ($this->checks() as $check) {
            if (! $check['ok']) {
                return false;
            }
        }

        return true;
    }
}
