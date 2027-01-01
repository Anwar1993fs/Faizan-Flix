<?php
use App\Core\View;
/** @var string $heading */
/** @var array $result */
/** @var array $filters */
?>
<section class="section-container">
  <div class="section-head">
    <h1 class="section-title"><?= icon($pageIcon ?? 'film', 22) ?> <?= e($heading) ?></h1>
    <button type="button" class="btn btn-sm" data-filter-toggle><?= icon('filter', 15) ?> Filters</button>
  </div>

  <div class="ff-filter-panel<?= !empty($_GET['filter_open']) ? ' open' : '' ?>" data-filter-panel>
    <form method="GET" action="<?= url('search') ?>" class="glass-panel" style="padding:16px;">
      <div class="ff-filter-grid">
        <div class="form-group" style="margin:0;">
          <label class="form-label">Keyword</label>
          <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Title, genre, cast...">
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label">Type</label>
          <select name="type" class="form-control">
            <option value="">All Types</option>
            <option value="movie"<?= ($filters['type'] ?? '') === 'movie' ? ' selected' : '' ?>>Movies</option>
            <option value="series"<?= ($filters['type'] ?? '') === 'series' ? ' selected' : '' ?>>Web Series</option>
            <option value="tv"<?= ($filters['type'] ?? '') === 'tv' ? ' selected' : '' ?>>TV Shows</option>
          </select>
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label">Genre</label>
          <input type="text" name="genre" class="form-control" value="<?= e($filters['genre'] ?? '') ?>" placeholder="e.g. Action">
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label">Language</label>
          <input type="text" name="language" class="form-control" value="<?= e($filters['language'] ?? '') ?>" placeholder="e.g. English">
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label">Year</label>
          <input type="number" name="year" class="form-control" value="<?= e($filters['year'] ?? '') ?>" placeholder="e.g. 2025">
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label">Sort By</label>
          <select name="sort" class="form-control">
            <option value="recent"<?= ($filters['sort'] ?? '') === 'recent' ? ' selected' : '' ?>>Recently Added</option>
            <option value="popular"<?= ($filters['sort'] ?? '') === 'popular' ? ' selected' : '' ?>>Most Viewed</option>
            <option value="trending"<?= ($filters['sort'] ?? '') === 'trending' ? ' selected' : '' ?>>Trending</option>
            <option value="title"<?= ($filters['sort'] ?? '') === 'title' ? ' selected' : '' ?>>Alphabetical</option>
          </select>
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:14px;">
        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
        <a href="<?= url('search') ?>" class="btn btn-sm">Reset Filters</a>
      </div>
    </form>
  </div>

  <?php if (empty($result['items'])): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('search', 26) ?></div>
      <h3>No results found</h3>
      <p>Try adjusting your search keywords or filters.</p>
    </div>
  <?php else: ?>
    <div class="ff-grid">
      <?php foreach ($result['items'] as $item): ?>
        <?php View::partial('components.movie-card', ['item' => $item]); ?>
      <?php endforeach; ?>
    </div>

    <?php if (($result['pages'] ?? 1) > 1): ?>
      <nav class="pagination" aria-label="Pagination">
        <?php for ($p = 1; $p <= $result['pages']; $p++):
          $qs = array_merge($_GET, ['page' => $p]);
        ?>
          <a href="?<?= e(http_build_query($qs)) ?>" class="page-link<?= $p === $result['page'] ? ' active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
