<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Core/Bootstrap.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\PostModel;
use App\Security\Csrf;
use App\Security\Headers;
use App\Security\RateLimiter;
use App\Services\InstallerService;
use App\Services\SeoService;
use App\Services\SettingsService;

Headers::apply(false);

// Redirect to installer on fresh uninstalled setup
if (!InstallerService::isInstalled()) {
    Response::redirect(url('installer/'));
}

// Attempt DB connection
try {
    Database::connect();
} catch (\Throwable) {
    Response::error(503, 'Database Unavailable', 'Faizan Flix cannot connect to the database right now.');
}

// Check maintenance mode
if (SettingsService::feature('maintenance_mode')) {
    Response::error(503);
}

$path = Request::path();
$method = Request::method();

// Dynamic XML Sitemap
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    echo SeoService::sitemapXml();
    exit;
}

// Public Live Search JSON API
if ($path === '/api/search') {
    $q = trim((string)Request::get('q', ''));
    if (strlen($q) < 2) {
        Response::json(['items' => []]);
    }
    $res = PostModel::search(['q' => $q], 1, 8);
    Response::json(['items' => $res['items']]);
}

// Safe Download Redirect + Click Counter
if (preg_match('#^/go/download/(\d+)$#', $path, $m)) {
    $dlId = (int)$m[1];
    $link = Database::fetch('SELECT * FROM `' . Database::table('download_links') . '` WHERE id = :id AND is_active = 1 AND deleted_at IS NULL LIMIT 1', ['id' => $dlId]);
    if (!$link || !\App\Security\UrlValidator::isValidHttpUrl((string)$link['url'])) {
        Response::error(404);
    }
    Database::query('UPDATE `' . Database::table('download_links') . '` SET click_count = click_count + 1 WHERE id = :id', ['id' => $dlId]);
    Database::query('UPDATE `' . Database::table('posts') . '` SET download_clicks_count = download_clicks_count + 1 WHERE id = :id', ['id' => (int)$link['post_id']]);
    header('Location: ' . $link['url'], true, 302);
    exit;
}

// Homepage
if ($path === '/') {
    $hero = PostModel::featured(5);
    $sections = [
        ['title' => 'Trending Now', 'icon' => 'flame', 'view_all' => url('trending'), 'items' => PostModel::trending(8)],
        ['title' => 'Recently Added', 'icon' => 'clock', 'view_all' => url('recent'), 'items' => PostModel::recent(8)],
        ['title' => 'Latest Movies', 'icon' => 'film', 'view_all' => url('movies'), 'items' => PostModel::recent(8, 'movie')],
        ['title' => 'Latest Web Series', 'icon' => 'tv', 'view_all' => url('web-series'), 'items' => PostModel::recent(8, 'series')],
        ['title' => 'Latest TV Shows', 'icon' => 'monitor', 'view_all' => url('tv-shows'), 'items' => PostModel::recent(8, 'tv')],
    ];
    $capsules = [
        ['label' => 'Trending', 'url' => url('trending')],
        ['label' => 'Movies', 'url' => url('movies')],
        ['label' => 'Web Series', 'url' => url('web-series')],
        ['label' => 'TV Shows', 'url' => url('tv-shows')],
        ['label' => '4K UHD', 'url' => url('search?quality=4k')],
        ['label' => 'Popular', 'url' => url('popular')],
    ];
    View::display('user.home', compact('hero', 'sections', 'capsules'), 'user.layout');
    exit;
}

// Listings
$listingMap = [
    '/movies' => ['Movies', 'film', ['type' => 'movie']],
    '/web-series' => ['Web Series', 'tv', ['type' => 'series']],
    '/tv-shows' => ['TV Shows', 'monitor', ['type' => 'tv']],
    '/trending' => ['Trending Now', 'flame', ['sort' => 'trending']],
    '/popular' => ['Popular Titles', 'star', ['sort' => 'popular']],
    '/recent' => ['Recently Added', 'clock', ['sort' => 'recent']],
    '/search' => ['Search & Discover', 'search', []],
];
if (isset($listingMap[$path]) || str_starts_with($path, '/explore/')) {
    [$heading, $pageIcon, $preset] = $listingMap[$path] ?? ['Explore Collection', 'grid', []];
    $filters = array_merge($preset, [
        'q' => (string)Request::get('q', ''),
        'type' => (string)Request::get('type', $preset['type'] ?? ''),
        'genre' => (string)Request::get('genre', ''),
        'category' => (string)Request::get('category', ''),
        'language' => (string)Request::get('language', ''),
        'year' => (string)Request::get('year', ''),
        'quality' => (string)Request::get('quality', ''),
        'sort' => (string)Request::get('sort', $preset['sort'] ?? 'recent'),
    ]);
    $result = PostModel::search($filters, max(1, (int)Request::get('page', 1)), 24);
    View::display('user.listing', [
        'title' => $heading,
        'heading' => $heading,
        'pageIcon' => $pageIcon,
        'result' => $result,
        'filters' => $filters,
    ], 'user.layout');
    exit;
}

// Details Page (Movie / Series / TV)
if (preg_match('#^/(movie|series)/([a-zA-Z0-9_-]+)$#', $path, $m)) {
    $post = PostModel::findBySlug($m[2]);
    if (!$post) {
        Response::error(404);
    }
    PostModel::incrementViews((int)$post['id']);
    $details = PostModel::details($post);
    $trending = PostModel::trending(8, (int)$post['id']);
    View::display('user.details', [
        'title' => $post['seo_title'] ?: $post['title'],
        'metaDescription' => $post['seo_description'] ?: $post['short_description'],
        'ogType' => 'video.movie',
        'ogImage' => $post['backdrop_url'] ?: $post['thumbnail_url'] ?: '',
        'jsonLd' => SeoService::movieSchema($post),
        'post' => $post,
        'details' => $details,
        'trending' => $trending,
    ], 'user.layout');
    exit;
}

