<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;

final class SecurityCenterService
{
    public static function diagnostics(): array
    {
        $https = Request::isHttps();
        $requiredExts = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl', 'curl', 'fileinfo'];
        $loadedExts = [];
        foreach ($requiredExts as $ext) {
            $loadedExts[$ext] = extension_loaded($ext);
        }
        $checks = [
            ['label' => 'PHP Version (>= 8.2)', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'value' => PHP_VERSION],
            ['label' => 'HTTPS / TLS Active', 'ok' => $https, 'value' => $https ? 'Active' : 'HTTP (Local/Unencrypted)'],
            ['label' => 'Installer Locked', 'ok' => InstallerService::isInstalled(), 'value' => InstallerService::isInstalled() ? 'Locked' : 'Unlocked'],
            ['label' => 'Config Directory Protected (.htaccess)', 'ok' => is_file(FF_ROOT . '/config/.htaccess'), 'value' => is_file(FF_ROOT . '/config/.htaccess') ? 'Present' : 'Missing'],
            ['label' => 'Storage Directory Protected (.htaccess)', 'ok' => is_file(FF_ROOT . '/storage/.htaccess'), 'value' => is_file(FF_ROOT . '/storage/.htaccess') ? 'Present' : 'Missing'],
            ['label' => 'Uploads Script Execution Disabled', 'ok' => is_file(FF_ROOT . '/uploads/.htaccess'), 'value' => is_file(FF_ROOT . '/uploads/.htaccess') ? 'Present' : 'Missing'],
            ['label' => 'Display Errors Off (Production)', 'ok' => !ini_get('display_errors'), 'value' => ini_get('display_errors') ? 'On' : 'Off'],
            ['label' => 'OpenSSL Available', 'ok' => extension_loaded('openssl'), 'value' => defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'Unavailable'],
            ['label' => 'Argon2id Support', 'ok' => defined('PASSWORD_ARGON2ID'), 'value' => defined('PASSWORD_ARGON2ID') ? 'Available' : 'Fallback (Bcrypt)'],
            ['label' => 'ZipArchive Extension', 'ok' => class_exists('ZipArchive'), 'value' => class_exists('ZipArchive') ? 'Available' : 'Not Enabled in php.ini'],
            ['label' => 'GD Image Extension', 'ok' => extension_loaded('gd'), 'value' => extension_loaded('gd') ? 'Available' : 'Not Enabled in php.ini'],
        ];
        return ['checks' => $checks, 'extensions' => $loadedExts];
    }

    public static function recentEvents(int $limit = 30): array
    {
        if (!Database::isConnected()) return [];
        return Database::fetchAll('SELECT * FROM `' . Database::table('security_events') . "` ORDER BY id DESC LIMIT {$limit}");
    }

    public static function activeSessions(): array
    {
        if (!Database::isConnected()) return [];
        return Database::fetchAll(
            'SELECT s.id, s.ip_address, s.user_agent, s.is_remembered, s.created_at, s.expires_at, a.username
             FROM `' . Database::table('admin_sessions') . '` s
             INNER JOIN `' . Database::table('admins') . '` a ON a.id = s.admin_id
             WHERE s.revoked_at IS NULL AND s.expires_at > :now
             ORDER BY s.id DESC LIMIT 50',
            ['now' => date('Y-m-d H:i:s')]
        );
    }
}
