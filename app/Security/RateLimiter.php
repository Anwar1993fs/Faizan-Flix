<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Database;

final class RateLimiter
{
    /**
     * File-based rate limiter (works even before DB is configured or during auth).
     */
    public static function check(string $bucket, int $maxAttempts, int $windowSeconds): bool
    {
        $file = self::bucketFile($bucket);
        $now = time();
        $events = self::readEvents($file, $now, $windowSeconds);
        return count($events) < $maxAttempts;
    }

    public static function hit(string $bucket, int $windowSeconds = 3600): int
    {
        $file = self::bucketFile($bucket);
        $now = time();
        $events = self::readEvents($file, $now, $windowSeconds);
        $events[] = $now;
        @file_put_contents($file, json_encode($events), LOCK_EX);
        return count($events);
    }

    public static function clear(string $bucket): void
    {
        $file = self::bucketFile($bucket);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public static function remainingLockout(string $bucket, int $maxAttempts, int $windowSeconds): int
    {
        $file = self::bucketFile($bucket);
        $now = time();
        $events = self::readEvents($file, $now, $windowSeconds);
        if (count($events) < $maxAttempts) {
            return 0;
        }
        $oldest = (int)min($events);
        return max(0, ($oldest + $windowSeconds) - $now);
    }

    private static function bucketFile(string $bucket): string
    {
        $dir = FF_ROOT . '/storage/cache/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir . '/' . hash('sha256', $bucket) . '.json';
    }

    private static function readEvents(string $file, int $now, int $window): array
    {
        if (!is_file($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        $data = $raw ? json_decode($raw, true) : [];
        if (!is_array($data)) {
            return [];
        }
        return array_values(array_filter($data, fn($t) => is_int($t) && ($now - $t) < $window));
    }

    public static function isIpBlocked(string $ip): bool
    {
        if (!Database::isConnected()) {
            return false;
        }
        try {
            $row = Database::fetch(
                'SELECT id FROM `' . Database::table('blocked_ips') . '` WHERE ip_address = :ip AND (expires_at IS NULL OR expires_at > :now) LIMIT 1',
                ['ip' => $ip, 'now' => date('Y-m-d H:i:s')]
            );
            return $row !== null;
        } catch (\Throwable) {
            return false;
        }
    }
}
