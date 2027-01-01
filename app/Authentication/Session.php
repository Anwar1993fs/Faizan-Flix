<?php
declare(strict_types=1);

namespace App\Authentication;

use App\Core\Config;
use App\Core\Request;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $savePath = FF_ROOT . '/storage/sessions';
        if (!is_dir($savePath)) {
            @mkdir($savePath, 0750, true);
        }
        if (is_writable($savePath)) {
            session_save_path($savePath);
        }
        $name = (string)Config::get('app.session_name', 'FF_SID');
        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => Request::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();

        // Inactivity expiry check
        $timeout = (int)Config::get('security.session_inactivity_timeout', 1800);
        if (isset($_SESSION['_last_activity']) && (time() - (int)$_SESSION['_last_activity']) > $timeout) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
        }
    }
}
