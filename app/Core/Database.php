<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

final class Database
{
    private static ?PDO $pdo = null;
    private static string $prefix = 'ff_';

    public static function connect(?array $override = null): PDO
    {
        if (self::$pdo !== null && $override === null) {
            return self::$pdo;
        }

        $cfg = $override ?? [
            'driver' => Config::get('database.driver', 'mysql'),
            'host' => Config::get('database.host', '127.0.0.1'),
            'port' => Config::get('database.port', 3306),
            'database' => Config::get('database.database', ''),
            'username' => Config::get('database.username', ''),
            'password' => Config::get('database.password', ''),
            'charset' => Config::get('database.charset', 'utf8mb4'),
            'prefix' => Config::get('database.prefix', 'ff_'),
            'options' => Config::get('database.options', []),
        ];

        self::$prefix = (string)($cfg['prefix'] ?? 'ff_');

        if (($cfg['driver'] ?? 'mysql') === 'sqlite') {
            $dsn = 'sqlite:' . $cfg['database'];
            $pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } else {
            $host = (string)($cfg['host'] ?? '127.0.0.1');
            $port = (int)($cfg['port'] ?? 3306);
            $db = (string)($cfg['database'] ?? '');
            $charset = (string)($cfg['charset'] ?? 'utf8mb4');
            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
            $options = $cfg['options'] ?? [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, (string)$cfg['username'], (string)$cfg['password'], $options);
        }

        if ($override === null) {
            self::$pdo = $pdo;
        }
        return $pdo;
    }

    public static function setConnection(PDO $pdo, string $prefix = 'ff_'): void
    {
        self::$pdo = $pdo;
        self::$prefix = $prefix;
    }

    public static function isConnected(): bool
    {
        return self::$pdo !== null;
    }

    public static function prefix(): string
    {
        return self::$prefix;
    }

    public static function table(string $name): string
    {
        return self::$prefix . $name;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetchColumn(string $sql, array $params = []): mixed
    {
        return self::query($sql, $params)->fetchColumn();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $placeholders = array_map(fn($c) => ':' . $c, $cols);
        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            self::table($table),
            implode('`, `', $cols),
            implode(', ', $placeholders)
        );
        self::query($sql, $data);
        return (int)self::connect()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        $params = [];
        foreach ($data as $k => $v) {
            $p = 'set_' . $k;
            $sets[] = "`{$k}` = :{$p}";
            $params[$p] = $v;
        }
        $sql = sprintf('UPDATE `%s` SET %s WHERE %s', self::table($table), implode(', ', $sets), $where);
        $stmt = self::query($sql, array_merge($params, $whereParams));
        return $stmt->rowCount();
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        $sql = sprintf('DELETE FROM `%s` WHERE %s', self::table($table), $where);
        return self::query($sql, $params)->rowCount();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connect();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function testConnection(string $host, string $db, string $user, string $pass, int $port = 3306): array
    {
        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            return [
                'ok' => true,
                'version' => $version,
                'existing_tables' => $tables,
                'error' => null,
            ];
        } catch (PDOException $e) {
            return [
                'ok' => false,
                'version' => null,
                'existing_tables' => [],
                'error' => $e->getMessage(),
            ];
        }
    }
}
