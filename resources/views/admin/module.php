<?php
/** @var string $module */
/** @var array $data */
?>
<?php if ($module === 'settings'): ?>
  <div class="adm-page-head"><h1>General &amp; Feature Settings</h1></div>
  <section class="section-container">
    <form method="POST" action="<?= admin_url('?page=settings') ?>">
      <?= csrf_field() ?>
      <h3 style="margin-bottom:14px;">Website Identity</h3>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Website Name</label><input type="text" name="site_name" class="form-control" value="<?= e($data['site']['site_name'] ?? 'Faizan Flix') ?>"></div>
        <div class="form-group"><label class="form-label">Search Placeholder</label><input type="text" name="search_placeholder" class="form-control" value="<?= e($data['site']['search_placeholder'] ?? '') ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Footer Description</label><textarea name="footer_description" class="form-control" rows="2"><?= e($data['site']['footer_description'] ?? '') ?></textarea></div>
      <div class="form-group"><label class="form-label">Copyright Text</label><input type="text" name="copyright_text" class="form-control" value="<?= e($data['site']['copyright_text'] ?? '') ?>"></div>

      <h3 style="margin:22px 0 14px;">Feature Toggles</h3>
      <div class="form-grid-3">
        <?php foreach ($data['features'] as $fk => $fval): ?>
          <label class="ff-switch glass-panel" style="padding:12px 14px;justify-content:space-between;">
            <span style="font-size:0.86rem;font-weight:600;"><?= e(ucwords(str_replace('_', ' ', $fk))) ?></span>
            <input type="checkbox" name="features[<?= e($fk) ?>]" value="1"<?= $fval ? ' checked' : '' ?>>
            <span class="ff-switch-track"></span>
          </label>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="btn btn-primary btn-lg" style="margin-top:20px;">Save Settings</button>
    </form>
  </section>

