<?php
/** @var string $libraryType */
/** @var string $heading */
?>
<section class="section-container">
  <div class="section-head">
    <h1 class="section-title"><?= icon('bookmark', 22) ?> <?= e($heading) ?></h1>
    <button type="button" class="btn btn-sm btn-danger" onclick="FFLibrary.clear('<?= e($libraryType) ?>');renderLib();">Clear List</button>
  </div>
  <p class="text-muted" style="font-size:0.82rem;margin-bottom:16px;">
    Personal library data is stored locally in this browser on this device. No account is required.
  </p>
  <div id="ff-library-grid" class="ff-grid"></div>
</section>
<script>
function renderLib() {
  const grid = document.getElementById('ff-library-grid');
  if (!grid || !window.FFLibrary) return;
  const items = window.FFLibrary.list('<?= e($libraryType) ?>');
  if (!items.length) {
    grid.style.display = 'block';
    grid.innerHTML = '<div class="empty-state"><h3>Nothing saved here yet</h3><p>Browse movies and series to populate your local library.</p></div>';
    return;
  }
  grid.style.display = 'grid';
  const base = window.FF_BASE || '';
  grid.innerHTML = items.map((it) => {
    const href = base + (it.content_type === 'movie' ? '/movie/' : '/series/') + encodeURIComponent(it.slug || '');
    const img = it.thumbnail_url ? '<img class="ff-card-thumb" src="' + it.thumbnail_url.replace(/"/g, '&quot;') + '" alt="">' : '<div class="ff-card-placeholder">Media</div>';
    const progress = it.percent ? '<div class="ff-progress" style="margin-top:4px;"><div class="ff-progress-bar" style="width:' + it.percent + '%"></div></div>' : '';
    return '<div class="ff-card"><a href="' + href + '" class="ff-card-thumb-wrap">' + img + '</a><div class="ff-card-body"><a href="' + href + '" class="ff-card-title">' + String(it.title || 'Untitled').replace(/</g, '&lt;') + '</a>' + progress + '<button type="button" class="btn btn-sm btn-ghost" style="align-self:flex-start;" onclick="FFLibrary.remove(\'<?= e($libraryType) ?>\',\'' + String(it.id).replace(/'/g, '') + '\');renderLib();">Remove</button></div></div>';
  }).join('');
}
document.addEventListener('DOMContentLoaded', renderLib);
</script>
