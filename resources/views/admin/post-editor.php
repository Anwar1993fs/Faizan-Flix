<?php
/** @var array $post */
/** @var array $watchLinks */
/** @var array $downloadLinks */
$isEdit = !empty($post['id']);
?>
<div class="adm-page-head">
  <h1><?= $isEdit ? 'Edit Post' : 'Create New Post' ?></h1>
  <a href="<?= admin_url('?page=posts') ?>" class="btn btn-sm">Back to Posts</a>
</div>

<section class="section-container">
  <form method="POST" action="<?= admin_url('?page=post-edit' . ($isEdit ? '&id=' . (int)$post['id'] : '')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($post['id'] ?? 0) ?>">

    <div class="form-grid-2">
      <div class="form-group">
        <label class="form-label">Title *</label>
        <input type="text" name="title" class="form-control" required value="<?= e($post['title'] ?? '') ?>" data-slug-source>
      </div>
      <div class="form-group">
        <label class="form-label">URL Slug *</label>
        <input type="text" name="slug" class="form-control" required value="<?= e($post['slug'] ?? '') ?>" data-slug-target>
      </div>
    </div>

    <div class="form-grid-3">
      <div class="form-group">
        <label class="form-label">Content Type</label>
        <select name="content_type" class="form-control">
          <?php foreach (['movie'=>'Movie','series'=>'Web Series','tv'=>'TV Show'] as $k => $lbl): ?>
            <option value="<?= $k ?>"<?= ($post['content_type'] ?? ($_GET['type'] ?? 'movie')) === $k ? ' selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
          <?php foreach (['published'=>'Published','draft'=>'Draft','scheduled'=>'Scheduled'] as $k => $lbl): ?>
            <option value="<?= $k ?>"<?= ($post['status'] ?? 'published') === $k ? ' selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Release Year</label>
        <input type="number" name="release_year" class="form-control" value="<?= e($post['release_year'] ?? '') ?>" placeholder="2026">
      </div>
    </div>

    <div class="form-grid-3">
      <div class="form-group"><label class="form-label">Language</label><input type="text" name="primary_language" class="form-control" value="<?= e($post['primary_language'] ?? '') ?>" placeholder="English, Hindi"></div>
      <div class="form-group"><label class="form-label">Genre</label><input type="text" name="primary_genre" class="form-control" value="<?= e($post['primary_genre'] ?? '') ?>" placeholder="Action, Drama"></div>
      <div class="form-group"><label class="form-label">Quality Label</label><input type="text" name="quality_label" class="form-control" value="<?= e($post['quality_label'] ?? '') ?>" placeholder="1080p, 4K UHD"></div>
    </div>

    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Thumbnail URL (16:9)</label><input type="url" name="thumbnail_url" class="form-control" value="<?= e($post['thumbnail_url'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label">Backdrop / Banner URL</label><input type="url" name="backdrop_url" class="form-control" value="<?= e($post['backdrop_url'] ?? '') ?>"></div>
    </div>

    <div class="form-group"><label class="form-label">Short Description</label><input type="text" name="short_description" class="form-control" value="<?= e($post['short_description'] ?? '') ?>" maxlength="500"></div>
    <div class="form-group"><label class="form-label">Full Synopsis / Description</label><textarea name="description" class="form-control" rows="5"><?= e($post['description'] ?? '') ?></textarea></div>

    <div style="display:flex;gap:22px;margin:14px 0 20px;flex-wrap:wrap;">
      <label class="ff-switch"><input type="checkbox" name="is_featured" value="1"<?= !empty($post['is_featured']) ? ' checked' : '' ?>><span class="ff-switch-track"></span><span>Featured (Hero)</span></label>
      <label class="ff-switch"><input type="checkbox" name="is_trending" value="1"<?= !empty($post['is_trending']) ? ' checked' : '' ?>><span class="ff-switch-track"></span><span>Trending</span></label>
    </div>

    <h3 style="margin:18px 0 10px;font-size:1.05rem;">Primary Watch &amp; Download Links</h3>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Watch Server Name</label><input type="text" name="watch_server" class="form-control" value="<?= e($watchLinks[0]['server_name'] ?? 'Server 1') ?>"></div>
      <div class="form-group"><label class="form-label">Watch Stream URL (MP4 / HLS / YouTube / Embed)</label><input type="url" name="watch_url" class="form-control" value="<?= e($watchLinks[0]['url'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label">Download Button Label</label><input type="text" name="dl_label" class="form-control" value="<?= e($downloadLinks[0]['button_label'] ?? 'Download Now') ?>"></div>
      <div class="form-group"><label class="form-label">Download URL</label><input type="url" name="dl_url" class="form-control" value="<?= e($downloadLinks[0]['url'] ?? '') ?>"></div>
    </div>

    <div class="form-grid-2" style="margin-top:12px;">
      <div class="form-group"><label class="form-label">SEO Title</label><input type="text" name="seo_title" class="form-control" value="<?= e($post['seo_title'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label">SEO Description</label><input type="text" name="seo_description" class="form-control" value="<?= e($post['seo_description'] ?? '') ?>"></div>
    </div>

    <div style="display:flex;gap:12px;margin-top:18px;">
      <button type="submit" class="btn btn-primary btn-lg">Save Post</button>
      <a href="<?= admin_url('?page=posts') ?>" class="btn btn-lg">Cancel</a>
    </div>
  </form>
</section>
