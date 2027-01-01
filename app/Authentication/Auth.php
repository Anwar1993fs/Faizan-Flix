<?php
declare(strict_types=1);

namespace App\Authentication;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Security\Crypto;
use App\Security\Csrf;
use App\Security\RateLimiter;

final class Auth
{
    public static function check(): bool
    {
        if (empty($_SESSION['ff_admin_id']) || empty($_SESSION['ff_admin_token'])) {
            return self::attemptRememberMe();
        }
        if (!Database::isConnected()) {
            return false;
        }
        $tokenHash = hash('sha256', (string)$_SESSION['ff_admin_token']);
        $session = Database::fetch(
            'SELECT s.id, s.admin_id, s.expires_at, a.username, a.display_name, a.email, a.role, a.is_active
             FROM `' . Database::table('admin_sessions') . '` s
             INNER JOIN `' . Database::table('admins') . '` a ON a.id = s.admin_id
             WHERE s.token_hash = :hash AND s.revoked_at IS NULL AND s.expires_at > :now AND a.is_active = 1
             LIMIT 1',
            ['hash' => $tokenHash, 'now' => date('Y-m-d H:i:s')]
        );
        if (!$session) {
            self::logout();
            return false;
        }
        $_SESSION['ff_admin_user'] = [
            'id' => (int)$session['admin_id'],
            'username' => $session['username'],
            'display_name' => $session['display_name'] ?: $session['username'],
            'email' => $session['email'],
            'role' => $session['role'],
        ];
        return true;
    }

    public static function user(): ?array
    {
        return $_SESSION['ff_admin_user'] ?? null;
    }

    public static function id(): int
    {
        return (int)($_SESSION['ff_admin_id'] ?? 0);
    }

    public static function attempt(string $username, string $password, bool $remember = false): array
    {
        $ip = Request::ip();
        $maxAttempts = (int)Config::get('security.login_max_attempts', 5);
        $lockout = (int)Config::get('security.login_lockout_seconds', 900);
        $bucket = 'admin_login:' . $ip . ':' . strtolower($username);

        if (!RateLimiter::check($bucket, $maxAttempts, $lockout)) {
            $wait = RateLimiter::remainingLockout($bucket, $maxAttempts, $lockout);
            self::recordAttempt($username, $ip, false, 'rate_limited');
            Logger::security('Admin login rate limited', ['username' => $username, 'ip' => $ip]);
            return ['ok' => false, 'error' => "Too many failed attempts. Please wait {$wait} seconds."];
        }

        $admin = Database::fetch(
            'SELECT * FROM `' . Database::table('admins') . '` WHERE username = :u AND is_active = 1 LIMIT 1',
            ['u' => $username]
        );

        if (!$admin || !Crypto::verifyPassword($password, (string)$admin['password_hash'])) {
            RateLimiter::hit($bucket, $lockout);
            self::recordAttempt($username, $ip, false, 'invalid_credentials');
            Logger::security('Failed admin login attempt', ['username' => $username, 'ip' => $ip]);
            return ['ok' => false, 'error' => 'Invalid username or password.'];
        }

        // Check MFA
        $mfa = Database::fetch(
            'SELECT * FROM `' . Database::table('admin_mfa') . '` WHERE admin_id = :id AND is_enabled = 1 LIMIT 1',
            ['id' => (int)$admin['id']]
        );
        if ($mfa) {
            $_SESSION['ff_mfa_pending'] = [
                'admin_id' => (int)$admin['id'],
                'remember' => $remember,
                'expires' => time() + 300,
            ];
            return ['ok' => true, 'mfa_required' => true];
        }

        RateLimiter::clear($bucket);
        self::createSession($admin, $remember);
        self::recordAttempt($username, $ip, true, 'success');
        return ['ok' => true, 'mfa_required' => false];
    }

