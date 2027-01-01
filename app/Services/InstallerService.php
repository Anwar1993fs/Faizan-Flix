<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Security\Crypto;
use PDO;

final class InstallerService
{
    public static function lockFile(): string
    {
        return FF_ROOT . '/storage/sessions/.installed.lock';
    }

    public static function isInstalled(): bool
    {
        return is_file(self::lockFile()) && (bool)Config::get('app.installed', false);
    }

    public static function requirements(): array
    {
        $phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
        $exts = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl', 'curl', 'fileinfo'];
        $missing = [];
        foreach ($exts as $ext) {
            if (!extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }
        $dirs = [
            'config',
            'storage/cache',
            'storage/logs',
            'storage/backups',
            'storage/sessions',
            'storage/imports',
            'storage/temporary',
            'uploads',
        ];
        $unwritable = [];
        foreach ($dirs as $d) {
            $full = FF_ROOT . '/' . $d;
            if (!is_dir($full)) {
                @mkdir($full, 0750, true);
            }
            if (!is_writable($full)) {
                $unwritable[] = $d;
            }
        }
        return [
            'php_version' => PHP_VERSION,
            'php_ok' => $phpOk,
            'missing_extensions' => $missing,
            'unwritable_dirs' => $unwritable,
            'all_ok' => $phpOk && empty($missing) && empty($unwritable),
        ];
    }

    public static function install(array $dbCfg, string $siteName, string $siteUrl, string $adminUser, string $adminPass): array
    {
        if (self::isInstalled()) {
            return ['ok' => false, 'error' => 'Faizan Flix is already installed and permanently locked.'];
        }
        $req = self::requirements();
        if (!$req['all_ok']) {
            return ['ok' => false, 'error' => 'Server requirements are not met. Please check PHP version, extensions and folder permissions.'];
        }
        if (strlen($adminPass) < 10) {
            return ['ok' => false, 'error' => 'Admin password must be at least 10 characters long.'];
        }

        $host = trim($dbCfg['host']);
        $port = (int)($dbCfg['port'] ?? 3306);
        $dbName = trim($dbCfg['database']);
        $dbUser = trim($dbCfg['username']);
        $dbPass = (string)($dbCfg['password'] ?? '');
        $prefix = 'ff_';

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            // Run schema SQL
            $schemaFile = FF_ROOT . '/database/schema.sql';
            if (!is_file($schemaFile)) {
                return ['ok' => false, 'error' => 'database/schema.sql is missing.'];
            }
            $sql = str_replace('{{PREFIX}}', $prefix, (string)file_get_contents($schemaFile));
            $statements = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sql) ?: []));
            foreach ($statements as $stmt) {
                if ($stmt === '' || str_starts_with($stmt, '--')) {
                    continue;
                }
                $pdo->exec($stmt);
            }

            Database::setConnection($pdo, $prefix);

            // Seed essential defaults (NO demo movies/users/stats)
            $pdo->prepare("INSERT IGNORE INTO `{$prefix}admins` (username, display_name, password_hash, role, is_active) VALUES (?, ?, ?, 'super_admin', 1)")
                ->execute([$adminUser, $adminUser, Crypto::hashPassword($adminPass)]);

            $defaults = Config::get('defaults', []);
            $siteDefaults = $defaults['site'] ?? [];
            $siteDefaults['site_name'] = $siteName ?: 'Faizan Flix';
            $setStmt = $pdo->prepare("INSERT INTO `{$prefix}site_settings` (setting_key, setting_value, setting_group) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ($siteDefaults as $k => $v) {
                $setStmt->execute(['site.' . $k, (string)$v, 'site']);
            }
            foreach (($defaults['features'] ?? []) as $k => $v) {
                $setStmt->execute(['feature.' . $k, (string)(int)$v, 'features']);
            }
            $setStmt->execute(['design.tokens', json_encode($defaults['design'] ?? []), 'design']);
            $setStmt->execute(['layout.devices', json_encode($defaults['device_layout'] ?? []), 'layout']);
            $setStmt->execute(['player.config', json_encode($defaults['player'] ?? []), 'player']);

            // Default homepage sections
            $secStmt = $pdo->prepare("INSERT IGNORE INTO `{$prefix}homepage_sections` (section_key, title, icon, section_type, desktop_count, mobile_count, sort_order, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach (($defaults['homepage_sections'] ?? []) as $s) {
                $secStmt->execute([$s['key'], $s['title'], $s['icon'], $s['section_type'], $s['desktop_count'], $s['mobile_count'], $s['sort_order'], $s['is_visible']]);
            }

            // Run versioned migrations (ensures fresh installs match upgraded schemas)
            $migFiles = glob(FF_ROOT . '/database/migrations/*.sql') ?: [];
            sort($migFiles);
            $migStmt = $pdo->prepare("INSERT IGNORE INTO `{$prefix}database_migrations` (migration) VALUES (?)");
            $migStmt->execute(['0001_initial_schema']);
            foreach ($migFiles as $mf) {
                $migSql = str_replace('{{PREFIX}}', $prefix, (string)file_get_contents($mf));
                $migStmts = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $migSql) ?: []));
                foreach ($migStmts as $ms) {
                    if ($ms === '' || str_starts_with($ms, '--')) continue;
                    $pdo->exec($ms);
                }
                $migStmt->execute([basename($mf, '.sql')]);
            }

            // Write database.php
            $dbConfigPhp = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export([
                'driver' => 'mysql',
                'host' => $host,
                'port' => $port,
                'database' => $dbName,
                'username' => $dbUser,
                'password' => $dbPass,
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => $prefix,
                'options' => [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ],
            ], true) . ";\n";
            file_put_contents(FF_ROOT . '/config/database.php', $dbConfigPhp, LOCK_EX);

            // Update app.php installed flag and URL
            $appCfg = Config::get('app', []);
            $appCfg['name'] = $siteName ?: 'Faizan Flix';
            $appCfg['url'] = rtrim($siteUrl, '/');
            $appCfg['installed'] = true;
            $appCfg['debug'] = false;
            $appConfigPhp = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($appCfg, true) . ";\n";
            file_put_contents(FF_ROOT . '/config/app.php', $appConfigPhp, LOCK_EX);

            // Generate app encryption key & permanent lock file
            Crypto::key();
            file_put_contents(self::lockFile(), date('c') . "\n", LOCK_EX);
            @chmod(self::lockFile(), 0600);

            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
