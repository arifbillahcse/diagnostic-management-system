<?php

declare(strict_types=1);

namespace App\Core\Setup;

use InvalidArgumentException;
use RuntimeException;

/**
 * Writes settings into the .env file without disturbing the rest of it. The
 * first time there is no .env, it starts from .env.example. Values are always
 * written in double quotes with the special characters escaped, so passwords with
 * $ " ' # or spaces come back exactly.
 */
final class EnvFile
{
    public function __construct(
        private readonly string $path,
        private readonly string $template,
    ) {}

    public static function fromConfig(): self
    {
        return new self((string) config('dms.install.env'), (string) config('dms.install.env_example'));
    }

    /** @param array<string, string> $values */
    public function write(array $values): void
    {
        $text = match (true) {
            is_file($this->path) => (string) file_get_contents($this->path),
            is_file($this->template) => (string) file_get_contents($this->template),
            default => '',
        };

        foreach ($values as $key => $value) {
            if (! preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                throw new InvalidArgumentException("[{$key}] is not a valid setting name.");
            }

            $line = $key.'='.self::quote($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            $text = preg_match($pattern, $text)
                ? (string) preg_replace_callback($pattern, fn (): string => $line, $text)
                : rtrim($text, "\n")."\n".$line."\n";
        }

        // Write beside the file first, so a failure never leaves half a .env.
        $temporary = $this->path.'.tmp';

        if (@file_put_contents($temporary, $text) === false) {
            throw new RuntimeException('The .env file could not be written. Make the project folder writable and try again.');
        }

        @chmod($temporary, 0600);

        if (! @rename($temporary, $this->path)) {
            @unlink($temporary);

            throw new RuntimeException('The .env file could not be saved in the project folder.');
        }
    }

    /**
     * Checks that these values can be written and that the file can be, without
     * writing anything. Called before the installer touches a database.
     *
     * @param  array<string, string>  $values
     */
    public function assertWritable(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                throw new InvalidArgumentException("[{$key}] is not a valid setting name.");
            }

            self::quote($value);
        }

        $writable = is_file($this->path) ? is_writable($this->path) : is_writable(dirname($this->path));

        if (! $writable) {
            throw new RuntimeException('The .env file cannot be written. Make the project folder writable and try again.');
        }
    }

    public static function quote(string $value): string
    {
        if (preg_match('/[\r\n\0]/', $value)) {
            throw new InvalidArgumentException('A setting cannot contain a line break.');
        }

        // Double quotes, with \ " and $ escaped: every character comes back exactly as typed.
        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}
