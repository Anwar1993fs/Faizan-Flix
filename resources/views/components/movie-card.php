<?php
/** @var array $item */
$detailUrl = url(($item['content_type'] === 'movie' ? 'movie/' : 'series/') . $item['slug']);
$watchUrl = url('watch/' . $item['slug']);
$metaParts = array_filter([
    $item['primary_language'] ?? '',
    $item['primary_genre'] ?? '',
    !empty($item['views_count']) ? format_count((int)$item['views_count']) . ' views' : '',
]);
$cardPayload = json_encode([
    'id' => (int)$item['id'],
    'title' => (string)$item['title'],
    'slug' => (string)$item['slug'],
    'content_type' => (string)$item['content_type'],
    'thumbnail_url' => (string)($item['thumbnail_url'] ?? ''),
    'release_year' => (string)($item['release_year'] ?? ''),
    'quality_label' => (string)($item['quality_label'] ?? ''),
], JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<article class="ff-card fade-in">
  <a href="<?= e($detailUrl) ?>" class="ff-card-thumb-wrap" aria-label="<?= e($item['title']) ?>">
    <div class="ff-card-badges-tl">
      <?php if (!empty($item['is_trending'])): ?>
        <span class="badge badge-red">Trending</span>
      <?php elseif (!empty($item['is_featured'])): ?>
        <span class="badge badge-violet">Featured</span>
      <?php endif; ?>
    </div>
    <?php if (!empty($item['quality_label'])): ?>
      <div class="ff-card-badges-tr">
        <span class="badge <?= e(quality_badge_class((string)$item['quality_label'])) ?>"><?= e($item['quality_label']) ?></span>
      </div>
    <?php endif; ?>
    <?php if (!empty($item['thumbnail_url'])): ?>
      <img class="ff-card-thumb" src="<?= e($item['thumbnail_url']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
    <?php else: ?>
      <div class="ff-card-placeholder"><?= icon('film', 34) ?></div>
    <?php endif; ?>
  </a>
  <div class="ff-card-body">
    <a href="<?= e($detailUrl) ?>" class="ff-card-title">
      <?= e($item['title']) ?><?= !empty($item['release_year']) ? ' (' . (int)$item['release_year'] . ')' : '' ?>
    </a>
    <?php if ($metaParts): ?>
      <div class="ff-card-meta"><?= e(implode(' • ', $metaParts)) ?></div>
    <?php endif; ?>
    <div class="ff-card-actions">
      <a href="<?= e($watchUrl) ?>" class="btn btn-watch btn-sm"><?= icon('play', 13) ?> Watch</a>
      <a href="<?= e($detailUrl) ?>#downloads" class="btn btn-download btn-sm"><?= icon('download', 13) ?> Download</a>
      <button type="button" class="btn btn-icon" style="width:32px;height:32px;" data-later-btn data-item='<?= $cardPayload ?>' title="Save to Watch Later" aria-label="Save to Watch Later">
        <?= icon('bookmark', 14) ?>
      </button>
    </div>
  </div>
</article>
