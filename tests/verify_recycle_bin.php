<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/Bootstrap.php';

use App\Core\Database;
use App\Models\PostModel;
use App\Services\RecycleBinService;

Database::connect();

$passed = 0;
$failed = 0;
function ok(string $label, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail ? " ({$detail})" : '') . "\n";
    }
}

$slug = 'audit-test-movie-' . bin2hex(random_bytes(3));
$catSlug = 'audit-test-cat-' . bin2hex(random_bytes(3));

// 1. Create test Movie + Watch Link + Download Link + Screenshot + Category
$postId = Database::insert('posts', [
    'content_type' => 'movie',
    'title' => 'Audit Test Movie',
    'slug' => $slug,
    'status' => 'published',
    'release_year' => 2026,
    'primary_language' => 'English',
    'primary_genre' => 'Action',
    'quality_label' => '1080p',
    'thumbnail_url' => 'https://example.com/thumb.jpg',
    'published_at' => date('Y-m-d H:i:s'),
]);
$wlId = Database::insert('watch_links', [
    'post_id' => $postId,
    'server_name' => 'Audit Server',
    'button_label' => 'Watch Audit',
    'url' => 'https://example.com/video.mp4',
    'source_type' => 'html5',
]);
$dlId = Database::insert('download_links', [
    'post_id' => $postId,
    'server_name' => 'Direct',
    'button_label' => 'Download Audit',
    'url' => 'https://example.com/video.mp4',
]);
$shotId = Database::insert('post_images', [
    'post_id' => $postId,
    'image_url' => 'https://example.com/shot1.jpg',
    'image_type' => 'screenshot',
    'caption' => 'Audit Shot',
]);
$catId = Database::insert('categories', [
    'name' => 'Audit Category',
    'slug' => $catSlug,
]);

ok('Test Movie visible on public lookup', PostModel::findBySlug($slug) !== null);

// 2. Soft-delete Movie, Watch Link, Download Link, Screenshot, and Category
$sd1 = RecycleBinService::softDelete('posts', [$postId], 1);
$sd2 = RecycleBinService::softDelete('watch_links', [$wlId], 1);
$sd3 = RecycleBinService::softDelete('download_links', [$dlId], 1);
$sd4 = RecycleBinService::softDelete('post_images', [$shotId], 1);
$sd5 = RecycleBinService::softDelete('categories', [$catId], 1);

ok('Soft-delete Movie succeeds', $sd1['ok'] && $sd1['affected'] === 1);
ok('Soft-delete Watch Link succeeds', $sd2['ok'] && $sd2['affected'] === 1);
ok('Soft-delete Download Link succeeds', $sd3['ok'] && $sd3['affected'] === 1);
ok('Soft-delete Screenshot succeeds', $sd4['ok'] && $sd4['affected'] === 1);
ok('Soft-delete Category succeeds', $sd5['ok'] && $sd5['affected'] === 1);

// 3. Verify removed from public website
ok('Deleted Movie hidden from public lookup', PostModel::findBySlug($slug) === null);

// 4. Verify Recycle Bin summary & listing
$sum = RecycleBinService::summary();
ok('Recycle Bin summary counts movie + other', $sum['movies'] >= 1 && $sum['other'] >= 4, json_encode($sum));

$list = RecycleBinService::list(['q' => 'Audit'], 1, 25);
ok('Recycle Bin search finds all 5 deleted records', $list['total'] >= 5, 'total=' . $list['total']);

$listMovie = RecycleBinService::list(['type' => 'movie', 'q' => 'Audit Test Movie'], 1, 25);
ok('Recycle Bin type filter finds Movie', $listMovie['total'] === 1);
ok('Recycle Bin records deleted_by_name', !empty($listMovie['items'][0]['deleted_by_name']));

// 5. Restore all 5 items
$resAll = RecycleBinService::restore([
    "posts:{$postId}",
    "watch_links:{$wlId}",
    "download_links:{$dlId}",
    "post_images:{$shotId}",
    "categories:{$catId}",
], 1);
ok('Restore selected 5 records succeeds', $resAll['ok'] && $resAll['restored'] === 5);
ok('Restored Movie visible on public lookup again', PostModel::findBySlug($slug) !== null);

// 6. Test retention policy persistence
$prevRet = RecycleBinService::retention();
ok('Set retention to 30 days', RecycleBinService::setRetention('30') && RecycleBinService::retention() === '30');
ok('Reject invalid retention', RecycleBinService::setRetention('999') === false);
RecycleBinService::setRetention($prevRet);

// 7. Re-delete and permanently delete (clean up test data completely!)
RecycleBinService::softDelete('posts', [$postId], 1);
RecycleBinService::softDelete('categories', [$catId], 1);
$pd = RecycleBinService::permanentDelete(["posts:{$postId}", "categories:{$catId}"], 1);
ok('Permanent delete cleans up test movie & category', $pd['ok'] && $pd['deleted'] === 2);

// Verify cascade cleanup left no orphans
$orphanWl = (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('watch_links') . '` WHERE id = ?', [$wlId]);
$orphanDl = (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('download_links') . '` WHERE id = ?', [$dlId]);
$orphanShot = (int)Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table('post_images') . '` WHERE id = ?', [$shotId]);
ok('Zero orphan watch/download/screenshot records remain', $orphanWl === 0 && $orphanDl === 0 && $orphanShot === 0);

// Clean up test audit entries from ff_audit_logs? No — keep audit trail intact per security rules!
echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
