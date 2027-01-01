<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Config;

final class Csrf
{
    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        $key = '_ff_csrf_token';
        $tsKey = '_ff_csrf_time';
        $lifetime = (int)Config::get('security.csrf_lifetime', 7200);
        if (empty($_SESSION[$key]) || (time() - (int)($_SESSION[$tsKey] ?? 0)) > $lifetime) {
            $_SESSION[$key] = bin2hex(random_bytes(32));
            $_SESSION[$tsKey] = time();
        }
        return (string)$_SESSION[$key];
    }

    public static function validate(?string $token = null): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $name = (string)Config::get('security.csrf_token_name', '_ff_csrf');
        $submitted = $token
            ?? ($_POST[$name] ?? null)
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        $stored = $_SESSION['_ff_csrf_token'] ?? '';
        if (!is_string($submitted) || $submitted === '' || !is_string($stored) || $stored === '') {
            return false;
        }
        return hash_equals($stored, $submitted);
    }

    public static function rotate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_ff_csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['_ff_csrf_time'] = time();
        }
    }
}
