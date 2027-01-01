<?php
use App\Services\RecycleBinService;
/** @var array $summary */
/** @var array $listing */
/** @var array $filters */
/** @var string $retention */
?>
<div class="adm-page-head">
  <div>
    <h1>Recycle Bin</h1>
    <p class="text-secondary" style="font-size:0.88rem;">Soft-deleted records across all modules. Restore safely or permanently remove.</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <?php if (($summary['total'] ?? 0) > 0): ?>
      <form method="POST" action="<?= admin_url('?page=recycle') ?>" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="bulk_action" value="restore_all">
        <button type="submit" class="btn btn-sm btn-primary" data-confirm="Restore ALL <?= (int)$summary['total'] ?> records from the Recycle Bin?"><?= icon('refresh', 14) ?> Restore All</button>
      </form>
      <form method="POST" action="<?= admin_url('?page=recycle') ?>" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="bulk_action" value="empty_bin">
        <button type="submit" class="btn btn-sm btn-danger" data-confirm="WARNING: Permanently delete ALL <?= (int)$summary['total'] ?> records? This action CANNOT be undone!"><?= icon('trash', 14) ?> Empty Recycle Bin</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- Summary Cards -->
<div class="stat-grid">
  <div class="stat-card"><div class="stat-card-top"><span>Total Deleted</span><?= icon('trash', 16) ?></div><div class="stat-card-value"><?= (int)$summary['total'] ?></div></div>
  <div class="stat-card"><div class="stat-card-top"><span>Movies</span><?= icon('film', 16) ?></div><div class="stat-card-value"><?= (int)$summary['movies'] ?></div></div>
  <div class="stat-card"><div class="stat-card-top"><span>Series &amp; TV</span><?= icon('tv', 16) ?></div><div class="stat-card-value"><?= (int)$summary['series'] ?></div></div>
  <div class="stat-card"><div class="stat-card-top"><span>Other Records</span><?= icon('layers', 16) ?></div><div class="stat-card-value"><?= (int)$summary['other'] ?></div></div>
</div>

