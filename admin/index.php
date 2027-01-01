<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/Bootstrap.php';

use App\Authentication\Auth;
use App\Authentication\Totp;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\PostModel;
use App\Security\Crypto;
use App\Security\Csrf;
use App\Security\Headers;
use App\Security\UrlValidator;
use App\Services\BackupService;
use App\Services\InstallerService;
use App\Services\MediaDetector;
use App\Services\RecycleBinService;
use App\Services\SecurityCenterService;
use App\Services\SettingsService;

Headers::apply(true);

if (!InstallerService::isInstalled()) {
    Response::redirect(url('installer/'));
}

Database::connect();

$uriPath = Request::path();
$flashMessage = '';
$flashType = 'success';

// Logout
if (str_ends_with($uriPath, '/logout')) {
    Auth::logout();
    Response::redirect(admin_url('login'));
}

// Login & MFA routes (unauthenticated)
if (!Auth::check()) {
    $error = '';
    $mfaStep = !empty($_SESSION['ff_mfa_pending']);

    if (Request::isPost()) {
        if (!Csrf::validate()) {
            $error = 'Invalid security token. Please refresh and try again.';
        } elseif (str_ends_with($uriPath, '/mfa-verify')) {
            $res = Auth::verifyMfa((string)Request::post('code', ''));
            if ($res['ok']) {
                Response::redirect(admin_url());
            }
            $error = $res['error'] ?? 'Invalid code.';
            $mfaStep = true;
        } else {
            $res = Auth::attempt(
                trim((string)Request::post('username', '')),
                (string)Request::post('password', ''),
                !empty($_POST['remember'])
            );
            if ($res['ok']) {
                if (!empty($res['mfa_required'])) {
                    $mfaStep = true;
                } else {
                    Response::redirect(admin_url());
                }
            } else {
                $error = $res['error'] ?? 'Login failed.';
            }
        }
    }

    View::display('authentication.login', ['mfaStep' => $mfaStep, 'error' => $error]);
    exit;
}

// Authenticated Admin Studio
$page = (string)Request::get('page', 'dashboard');

if ($page === 'dashboard') {
    $stats = PostModel::dashboardStats();
    $recentPosts = Database::fetchAll('SELECT id, title, content_type, status, views_count FROM `' . Database::table('posts') . '` WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 8');
    // Real 7-day analytics trend from ff_analytics_daily
    $dailyMap = [];
    for ($i = 6; $i >= 0; $i--) {
        $dKey = date('Y-m-d', strtotime("-{$i} days"));
        $dailyMap[$dKey] = 0;
    }
    try {
        $rows = Database::fetchAll('SELECT stat_date, post_views FROM `' . Database::table('analytics_daily') . '` WHERE stat_date >= :d', ['d' => array_key_first($dailyMap)]);
        foreach ($rows as $r) {
            if (isset($dailyMap[$r['stat_date']])) {
                $dailyMap[$r['stat_date']] = (int)$r['post_views'];
            }
        }
    } catch (\Throwable) {
    }
    $dailyTrend = [];
    foreach ($dailyMap as $dateStr => $views) {
        $dailyTrend[] = ['label' => date('D', strtotime($dateStr)), 'views' => $views];
    }
    $healthChecks = SecurityCenterService::diagnostics()['checks'] ?? [];
    $recycleTotal = (int)(RecycleBinService::summary()['total'] ?? 0);
    $backupCount = (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('backup_history') . '`');
    View::display('admin.dashboard', [
        'title' => 'Dashboard',
        'stats' => $stats,
        'recentPosts' => $recentPosts,
        'dailyTrend' => $dailyTrend,
        'healthChecks' => $healthChecks,
        'recycleTotal' => $recycleTotal,
        'backupCount' => $backupCount,
        'flashMessage' => $flashMessage,
        'flashType' => $flashType,
    ], 'admin.layout');
    exit;
}

