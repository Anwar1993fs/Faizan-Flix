<?php
declare(strict_types=1);

namespace App\Services;

use App\Authentication\Auth;
use App\Core\Database;

final class BackupService
{
    public static function dir(): string
    {
        $d = FF_ROOT . '/storage/backups';
        if (!is_dir($d)) {
            @mkdir($d, 0750, true);
        }
        return $d;
    }

    public static function createDatabaseBackup(): array
    {
        if (!Database::isConnected()) {
            return ['ok' => false, 'error' => 'Database is not connected.'];
        }
        $pdo = Database::connect();
        $prefix = Database::prefix();
        $tables = $pdo->query("SHOW TABLES LIKE '{$prefix}%'")->fetchAll(\PDO::FETCH_COLUMN);
        $sql = "-- Faizan Flix Database Backup\n-- Generated: " . date('c') . "\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_NUM);
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n" . ($create[1] ?? '') . ";\n\n";
            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
                $sql .= "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
            }
            $sql .= "\n";
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'ff_db_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.sql';
        $path = self::dir() . '/' . $filename;
        file_put_contents($path, $sql, LOCK_EX);
        @chmod($path, 0600);
        $hash = hash_file('sha256', $path);
        $size = (int)filesize($path);

        Database::insert('backup_history', [
            'backup_type' => 'database',
            'filename' => $filename,
            'file_size' => $size,
            'sha256_hash' => $hash,
            'is_encrypted' => 0,
            'created_by' => Auth::id() ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Auth::audit('backup.database.create', 'backup', null, ['filename' => $filename, 'size' => $size]);

        return ['ok' => true, 'filename' => $filename, 'size' => $size, 'sha256' => $hash];
    }
}