    public static function verifyMfa(string $code): array
    {
        $pending = $_SESSION['ff_mfa_pending'] ?? null;
        if (!$pending || ($pending['expires'] ?? 0) < time()) {
            unset($_SESSION['ff_mfa_pending']);
            return ['ok' => false, 'error' => 'MFA challenge expired. Please log in again.'];
        }
        $adminId = (int)$pending['admin_id'];
        $mfa = Database::fetch(
            'SELECT * FROM `' . Database::table('admin_mfa') . '` WHERE admin_id = :id AND is_enabled = 1 LIMIT 1',
            ['id' => $adminId]
        );
        if (!$mfa) {
            return ['ok' => false, 'error' => 'MFA configuration not found.'];
        }
        $secret = Crypto::decrypt((string)$mfa['secret_encrypted']) ?? '';
        $valid = Totp::verify($secret, $code);

        if (!$valid) {
            // Check one-time recovery codes
            $normalized = strtoupper(trim($code));
            $recovery = Database::fetch(
                'SELECT id, code_hash FROM `' . Database::table('admin_recovery_codes') . '` WHERE admin_id = :id AND used_at IS NULL',
                ['id' => $adminId]
            );
            $codes = Database::fetchAll(
                'SELECT id, code_hash FROM `' . Database::table('admin_recovery_codes') . '` WHERE admin_id = :id AND used_at IS NULL',
                ['id' => $adminId]
            );
            foreach ($codes as $rc) {
                if (Crypto::verifyPassword($normalized, (string)$rc['code_hash'])) {
                    Database::update('admin_recovery_codes', ['used_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int)$rc['id']]);
                    $valid = true;
                    break;
                }
            }
        }

        if (!$valid) {
            Logger::security('Invalid MFA code', ['admin_id' => $adminId, 'ip' => Request::ip()]);
            return ['ok' => false, 'error' => 'Invalid authenticator or recovery code.'];
        }

        $admin = Database::fetch('SELECT * FROM `' . Database::table('admins') . '` WHERE id = :id LIMIT 1', ['id' => $adminId]);
        $remember = !empty($pending['remember']);
        unset($_SESSION['ff_mfa_pending']);
        self::createSession($admin, $remember);
        return ['ok' => true];
    }

    private static function createSession(array $admin, bool $remember): void
    {
        Session::regenerate();
        Csrf::rotate();
        $token = bin2hex(random_bytes(32));
        $lifetime = $remember
            ? ((int)Config::get('security.remember_me_days', 14) * 86400)
            : (int)Config::get('security.session_lifetime', 3600);
        $expiresAt = date('Y-m-d H:i:s', time() + $lifetime);

        Database::insert('admin_sessions', [
            'admin_id' => (int)$admin['id'],
            'token_hash' => hash('sha256', $token),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'is_remembered' => $remember ? 1 : 0,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Database::update('admins', ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => Request::ip()], 'id = :id', ['id' => (int)$admin['id']]);

        $_SESSION['ff_admin_id'] = (int)$admin['id'];
        $_SESSION['ff_admin_token'] = $token;
        $_SESSION['ff_admin_user'] = [
            'id' => (int)$admin['id'],
            'username' => $admin['username'],
            'display_name' => $admin['display_name'] ?: $admin['username'],
            'email' => $admin['email'],
            'role' => $admin['role'],
        ];

        if ($remember) {
            setcookie('ff_remember', $token, [
                'expires' => time() + $lifetime,
                'path' => '/',
                'secure' => Request::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    private static function attemptRememberMe(): bool
    {
        $cookie = $_COOKIE['ff_remember'] ?? '';
        if (!is_string($cookie) || strlen($cookie) < 32 || !Database::isConnected()) {
            return false;
        }
        $hash = hash('sha256', $cookie);
        $session = Database::fetch(
            'SELECT s.id, s.admin_id, a.username, a.display_name, a.email, a.role
             FROM `' . Database::table('admin_sessions') . '` s
             INNER JOIN `' . Database::table('admins') . '` a ON a.id = s.admin_id
             WHERE s.token_hash = :hash AND s.is_remembered = 1 AND s.revoked_at IS NULL AND s.expires_at > :now AND a.is_active = 1
             LIMIT 1',
            ['hash' => $hash, 'now' => date('Y-m-d H:i:s')]
        );
        if (!$session) {
            return false;
        }
        // Rotate token on remember-me usage
        $newToken = bin2hex(random_bytes(32));
        $lifetime = (int)Config::get('security.remember_me_days', 14) * 86400;
        Database::update('admin_sessions', [
            'token_hash' => hash('sha256', $newToken),
            'expires_at' => date('Y-m-d H:i:s', time() + $lifetime),
        ], 'id = :id', ['id' => (int)$session['id']]);
        Session::regenerate();
        $_SESSION['ff_admin_id'] = (int)$session['admin_id'];
        $_SESSION['ff_admin_token'] = $newToken;
        $_SESSION['ff_admin_user'] = [
            'id' => (int)$session['admin_id'],
            'username' => $session['username'],
            'display_name' => $session['display_name'] ?: $session['username'],
            'email' => $session['email'],
            'role' => $session['role'],
        ];
        setcookie('ff_remember', $newToken, [
            'expires' => time() + $lifetime,
            'path' => '/',
            'secure' => Request::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        return true;
    }

    public static function logout(bool $allDevices = false): void
    {
        if (Database::isConnected()) {
            if ($allDevices && !empty($_SESSION['ff_admin_id'])) {
                Database::update(
                    'admin_sessions',
                    ['revoked_at' => date('Y-m-d H:i:s')],
                    'admin_id = :id AND revoked_at IS NULL',
                    ['id' => (int)$_SESSION['ff_admin_id']]
                );
            } elseif (!empty($_SESSION['ff_admin_token'])) {
                Database::update(
                    'admin_sessions',
                    ['revoked_at' => date('Y-m-d H:i:s')],
                    'token_hash = :hash',
                    ['hash' => hash('sha256', (string)$_SESSION['ff_admin_token'])]
                );
            }
        }
        setcookie('ff_remember', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        Session::destroy();
    }

    public static function audit(string $action, string $entity = '', ?int $entityId = null, array $meta = []): void
    {
        if (!Database::isConnected()) {
            return;
        }
        try {
            Database::insert('audit_logs', [
                'admin_id' => self::id() ?: null,
                'action' => substr($action, 0, 120),
                'entity_type' => substr($entity, 0, 60),
                'entity_id' => $entityId,
                'ip_address' => Request::ip(),
                'meta_json' => json_encode($meta, JSON_UNESCAPED_SLASHES),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Do not break request flow if audit logging fails
        }
    }

    private static function recordAttempt(string $username, string $ip, bool $success, string $reason): void
    {
        if (!Database::isConnected()) {
            return;
        }
        try {
            Database::insert('login_attempts', [
                'username' => substr($username, 0, 120),
                'ip_address' => $ip,
                'success' => $success ? 1 : 0,
                'reason' => substr($reason, 0, 60),
                'user_agent' => Request::userAgent(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }
}