if ($page === 'posts') {
    if (Request::isPost() && Csrf::validate()) {
        $singleDel = (int)Request::post('delete_id', 0);
        if ($singleDel > 0) {
            $res = RecycleBinService::softDelete('posts', [$singleDel]);
            $flashMessage = $res['ok'] && $res['affected'] > 0 ? 'Post moved to Recycle Bin.' : ($res['error'] ?? 'Could not delete post.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } else {
            $action = (string)Request::post('bulk_action', '');
            $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])), fn($i) => $i > 0)));
            if ($ids) {
                $ph = implode(',', array_fill(0, count($ids), '?'));
                if ($action === 'publish') {
                    Database::query('UPDATE `' . Database::table('posts') . "` SET status='published', published_at=COALESCE(published_at, NOW()) WHERE id IN ({$ph}) AND deleted_at IS NULL", $ids);
                    Auth::audit('posts.bulk_publish', 'posts', null, ['ids' => $ids]);
                    $flashMessage = count($ids) . ' post(s) published.';
                } elseif ($action === 'draft') {
                    Database::query('UPDATE `' . Database::table('posts') . "` SET status='draft' WHERE id IN ({$ph}) AND deleted_at IS NULL", $ids);
                    Auth::audit('posts.bulk_draft', 'posts', null, ['ids' => $ids]);
                    $flashMessage = count($ids) . ' post(s) moved to draft.';
                } elseif ($action === 'feature') {
                    Database::query('UPDATE `' . Database::table('posts') . "` SET is_featured=1 WHERE id IN ({$ph}) AND deleted_at IS NULL", $ids);
                    $flashMessage = count($ids) . ' post(s) marked as featured.';
                } elseif ($action === 'unfeature') {
                    Database::query('UPDATE `' . Database::table('posts') . "` SET is_featured=0 WHERE id IN ({$ph}) AND deleted_at IS NULL", $ids);
                    $flashMessage = count($ids) . ' post(s) removed from featured.';
                } elseif ($action === 'delete') {
                    $res = RecycleBinService::softDelete('posts', $ids);
                    $flashMessage = $res['ok'] ? ($res['affected'] . ' post(s) moved to Recycle Bin.') : ($res['error'] ?? 'Bulk delete failed.');
                    $flashType = $res['ok'] ? 'success' : 'error';
                }
            }
        }
    }
    $tab = (string)Request::get('tab', 'all');
    $search = trim((string)Request::get('q', ''));
    $where = ['deleted_at IS NULL'];
    $params = [];
    if (in_array($tab, ['movie', 'series', 'tv'], true)) { $where[] = 'content_type = :ct'; $params['ct'] = $tab; }
    elseif (in_array($tab, ['published', 'draft', 'scheduled'], true)) { $where[] = 'status = :st'; $params['st'] = $tab; }
    elseif ($tab === 'featured') { $where[] = 'is_featured = 1'; }
    if ($search !== '') { $where[] = '(title LIKE :q OR slug LIKE :q2)'; $params['q'] = $params['q2'] = '%' . $search . '%'; }
    $posts = Database::fetchAll('SELECT * FROM `' . Database::table('posts') . '` WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 200', $params);
    View::display('admin.posts', compact('posts', 'tab', 'search', 'flashMessage', 'flashType') + ['title' => 'Post Manager'], 'admin.layout');
    exit;
}

