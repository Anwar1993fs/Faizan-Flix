<?php
use App\Core\View;
/** @var array $capsules */
/** @var array $hero */
/** @var array $sections */
?>
<?php if (!empty($capsules)): ?>
<div class="ff-capsules" aria-label="Categories">
  <a href="<?= url('/') ?>" class="ff-capsule active">All</a>
  <?php foreach ($capsules as $cap): ?>
    <a href="<?= e($cap['url']) ?>" class="ff-capsule"><?= e($cap['label']) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($hero)): ?>
<section class="ff-hero" data-hero-slider aria-label="Featured">
  <?php foreach ($hero as $i => $h): ?>
    <div class="ff-hero-slide<?= $i === 0 ? ' active' : '' ?>">
      <?php if (!empty($h['backdrop_url']) || !empty($h['thumbnail_url'])): ?>
        <img class="ff-hero-bg" src="<?= e($h['backdrop_url'] ?: $h['thumbnail_url']) ?>" alt="<?= e($h['title']) ?>">
      <?php endif; ?>
      <div class="ff-hero-scrim"></div>
      <div class="ff-hero-content">
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
          <span class="badge badge-violet">Featured</span>
          <?php if (!empty($h['quality_label'])): ?>
            <span class="badge <?= e(quality_badge_class((string)$h['quality_label'])) ?>"><?= e($h['quality_label']) ?></span>
          <?php endif; ?>
          <?php if (!empty($h['release_year'])): ?>
            <span class="badge badge-blue"><?= (int)$h['release_year'] ?></span>
          <?php endif; ?>
        </div>
        <h1 class="ff-hero-title"><?= e($h['title']) ?></h1>
        <?php if (!empty($h['short_description'])): ?>
          <p class="ff-hero-desc"><?= e($h['short_description']) ?></p>
        <?php endif; ?>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <a href="<?= url('watch/' . $h['slug']) ?>" class="btn btn-watch"><?= icon('play', 16) ?> Watch Now</a>
          <a href="<?= url(($h['content_type'] === 'movie' ? 'movie/' : 'series/') . $h['slug']) ?>#downloads" class="btn btn-download"><?= icon('download', 16) ?> Download</a>
          <a href="<?= url(($h['content_type'] === 'movie' ? 'movie/' : 'series/') . $h['slug']) ?>" class="btn"><?= icon('info', 16) ?> Details</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (count($hero) > 1): ?>
    <div class="ff-hero-dots">
      <?php foreach ($hero as $i => $h): ?>
        <button type="button" class="ff-hero-dot<?= $i === 0 ? ' active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="section-container" id="ff-continue-section" style="display:none;">
  <div class="section-head">
    <h2 class="section-title"><?= icon('play-circle', 20) ?> Continue Watching</h2>
    <a href="<?= url('library/continue-watching') ?>" class="btn btn-sm btn-ghost">View All <?= icon('chevron-right', 14) ?></a>
  </div>
  <div class="ff-grid" id="ff-continue-grid"></div>
</section>

<?php $hasContent = false; foreach ($sections as $sec): if (empty($sec['items'])) continue; $hasContent = true; ?>
<section class="section-container">
  <div class="section-head">
    <h2 class="section-title"><?= icon((string)($sec['icon'] ?? 'sparkles'), 20) ?> <?= e($sec['title']) ?></h2>
    <?php if (!empty($sec['view_all'])): ?>
      <a href="<?= e($sec['view_all']) ?>" class="btn btn-sm btn-ghost">View All <?= icon('chevron-right', 14) ?></a>
    <?php endif; ?>
  </div>
  <div class="ff-grid">
    <?php foreach ($sec['items'] as $item): ?>
      <?php View::partial('components.movie-card', ['item' => $item]); ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>

<?php if (!$hasContent && empty($hero)): ?>
<section class="section-container">
  <div class="empty-state">
    <div class="empty-icon"><?= icon('film', 28) ?></div>
    <h3>Welcome to Faizan Flix</h3>
    <p style="max-width:460px;margin:0 auto 18px;">
      No published content is available yet. Content sections appear automatically once authorized movies, web series or TV shows are published.
    </p>
    <a href="<?= url('request') ?>" class="btn btn-primary"><?= icon('message', 16) ?> Request a Title</a>
  </div>
</section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!window.FFLibrary) return;
  const list = window.FFLibrary.list('progress').slice(0, 4);
  if (!list.length) return;
  const sec = document.getElementById('ff-continue-section');
  const grid = document.getElementById('ff-continue-grid');
  if (!sec || !grid) return;
  sec.style.display = '';
  const base = window.FF_BASE || '';
  grid.innerHTML = list.map((it) => {
    const href = base + '/watch/' + encodeURIComponent(it.slug || '');
    const img = it.thumbnail_url ? '<img class="ff-card-thumb" src="' + it.thumbnail_url.replace(/"/g, '&quot;') + '" alt="">' : '<div class="ff-card-placeholder">Resume</div>';
    return '<a class="ff-card" href="' + href + '"><div class="ff-card-thumb-wrap">' + img + '</div><div class="ff-card-body"><div class="ff-card-title">' + String(it.title || '').replace(/</g, '&lt;') + '</div><div class="ff-progress"><div class="ff-progress-bar" style="width:' + (it.percent || 0) + '%"></div></div></div></a>';
  }).join('');
});
</script>