<!-- Filters -->
<section class="section-container">
  <form method="GET" action="<?= admin_url() ?>" class="form-grid-3" style="align-items:end;">
    <input type="hidden" name="page" value="recycle">
    <div class="form-group" style="margin:0;">
      <label class="form-label">Search Records</label>
      <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Title, type, label...">
    </div>
    <div class="form-group" style="margin:0;">
      <label class="form-label">Record Type</label>
      <select name="type" class="form-control">
        <option value="all">All Types</option>
        <option value="movie"<?= ($filters['type'] ?? '') === 'movie' ? ' selected' : '' ?>>Movies</option>
        <option value="series"<?= ($filters['type'] ?? '') === 'series' ? ' selected' : '' ?>>Web Series</option>
        <option value="tv"<?= ($filters['type'] ?? '') === 'tv' ? ' selected' : '' ?>>TV Shows</option>
        <?php foreach (RecycleBinService::ENTITIES as $ek => $ec): if ($ek === 'posts') continue; ?>
          <option value="<?= e($ek) ?>"<?= ($filters['type'] ?? '') === $ek ? ' selected' : '' ?>><?= e($ec['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex;gap:8px;align-items:end;">
      <div class="form-group" style="margin:0;flex:1;">
        <label class="form-label">Date</label>
        <select name="date" class="form-control">
          <option value="">Any Time</option>
          <option value="today"<?= ($filters['date'] ?? '') === 'today' ? ' selected' : '' ?>>Today</option>
          <option value="7d"<?= ($filters['date'] ?? '') === '7d' ? ' selected' : '' ?>>Last 7 Days</option>
          <option value="30d"<?= ($filters['date'] ?? '') === '30d' ? ' selected' : '' ?>>Last 30 Days</option>
        </select>
      </div>
      <div class="form-group" style="margin:0;flex:1;">
        <label class="form-label">Sort</label>
        <select name="sort" class="form-control">
          <option value="newest"<?= ($filters['sort'] ?? '') === 'newest' ? ' selected' : '' ?>>Newest Deleted</option>
          <option value="oldest"<?= ($filters['sort'] ?? '') === 'oldest' ? ' selected' : '' ?>>Oldest Deleted</option>
          <option value="title"<?= ($filters['sort'] ?? '') === 'title' ? ' selected' : '' ?>>Title A–Z</option>
          <option value="type"<?= ($filters['sort'] ?? '') === 'type' ? ' selected' : '' ?>>Record Type</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary" style="height:42px;">Filter</button>
    </div>
  </form>
</section>

<!-- Deleted Records Table with Multi-Selection -->
<section class="section-container">
  <?php if (empty($listing['items'])): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('trash', 26) ?></div>
      <h3>Recycle Bin is empty</h3>
      <p>Soft-deleted movies, series, seasons, episodes, categories, links and other records will appear here.</p>
    </div>
  <?php else: ?>
    <form method="POST" action="<?= admin_url('?page=recycle') ?>" id="recycle-ms-form" data-multiselect-form>
      <?= csrf_field() ?>
      <input type="hidden" name="bulk_action" value="" data-ms-action>

      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px;flex-wrap:wrap;">
        <span class="text-secondary" style="font-size:0.86rem;">
          Selected: <strong data-ms-count>0</strong> / <?= count($listing['items']) ?> visible (<?= (int)$listing['total'] ?> total matching)
        </span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <button type="button" class="btn btn-sm" data-ms-invert>Invert</button>
          <button type="button" class="btn btn-sm btn-ghost" data-ms-clear>Clear</button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="ff-table">
          <thead>
            <tr>
              <th style="width:40px;"><input type="checkbox" class="ff-cb" data-ms-all aria-label="Select All"></th>
              <th style="width:72px;">Thumb</th>
              <th>Title</th>
              <th>Type</th>
              <th>Deleted Date</th>
              <th>Deleted By</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($listing['items'] as $it): ?>
              <tr>
                <td><input type="checkbox" class="ff-cb" name="keys[]" value="<?= e($it['key']) ?>" data-ms-item aria-label="Select <?= e($it['title']) ?>"></td>
                <td>
                  <?php if (!empty($it['thumb'])): ?>
                    <img class="ff-thumb-sm" src="<?= e($it['thumb']) ?>" alt="" loading="lazy">
                  <?php else: ?>
                    <div class="ff-thumb-sm"><?= e(strtoupper(substr($it['entity_label'], 0, 2))) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e($it['title']) ?></strong>
                  <div class="text-muted" style="font-size:0.74rem;">ID #<?= (int)$it['id'] ?></div>
                </td>
                <td>
                  <span class="badge badge-violet"><?= e($it['entity_label']) ?></span>
                  <?php if ($it['sub_type'] && strtolower($it['sub_type']) !== strtolower($it['entity_label'])): ?>
                    <span class="badge badge-blue"><?= e($it['sub_type']) ?></span>
                  <?php endif; ?>
                </td>
                <td class="text-secondary" style="font-size:0.82rem;"><?= e($it['deleted_at']) ?></td>
                <td class="text-secondary" style="font-size:0.82rem;"><?= e($it['deleted_by_name']) ?></td>
                <td style="display:flex;gap:6px;">
                  <button type="submit" name="restore_key" value="<?= e($it['key']) ?>" class="btn btn-sm btn-primary">Restore</button>
                  <button type="submit" name="purge_key" value="<?= e($it['key']) ?>" class="btn btn-sm btn-danger" data-confirm="Permanently delete '<?= e(addslashes($it['title'])) ?>'? This cannot be undone.">Delete</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Floating Liquid Glass Bulk Toolbar -->
      <div class="ff-bulk-bar" data-ms-bar>
        <div class="ff-bulk-count"><span class="pill" data-ms-count>0</span> Selected</div>
        <div class="ff-bulk-actions">
          <button type="button" class="btn btn-sm btn-primary" data-ms-submit="restore_selected"><?= icon('refresh', 14) ?> Restore Selected</button>
          <button type="button" class="btn btn-sm btn-danger" data-ms-submit="delete_selected" data-ms-confirm="WARNING: Permanently delete {count} selected records? This cannot be undone."><?= icon('trash', 14) ?> Delete Permanently</button>
          <button type="button" class="btn btn-sm" data-ms-clear>Clear</button>
        </div>
      </div>
    </form>

    <?php if (($listing['pages'] ?? 1) > 1): ?>
      <nav class="pagination" aria-label="Recycle Bin Pagination">
        <?php for ($p = 1; $p <= $listing['pages']; $p++):
          $qs = array_merge($_GET, ['p' => $p]);
        ?>
          <a href="?<?= e(http_build_query($qs)) ?>" class="page-link<?= $p === $listing['page'] ? ' active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<!-- Retention Policy Settings -->
<section class="section-container">
  <form method="POST" action="<?= admin_url('?page=recycle') ?>" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="bulk_action" value="save_retention">
    <div class="form-group" style="margin:0;min-width:260px;">
      <label class="form-label">Automatic Retention Policy</label>
      <select name="retention_days" class="form-control">
        <?php foreach (RecycleBinService::RETENTION_OPTIONS as $rk => $rlbl): ?>
          <option value="<?= e($rk) ?>"<?= $retention === $rk ? ' selected' : '' ?>><?= e($rlbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-sm" style="height:42px;">Save Retention Policy</button>
  </form>
</section>
