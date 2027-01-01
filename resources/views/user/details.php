<?php
use App\Core\View;
/** @var array $post */
/** @var array $details */
/** @var array $trending */
$itemPayload = json_encode([
    'id' => (int)$post['id'],
    'title' => (string)$post['title'],
    'slug' => (string)$post['slug'],
    'content_type' => (string)$post['content_type'],
    'thumbnail_url' => (string)($post['thumbnail_url'] ?? ''),
    'release_year' => (string)($post['release_year'] ?? ''),
    'quality_label' => (string)($post['quality_label'] ?? ''),
], JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<!-- 01. Movie Title -->
<section class="section-container">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;">
    <div>
      <h1 style="font-size:clamp(1.4rem,2.6vw,2.1rem);margin-bottom:8px;">
        <?= e($post['title']) ?><?= !empty($post['release_year']) ? ' (' . (int)$post['release_year'] . ')' : '' ?>
      </h1>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <span class="badge badge-violet"><?= e(strtoupper($post['content_type'])) ?></span>
        <?php if (!empty($post['quality_label'])): ?>
          <span class="badge <?= e(quality_badge_class((string)$post['quality_label'])) ?>"><?= e($post['quality_label']) ?></span>
        <?php endif; ?>
        <?php if (!empty($post['primary_language'])): ?>
          <span class="badge badge-blue"><?= e($post['primary_language']) ?></span>
        <?php endif; ?>
        <?php if (!empty($post['primary_genre'])): ?>
          <span class="badge badge-cyan"><?= e($post['primary_genre']) ?></span>
        <?php endif; ?>
        <span class="text-secondary" style="font-size:0.84rem;"><?= format_count((int)$post['views_count']) ?> views</span>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <button type="button" class="btn btn-sm" data-fav-btn data-item='<?= $itemPayload ?>'><?= icon('heart', 15) ?> Favourite</button>
      <button type="button" class="btn btn-sm" data-later-btn data-item='<?= $itemPayload ?>'><?= icon('bookmark', 15) ?> Watch Later</button>
      <button type="button" class="btn btn-sm" data-share-btn data-url="<?= e(url(($post['content_type'] === 'movie' ? 'movie/' : 'series/') . $post['slug'])) ?>"><?= icon('share', 15) ?> Share</button>
    </div>
  </div>
</section>

<!-- 02. Thumbnail / Poster -->
<section class="section-container">
  <?php if (!empty($post['backdrop_url']) || !empty($post['thumbnail_url']) || !empty($post['poster_url'])): ?>
    <img class="ff-poster-hero" src="<?= e($post['backdrop_url'] ?: $post['thumbnail_url'] ?: $post['poster_url']) ?>" alt="<?= e($post['title']) ?>">
  <?php else: ?>
    <div class="ff-poster-hero" style="display:flex;align-items:center;justify-content:center;color:var(--ff-text-muted);"><?= icon('film', 48) ?></div>
  <?php endif; ?>
</section>

<!-- 03. Description -->
<?php if (!empty($post['description']) || !empty($post['short_description'])): ?>
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('info', 20) ?> Description</h2></div>
  <div class="text-secondary" style="font-size:0.95rem;line-height:1.7;">
    <?= !empty($post['description']) ? sanitize_rich_html((string)$post['description']) : '<p>' . e($post['short_description']) . '</p>' ?>
  </div>
</section>
<?php endif; ?>

<!-- 04. Cast & Actors -->
<?php if (!empty($details['cast'])): ?>
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('user', 20) ?> Cast &amp; Actors</h2></div>
  <div class="ff-cast-row">
    <?php foreach ($details['cast'] as $c): ?>
      <div class="ff-cast-card">
        <?php if (!empty($c['photo_url'])): ?>
          <img src="<?= e($c['photo_url']) ?>" alt="<?= e($c['name']) ?>" loading="lazy">
        <?php else: ?>
          <div class="ff-cast-avatar"><?= icon('user', 28) ?></div>
        <?php endif; ?>
        <div style="font-size:0.84rem;font-weight:700;"><?= e($c['name']) ?></div>
        <?php if (!empty($c['character_name'])): ?>
          <div class="text-muted" style="font-size:0.74rem;"><?= e($c['character_name']) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 05. Director & Crew -->
<?php if (!empty($details['crew'])): ?>
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('sparkles', 20) ?> Director &amp; Crew</h2></div>
  <div class="ff-meta-table">
    <?php foreach ($details['crew'] as $c): ?>
      <div class="ff-meta-item">
        <small><?= e($c['role_title'] ?: 'Crew') ?></small>
        <strong><?= e($c['name']) ?></strong>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 06. Release Information -->
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('calendar', 20) ?> Release Information</h2></div>
  <div class="ff-meta-table">
    <?php if (!empty($post['release_date'])): ?><div class="ff-meta-item"><small>Release Date</small><strong><?= e($post['release_date']) ?></strong></div><?php endif; ?>
    <?php if (!empty($post['release_year'])): ?><div class="ff-meta-item"><small>Release Year</small><strong><?= (int)$post['release_year'] ?></strong></div><?php endif; ?>
    <?php if (!empty($post['country'])): ?><div class="ff-meta-item"><small>Country</small><strong><?= e($post['country']) ?></strong></div><?php endif; ?>
    <?php if (!empty($post['primary_language'])): ?><div class="ff-meta-item"><small>Language</small><strong><?= e($post['primary_language']) ?></strong></div><?php endif; ?>
    <?php if (!empty($post['primary_genre'])): ?><div class="ff-meta-item"><small>Genre</small><strong><?= e($post['primary_genre']) ?></strong></div><?php endif; ?>
    <?php if (!empty($post['runtime'])): ?><div class="ff-meta-item"><small>Runtime</small><strong><?= e($post['runtime']) ?></strong></div><?php endif; ?>
    <?php if (!empty($post['content_rating'])): ?><div class="ff-meta-item"><small>Content Rating</small><strong><?= e($post['content_rating']) ?></strong></div><?php endif; ?>
    <?php if (!empty($post['release_status'])): ?><div class="ff-meta-item"><small>Status</small><strong><?= e($post['release_status']) ?></strong></div><?php endif; ?>
  </div>
</section>

<!-- 07. Quality & File Size -->
<?php if (!empty($details['variants'])): ?>
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('award', 20) ?> Quality &amp; File Size</h2></div>
  <div class="table-wrap">
    <table class="ff-table">
      <thead><tr><th>Resolution</th><th>File Size</th><th>Format</th><th>Video</th><th>Audio</th><th>Subtitles</th></tr></thead>
      <tbody>
        <?php foreach ($details['variants'] as $v): ?>
          <tr>
            <td><?= e($v['resolution'] ?: '—') ?></td>
            <td><?= e($v['file_size'] ?: '—') ?></td>
            <td><?= e($v['file_format'] ?: '—') ?></td>
            <td><?= e($v['video_codec'] ?: '—') ?></td>
            <td><?= e(trim(($v['audio_language'] ?? '') . ' ' . ($v['audio_codec'] ?? '')) ?: '—') ?></td>
            <td><?= e($v['subtitles'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<!-- Seasons & Episodes (for Web Series / TV Shows) -->
<?php if (!empty($details['seasons'])): ?>
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('tv', 20) ?> Seasons &amp; Episodes</h2></div>
  <?php foreach ($details['seasons'] as $season): ?>
    <div style="margin-bottom:18px;">
      <h3 style="margin-bottom:10px;font-size:1.05rem;">Season <?= (int)$season['season_number'] ?><?= !empty($season['title']) ? ' — ' . e($season['title']) : '' ?></h3>
      <div class="ff-link-list">
        <?php foreach ($season['episodes'] as $ep): ?>
          <a href="<?= url('watch/' . $post['slug'] . '?episode=' . (int)$ep['id']) ?>" class="btn btn-sm">
            <?= icon('play', 13) ?> Ep <?= (int)$ep['episode_number'] ?>: <?= e($ep['title']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<!-- 08. Watch Links -->
<section class="section-container" id="watch-links">
  <div class="section-head">
    <h2 class="section-title"><?= icon('play-circle', 20) ?> Watch Links</h2>
    <a href="<?= url('report?post_id=' . (int)$post['id']) ?>" class="btn btn-sm btn-ghost"><?= icon('flag', 14) ?> Report Link</a>
  </div>
  <?php if (!empty($details['watch_links'])): ?>
    <div class="ff-link-list">
      <?php foreach ($details['watch_links'] as $wl): ?>
        <a href="<?= url('watch/' . $post['slug'] . '?server=' . (int)$wl['id']) ?>" class="btn btn-watch">
          <?= icon('play', 15) ?> <?= e($wl['button_label'] ?: $wl['server_name']) ?>
          <?php if (!empty($wl['quality'])): ?><span class="badge badge-violet"><?= e($wl['quality']) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="text-secondary">No watch links are currently configured for this title.</p>
  <?php endif; ?>
</section>

<!-- 09. Download Links -->
<section class="section-container" id="downloads">
  <div class="section-head"><h2 class="section-title"><?= icon('download', 20) ?> Download Links</h2></div>
  <?php if (!empty($details['download_links'])): ?>
    <div class="ff-link-list">
      <?php foreach ($details['download_links'] as $dl): ?>
        <a href="<?= url('go/download/' . (int)$dl['id']) ?>" target="<?= !empty($dl['open_in_new_tab']) ? '_blank' : '_self' ?>" rel="noopener noreferrer" class="btn btn-download">
          <?= icon('download', 15) ?> <?= e($dl['button_label'] ?: $dl['server_name']) ?>
          <?php if (!empty($dl['quality'])): ?><span class="badge badge-gold"><?= e($dl['quality']) ?></span><?php endif; ?>
          <?php if (!empty($dl['file_size'])): ?><span style="opacity:.85;font-size:.78rem;">(<?= e($dl['file_size']) ?>)</span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="text-secondary">No download links are currently configured for this title.</p>
  <?php endif; ?>
</section>

<!-- 10. Screenshots -->
<?php if (!empty($details['screenshots'])): ?>
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('layers', 20) ?> Screenshots</h2></div>
  <div class="ff-shot-grid">
    <?php foreach ($details['screenshots'] as $s): ?>
      <img src="<?= e($s['image_url']) ?>" alt="<?= e($s['caption'] ?: $post['title']) ?>" loading="lazy">
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 11. Trending Posts (Final section before footer) -->
<?php if (!empty($trending)): ?>
<section class="section-container">
  <div class="section-head"><h2 class="section-title"><?= icon('flame', 20) ?> Trending Posts</h2></div>
  <div class="ff-grid">
    <?php foreach ($trending as $item): ?>
      <?php View::partial('components.movie-card', ['item' => $item]); ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (window.FFLibrary) {
    window.FFLibrary.recordHistory(<?= $itemPayload ?>);
  }
});
</script>
