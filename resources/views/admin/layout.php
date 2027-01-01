<?php
use App\Authentication\Auth;
use App\Core\Request;
$adminUser = Auth::user() ?? ['display_name' => 'Admin', 'username' => 'admin'];
$cur = Request::get('page', 'dashboard');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive">
  <title><?= e($title ?? 'Dashboard') ?> — Faizan Flix Studio</title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('icons/faizan-flix-icon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700;800;900&display=swap">
  <link rel="stylesheet" href="<?= asset('css/design-tokens.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/global.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/animations.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/user.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/sidebar.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/admin-v40.css') ?>">
</head>
<body class="ff-admin-shell"<?= !empty($flashMessage) ? ' data-flash-msg="' . e($flashMessage) . '" data-flash-type="' . e($flashType ?? 'success') . '"' : '' ?>>
  <header class="adm-header">
    <div style="display:flex;align-items:center;gap:10px;">
      <button type="button" class="btn btn-icon btn-ghost" data-sidebar-toggle aria-label="Menu"><?= icon('menu', 20) ?></button>
      <a href="<?= admin_url() ?>" class="ff-brand">
        <img src="<?= asset('icons/faizan-flix-icon.svg') ?>" alt="Faizan Flix Studio" style="width:28px;height:28px;">
        <span style="font-size:1.05rem;">Faizan Flix Studio</span>
      </a>
    </div>
    <div style="display:flex;align-items:center;gap:8px;">
      <a href="<?= admin_url('?page=post-edit') ?>" class="btn btn-primary btn-sm"><?= icon('plus', 14) ?> Quick Add</a>
      <a href="<?= url('/') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-ghost"><?= icon('eye', 14) ?> View Site</a>
      <a href="<?= admin_url('logout') ?>" class="btn btn-sm btn-danger"><?= icon('logout', 14) ?> Logout</a>
    </div>
  </header>

  <div class="ff-sidebar-backdrop"></div>

  <div class="adm-shell">
    <aside class="ff-floating-sidebar" data-sb-key="ff_admin_sb" data-sb-mode="admin" aria-label="Admin Navigation" style="top:calc(64px + 14px);">
      <div class="ff-sb-head">
        <div class="ff-sb-logo"><img src="<?= asset('icons/faizan-flix-icon.svg') ?>" alt="Faizan Flix Studio"></div>
        <span class="ff-sb-brand-text">Flix Studio</span>
        <button type="button" class="ff-sb-toggle" data-sb-toggle aria-label="Collapse or Expand Sidebar"><?= icon('chevron-left', 14) ?></button>
      </div>

      <button type="button" class="ff-sb-search-btn" data-sb-open-search data-sb-tip="Find Module" aria-label="Search Admin Modules">
        <?= icon('search', 16) ?>
        <span class="ff-sb-search-text">Find module...</span>
        <span class="ff-sb-kbd">/</span>
      </button>

      <!-- Internal Sliding Search Panel -->
      <div class="ff-sidebar-panel" data-sb-panel="search">
        <div class="ff-sb-panel-head">
          <button type="button" class="ff-sb-back" data-sb-back aria-label="Back"><?= icon('chevron-left', 14) ?></button>
          <strong style="font-size:0.88rem;">Jump to Module</strong>
        </div>
        <input type="search" class="ff-sb-search-input" data-sb-search-input placeholder="Search admin modules...">
        <div class="ff-sb-search-results" data-sb-search-results></div>
      </div>

      <nav class="ff-sb-scroll" data-sb-nav>
        <div class="ff-sb-group">
          <div class="ff-sb-group-title">Overview</div>
          <a href="<?= admin_url('?page=dashboard') ?>" class="ff-sidebar-item<?= $cur === 'dashboard' ? ' is-active' : '' ?>" data-sb-tip="Dashboard"><span class="ff-sidebar-icon"><?= icon('bar-chart', 18) ?></span><span class="ff-sidebar-label">Dashboard</span></a>
        </div>

        <div class="ff-sb-group ff-sb-submenu-wrap" data-open="true">
          <button type="button" class="ff-sidebar-item" data-sb-submenu-toggle data-sb-tip="Content">
            <span class="ff-sidebar-icon"><?= icon('film', 18) ?></span>
            <span class="ff-sidebar-label">Content</span>
            <span class="ff-sb-chevron"><?= icon('chevron-down', 15) ?></span>
          </button>
          <div class="ff-sb-submenu-grid">
            <div class="ff-sb-submenu-inner">
              <a href="<?= admin_url('?page=posts') ?>" class="ff-sidebar-item<?= in_array($cur, ['posts','post-edit'], true) ? ' is-active' : '' ?>"><span class="ff-sidebar-label">Post Manager</span></a>
              <a href="<?= admin_url('?page=import') ?>" class="ff-sidebar-item<?= $cur === 'import' ? ' is-active' : '' ?>"><span class="ff-sidebar-label">Import &amp; Automation</span></a>
              <a href="<?= admin_url('?page=metadata') ?>" class="ff-sidebar-item<?= $cur === 'metadata' ? ' is-active' : '' ?>"><span class="ff-sidebar-label">Categories &amp; Metadata</span></a>
            </div>
          </div>
        </div>

        <div class="ff-sb-group">
          <div class="ff-sb-group-title">Website</div>
          <a href="<?= admin_url('?page=layout') ?>" class="ff-sidebar-item<?= $cur === 'layout' ? ' is-active' : '' ?>" data-sb-tip="Layout Studio"><span class="ff-sidebar-icon"><?= icon('layout', 18) ?></span><span class="ff-sidebar-label">Layout Studio</span></a>
          <a href="<?= admin_url('?page=appearance') ?>" class="ff-sidebar-item<?= $cur === 'appearance' ? ' is-active' : '' ?>" data-sb-tip="Design Studio"><span class="ff-sidebar-icon"><?= icon('palette', 18) ?></span><span class="ff-sidebar-label">Design Studio</span></a>
        </div>

        <div class="ff-sb-group">
          <div class="ff-sb-group-title">Player &amp; Marketing</div>
          <a href="<?= admin_url('?page=player') ?>" class="ff-sidebar-item<?= $cur === 'player' ? ' is-active' : '' ?>" data-sb-tip="Player Studio"><span class="ff-sidebar-icon"><?= icon('play-circle', 18) ?></span><span class="ff-sidebar-label">Player Studio</span></a>
          <a href="<?= admin_url('?page=links') ?>" class="ff-sidebar-item<?= $cur === 'links' ? ' is-active' : '' ?>" data-sb-tip="Link Manager"><span class="ff-sidebar-icon"><?= icon('link', 18) ?></span><span class="ff-sidebar-label">Link Manager</span></a>
          <a href="<?= admin_url('?page=seo') ?>" class="ff-sidebar-item<?= $cur === 'seo' ? ' is-active' : '' ?>" data-sb-tip="SEO Manager"><span class="ff-sidebar-icon"><?= icon('globe', 18) ?></span><span class="ff-sidebar-label">SEO Manager</span></a>
          <a href="<?= admin_url('?page=ads') ?>" class="ff-sidebar-item<?= $cur === 'ads' ? ' is-active' : '' ?>" data-sb-tip="Advertisements"><span class="ff-sidebar-icon"><?= icon('zap', 18) ?></span><span class="ff-sidebar-label">Advertisements</span></a>
        </div>

        <div class="ff-sb-group">
          <div class="ff-sb-group-title">System</div>
          <a href="<?= admin_url('?page=activity') ?>" class="ff-sidebar-item<?= $cur === 'activity' ? ' is-active' : '' ?>" data-sb-tip="Requests & Reports"><span class="ff-sidebar-icon"><?= icon('message', 18) ?></span><span class="ff-sidebar-label">Requests &amp; Reports</span></a>
          <a href="<?= admin_url('?page=backups') ?>" class="ff-sidebar-item<?= $cur === 'backups' ? ' is-active' : '' ?>" data-sb-tip="Backup & Restore"><span class="ff-sidebar-icon"><?= icon('database', 18) ?></span><span class="ff-sidebar-label">Backup &amp; Restore</span></a>
          <a href="<?= admin_url('?page=recycle') ?>" class="ff-sidebar-item<?= $cur === 'recycle' ? ' is-active' : '' ?>" data-sb-tip="Recycle Bin"><span class="ff-sidebar-icon"><?= icon('trash', 18) ?></span><span class="ff-sidebar-label">Recycle Bin</span></a>
          <a href="<?= admin_url('?page=security') ?>" class="ff-sidebar-item<?= $cur === 'security' ? ' is-active' : '' ?>" data-sb-tip="Security & Health"><span class="ff-sidebar-icon"><?= icon('shield', 18) ?></span><span class="ff-sidebar-label">Security &amp; Health</span></a>
          <a href="<?= admin_url('?page=settings') ?>" class="ff-sidebar-item<?= $cur === 'settings' ? ' is-active' : '' ?>" data-sb-tip="Feature Settings"><span class="ff-sidebar-icon"><?= icon('settings', 18) ?></span><span class="ff-sidebar-label">Feature Settings</span></a>
        </div>
      </nav>

      <!-- Bottom Admin Profile Section -->
      <div class="ff-sb-footer">
        <button type="button" class="ff-sb-profile-btn" data-sb-profile-btn data-sb-tip="<?= e($adminUser['display_name'] ?? 'Admin') ?>">
          <div class="ff-sb-avatar"><?= e(strtoupper(substr((string)($adminUser['username'] ?? 'A'), 0, 1))) ?></div>
          <div class="ff-sb-profile-info">
            <div class="ff-sb-profile-name"><?= e($adminUser['display_name'] ?? 'Admin') ?></div>
            <div class="ff-sb-profile-role">Administrator</div>
          </div>
        </button>
        <div class="ff-sb-profile-menu" data-sb-profile-menu>
          <a href="<?= admin_url('?page=profile') ?>" class="ff-sidebar-item"><span class="ff-sidebar-icon"><?= icon('user', 16) ?></span><span class="ff-sidebar-label">Admin Profile</span></a>
          <a href="<?= admin_url('?page=security') ?>" class="ff-sidebar-item"><span class="ff-sidebar-icon"><?= icon('shield', 16) ?></span><span class="ff-sidebar-label">Security Settings</span></a>
          <a href="<?= admin_url('logout') ?>" class="ff-sidebar-item" style="color:#ff8a90;"><span class="ff-sidebar-icon"><?= icon('logout', 16) ?></span><span class="ff-sidebar-label">Logout</span></a>
        </div>
      </div>
    </aside>

    <main class="adm-main">
      <?= $content ?? '' ?>
    </main>
  </div>

  <nav class="adm-bottom-nav" aria-label="Mobile Admin Navigation">
    <a href="<?= admin_url('?page=dashboard') ?>" class="ff-bottom-item<?= $cur === 'dashboard' ? ' active' : '' ?>"><?= icon('bar-chart', 18) ?><span>Dashboard</span></a>
    <a href="<?= admin_url('?page=posts') ?>" class="ff-bottom-item<?= $cur === 'posts' ? ' active' : '' ?>"><?= icon('film', 18) ?><span>Posts</span></a>
    <a href="<?= admin_url('?page=import') ?>" class="ff-bottom-item<?= $cur === 'import' ? ' active' : '' ?>"><?= icon('upload', 18) ?><span>Import</span></a>
    <a href="<?= admin_url('?page=security') ?>" class="ff-bottom-item<?= $cur === 'security' ? ' active' : '' ?>"><?= icon('shield', 18) ?><span>More</span></a>
  </nav>

  <div id="ff-toast-container" aria-live="polite" aria-atomic="true"></div>
  <script src="<?= asset('js/components/toast.js') ?>" defer></script>
  <script src="<?= asset('js/components/sidebar.js') ?>" defer></script>
  <script src="<?= asset('js/core/app.js') ?>" defer></script>
  <script src="<?= asset('js/admin/studio.js') ?>" defer></script>
  <script src="<?= asset('js/admin/multiselect.js') ?>" defer></script>
  <script src="<?= asset('js/admin/dashboard-v40.js') ?>" defer></script>
</body>
</html>
