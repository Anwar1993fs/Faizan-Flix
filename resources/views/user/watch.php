<?php
use App\Services\MediaDetector;
/** @var array $post */
/** @var array $links */
/** @var ?array $activeLink */
/** @var array $playerConfig */
$det = $activeLink ? MediaDetector::detect((string)$activeLink['url']) : ['engine' => 'none', 'playable' => false, 'reason' => 'No active streaming link found'];
?>
<section class="section-container">
  <div class="section-head" style="flex-wrap:wrap;">
    <div>
      <a href="<?= url(($post['content_type'] === 'movie' ? 'movie/' : 'series/') . $post['slug']) ?>" class="btn btn-sm btn-ghost" style="margin-bottom:6px;"><?= icon('chevron-left', 14) ?> Back to Details</a>
      <h1 style="font-size:1.35rem;"><?= e($post['title']) ?><?= !empty($activeLink['quality']) ? ' — ' . e($activeLink['quality']) : '' ?></h1>
    </div>
    <a href="<?= url('report?post_id=' . (int)$post['id']) ?>" class="btn btn-sm btn-danger"><?= icon('flag', 14) ?> Report Broken Link</a>
  </div>

  <div class="ff-player-shell"
       data-cinema-player
       data-post-id="<?= (int)$post['id'] ?>"
       data-post-title="<?= e($post['title']) ?>"
       data-post-thumb="<?= e($post['thumbnail_url'] ?? '') ?>"
       data-post-slug="<?= e($post['slug']) ?>"
       data-post-type="<?= e($post['content_type']) ?>">

    <?php if (!empty($playerConfig['watermark_enabled'])): ?>
      <div class="ff-player-watermark"><?= e($playerConfig['watermark_text'] ?? 'Faizan Flix') ?></div>
    <?php endif; ?>

    <?php if (!$activeLink || !$det['playable']): ?>
      <div class="ff-player-error show">
        <?= icon('alert', 34) ?>
        <h3>Playback Unavailable</h3>
        <p class="text-secondary"><?= e($det['reason'] ?? 'No compatible streaming source is currently available.') ?></p>
        <?php if (!empty($activeLink['url'])): ?>
          <a href="<?= e($activeLink['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Open Original Source</a>
        <?php endif; ?>
      </div>
    <?php elseif ($det['engine'] === 'youtube' || $det['engine'] === 'iframe'): ?>
      <iframe src="<?= e($det['embed_url']) ?>" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen loading="eager"></iframe>
    <?php else: ?>
      <video playsinline preload="metadata" data-src="<?= e($activeLink['url']) ?>" data-engine="<?= e($det['engine']) ?>" poster="<?= e($post['backdrop_url'] ?: $post['thumbnail_url'] ?: '') ?>"></video>
      <div class="ff-player-controls">
        <input type="range" class="ff-seek-bar" data-p-seek min="0" max="100" step="0.1" value="0" aria-label="Seek">
        <div class="ff-player-row">
          <div class="ff-player-group">
            <button type="button" class="ff-player-btn" data-p-play>Play</button>
            <button type="button" class="ff-player-btn" data-p-back>-10s</button>
            <button type="button" class="ff-player-btn" data-p-fwd>+10s</button>
            <button type="button" class="ff-player-btn" data-p-mute>Vol</button>
            <span class="ff-player-time" data-p-time>0:00 / 0:00</span>
          </div>
          <div class="ff-player-group">
            <select class="ff-player-select" data-p-speed aria-label="Playback Speed">
              <?php foreach (['0.25','0.5','0.75','1','1.25','1.5','1.75','2'] as $spd): ?>
                <option value="<?= $spd ?>"<?= $spd === '1' ? ' selected' : '' ?>><?= $spd ?>x</option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="ff-player-btn" data-p-pip title="Picture in Picture">PiP</button>
            <button type="button" class="ff-player-btn" data-p-theatre title="Theatre Mode">Wide</button>
            <button type="button" class="ff-player-btn" data-p-fullscreen title="Fullscreen">Full</button>
          </div>
        </div>
      </div>
      <div class="ff-player-error" data-p-error>
        <?= icon('alert', 32) ?>
        <h3>Stream Failed to Load</h3>
        <p class="text-secondary">Please retry or switch to another configured server below.</p>
        <div style="display:flex;gap:10px;">
          <button type="button" class="btn btn-primary btn-sm" data-p-retry>Retry</button>
          <a href="<?= e($activeLink['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm">Open Original</a>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($links)): ?>
  <div style="margin-top:18px;">
    <h3 style="font-size:0.95rem;margin-bottom:10px;color:var(--ff-text-secondary);">Switch Server</h3>
    <div class="ff-link-list">
      <?php foreach ($links as $lnk): $isAct = $activeLink && (int)$activeLink['id'] === (int)$lnk['id']; ?>
        <a href="<?= url('watch/' . $post['slug'] . '?server=' . (int)$lnk['id']) ?>" class="btn btn-sm<?= $isAct ? ' btn-primary' : '' ?>">
          <?= icon('play', 13) ?> <?= e($lnk['server_name']) ?>
          <?php if (!empty($lnk['quality'])): ?><span class="badge badge-cyan"><?= e($lnk['quality']) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</section>
