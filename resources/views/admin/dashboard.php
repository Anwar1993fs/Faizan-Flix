<?php
use App\Authentication\Auth;
/** @var array $stats */
/** @var array $recentPosts */
/** @var array $dailyTrend */
/** @var array $healthChecks */
/** @var int $recycleTotal */
/** @var int $backupCount */

$adminUser = Auth::user() ?? ['display_name' => 'Admin'];
$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');

// Build real 7-day SVG area chart points from ff_analytics_daily
$series = [];
$maxVal = 1;
foreach ($dailyTrend as $d) {
    $v = (int)$d['views'];
    $series[] = ['label' => $d['label'], 'views' => $v];
    if ($v > $maxVal) $maxVal = $v;
}
$svgW = 600;
$svgH = 165;
$padY = 16;
$count = max(1, count($series));
$pts = [];
foreach ($series as $i => $row) {
    $x = $count > 1 ? ($i / ($count - 1)) * $svgW : $svgW / 2;
    $y = ($svgH - $padY) - (($row['views'] / $maxVal) * ($svgH - $padY * 2));
    $pts[] = round($x, 1) . ',' . round($y, 1);
}
$linePoints = implode(' ', $pts);
$areaPath = $pts ? ('M 0,' . $svgH . ' L ' . implode(' L ', $pts) . ' L ' . $svgW . ',' . $svgH . ' Z') : '';

