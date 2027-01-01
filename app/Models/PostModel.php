<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PostModel
{
    public static function baseSelect(): string
    {
        $t = Database::table('posts');
        return "SELECT id, content_type, title, alternate_title, slug, short_description, thumbnail_url, poster_url, backdrop_url, release_year, runtime, quality_label, file_size_summary, primary_language, primary_genre, rating_value, status, is_featured, is_trending, views_count, download_clicks_count, published_at, created_at FROM `{$t}`";
    }

    public static function featured(int $limit = 5): array
    {
        if (!Database::isConnected()) return [];
        $t = Database::table('posts');
        return Database::fetchAll(
            self::baseSelect() . " WHERE status='published' AND deleted_at IS NULL AND is_featured=1 ORDER BY published_at DESC, id DESC LIMIT {$limit}"
        );
    }

    public static function trending(int $limit = 8, ?int $excludeId = null): array
    {
        if (!Database::isConnected()) return [];
        $params = [];
        $excl = '';
        if ($excludeId !== null) {
            $excl = ' AND id != :excl';
            $params['excl'] = $excludeId;
        }
        return Database::fetchAll(
            self::baseSelect() . " WHERE status='published' AND deleted_at IS NULL{$excl} ORDER BY is_trending DESC, views_count DESC, id DESC LIMIT {$limit}",
            $params
        );
    }

    public static function recent(int $limit = 8, ?string $type = null): array
    {
        if (!Database::isConnected()) return [];
        $params = [];
        $where = "status='published' AND deleted_at IS NULL";
        if ($type !== null && in_array($type, ['movie', 'series', 'tv'], true)) {
            $where .= ' AND content_type = :ct';
            $params['ct'] = $type;
        }
        return Database::fetchAll(
            self::baseSelect() . " WHERE {$where} ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT {$limit}",
            $params
        );
    }

    public static function search(array $filters, int $page = 1, int $perPage = 24): array
    {
        if (!Database::isConnected()) {
            return ['items' => [], 'total' => 0, 'pages' => 1, 'page' => 1];
        }
        $t = Database::table('posts');
        $where = ["p.status = 'published'", "p.deleted_at IS NULL"];
        $joins = [];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = "(p.title LIKE :q1 OR p.alternate_title LIKE :q2 OR p.short_description LIKE :q3 OR p.seo_keywords LIKE :q4 OR p.primary_genre LIKE :q5 OR p.primary_language LIKE :q6)";
            $term = '%' . trim((string)$filters['q']) . '%';
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = $params['q5'] = $params['q6'] = $term;
        }
        if (!empty($filters['type']) && in_array($filters['type'], ['movie', 'series', 'tv'], true)) {
            $where[] = 'p.content_type = :type';
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['genre'])) {
            $joins[] = 'LEFT JOIN `' . Database::table('post_genres') . '` pg ON pg.post_id = p.id LEFT JOIN `' . Database::table('genres') . '` g ON g.id = pg.genre_id';
            $where[] = '(g.slug = :genre OR LOWER(p.primary_genre) = :genre2)';
            $params['genre'] = strtolower((string)$filters['genre']);
            $params['genre2'] = strtolower((string)$filters['genre']);
        }
        if (!empty($filters['category'])) {
            $joins[] = 'INNER JOIN `' . Database::table('post_categories') . '` pc ON pc.post_id = p.id INNER JOIN `' . Database::table('categories') . '` c ON c.id = pc.category_id';
            $where[] = 'c.slug = :cat';
            $params['cat'] = strtolower((string)$filters['category']);
        }
        if (!empty($filters['language'])) {
            $where[] = 'LOWER(p.primary_language) = :lang';
            $params['lang'] = strtolower((string)$filters['language']);
        }
        if (!empty($filters['year'])) {
            $where[] = 'p.release_year = :year';
            $params['year'] = (int)$filters['year'];
        }
        if (!empty($filters['quality'])) {
            $where[] = 'LOWER(p.quality_label) LIKE :qual';
            $params['qual'] = '%' . strtolower((string)$filters['quality']) . '%';
        }

        $order = match ($filters['sort'] ?? 'recent') {
            'views', 'popular' => 'p.views_count DESC, p.id DESC',
            'trending' => 'p.is_trending DESC, p.views_count DESC',
            'title' => 'p.title ASC',
            'year' => 'p.release_year DESC, p.id DESC',
            default => 'COALESCE(p.published_at, p.created_at) DESC, p.id DESC',
        };

        $joinSql = implode(' ', array_unique($joins));
        $whereSql = implode(' AND ', $where);
        $total = (int)Database::fetchColumn("SELECT COUNT(DISTINCT p.id) FROM `{$t}` p {$joinSql} WHERE {$whereSql}", $params);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = Database::fetchAll(
            "SELECT DISTINCT p.id, p.content_type, p.title, p.slug, p.short_description, p.thumbnail_url, p.poster_url, p.release_year, p.quality_label, p.file_size_summary, p.primary_language, p.primary_genre, p.views_count, p.is_featured, p.is_trending, p.published_at, p.created_at
             FROM `{$t}` p {$joinSql} WHERE {$whereSql} ORDER BY {$order} LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function findBySlug(string $slug): ?array
    {
        if (!Database::isConnected()) return null;
        return Database::fetch(
            'SELECT * FROM `' . Database::table('posts') . "` WHERE slug = :slug AND status = 'published' AND deleted_at IS NULL LIMIT 1",
            ['slug' => $slug]
        );
    }

    public static function details(array $post): array
    {
        $id = (int)$post['id'];
        $cast = Database::fetchAll(
            'SELECT cm.name, cm.photo_url, cm.member_type, pc.character_name, pc.role_title
             FROM `' . Database::table('post_cast') . '` pc
             INNER JOIN `' . Database::table('cast_members') . '` cm ON cm.id = pc.cast_member_id
             WHERE pc.post_id = :id ORDER BY pc.sort_order ASC, pc.id ASC',
            ['id' => $id]
        );
        $screenshots = Database::fetchAll(
            'SELECT image_url, caption FROM `' . Database::table('post_images') . "` WHERE post_id = :id AND image_type = 'screenshot' ORDER BY sort_order ASC, id ASC",
            ['id' => $id]
        );
        $variants = Database::fetchAll(
            'SELECT * FROM `' . Database::table('media_variants') . '` WHERE post_id = :id ORDER BY sort_order ASC, id ASC',
            ['id' => $id]
        );
        $watchLinks = Database::fetchAll(
            'SELECT * FROM `' . Database::table('watch_links') . '` WHERE post_id = :id AND episode_id IS NULL AND is_active = 1 AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC',
            ['id' => $id]
        );
        $downloadLinks = Database::fetchAll(
            'SELECT * FROM `' . Database::table('download_links') . '` WHERE post_id = :id AND episode_id IS NULL AND is_active = 1 AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC',
            ['id' => $id]
        );
        $seasons = [];
        if (in_array($post['content_type'], ['series', 'tv'], true)) {
            $seasons = Database::fetchAll(
                'SELECT * FROM `' . Database::table('series_seasons') . '` WHERE post_id = :id AND deleted_at IS NULL ORDER BY season_number ASC',
                ['id' => $id]
            );
            foreach ($seasons as &$season) {
                $season['episodes'] = Database::fetchAll(
                    'SELECT * FROM `' . Database::table('series_episodes') . '` WHERE season_id = :sid AND deleted_at IS NULL ORDER BY episode_number ASC',
                    ['sid' => (int)$season['id']]
                );
            }
        }
        return [
            'cast' => array_values(array_filter($cast, fn($c) => $c['member_type'] === 'cast')),
            'crew' => array_values(array_filter($cast, fn($c) => $c['member_type'] === 'crew')),
            'screenshots' => $screenshots,
            'variants' => $variants,
            'watch_links' => $watchLinks,
            'download_links' => $downloadLinks,
            'seasons' => $seasons,
        ];
    }

    public static function incrementViews(int $id): void
    {
        if (!Database::isConnected()) return;
        try {
            Database::query('UPDATE `' . Database::table('posts') . '` SET views_count = views_count + 1 WHERE id = :id', ['id' => $id]);
            Database::query(
                'INSERT INTO `' . Database::table('analytics_daily') . '` (stat_date, post_views) VALUES (:d, 1)
                 ON DUPLICATE KEY UPDATE post_views = post_views + 1',
                ['d' => date('Y-m-d')]
            );
        } catch (\Throwable) {
        }
    }

    public static function dashboardStats(): array
    {
        if (!Database::isConnected()) {
            return ['movies' => 0, 'series' => 0, 'tv' => 0, 'seasons' => 0, 'episodes' => 0, 'published' => 0, 'drafts' => 0, 'scheduled' => 0, 'views' => 0, 'download_clicks' => 0, 'broken_links' => 0, 'pending_requests' => 0, 'pending_reports' => 0];
        }
        $p = Database::table('posts');
        return [
            'movies' => (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE content_type='movie' AND deleted_at IS NULL"),
            'series' => (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE content_type='series' AND deleted_at IS NULL"),
            'tv' => (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE content_type='tv' AND deleted_at IS NULL"),
            'seasons' => (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('series_seasons') . '` WHERE deleted_at IS NULL'),
            'episodes' => (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('series_episodes') . '` WHERE deleted_at IS NULL'),
            'published' => (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE status='published' AND deleted_at IS NULL"),
            'drafts' => (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE status='draft' AND deleted_at IS NULL"),
            'scheduled' => (int)Database::fetchColumn("SELECT COUNT(*) FROM `{$p}` WHERE status='scheduled' AND deleted_at IS NULL"),
            'views' => (int)Database::fetchColumn("SELECT COALESCE(SUM(views_count),0) FROM `{$p}` WHERE deleted_at IS NULL"),
            'download_clicks' => (int)Database::fetchColumn("SELECT COALESCE(SUM(download_clicks_count),0) FROM `{$p}` WHERE deleted_at IS NULL"),
            'broken_links' => (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('watch_links') . '` WHERE is_broken=1 AND deleted_at IS NULL')
                + (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('download_links') . '` WHERE is_broken=1 AND deleted_at IS NULL'),
            'pending_requests' => (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('movie_requests') . "` WHERE status='pending'"),
            'pending_reports' => (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('broken_link_reports') . "` WHERE status='pending'"),
        ];
    }
}
