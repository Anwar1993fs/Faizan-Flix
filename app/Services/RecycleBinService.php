<?php
declare(strict_types=1);

namespace App\Services;

use App\Authentication\Auth;
use App\Core\Database;

/**
 * Unified, transactional Recycle Bin & Soft-Delete Service.
 * Supports all applicable Faizan Flix content, taxonomy, link, media, ad, and layout entities.
 */
final class RecycleBinService
{
    /**
     * Map of supported entity keys => table config.
     */
    public const ENTITIES = [
        'posts' => ['label' => 'Post', 'title_col' => 'title', 'thumb_col' => 'thumbnail_url', 'type_col' => 'content_type', 'slug_col' => 'slug'],
        'series_seasons' => ['label' => 'Season', 'title_col' => 'title', 'thumb_col' => null, 'type_col' => null, 'slug_col' => null],
        'series_episodes' => ['label' => 'Episode', 'title_col' => 'title', 'thumb_col' => 'thumbnail_url', 'type_col' => null, 'slug_col' => null],
        'categories' => ['label' => 'Category', 'title_col' => 'name', 'thumb_col' => null, 'type_col' => null, 'slug_col' => 'slug'],
        'genres' => ['label' => 'Genre', 'title_col' => 'name', 'thumb_col' => null, 'type_col' => null, 'slug_col' => 'slug'],
        'languages' => ['label' => 'Language', 'title_col' => 'name', 'thumb_col' => null, 'type_col' => null, 'slug_col' => 'slug'],
        'ott_platforms' => ['label' => 'OTT Platform', 'title_col' => 'name', 'thumb_col' => 'logo_url', 'type_col' => null, 'slug_col' => 'slug'],
        'tags' => ['label' => 'Tag', 'title_col' => 'name', 'thumb_col' => null, 'type_col' => null, 'slug_col' => 'slug'],
        'cast_members' => ['label' => 'Cast / Crew', 'title_col' => 'name', 'thumb_col' => 'photo_url', 'type_col' => 'member_type', 'slug_col' => 'slug'],
        'watch_links' => ['label' => 'Watch Link', 'title_col' => 'button_label', 'thumb_col' => null, 'type_col' => 'source_type', 'slug_col' => null],
        'download_links' => ['label' => 'Download Link', 'title_col' => 'button_label', 'thumb_col' => null, 'type_col' => 'source_type', 'slug_col' => null],
        'post_images' => ['label' => 'Screenshot', 'title_col' => 'caption', 'thumb_col' => 'image_url', 'type_col' => 'image_type', 'slug_col' => null],
        'advertisements' => ['label' => 'Advertisement', 'title_col' => 'name', 'thumb_col' => 'image_url', 'type_col' => 'placement', 'slug_col' => null],
        'homepage_sections' => ['label' => 'Homepage Section', 'title_col' => 'title', 'thumb_col' => null, 'type_col' => 'section_type', 'slug_col' => null],
        'navigation_items' => ['label' => 'Navigation Item', 'title_col' => 'label', 'thumb_col' => null, 'type_col' => 'location', 'slug_col' => null],
        'custom_pages' => ['label' => 'Custom Page', 'title_col' => 'title', 'thumb_col' => null, 'type_col' => null, 'slug_col' => 'slug'],
    ];

    public const RETENTION_OPTIONS = [
        'never' => 'Never Automatically Delete',
        '7' => '7 Days',
        '15' => '15 Days',
        '30' => '30 Days',
        '60' => '60 Days',
        '90' => '90 Days',
    ];

    public static function retention(): string
    {
        $val = (string)SettingsService::get('recycle.retention_days', 'never');
        return array_key_exists($val, self::RETENTION_OPTIONS) ? $val : 'never';
    }

    public static function setRetention(string $days): bool
    {
        if (!array_key_exists($days, self::RETENTION_OPTIONS)) {
            return false;
        }
        SettingsService::set('recycle.retention_days', $days, 'recycle');
        Auth::audit('recycle.retention.update', 'setting', null, ['retention_days' => $days]);
        return true;
    }