// Real published ratio for semicircular gauge (only meaningful when posts exist)
$totalContent = (int)$stats['movies'] + (int)$stats['series'] + (int)$stats['tv'];
$pubPct = $totalContent > 0 ? round(((int)$stats['published'] / $totalContent) * 100) : 0;
?>
<div class="ff-admin-page">
  <!-- Greeting Header -->
  <div class="v40-greeting">
    <div>
      <h1><?= e($greeting) ?>, <?= e($adminUser['display_name'] ?? 'Admin') ?></h1>
      <p>Here is your live Faizan Flix overview &bull; <?= date('l, d M Y') ?></p>
    </div>
    <div class="v40-actions">
      <a href="<?= admin_url('?page=post-edit&type=movie') ?>" class="ff-admin-button is-primary"><?= icon('plus', 14) ?> Add Movie</a>
      <a href="<?= admin_url('?page=post-edit&type=series') ?>" class="ff-admin-button"><?= icon('plus', 14) ?> Add Series</a>
      <a href="<?= admin_url('?page=backups') ?>" class="ff-admin-button"><?= icon('database', 14) ?> Backup</a>
      <a href="<?= admin_url('?page=security') ?>" class="ff-admin-button"><?= icon('shield', 14) ?> Security</a>
    </div>
  </div>

  <!-- Row 1: Primary Analytics Area Chart (8) + Publishing Gauge (4) -->
  <div class="ff-admin-dashboard-grid">
    <section class="ff-admin-card is-interactive ff-grid-span-8" style="--reveal-index:0;">
      <div class="v40-card-head">
        <span class="v40-card-title"><?= icon('bar-chart', 16) ?> Traffic Overview (Last 7 Days)</span>
        <span class="badge badge-red">Live DB</span>
      </div>
      <div class="v40-hero-stat" data-v40-count="<?= (int)$stats['views'] ?>">0</div>
      <div class="v40-hero-sub">Total recorded post views across all published content</div>
      <div class="v40-chart-box">
        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH + 22 ?>" preserveAspectRatio="none" aria-label="7-day views area chart">
          <defs>
            <linearGradient id="v40LineGrad" x1="0%" y1="0%" x2="100%" y2="0%">
              <stop offset="0%" stop-color="#ff5964"/>
              <stop offset="50%" stop-color="#e50914"/>
              <stop offset="100%" stop-color="#b20710"/>
            </linearGradient>
            <linearGradient id="v40FillGrad" x1="0%" y1="0%" x2="0%" y2="100%">
              <stop offset="0%" stop-color="#e50914" stop-opacity="0.34"/>
              <stop offset="100%" stop-color="#e50914" stop-opacity="0.01"/>
            </linearGradient>
          </defs>
          <line x1="0" y1="45" x2="<?= $svgW ?>" y2="45" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
          <line x1="0" y1="95" x2="<?= $svgW ?>" y2="95" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
          <line x1="0" y1="145" x2="<?= $svgW ?>" y2="145" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
          <?php if ($areaPath): ?>
            <path d="<?= $areaPath ?>" fill="url(#v40FillGrad)"/>
            <polyline class="v40-area-line" points="<?= $linePoints ?>"/>
          <?php endif; ?>
        </svg>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:0.7rem;color:var(--admin-text-muted);margin-top:-12px;">
        <?php foreach ($series as $s): ?><span><?= e($s['label']) ?></span><?php endforeach; ?>
      </div>
    </section>

    <section class="ff-admin-card is-interactive ff-grid-span-4" style="--reveal-index:1;">
      <div class="v40-card-head">
        <span class="v40-card-title"><?= icon('sparkles', 16) ?> Publishing Ratio</span>
        <span class="badge <?= $totalContent > 0 ? 'badge-green' : 'badge-blue' ?>"><?= $totalContent ?> Total</span>
      </div>
      <div class="v40-gauge-wrap">
        <svg class="v40-gauge-svg" viewBox="0 0 200 120" aria-label="Published content ratio gauge">
          <defs>
            <linearGradient id="v40GaugeGrad" x1="0%" y1="0%" x2="100%" y2="0%">
              <stop offset="0%" stop-color="#831010"/>
              <stop offset="55%" stop-color="#e50914"/>
              <stop offset="100%" stop-color="#ff5964"/>
            </linearGradient>
          </defs>
          <path class="v40-gauge-track" d="M 20 100 A 80 80 0 0 1 180 100"/>
          <path class="v40-gauge-fill" data-v40-gauge="<?= (int)$pubPct ?>" d="M 20 100 A 80 80 0 0 1 180 100"/>
        </svg>
        <div class="v40-gauge-val" data-v40-count="<?= (int)$pubPct ?>" data-v40-suffix="%">0%</div>
        <div class="v40-gauge-label"><?= (int)$stats['published'] ?> Published &bull; <?= (int)$stats['drafts'] ?> Drafts</div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px;">
        <div style="padding:10px;border-radius:10px;background:rgba(255,255,255,0.035);border:1px solid rgba(255,255,255,0.06);text-align:center;">
          <div style="font-size:0.7rem;color:var(--admin-text-muted);">Scheduled</div>
          <div style="font-weight:800;font-size:1.15rem;"><?= (int)$stats['scheduled'] ?></div>
        </div>
        <div style="padding:10px;border-radius:10px;background:rgba(255,255,255,0.035);border:1px solid rgba(255,255,255,0.06);text-align:center;">
          <div style="font-size:0.7rem;color:var(--admin-text-muted);">Recycle Bin</div>
          <div style="font-weight:800;font-size:1.15rem;"><?= (int)$recycleTotal ?></div>
        </div>
      </div>
    </section>
  </div>

  <!-- Row 2: Compact 4-Column KPI Stat Grid -->
  <div class="ff-admin-dashboard-grid">
    <div class="ff-admin-card is-interactive ff-grid-span-3" style="--reveal-index:2;">
      <div class="v40-card-title"><?= icon('film', 15) ?> Movies</div>
      <div class="v40-stat-val" data-v40-count="<?= (int)$stats['movies'] ?>">0</div>
      <div class="v40-stat-foot"><span>Active catalog</span><a href="<?= admin_url('?page=posts&tab=movie') ?>" style="color:#ff5964;">Manage &rarr;</a></div>
    </div>
    <div class="ff-admin-card is-interactive ff-grid-span-3" style="--reveal-index:3;">
      <div class="v40-card-title"><?= icon('tv', 15) ?> Web Series</div>
      <div class="v40-stat-val" data-v40-count="<?= (int)$stats['series'] ?>">0</div>
      <div class="v40-stat-foot"><span><?= (int)$stats['seasons'] ?>S / <?= (int)$stats['episodes'] ?>E</span><a href="<?= admin_url('?page=posts&tab=series') ?>" style="color:#ff5964;">Manage &rarr;</a></div>
    </div>
    <div class="ff-admin-card is-interactive ff-grid-span-3" style="--reveal-index:4;">
      <div class="v40-card-title"><?= icon('download', 15) ?> Download Clicks</div>
      <div class="v40-stat-val" data-v40-count="<?= (int)$stats['download_clicks'] ?>">0</div>
      <div class="v40-stat-foot"><span>Tracked clicks</span><span class="badge badge-blue">Real</span></div>
    </div>
    <div class="ff-admin-card is-interactive ff-grid-span-3" style="--reveal-index:5;">
      <div class="v40-card-title"><?= icon('alert', 15) ?> Pending Attention</div>
      <div class="v40-stat-val" data-v40-count="<?= (int)$stats['pending_requests'] + (int)$stats['broken_links'] ?>">0</div>
      <div class="v40-stat-foot"><span><?= (int)$stats['broken_links'] ?> broken &bull; <?= (int)$stats['pending_requests'] ?> req</span><a href="<?= admin_url('?page=activity') ?>" style="color:#ff5964;">View &rarr;</a></div>
    </div>
  </div>

  <!-- Row 3: 7-Day Activity Bar Chart (6) + System Health Diagnostics (6) -->
  <div class="ff-admin-dashboard-grid">
    <section class="ff-admin-card is-interactive ff-grid-span-6" style="--reveal-index:6;">
      <div class="v40-card-head">
        <span class="v40-card-title"><?= icon('zap', 16) ?> Daily Views Distribution</span>
        <span class="text-muted" style="font-size:0.74rem;">Last 7 Days</span>
      </div>
      <div class="v40-bar-grid">
        <?php foreach ($series as $s):
          $barPct = $maxVal > 0 ? round(($s['views'] / $maxVal) * 100) : 4;
        ?>
          <div class="v40-bar-col" title="<?= e($s['label']) ?>: <?= (int)$s['views'] ?> views">
            <div class="v40-bar" data-v40-bar="<?= (int)$barPct ?>"></div>
            <span class="v40-bar-lbl"><?= e($s['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="ff-admin-card is-interactive ff-grid-span-6" style="--reveal-index:7;">
      <div class="v40-card-head">
        <span class="v40-card-title"><?= icon('shield', 16) ?> System Health</span>
        <a href="<?= admin_url('?page=security') ?>" class="ff-admin-button" style="min-height:28px;padding:3px 10px;font-size:11px;">Diagnostics</a>
      </div>
      <div>
        <?php foreach (array_slice($healthChecks, 0, 5) as $hc): ?>
          <div class="v40-health-row">
            <span><span class="v40-dot <?= $hc['ok'] ? 'ok' : 'warn' ?>"></span><?= e($hc['label']) ?></span>
            <span class="text-muted"><?= e($hc['value']) ?></span>
          </div>
        <?php endforeach; ?>
        <div class="v40-health-row">
          <span><span class="v40-dot ok"></span>Saved Database Backups</span>
          <span class="text-muted"><?= (int)$backupCount ?> archive(s)</span>
        </div>
      </div>
    </section>
  </div>

  <!-- Row 4: Recent Posts Table -->
  <section class="ff-admin-card" style="--reveal-index:8;">
    <div class="v40-card-head">
      <span class="v40-card-title"><?= icon('clock', 16) ?> Recent Posts</span>
      <a href="<?= admin_url('?page=posts') ?>" class="ff-admin-button" style="min-height:30px;padding:4px 12px;font-size:12px;">View All</a>
    </div>
    <?php if (empty($recentPosts)): ?>
      <div class="empty-state" style="padding:28px 14px;">
        <h3>No posts created yet</h3>
        <p>Use Quick Add to publish your first authorized movie, web series or TV show.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="ff-table">
          <thead><tr><th>Title</th><th>Type</th><th>Status</th><th>Views</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($recentPosts as $p): ?>
              <tr>
                <td><strong><?= e($p['title']) ?></strong></td>
                <td><span class="badge badge-blue"><?= e($p['content_type']) ?></span></td>
                <td><span class="badge <?= $p['status'] === 'published' ? 'badge-green' : 'badge-gold' ?>"><?= e($p['status']) ?></span></td>
                <td><?= format_count((int)$p['views_count']) ?></td>
                <td><a href="<?= admin_url('?page=post-edit&id=' . (int)$p['id']) ?>" class="ff-admin-button" style="min-height:28px;padding:3px 10px;font-size:11px;">Edit</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