if ($page === 'post-edit') {
    $id = (int)Request::get('id', 0);
    if (Request::isPost() && Csrf::validate()) {
        $id = (int)Request::post('id', 0);
        $title = trim((string)Request::post('title', ''));
        $slug = slugify((string)Request::post('slug', $title));
        $status = in_array(Request::post('status'), ['draft', 'published', 'scheduled'], true) ? (string)Request::post('status') : 'draft';
        $payload = [
            'title' => $title,
            'slug' => $slug,
            'content_type' => in_array(Request::post('content_type'), ['movie', 'series', 'tv'], true) ? (string)Request::post('content_type') : 'movie',
            'status' => $status,
            'release_year' => ((int)Request::post('release_year', 0)) ?: null,
            'primary_language' => trim((string)Request::post('primary_language', '')) ?: null,
            'primary_genre' => trim((string)Request::post('primary_genre', '')) ?: null,
            'quality_label' => trim((string)Request::post('quality_label', '')) ?: null,
            'thumbnail_url' => trim((string)Request::post('thumbnail_url', '')) ?: null,
            'backdrop_url' => trim((string)Request::post('backdrop_url', '')) ?: null,
            'short_description' => trim((string)Request::post('short_description', '')) ?: null,
            'description' => trim((string)Request::post('description', '')) ?: null,
            'is_featured' => !empty($_POST['is_featured']) ? 1 : 0,
            'is_trending' => !empty($_POST['is_trending']) ? 1 : 0,
            'seo_title' => trim((string)Request::post('seo_title', '')) ?: null,
            'seo_description' => trim((string)Request::post('seo_description', '')) ?: null,
            'published_at' => $status === 'published' ? date('Y-m-d H:i:s') : null,
        ];
        if ($id > 0) {
            Database::update('posts', $payload, 'id = :id', ['id' => $id]);
            $flashMessage = 'Post updated successfully.';
        } else {
            $payload['created_by'] = Auth::id();
            $id = Database::insert('posts', $payload);
            $flashMessage = 'Post created successfully.';
        }
        // Save primary watch/download links if provided
        $wUrl = trim((string)Request::post('watch_url', ''));
        if ($wUrl !== '' && UrlValidator::isValidHttpUrl($wUrl)) {
            $existing = Database::fetch('SELECT id FROM `' . Database::table('watch_links') . '` WHERE post_id = :pid AND episode_id IS NULL LIMIT 1', ['pid' => $id]);
            $wData = ['post_id' => $id, 'server_name' => trim((string)Request::post('watch_server', 'Server 1')), 'button_label' => 'Watch Now', 'url' => $wUrl, 'source_type' => MediaDetector::detect($wUrl)['engine']];
            $existing ? Database::update('watch_links', $wData, 'id = :id', ['id' => (int)$existing['id']]) : Database::insert('watch_links', $wData);
        }
        $dUrl = trim((string)Request::post('dl_url', ''));
        if ($dUrl !== '' && UrlValidator::isValidHttpUrl($dUrl)) {
            $existing = Database::fetch('SELECT id FROM `' . Database::table('download_links') . '` WHERE post_id = :pid AND episode_id IS NULL LIMIT 1', ['pid' => $id]);
            $dData = ['post_id' => $id, 'server_name' => 'Direct Server', 'button_label' => trim((string)Request::post('dl_label', 'Download')), 'url' => $dUrl];
            $existing ? Database::update('download_links', $dData, 'id = :id', ['id' => (int)$existing['id']]) : Database::insert('download_links', $dData);
        }
        Auth::audit('post.save', 'post', $id, ['title' => $title]);
    }
    $post = $id > 0 ? (Database::fetch('SELECT * FROM `' . Database::table('posts') . '` WHERE id = :id LIMIT 1', ['id' => $id]) ?? []) : [];
    $watchLinks = $id > 0 ? Database::fetchAll('SELECT * FROM `' . Database::table('watch_links') . '` WHERE post_id = :pid AND deleted_at IS NULL', ['pid' => $id]) : [];
    $downloadLinks = $id > 0 ? Database::fetchAll('SELECT * FROM `' . Database::table('download_links') . '` WHERE post_id = :pid AND deleted_at IS NULL', ['pid' => $id]) : [];
    View::display('admin.post-editor', compact('post', 'watchLinks', 'downloadLinks', 'flashMessage', 'flashType') + ['title' => $id > 0 ? 'Edit Post' : 'New Post'], 'admin.layout');
    exit;
}