<?php elseif ($module === 'security'): ?>
  <div class="adm-page-head"><h1>Security Center &amp; System Health</h1></div>
  <section class="section-container">
    <div class="section-head"><h2 class="section-title"><?= icon('shield', 20) ?> Protection Diagnostics</h2></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Check</th><th>Status</th><th>Detail</th></tr></thead>
        <tbody>
          <?php foreach ($data['diagnostics']['checks'] as $c): ?>
            <tr>
              <td><strong><?= e($c['label']) ?></strong></td>
              <td><span class="badge <?= $c['ok'] ? 'badge-green' : 'badge-gold' ?>"><?= $c['ok'] ? 'OK' : 'Check' ?></span></td>
              <td class="text-secondary"><?= e($c['value']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section class="section-container">
    <div class="section-head"><h2 class="section-title"><?= icon('lock', 20) ?> Active Admin Sessions</h2></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>User</th><th>IP</th><th>Remembered</th><th>Expires</th></tr></thead>
        <tbody>
          <?php foreach ($data['sessions'] as $s): ?>
            <tr>
              <td><?= e($s['username']) ?></td>
              <td><?= e($s['ip_address']) ?></td>
              <td><?= !empty($s['is_remembered']) ? 'Yes' : 'No' ?></td>
              <td><?= e($s['expires_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php elseif ($module === 'backups'): ?>
  <div class="adm-page-head">
    <h1>Backup &amp; Restore</h1>
    <form method="POST" action="<?= admin_url('?page=backups') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_db">
      <button type="submit" class="btn btn-primary btn-sm"><?= icon('database', 15) ?> Create Database Backup</button>
    </form>
  </div>
  <section class="section-container">
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>File</th><th>Type</th><th>Size</th><th>SHA-256</th><th>Created</th></tr></thead>
        <tbody>
          <?php if (empty($data['backups'])): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ff-text-muted);padding:26px;">No backups created yet.</td></tr>
          <?php else: foreach ($data['backups'] as $b): ?>
            <tr>
              <td><strong><?= e($b['filename']) ?></strong></td>
              <td><span class="badge badge-violet"><?= e($b['backup_type']) ?></span></td>
              <td><?= format_bytes((int)$b['file_size']) ?></td>
              <td style="font-family:monospace;font-size:0.75rem;"><?= e(substr((string)$b['sha256_hash'], 0, 16)) ?>…</td>
              <td><?= e($b['created_at']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php elseif ($module === 'links'): ?>
  <div class="adm-page-head"><h1>Universal Link Tester &amp; Manager</h1></div>
  <section class="section-container">
    <form method="POST" action="<?= admin_url('?page=links') ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Test Any HTTP/HTTPS Media URL</label>
        <div style="display:flex;gap:10px;">
          <input type="url" name="test_url" class="form-control" placeholder="https://example.com/video.mp4 or YouTube/HLS/DASH URL" required value="<?= e($data['test_url'] ?? '') ?>">
          <button type="submit" class="btn btn-primary">Detect &amp; Test</button>
        </div>
      </div>
    </form>
    <?php if (!empty($data['test_result'])): $r = $data['test_result']; ?>
      <div class="glass-panel" style="padding:16px;margin-top:14px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
          <span class="badge badge-violet">Type: <?= e($r['type']) ?></span>
          <span class="badge badge-cyan">Engine: <?= e($r['engine']) ?></span>
          <span class="badge <?= $r['playable'] ? 'badge-green' : 'badge-red' ?>"><?= $r['playable'] ? 'Playable' : 'Not Playable' ?></span>
        </div>
        <?php if (!empty($r['reason'])): ?><p class="text-secondary"><?= e($r['reason']) ?></p><?php endif; ?>
        <?php if (!empty($r['http'])): ?>
          <p class="text-muted" style="font-size:0.84rem;margin-top:6px;">
            HTTP Status: <?= (int)$r['http']['status'] ?> • Content-Type: <?= e($r['http']['content_type'] ?: 'unknown') ?>
            <?= !empty($r['http']['error']) ? ' • Error: ' . e($r['http']['error']) : '' ?>
          </p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

<?php elseif ($module === 'seo'): ?>
  <div class="adm-page-head"><h1>SEO Manager</h1></div>
  <section class="section-container">
    <div class="ff-meta-table">
      <div class="ff-meta-item"><small>XML Sitemap</small><strong><a href="<?= url('sitemap.xml') ?>" target="_blank" style="color:var(--ff-cyan);"><?= url('sitemap.xml') ?></a></strong></div>
      <div class="ff-meta-item"><small>Robots.txt</small><strong><a href="<?= url('robots.txt') ?>" target="_blank" style="color:var(--ff-cyan);"><?= url('robots.txt') ?></a></strong></div>
      <div class="ff-meta-item"><small>Indexed Published Posts</small><strong><?= (int)($data['published_count'] ?? 0) ?></strong></div>
    </div>
    <p class="text-secondary" style="margin-top:16px;font-size:0.88rem;">
      Canonical tags, Open Graph metadata, Movie/TVSeries JSON-LD structured data and the dynamic XML sitemap update automatically when posts are created, updated or published.
    </p>
  </section>

<?php elseif ($module === 'recycle'): ?>
  <div class="adm-page-head"><h1>Recycle Bin</h1></div>
  <section class="section-container">
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Title</th><th>Type</th><th>Deleted At</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($data['deleted'])): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--ff-text-muted);padding:26px;">Recycle Bin is empty.</td></tr>
          <?php else: foreach ($data['deleted'] as $p): ?>
            <tr>
              <td><?= e($p['title']) ?></td>
              <td><?= e($p['content_type']) ?></td>
              <td><?= e($p['deleted_at']) ?></td>
              <td style="display:flex;gap:6px;">
                <form method="POST" action="<?= admin_url('?page=recycle') ?>"><?= csrf_field() ?><input type="hidden" name="restore_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-primary">Restore</button></form>
                <form method="POST" action="<?= admin_url('?page=recycle') ?>"><?= csrf_field() ?><input type="hidden" name="purge_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-danger" data-confirm="Permanently delete this item?">Delete Forever</button></form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php elseif ($module === 'activity'): ?>
  <div class="adm-page-head"><h1>Requests, Reports &amp; Feedback</h1></div>
  <section class="section-container">
    <h3 style="margin-bottom:12px;">Movie Requests</h3>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Title</th><th>Year</th><th>Language</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php if (empty($data['requests'])): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ff-text-muted);padding:20px;">No movie requests yet.</td></tr>
          <?php else: foreach ($data['requests'] as $r): ?>
            <tr><td><strong><?= e($r['title']) ?></strong></td><td><?= e($r['release_year'] ?: '—') ?></td><td><?= e($r['language'] ?: '—') ?></td><td><span class="badge badge-gold"><?= e($r['status']) ?></span></td><td><?= e($r['created_at']) ?></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section class="section-container">
    <h3 style="margin-bottom:12px;">Broken Link Reports</h3>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Post ID</th><th>Issue</th><th>Details</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php if (empty($data['reports'])): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ff-text-muted);padding:20px;">No broken link reports yet.</td></tr>
          <?php else: foreach ($data['reports'] as $r): ?>
            <tr><td><?= e($r['post_id'] ?: '—') ?></td><td><?= e($r['error_type']) ?></td><td><?= e($r['description'] ?: '—') ?></td><td><span class="badge badge-red"><?= e($r['status']) ?></span></td><td><?= e($r['created_at']) ?></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php elseif ($module === 'metadata'): ?>
  <div class="adm-page-head"><h1>Categories &amp; Metadata</h1></div>
  <section class="section-container">
    <form method="POST" action="<?= admin_url('?page=metadata') ?>" class="form-grid-3" style="align-items:end;margin-bottom:18px;">
      <?= csrf_field() ?>
      <div class="form-group" style="margin:0;"><label class="form-label">Category Name</label><input type="text" name="name" class="form-control" required placeholder="e.g. Bollywood"></div>
      <div class="form-group" style="margin:0;"><label class="form-label">Type</label><select name="kind" class="form-control"><option value="categories">Category</option><option value="genres">Genre</option><option value="languages">Language</option></select></div>
      <button type="submit" class="btn btn-primary" style="height:42px;">Add Metadata</button>
    </form>
    <div class="form-grid-3">
      <div class="glass-panel" style="padding:14px;"><h4 style="margin-bottom:8px;">Categories</h4><?php foreach ($data['categories'] as $c): ?><span class="badge badge-violet" style="margin:2px;"><?= e($c['name']) ?></span><?php endforeach; ?></div>
      <div class="glass-panel" style="padding:14px;"><h4 style="margin-bottom:8px;">Genres</h4><?php foreach ($data['genres'] as $g): ?><span class="badge badge-cyan" style="margin:2px;"><?= e($g['name']) ?></span><?php endforeach; ?></div>
      <div class="glass-panel" style="padding:14px;"><h4 style="margin-bottom:8px;">Languages</h4><?php foreach ($data['languages'] as $l): ?><span class="badge badge-blue" style="margin:2px;"><?= e($l['name']) ?></span><?php endforeach; ?></div>
    </div>
  </section>

