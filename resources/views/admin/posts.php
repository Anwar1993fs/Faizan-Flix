<?php
/** @var array $posts */
/** @var string $tab */
/** @var string $search */
?>
<div class="adm-page-head">
  <h1>Post Manager</h1>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="<?= admin_url('?page=post-edit&type=movie') ?>" class="btn btn-primary btn-sm"><?= icon('plus', 14) ?> Add Movie</a>
    <a href="<?= admin_url('?page=post-edit&type=series') ?>" class="btn btn-sm"><?= icon('plus', 14) ?> Add Series</a>
    <a href="<?= admin_url('?page=post-edit&type=tv') ?>" class="btn btn-sm"><?= icon('plus', 14) ?> Add TV Show</a>
  </div>
</div>

<section class="section-container">
  <div class="tabs">
    <?php foreach (['all'=>'All Posts','movie'=>'Movies','series'=>'Web Series','tv'=>'TV Shows','published'=>'Published','draft'=>'Drafts','scheduled'=>'Scheduled','featured'=>'Featured'] as $k => $lbl): ?>
      <a href="<?= admin_url('?page=posts&tab=' . $k) ?>" class="tab-btn<?= $tab === $k ? ' active' : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>

  <form method="GET" action="<?= admin_url() ?>" style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;">
    <input type="hidden" name="page" value="posts">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <input type="text" name="q" class="form-control" style="max-width:320px;min-height:38px;" placeholder="Search posts..." value="<?= e($search ?? '') ?>">
    <button type="submit" class="btn btn-sm" style="height:38px;"><?= icon('search', 14) ?> Search</button>
    <?php if (!empty($search)): ?><a href="<?= admin_url('?page=posts&tab=' . $tab) ?>" class="btn btn-sm btn-ghost" style="height:38px;">Reset</a><?php endif; ?>
  </form>

  <?php if (empty($posts)): ?>
    <div class="empty-state"><h3>No posts in this view</h3><p>Add a new movie, web series or TV show to get started.</p></div>
  <?php else: ?>
    <form method="POST" action="<?= admin_url('?page=posts&tab=' . urlencode($tab)) ?>" id="posts-ms-form" data-multiselect-form>
      <?= csrf_field() ?>
      <input type="hidden" name="bulk_action" value="" data-ms-action>

      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px;flex-wrap:wrap;">
        <span class="text-secondary" style="font-size:0.86rem;">
          Selected: <strong data-ms-count>0</strong> / <?= count($posts) ?> visible
          <span class="text-muted" style="font-size:0.78rem;">(Tip: Hold Shift to select range)</span>
        </span>
        <div style="display:flex;gap:8px;">
          <button type="button" class="btn btn-sm" data-ms-invert>Invert</button>
          <button type="button" class="btn btn-sm btn-ghost" data-ms-clear>Clear</button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="ff-table">
          <thead>
            <tr>
              <th style="width:40px;"><input type="checkbox" class="ff-cb" data-ms-all aria-label="Select All"></th>
              <th style="width:68px;">Thumb</th>
              <th>Title</th><th>Type</th><th>Year</th><th>Quality</th><th>Status</th><th>Views</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($posts as $p): ?>
              <tr>
                <td><input type="checkbox" class="ff-cb" name="ids[]" value="<?= (int)$p['id'] ?>" data-ms-item aria-label="Select <?= e($p['title']) ?>"></td>
                <td>
                  <?php if (!empty($p['thumbnail_url'])): ?>
                    <img class="ff-thumb-sm" src="<?= e($p['thumbnail_url']) ?>" alt="" loading="lazy">
                  <?php else: ?>
                    <div class="ff-thumb-sm"><?= e(strtoupper(substr($p['content_type'], 0, 2))) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e($p['title']) ?></strong>
                  <?php if (!empty($p['is_featured'])): ?> <span class="badge badge-violet">Featured</span><?php endif; ?>
                </td>
                <td><span class="badge badge-blue"><?= e($p['content_type']) ?></span></td>
                <td><?= e($p['release_year'] ?: '—') ?></td>
                <td><?= e($p['quality_label'] ?: '—') ?></td>
                <td><span class="badge <?= $p['status'] === 'published' ? 'badge-green' : ($p['status'] === 'scheduled' ? 'badge-cyan' : 'badge-gold') ?>"><?= e($p['status']) ?></span></td>
                <td><?= format_count((int)$p['views_count']) ?></td>
                <td style="display:flex;gap:6px;flex-wrap:wrap;">
                  <a href="<?= admin_url('?page=post-edit&id=' . (int)$p['id']) ?>" class="btn btn-sm">Edit</a>
                  <a href="<?= url(($p['content_type'] === 'movie' ? 'movie/' : 'series/') . $p['slug']) ?>" target="_blank" class="btn btn-sm btn-ghost">View</a>
                  <button type="submit" name="delete_id" value="<?= (int)$p['id'] ?>" class="btn btn-sm btn-danger" data-confirm="Move '<?= e(addslashes($p['title'])) ?>' to Recycle Bin?">Delete</button>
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
          <button type="button" class="btn btn-sm btn-primary" data-ms-submit="publish">Publish</button>
          <button type="button" class="btn btn-sm" data-ms-submit="draft">Draft</button>
          <button type="button" class="btn btn-sm" data-ms-submit="feature">Feature</button>
          <button type="button" class="btn btn-sm" data-ms-submit="unfeature">Unfeature</button>
          <button type="button" class="btn btn-sm btn-danger" data-ms-submit="delete" data-ms-confirm="Move {count} selected posts to the Recycle Bin?"><?= icon('trash', 14) ?> Delete</button>
          <button type="button" class="btn btn-sm btn-ghost" data-ms-clear>Clear</button>
        </div>
      </div>
    </form>
  <?php endif; ?>
</section>
