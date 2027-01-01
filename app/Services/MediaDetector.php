<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Universal Smart Playback Engine detector.
 * Identifies legitimate HTTP/HTTPS media sources without a fixed provider whitelist.
 */
final class MediaDetector
{
    public static function detect(string $url): array
    {
        $url = trim($url);
        if ($url === '') {
            return ['type' => 'unknown', 'engine' => 'none', 'playable' => false, 'reason' => 'Empty URL'];
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['type' => 'blocked', 'engine' => 'none', 'playable' => false, 'reason' => 'Unsafe URL scheme'];
        }

        $path = strtolower((string)parse_url($url, PHP_URL_PATH));
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // Non-video archive files must not be played
        $blockedExt = ['zip', 'rar', '7z', 'tar', 'gz', 'exe', 'apk', 'pdf', 'txt', 'doc', 'docx', 'iso'];
        if (in_array($ext, $blockedExt, true)) {
            return ['type' => 'archive', 'engine' => 'download_only', 'playable' => false, 'reason' => "Non-video file (.{$ext})"];
        }

        // YouTube detection (official embed API)
        if ($yt = self::parseYouTube($url)) {
            return [
                'type' => $yt['kind'],
                'engine' => 'youtube',
                'playable' => true,
                'embed_url' => $yt['embed_url'],
                'video_id' => $yt['id'],
            ];
        }

        // HLS
        if ($ext === 'm3u8' || str_contains(strtolower($url), '.m3u8')) {
            return ['type' => 'hls', 'engine' => 'hls', 'playable' => true, 'embed_url' => $url];
        }

        // MPEG-DASH
        if ($ext === 'mpd' || str_contains(strtolower($url), '.mpd')) {
            return ['type' => 'dash', 'engine' => 'dash', 'playable' => true, 'embed_url' => $url];
        }

        // Direct HTML5-compatible video files
        if (in_array($ext, ['mp4', 'webm', 'm4v', 'mov', 'ogv', 'ogg', 'mkv'], true)) {
            return ['type' => 'direct_' . $ext, 'engine' => 'html5', 'playable' => true, 'embed_url' => $url];
        }

        // Common embed paths (Vimeo / generic iframe embed)
        if (str_contains($path, '/embed/') || str_contains(strtolower((string)parse_url($url, PHP_URL_HOST)), 'player.vimeo.com')) {
            return ['type' => 'embed', 'engine' => 'iframe', 'playable' => true, 'embed_url' => $url];
        }

        // Fallback: allow HTML5 attempt for extensionless / signed CDN video URLs
        return ['type' => 'stream_or_external', 'engine' => 'html5', 'playable' => true, 'embed_url' => $url];
    }

    public static function parseYouTube(string $url): ?array
    {
        $parts = parse_url($url);
        if (!$parts || empty($parts['host'])) {
            return null;
        }
        $host = strtolower($parts['host']);
        $isYt = str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be') || str_contains($host, 'youtube-nocookie.com');
        if (!$isYt) {
            return null;
        }
        parse_str($parts['query'] ?? '', $query);
        $path = $parts['path'] ?? '';

        if (!empty($query['list']) && empty($query['v'])) {
            $listId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$query['list']);
            return [
                'kind' => 'youtube_playlist',
                'id' => $listId,
                'embed_url' => "https://www.youtube-nocookie.com/embed/videoseries?list={$listId}&rel=0",
            ];
        }

        $id = '';
        if (str_contains($host, 'youtu.be')) {
            $id = trim($path, '/');
        } elseif (!empty($query['v'])) {
            $id = (string)$query['v'];
        } elseif (preg_match('#/(embed|shorts|live)/([a-zA-Z0-9_-]{6,})#', $path, $m)) {
            $id = $m[2];
        }
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?? '';
        if ($id === '') {
            return null;
        }
        return [
            'kind' => str_contains($path, '/shorts/') ? 'youtube_shorts' : 'youtube',
            'id' => $id,
            'embed_url' => "https://www.youtube-nocookie.com/embed/{$id}?rel=0&modestbranding=1&enablejsapi=1",
        ];
    }
}