<?php elseif ($module === 'profile'): ?>
  <div class="adm-page-head"><h1>Admin Profile &amp; MFA Security</h1></div>
  <section class="section-container" style="max-width:600px;">
    <form method="POST" action="<?= admin_url('?page=profile') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="setup_mfa">
      <h3 style="margin-bottom:8px;">Two-Factor Authentication (TOTP MFA)</h3>
      <p class="text-secondary" style="font-size:0.88rem;margin-bottom:14px;">
        Status: <strong><?= !empty($data['mfa_enabled']) ? 'Enabled' : 'Not Configured' ?></strong>
      </p>
      <?php if (!empty($data['mfa_secret'])): ?>
        <div class="glass-panel" style="padding:14px;margin-bottom:14px;">
          <div style="font-size:0.82rem;color:var(--ff-text-secondary);">Secret Key (add to your authenticator app):</div>
          <div style="font-family:monospace;font-size:1.1rem;font-weight:700;margin:6px 0;color:var(--ff-gold);"><?= e($data['mfa_secret']) ?></div>
        </div>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary btn-sm">Generate / Rotate MFA Secret</button>
    </form>
  </section>

<?php else: ?>
  <div class="adm-page-head"><h1><?= e(ucwords(str_replace('-', ' ', $module))) ?></h1></div>
  <section class="section-container">
    <form method="POST" action="<?= admin_url('?page=' . urlencode($module)) ?>">
      <?= csrf_field() ?>
      <p class="text-secondary" style="margin-bottom:16px;">
        Configure <strong><?= e(ucwords($module)) ?></strong> settings for Faizan Flix. Changes persist in the database and apply immediately to the public platform.
      </p>
      <?php if ($module === 'player'): ?>
        <div class="form-grid-2">
          <div class="form-group"><label class="form-label">Default Volume (0.0 - 1.0)</label><input type="text" name="config[default_volume]" class="form-control" value="<?= e($data['config']['default_volume'] ?? '0.85') ?>"></div>
          <div class="form-group"><label class="form-label">Watermark Text</label><input type="text" name="config[watermark_text]" class="form-control" value="<?= e($data['config']['watermark_text'] ?? 'Faizan Flix') ?>"></div>
        </div>
        <label class="ff-switch" style="margin-bottom:14px;"><input type="checkbox" name="config[watermark_enabled]" value="1"<?= !empty($data['config']['watermark_enabled']) ? ' checked' : '' ?>><span class="ff-switch-track"></span><span>Enable Watermark</span></label><br>
        <button type="submit" class="btn btn-primary">Save Player Studio</button>
      <?php elseif ($module === 'appearance'): ?>
        <div class="form-grid-3">
          <div class="form-group"><label class="form-label">Glass Opacity (0.3 - 0.9)</label><input type="text" name="design[glass_opacity]" class="form-control" value="<?= e($data['design']['glass_opacity'] ?? '0.58') ?>"></div>
          <div class="form-group"><label class="form-label">Blur Intensity (px)</label><input type="number" name="design[blur_intensity]" class="form-control" value="<?= e($data['design']['blur_intensity'] ?? '18') ?>"></div>
          <div class="form-group"><label class="form-label">Border Radius (px)</label><input type="number" name="design[border_radius]" class="form-control" value="<?= e($data['design']['border_radius'] ?? '14') ?>"></div>
        </div>
        <p class="text-muted" style="font-size:0.82rem;margin-bottom:14px;">Single permanent Multicolor Liquid Glass color family enforced (Violet, Red, White, Blue, Green). Toast duration is locked to 3000ms centered fade.</p>
        <button type="submit" class="btn btn-primary">Publish Design Tokens</button>
      <?php else: ?>
        <div class="empty-state" style="padding:26px 12px;">
          <h3><?= e(ucwords($module)) ?> Ready</h3>
          <p>Use the Post Manager and Settings controls to populate authorized content and manage this module.</p>
        </div>
      <?php endif; ?>
    </form>
  </section>
<?php endif; ?>
