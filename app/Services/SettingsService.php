<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;

/**
 * Database-backed settings repository with graceful fallback to config/defaults.php.
 */
final class SettingsService
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $data = [];
        if (Database::isConnected()) {
            try {
                $rows = Database::fetchAll('SELECT setting_key, setting_value FROM `' . Database::table('site_settings') . '`');
                foreach ($rows as $row) {
                    $data[$row['setting_key']] = $row['setting_value'];
                }
            } catch (\Throwable) {
            }
        }
        return self::$cache = $data;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }
        return $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        $val = is_array($value) ? json_encode($value, JSON_UNESCAPED_SLASHES) : (string)$value;
        Database::query(
            'INSERT INTO `' . Database::table('site_settings') . '` (setting_key, setting_value, setting_group)
             VALUES (:k, :v, :g)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)',
            ['k' => $key, 'v' => $val, 'g' => $group]
        );
        self::$cache = null;
    }

    public static function site(string $key, string $fallback = ''): string
    {
        $defaults = Config::get('defaults.site', []);
        return (string)self::get('site.' . $key, $defaults[$key] ?? $fallback);
    }

    public static function feature(string $key): bool
    {
        $defaults = Config::get('defaults.features', []);
        $val = self::get('feature.' . $key, $defaults[$key] ?? 0);
        return (int)$val === 1 || $val === true || $val === '1';
    }

    public static function design(): array
    {
        $defaults = Config::get('defaults.design', []);
        $stored = self::get('design.tokens');
        if ($stored) {
            $decoded = json_decode((string)$stored, true);
            if (is_array($decoded)) {
                return array_merge($defaults, $decoded);
            }
        }
        return $defaults;
    }

    public static function player(): array
    {
        $defaults = Config::get('defaults.player', []);
        $stored = self::get('player.config');
        if ($stored) {
            $decoded = json_decode((string)$stored, true);
            if (is_array($decoded)) {
                return array_merge($defaults, $decoded);
            }
        }
        return $defaults;
    }

    public static function deviceLayout(): array
    {
        $defaults = Config::get('defaults.device_layout', []);
        $stored = self::get('layout.devices');
        if ($stored) {
            $decoded = json_decode((string)$stored, true);
            if (is_array($decoded)) {
                return array_replace_recursive($defaults, $decoded);
            }
        }
        return $defaults;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
