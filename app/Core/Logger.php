<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    private static string $logDir = '';

    public static function init(string $logDir): void
    {
        self::$logDir = rtrim($logDir, '/\\');
        if (!is_dir(self::$logDir)) {
            @mkdir(self::$logDir, 0750, true);
        }
    }

    public static function log(string $level, string $message, array $context = [], string $channel = 'app'): void
    {
        if (self::$logDir === '') {
            return;
        }
        // Redact sensitive keys
        $safeContext = self::redact($context);
        $channelSafe = preg_replace('/[^a-zA-Z0-9_-]/', '', $channel) ?: 'app';
        $file = self::$logDir . DIRECTORY_SEPARATOR . $channelSafe . '-' . date('Y-m-d') . '.log';
        $entry = sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            str_replace(["\r", "\n"], ' ', $message),
            $safeContext ? json_encode($safeContext, JSON_UNESCAPED_SLASHES) : ''
        );
        @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $message, array $context = [], string $channel = 'app'): void
    {
        self::log('info', $message, $context, $channel);
    }

    public static function warning(string $message, array $context = [], string $channel = 'app'): void
    {
        self::log('warning', $message, $context, $channel);
    }

    public static function error(string $message, array $context = [], string $channel = 'app'): void
    {
        self::log('error', $message, $context, $channel);
    }

    public static function security(string $message, array $context = []): void
    {
        self::log('security', $message, $context, 'security');
    }

    private static function redact(array $data): array
    {
        $sensitive = ['password', 'pass', 'secret', 'token', 'csrf', 'key', 'cookie', 'authorization', 'mfa_secret'];
        $out = [];
        foreach ($data as $k => $v) {
            $kl = strtolower((string)$k);
            $matched = false;
            foreach ($sensitive as $s) {
                if (str_contains($kl, $s)) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                $out[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $out[$k] = self::redact($v);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
