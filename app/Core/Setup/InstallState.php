<?php

declare(strict_types=1);

namespace App\Core\Setup;

use Illuminate\Support\Facades\File;

/**
 * Whether this copy of the software still has to be installed, kept in plain
 * files so it can be answered before any database exists.
 *
 * - installed: the lock file exists, or the copy was set up by hand
 *   (it already has an application key), as every copy was before the
 *   installer existed. Those are never sent to the installer.
 * - still to install: no application key and no lock file, or the installer
 *   was started and did not finish.
 */
final class InstallState
{
    public function completed(): bool
    {
        return is_file($this->path('lock'));
    }

    public function inProgress(): bool
    {
        return is_file($this->path('progress'));
    }

    /** True while the installer should be shown, and nothing else. */
    public function needed(): bool
    {
        if ($this->completed()) {
            return false;
        }

        return $this->inProgress() || blank(config('app.key'));
    }

    public function markInProgress(): void
    {
        $this->write('progress', ['started_at' => now()->toIso8601String()]);
    }

    public function markCompleted(): void
    {
        $this->write('lock', ['installed_at' => now()->toIso8601String()]);

        foreach (['progress', 'code', 'key', 'tries'] as $name) {
            @unlink($this->path($name));
        }
    }

    /**
     * The key the installer works with. It becomes the application key, so
     * everything the installer encrypts stays readable afterwards.
     */
    public function key(): string
    {
        $path = $this->path('key');

        if (! is_file($path)) {
            File::ensureDirectoryExists(dirname($path));
            file_put_contents($path, 'base64:'.base64_encode(random_bytes(32)));
            @chmod($path, 0600);
        }

        return trim((string) file_get_contents($path));
    }

    public function codeFile(): string
    {
        return $this->path('code');
    }

    /** True when the person proved they can write to the server's files. */
    public function codeMatches(string $given): bool
    {
        $path = $this->path('code');
        $expected = is_file($path) ? trim((string) file_get_contents($path)) : '';

        return strlen($expected) >= 8 && hash_equals($expected, trim($given));
    }

    /** Wrong tries are counted in a file too (not in the cache, which may be the database). */
    public function tooManyTries(string $who, int $max = 5, int $seconds = 600): bool
    {
        return count($this->recentTries($who, $seconds)) >= $max;
    }

    public function recordWrongTry(string $who): void
    {
        $all = $this->readTries();
        $all[$who] = [...$this->recentTries($who, 600), time()];
        $this->writeTries($all);
    }

    public function clearTries(string $who): void
    {
        $all = $this->readTries();
        unset($all[$who]);
        $this->writeTries($all);
    }

    /** @return list<int> */
    private function recentTries(string $who, int $seconds): array
    {
        return array_values(array_filter($this->readTries()[$who] ?? [], fn ($at): bool => is_int($at) && $at > time() - $seconds));
    }

    /** @return array<string, list<int>> */
    private function readTries(): array
    {
        $path = $this->path('tries');

        return is_file($path) ? (array) json_decode((string) file_get_contents($path), true) : [];
    }

    /** @param array<string, list<int>> $all */
    private function writeTries(array $all): void
    {
        File::ensureDirectoryExists(dirname($this->path('tries')));
        file_put_contents($this->path('tries'), json_encode($all), LOCK_EX);
    }

    public function codeExists(): bool
    {
        return strlen(is_file($this->path('code')) ? trim((string) file_get_contents($this->path('code'))) : '') >= 8;
    }

    private function path(string $name): string
    {
        return (string) config("dms.install.{$name}");
    }

    /** @param array<string, string> $data */
    private function write(string $name, array $data): void
    {
        File::ensureDirectoryExists(dirname($this->path($name)));
        file_put_contents($this->path($name), json_encode($data));
    }
}