if ($page === 'recycle') {
    if (Request::isPost() && Csrf::validate()) {
        $action = (string)Request::post('bulk_action', '');
        if ($rk = (string)Request::post('restore_key', '')) {
            $res = RecycleBinService::restore([$rk]);
            $flashMessage = $res['ok'] ? ('Restored ' . $res['restored'] . ' record.' . (!empty($res['slug_conflicts']) ? ' (Slug renamed to avoid conflict)' : '')) : ($res['error'] ?? 'Restore failed.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($pk = (string)Request::post('purge_key', '')) {
            $res = RecycleBinService::permanentDelete([$pk]);
            $flashMessage = $res['ok'] ? 'Record permanently deleted.' : ($res['error'] ?? 'Permanent delete failed.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'restore_selected') {
            $res = RecycleBinService::restore((array)($_POST['keys'] ?? []));
            $flashMessage = $res['ok'] ? ($res['restored'] . ' record(s) restored.') : ($res['error'] ?? 'Bulk restore failed.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'delete_selected') {
            $res = RecycleBinService::permanentDelete((array)($_POST['keys'] ?? []));
            $flashMessage = $res['ok'] ? ($res['deleted'] . ' record(s) permanently deleted.') : ($res['error'] ?? 'Bulk delete failed.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'restore_all') {
            $res = RecycleBinService::restoreAll();
            $flashMessage = $res['ok'] ? ($res['restored'] . ' record(s) restored.') : ($res['error'] ?? 'Restore all failed.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'empty_bin') {
            $res = RecycleBinService::emptyBin();
            $flashMessage = $res['ok'] ? ('Recycle Bin emptied (' . $res['deleted'] . ' deleted).') : ($res['error'] ?? 'Failed to empty Recycle Bin.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'save_retention') {
            $ok = RecycleBinService::setRetention((string)Request::post('retention_days', 'never'));
            $flashMessage = $ok ? 'Retention policy updated.' : 'Invalid retention option.';
            $flashType = $ok ? 'success' : 'error';
        }
    }
    $filters = [
        'q' => (string)Request::get('q', ''),
        'type' => (string)Request::get('type', 'all'),
        'date' => (string)Request::get('date', ''),
        'sort' => (string)Request::get('sort', 'newest'),
    ];
    $summary = RecycleBinService::summary();
    $listing = RecycleBinService::list($filters, max(1, (int)Request::get('p', 1)), 25);
    $retention = RecycleBinService::retention();
    View::display('admin.recycle', compact('summary', 'listing', 'filters', 'retention', 'flashMessage', 'flashType') + ['title' => 'Recycle Bin'], 'admin.layout');
    exit;
}

// Combined Module Handler
$data = [];
if ($page === 'settings') {
    if (Request::isPost() && Csrf::validate()) {
        foreach (['site_name', 'search_placeholder', 'footer_description', 'copyright_text'] as $k) {
            if (isset($_POST[$k])) SettingsService::set('site.' . $k, trim((string)$_POST[$k]), 'site');
        }
        $defaults = array_keys((array)\App\Core\Config::get('defaults.features', []));
        foreach ($defaults as $fk) {
            SettingsService::set('feature.' . $fk, !empty($_POST['features'][$fk]) ? '1' : '0', 'features');
        }
        $flashMessage = 'Settings saved successfully.';
    }
    $data['site'] = [
        'site_name' => SettingsService::site('site_name', 'Faizan Flix'),
        'search_placeholder' => SettingsService::site('search_placeholder'),
        'footer_description' => SettingsService::site('footer_description'),
        'copyright_text' => SettingsService::site('copyright_text'),
    ];
    $data['features'] = [];
    foreach (array_keys((array)\App\Core\Config::get('defaults.features', [])) as $fk) {
        $data['features'][$fk] = SettingsService::feature($fk);
    }
} elseif ($page === 'security') {
    $data['diagnostics'] = SecurityCenterService::diagnostics();
    $data['sessions'] = SecurityCenterService::activeSessions();
} elseif ($page === 'backups') {
    if (Request::isPost() && Csrf::validate() && Request::post('action') === 'create_db') {
        $res = BackupService::createDatabaseBackup();
        $flashMessage = $res['ok'] ? 'Database backup created: ' . $res['filename'] : ($res['error'] ?? 'Backup failed.');
        $flashType = $res['ok'] ? 'success' : 'error';
    }
    $data['backups'] = Database::fetchAll('SELECT * FROM `' . Database::table('backup_history') . '` ORDER BY id DESC LIMIT 30');
} elseif ($page === 'links') {
    if (Request::isPost() && Csrf::validate()) {
        $testUrl = trim((string)Request::post('test_url', ''));
        $data['test_url'] = $testUrl;
        $det = MediaDetector::detect($testUrl);
        $det['http'] = UrlValidator::safeFetch($testUrl, true, 5);
        $data['test_result'] = $det;
    }
} elseif ($page === 'seo') {
    $data['published_count'] = (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('posts') . "` WHERE status='published' AND deleted_at IS NULL");
} elseif ($page === 'activity') {
    $data['requests'] = Database::fetchAll('SELECT * FROM `' . Database::table('movie_requests') . '` ORDER BY id DESC LIMIT 50');
    $data['reports'] = Database::fetchAll('SELECT * FROM `' . Database::table('broken_link_reports') . '` ORDER BY id DESC LIMIT 50');
} elseif ($page === 'metadata') {
    if (Request::isPost() && Csrf::validate()) {
        $kind = in_array(Request::post('kind'), ['categories', 'genres', 'languages'], true) ? (string)Request::post('kind') : 'categories';
        $name = trim((string)Request::post('name', ''));
        if ($name !== '') {
            Database::query("INSERT IGNORE INTO `" . Database::table($kind) . "` (name, slug) VALUES (:n, :s)", ['n' => $name, 's' => slugify($name)]);
            $flashMessage = "Added {$name}.";
        }
    }
    $data['categories'] = Database::fetchAll('SELECT * FROM `' . Database::table('categories') . '` WHERE deleted_at IS NULL ORDER BY name ASC');
    $data['genres'] = Database::fetchAll('SELECT * FROM `' . Database::table('genres') . '` WHERE deleted_at IS NULL ORDER BY name ASC');
    $data['languages'] = Database::fetchAll('SELECT * FROM `' . Database::table('languages') . '` WHERE deleted_at IS NULL ORDER BY name ASC');
} elseif ($page === 'profile') {
    if (Request::isPost() && Csrf::validate() && Request::post('action') === 'setup_mfa') {
        $secret = Totp::generateSecret();
        $enc = Crypto::encrypt($secret);
        Database::query(
            'INSERT INTO `' . Database::table('admin_mfa') . '` (admin_id, secret_encrypted, is_enabled, verified_at) VALUES (:id, :sec, 1, NOW())
             ON DUPLICATE KEY UPDATE secret_encrypted = VALUES(secret_encrypted), is_enabled = 1, verified_at = NOW()',
            ['id' => Auth::id(), 'sec' => $enc]
        );
        $data['mfa_secret'] = $secret;
        $flashMessage = 'MFA secret generated and enabled. Save it in your authenticator app now.';
    }
    $mfaRow = Database::fetch('SELECT is_enabled FROM `' . Database::table('admin_mfa') . '` WHERE admin_id = :id LIMIT 1', ['id' => Auth::id()]);
    $data['mfa_enabled'] = !empty($mfaRow['is_enabled']);
} elseif ($page === 'player') {
    if (Request::isPost() && Csrf::validate()) {
        $cfg = array_merge(SettingsService::player(), (array)($_POST['config'] ?? []));
        $cfg['watermark_enabled'] = !empty($_POST['config']['watermark_enabled']) ? 1 : 0;
        SettingsService::set('player.config', $cfg, 'player');
        $flashMessage = 'Player Studio configuration saved.';
    }
    $data['config'] = SettingsService::player();
} elseif ($page === 'appearance') {
    if (Request::isPost() && Csrf::validate()) {
        $design = array_merge(SettingsService::design(), (array)($_POST['design'] ?? []));
        SettingsService::set('design.tokens', $design, 'design');
        Database::insert('design_revisions', ['label' => 'Update ' . date('Y-m-d H:i'), 'settings_json' => json_encode($design), 'created_by' => Auth::id()]);
        $flashMessage = 'Design tokens published.';
    }
    $data['design'] = SettingsService::design();
}

View::display('admin.module', [
    'title' => ucwords(str_replace('-', ' ', $page)),
    'module' => $page,
    'data' => $data,
    'flashMessage' => $flashMessage,
    'flashType' => $flashType,
], 'admin.layout');
