<?php

namespace App\Core;

/** Membaca file .env sederhana (KEY=VALUE). */
final class Env
{
    private static array $values = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            throw new \RuntimeException('.env tidak ditemukan. Salin .env.example menjadi .env');
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            self::$values[trim($key)] = trim($value);
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$values[$key] ?? $default;
        return match ($value) {
            'true' => true,
            'false' => false,
            default => $value,
        };
    }
}
