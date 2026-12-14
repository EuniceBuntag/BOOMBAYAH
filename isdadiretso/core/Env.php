<?php
/**
 * File: core/Env.php
 * Reads KEY=VALUE pairs from .env (or .env.example if .env does not exist yet).
 * Secrets (API keys, DB password) live only in .env, which is git-ignored.
 */
declare(strict_types=1);

final class Env
{
    private static array $values = [];

    public static function load(string $path, string $fallback): void
    {
        $file = is_file($path) ? $path : (is_file($fallback) ? $fallback : null);
        if ($file === null) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            self::$values[$key] = trim($value, "\"'");
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $env = getenv($key);
        if ($env !== false && $env !== '') {
            return $env;
        }
        $value = self::$values[$key] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        return $v === null ? $default : in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true);
    }
}