// Watch Page (Universal Cinema Player)
if (preg_match('#^/watch/([a-zA-Z0-9_-]+)$#', $path, $m)) {
    $post = PostModel::findBySlug($m[1]);
    if (!$post) {
        Response::error(404);
    }
    $epId = (int)Request::get('episode', 0);
    if ($epId > 0) {
        $links = Database::fetchAll('SELECT * FROM `' . Database::table('watch_links') . '` WHERE post_id = :pid AND episode_id = :eid AND is_active = 1 AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC', ['pid' => (int)$post['id'], 'eid' => $epId]);
    } else {
        $links = Database::fetchAll('SELECT * FROM `' . Database::table('watch_links') . '` WHERE post_id = :pid AND episode_id IS NULL AND is_active = 1 AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC', ['pid' => (int)$post['id']]);
    }
    $serverId = (int)Request::get('server', 0);
    $activeLink = $links[0] ?? null;
    if ($serverId > 0) {
        foreach ($links as $lnk) {
            if ((int)$lnk['id'] === $serverId) {
                $activeLink = $lnk;
                break;
            }
        }
    }
    View::display('user.watch', [
        'title' => 'Watch ' . $post['title'],
        'post' => $post,
        'links' => $links,
        'activeLink' => $activeLink,
        'playerConfig' => SettingsService::player(),
    ], 'user.layout');
    exit;
}

// Local Library Pages
$libMap = [
    '/library/continue-watching' => ['progress', 'Continue Watching'],
    '/library/history' => ['history', 'Watch History'],
    '/library/watch-later' => ['later', 'Watch Later'],
    '/library/favourites' => ['fav', 'Favourites'],
];
if (isset($libMap[$path])) {
    [$libType, $libTitle] = $libMap[$path];
    View::display('user.library', ['title' => $libTitle, 'libraryType' => $libType, 'heading' => $libTitle], 'user.layout');
    exit;
}

// Visitor Forms (Movie Request, Report Broken Link, Contact)
$flashMessage = '';
$flashType = 'success';
if (in_array($path, ['/request', '/report', '/contact'], true) && $method === 'POST') {
    if (!Csrf::validate()) {
        $flashMessage = 'Security token expired. Please try again.';
        $flashType = 'error';
    } elseif (!RateLimiter::check('public_form:' . Request::ip(), (int)Config::get('security.public_form_rate_limit_per_hour', 10), 3600)) {
        $flashMessage = 'Rate limit reached. Please try again later.';
        $flashType = 'warning';
    } else {
        RateLimiter::hit('public_form:' . Request::ip(), 3600);
        $ipHash = hash('sha256', Request::ip());
        if ($path === '/request' && trim((string)Request::post('title', '')) !== '') {
            Database::insert('movie_requests', [
                'title' => substr(trim((string)Request::post('title')), 0, 200),
                'release_year' => substr(trim((string)Request::post('release_year', '')), 0, 10),
                'language' => substr(trim((string)Request::post('language', '')), 0, 60),
                'details' => substr(trim((string)Request::post('details', '')), 0, 1000),
                'contact_info' => substr(trim((string)Request::post('contact_info', '')), 0, 180),
                'ip_hash' => $ipHash,
            ]);
            $flashMessage = 'Movie request submitted successfully!';
        } elseif ($path === '/report') {
            Database::insert('broken_link_reports', [
                'post_id' => ((int)Request::post('post_id', 0)) ?: null,
                'episode_label' => substr(trim((string)Request::post('episode_label', '')), 0, 80),
                'link_info' => substr(trim((string)Request::post('link_info', '')), 0, 500),
                'error_type' => substr(trim((string)Request::post('error_type', 'Broken Link')), 0, 80),
                'description' => substr(trim((string)Request::post('description', '')), 0, 1000),
                'ip_hash' => $ipHash,
            ]);
            $flashMessage = 'Broken link report submitted. Thank you!';
        } elseif ($path === '/contact' && trim((string)Request::post('message', '')) !== '') {
            Database::insert('visitor_feedback', [
                'category' => substr(trim((string)Request::post('category', 'General')), 0, 80),
                'message' => substr(trim((string)Request::post('message')), 0, 2000),
                'contact_info' => substr(trim((string)Request::post('contact_info', '')), 0, 180),
                'ip_hash' => $ipHash,
            ]);
            $flashMessage = 'Your message has been sent!';
        }
    }
}

$pageMap = [
    '/request' => ['request', 'Movie Request'],
    '/report' => ['report', 'Report Broken Link'],
    '/contact' => ['contact', 'Contact Us'],
    '/settings' => ['settings', 'Settings'],
    '/faq' => ['static', 'Frequently Asked Questions'],
    '/about' => ['static', 'About Faizan Flix'],
    '/privacy-policy' => ['static', 'Privacy Policy'],
    '/terms' => ['static', 'Terms & Conditions'],
    '/copyright' => ['static', 'Copyright & Takedown'],
];
if (isset($pageMap[$path])) {
    [$ftype, $ftitle] = $pageMap[$path];
    View::display('user.forms', compact('ftitle', 'flashMessage', 'flashType') + ['title' => $ftitle, 'heading' => $ftitle, 'formType' => $ftype], 'user.layout');
    exit;
}

Response::error(404);
