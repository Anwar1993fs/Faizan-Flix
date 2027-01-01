<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Config;

/**
 * Authenticated encryption helper using AES-256-GCM (via OpenSSL).
 */
final class Crypto
{
    public static function key(): string
    {
        $file = (string)Config::get('app.encryption_key_file', FF_ROOT . '/storage/sessions/.app_key');
        if (is_file($file)) {
            $raw = trim((string)file_get_contents($file));
            if (strlen($raw) === 64 && ctype_xdigit($raw)) {
                return hex2bin($raw);
            }
        }
        $key = random_bytes(32);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents($file, bin2hex($key), LOCK_EX);
        @chmod($file, 0600);
        return $key;
    }

    public static function encrypt(string $plaintext): string
    {
        $key = self::key();
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Encryption failed.');
        }
        return base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $encoded): ?string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 28) {
            return null;
        }
        $key = self::key();
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    public static function hashPassword(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 3,
                'threads' => 1,
            ]);
        }
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
