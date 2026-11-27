<?php
declare(strict_types=1);
namespace App\Core;

/** Small file-backed login throttle; use a shared cache store when running multiple app servers. */
final class LoginThrottle
{
    private const MAX_FAILURES = 5;
    private const WINDOW_SECONDS = 900;

    private static function path(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return BASE_PATH . '/storage/cache/login-' . hash_hmac('sha256', $ip, (string)($_ENV['APP_KEY'] ?? BASE_PATH)) . '.json';
    }

    private static function update(callable $callback): mixed
    {
        $dir = BASE_PATH . '/storage/cache';
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) return null;
        $handle = fopen(self::path(), 'c+');
        if (!$handle) return null;
        try {
            if (!flock($handle, LOCK_EX)) return null;
            $contents = stream_get_contents($handle);
            $data = is_string($contents) ? json_decode($contents, true) : null;
            $state = is_array($data) ? $data : ['count' => 0, 'started' => 0, 'until' => 0];
            $result = $callback($state);
            rewind($handle); ftruncate($handle, 0);
            fwrite($handle, json_encode($state, JSON_THROW_ON_ERROR)); fflush($handle);
            flock($handle, LOCK_UN);
            return $result;
        } finally { fclose($handle); }
    }

    public static function allowed(): bool
    {
        return (bool)(self::update(static function (array &$state): bool {
            if ((int)$state['until'] > time()) return false;
            if ((int)($state['started'] ?? 0) + self::WINDOW_SECONDS <= time()) $state = ['count' => 0, 'started' => 0, 'until' => 0];
            return true;
        }) ?? true);
    }

    public static function failed(): void
    {
        self::update(static function (array &$state): void {
            if ((int)($state['started'] ?? 0) + self::WINDOW_SECONDS <= time()) $state = ['count' => 0, 'started' => time(), 'until' => 0];
            if ((int)$state['started'] === 0) $state['started'] = time();
            $state['count'] = (int)$state['count'] + 1;
            if ($state['count'] >= self::MAX_FAILURES) $state['until'] = time() + self::WINDOW_SECONDS;
        });
    }

    public static function clear(): void
    {
        self::update(static function (array &$state): void { $state = ['count' => 0, 'started' => 0, 'until' => 0]; });
    }
}
