<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Config;
use App\Core\Request;

final class Headers
{
    public static function apply(bool $isAdmin = false): void
    {
        if (headers_sent()) {
            return;
        }
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');
        header('X-XSS-Protection: 0');

        if (Request::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if ($isAdmin) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('X-Robots-Tag: noindex, nofollow, noarchive');
        }

        $csp = Config::get('security.csp', []);
        if (is_array($csp) && $csp) {
            header('Content-Security-Policy: ' . implode('; ', $csp));
        }
    }
}