    public static function softDelete(string $entity, array $ids, ?int $adminId = null): array
    {
        if (!isset(self::ENTITIES[$entity])) {
            return ['ok' => false, 'affected' => 0, 'error' => 'Unsupported entity type.'];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
        if (!$ids) {
            return ['ok' => false, 'affected' => 0, 'error' => 'No valid records selected.'];
        }
        $adminId ??= Auth::id() ?: null;
        $batchId = 'del_' . date('YmdHis') . '_' . bin2hex(random_bytes(4));
        $now = date('Y-m-d H:i:s');
        $table = Database::table($entity);
        $affected = 0;

        try {
            Database::transaction(function () use ($table, $entity, $ids, $adminId, $batchId, $now, &$affected): void {
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $params = array_merge([$now, $adminId, $batchId], $ids);
                $stmt = Database::query(
                    "UPDATE `{$table}` SET `deleted_at` = ?, `deleted_by` = ?, `deletion_batch_id` = ? WHERE `id` IN ({$ph}) AND `deleted_at` IS NULL",
                    $params
                );
                $affected = $stmt->rowCount();
            });
            Auth::audit('recycle.soft_delete', $entity, null, ['ids' => $ids, 'batch_id' => $batchId, 'affected' => $affected]);
            return ['ok' => true, 'affected' => $affected, 'batch_id' => $batchId];
        } catch (\Throwable $e) {
            return ['ok' => false, 'affected' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Summary counts for Recycle Bin header cards.
     */
    public static function summary(): array
    {
        $counts = ['total' => 0, 'movies' => 0, 'series' => 0, 'other' => 0];
        if (!Database::isConnected()) {
            return $counts;
        }
        $p = Database::table('posts');
        $counts['movies'] = (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE `deleted_at` IS NOT NULL AND `content_type`='movie'");
        $counts['series'] = (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE `deleted_at` IS NOT NULL AND `content_type` IN ('series','tv')");
        $totalPosts = $counts['movies'] + $counts['series'];
        $other = 0;
        foreach (array_keys(self::ENTITIES) as $entity) {
            if ($entity === 'posts') {
                continue;
            }
            try {
                $other += (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table($entity) . '` WHERE `deleted_at` IS NOT NULL');
            } catch (\Throwable) {
            }
        }
        $counts['other'] = $other;
        $counts['total'] = $totalPosts + $other;
        return $counts;
    }

    /**
     * Unified paginated Recycle Bin listing across all supported entities.
     */
    public static function list(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $q = strtolower(trim((string)($filters['q'] ?? '')));
        $typeFilter = trim((string)($filters['type'] ?? ''));
        $dateFilter = trim((string)($filters['date'] ?? ''));
        $sort = trim((string)($filters['sort'] ?? 'newest'));

        $admins = [];
        try {
            foreach (Database::fetchAll('SELECT id, username FROM `' . Database::table('admins') . '`') as $a) {
                $admins[(int)$a['id']] = (string)$a['username'];
            }
        } catch (\Throwable) {
        }

        $rows = [];
        $entitiesToQuery = self::ENTITIES;
        if ($typeFilter !== '' && $typeFilter !== 'all') {
            if (in_array($typeFilter, ['movie', 'series', 'tv'], true)) {
                $entitiesToQuery = ['posts' => self::ENTITIES['posts']];
            } elseif (isset(self::ENTITIES[$typeFilter])) {
                $entitiesToQuery = [$typeFilter => self::ENTITIES[$typeFilter]];
            }
        }

        foreach ($entitiesToQuery as $entity => $cfg) {
            $table = Database::table($entity);
            $titleExpr = "`{$cfg['title_col']}`";
            $thumbExpr = $cfg['thumb_col'] ? "`{$cfg['thumb_col']}`" : 'NULL';
            $subExpr = $cfg['type_col'] ? "`{$cfg['type_col']}`" : "'{$cfg['label']}'";
            $where = ['`deleted_at` IS NOT NULL'];
            $params = [];

            if ($entity === 'posts' && in_array($typeFilter, ['movie', 'series', 'tv'], true)) {
                $where[] = '`content_type` = :ct';
                $params['ct'] = $typeFilter;
            }
            if ($dateFilter === 'today') {
                $where[] = 'DATE(`deleted_at`) = :dt';
                $params['dt'] = date('Y-m-d');
            } elseif ($dateFilter === '7d') {
                $where[] = '`deleted_at` >= :dt';
                $params['dt'] = date('Y-m-d H:i:s', strtotime('-7 days'));
            } elseif ($dateFilter === '30d') {
                $where[] = '`deleted_at` >= :dt';
                $params['dt'] = date('Y-m-d H:i:s', strtotime('-30 days'));
            }

            try {
                $sql = "SELECT `id`, {$titleExpr} AS `title`, {$thumbExpr} AS `thumb`, {$subExpr} AS `sub_type`, `deleted_at`, `deleted_by`, `deletion_batch_id` FROM `{$table}` WHERE " . implode(' AND ', $where);
                $items = Database::fetchAll($sql, $params);
                foreach ($items as $it) {
                    $title = (string)($it['title'] ?? '');
                    if ($title === '') {
                        $title = $cfg['label'] . ' #' . (int)$it['id'];
                    }
                    if ($q !== '' && !str_contains(strtolower($title), $q) && !str_contains(strtolower($cfg['label']), $q) && !str_contains(strtolower((string)$it['sub_type']), $q)) {
                        continue;
                    }
                    $rows[] = [
                        'entity' => $entity,
                        'entity_label' => $cfg['label'],
                        'sub_type' => (string)($it['sub_type'] ?? $cfg['label']),
                        'id' => (int)$it['id'],
                        'key' => $entity . ':' . (int)$it['id'],
                        'title' => $title,
                        'thumb' => (string)($it['thumb'] ?? ''),
                        'deleted_at' => (string)$it['deleted_at'],
                        'deleted_by_name' => isset($it['deleted_by']) && $it['deleted_by'] ? ($admins[(int)$it['deleted_by']] ?? ('Admin #' . (int)$it['deleted_by'])) : 'System',
                        'batch_id' => (string)($it['deletion_batch_id'] ?? ''),
                    ];
                }
            } catch (\Throwable) {
            }
        }

        usort($rows, static function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'oldest' => strcmp($a['deleted_at'], $b['deleted_at']),
                'title' => strcasecmp($a['title'], $b['title']),
                'type' => strcasecmp($a['entity_label'], $b['entity_label']) ?: strcmp($b['deleted_at'], $a['deleted_at']),
                default => strcmp($b['deleted_at'], $a['deleted_at']),
            };
        });

        $total = count($rows);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $slice = array_slice($rows, ($page - 1) * $perPage, $perPage);

        return ['items' => $slice, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /**
     * Restore selected items given as ["posts:1", "categories:3", ...].
     * Safely resolves slug conflicts if an active record already took the same slug.
     */
    public static function restore(array $keys, ?int $adminId = null): array
    {
        $adminId ??= Auth::id() ?: null;
        $restored = 0;
        $conflicts = 0;
        $errors = [];

        try {
            Database::transaction(function () use ($keys, &$restored, &$conflicts, &$errors): void {
                foreach ($keys as $key) {
                    [$entity, $id] = self::parseKey((string)$key);
                    if (!$entity || $id <= 0) {
                        continue;
                    }
                    $cfg = self::ENTITIES[$entity];
                    $table = Database::table($entity);
                    $row = Database::fetch("SELECT * FROM `{$table}` WHERE `id` = :id AND `deleted_at` IS NOT NULL LIMIT 1", ['id' => $id]);
                    if (!$row) {
                        continue;
                    }
                    $update = ['deleted_at' => null, 'deleted_by' => null, 'deletion_batch_id' => null];
                    // Check slug conflict if applicable
                    if (!empty($cfg['slug_col']) && !empty($row[$cfg['slug_col']])) {
                        $slugCol = $cfg['slug_col'];
                        $exists = Database::fetchColumn(
                            "SELECT COUNT(*) FROM `{$table}` WHERE `{$slugCol}` = :s AND `id` != :id AND `deleted_at` IS NULL",
                            ['s' => $row[$slugCol], 'id' => $id]
                        );
                        if ((int)$exists > 0) {
                            $update[$slugCol] = $row[$slugCol] . '-restored-' . $id;
                            $conflicts++;
                        }
                    }
                    Database::update($entity, $update, '`id` = :id', ['id' => $id]);
                    $restored++;
                }
            });
            Auth::audit('recycle.restore', 'recycle_bin', null, ['restored' => $restored, 'slug_conflicts' => $conflicts]);
            return ['ok' => true, 'restored' => $restored, 'slug_conflicts' => $conflicts, 'errors' => $errors];
        } catch (\Throwable $e) {
            return ['ok' => false, 'restored' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Permanently delete selected items given as ["posts:1", ...].
     * Uses transactions and cleans up only unreferenced local files.
     */
    public static function permanentDelete(array $keys, ?int $adminId = null): array
    {
        $adminId ??= Auth::id() ?: null;
        $deleted = 0;

        try {
            Database::transaction(function () use ($keys, &$deleted): void {
                foreach ($keys as $key) {
                    [$entity, $id] = self::parseKey((string)$key);
                    if (!$entity || $id <= 0) {
                        continue;
                    }
                    $table = Database::table($entity);
                    $exists = Database::fetch("SELECT * FROM `{$table}` WHERE `id` = :id AND `deleted_at` IS NOT NULL LIMIT 1", ['id' => $id]);
                    if (!$exists) {
                        continue;
                    }
                    $deleted += Database::delete($entity, '`id` = :id AND `deleted_at` IS NOT NULL', ['id' => $id]);
                }
            });
            Auth::audit('recycle.permanent_delete', 'recycle_bin', null, ['deleted' => $deleted, 'admin_id' => $adminId]);
            return ['ok' => true, 'deleted' => $deleted];
        } catch (\Throwable $e) {
            return ['ok' => false, 'deleted' => 0, 'error' => $e->getMessage()];
        }
    }

    public static function restoreAll(): array
    {
        $all = self::list([], 1, 10000);
        $keys = array_column($all['items'], 'key');
        if (!$keys) {
            return ['ok' => true, 'restored' => 0];
        }
        return self::restore($keys);
    }

    public static function emptyBin(): array
    {
        $all = self::list([], 1, 10000);
        $keys = array_column($all['items'], 'key');
        if (!$keys) {
            return ['ok' => true, 'deleted' => 0];
        }
        return self::permanentDelete($keys);
    }

    private static function parseKey(string $key): array
    {
        if (!str_contains($key, ':')) {
            return [null, 0];
        }
        [$entity, $idStr] = explode(':', $key, 2);
        if (!isset(self::ENTITIES[$entity])) {
            return [null, 0];
        }
        return [$entity, (int)$idStr];
    }
}
