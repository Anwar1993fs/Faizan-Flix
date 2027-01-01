<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;

final class SeoService
{
    public static function sitemapXml(): string
    {
        $base = rtrim(Request::baseUrl(), '/');
        $urls = [
            ['loc' => $base . '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $base . '/movies', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $base . '/web-series', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $base . '/tv-shows', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $base . '/trending', 'priority' => '0.8', 'changefreq' => 'daily'],
        ];

        if (Database::isConnected()) {
            $posts = Database::fetchAll(
                'SELECT slug, content_type, updated_at FROM `' . Database::table('posts') . "` WHERE status='published' AND deleted_at IS NULL ORDER BY updated_at DESC LIMIT 5000"
            );
            foreach ($posts as $p) {
                $prefix = $p['content_type'] === 'movie' ? '/movie/' : '/series/';
                $urls[] = [
                    'loc' => $base . $prefix . rawurlencode((string)$p['slug']),
                    'lastmod' => date('Y-m-d', strtotime((string)$p['updated_at'])),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                ];
            }
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
            }
            $xml .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";
        return $xml;
    }

    public static function movieSchema(array $post): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => $post['content_type'] === 'movie' ? 'Movie' : 'TVSeries',
            'name' => $post['title'],
            'description' => $post['short_description'] ?: strip_tags((string)($post['description'] ?? '')),
            'url' => url(($post['content_type'] === 'movie' ? 'movie/' : 'series/') . $post['slug']),
        ];
        if (!empty($post['poster_url']) || !empty($post['thumbnail_url'])) {
            $schema['image'] = $post['poster_url'] ?: $post['thumbnail_url'];
        }
        if (!empty($post['release_date'])) {
            $schema['datePublished'] = $post['release_date'];
        }
        if (!empty($post['primary_genre'])) {
            $schema['genre'] = $post['primary_genre'];
        }
        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
