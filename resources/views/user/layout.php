<?php
use App\Core\Request;
use App\Services\SettingsService;

$siteName = SettingsService::site('site_name', 'Faizan Flix');
$pageTitle = isset($title) && $title ? ($title . ' — ' . $siteName) : ($siteName . ' — ' . SettingsService::site('tagline', 'Premium Cinema Platform'));
$metaDesc = $metaDescription ?? SettingsService::site('tagline', 'Discover authorized movies, web series and TV shows on Faizan Flix.');
$canonical = $canonicalUrl ?? (Request::baseUrl() . Request::path());
$curPath = Request::path();
$searchPh = SettingsService::site('search_placeholder', 'Search movies, web series, TV shows...');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#080808">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <link rel="canonical" href="<?= e($canonical) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
  <link rel="manifest" href="<?= url('manifest.json') ?>">
  <link rel="icon" type="image/svg+xml" href="<?= asset('icons/faizan-flix-icon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700;800;900&display=swap">
  <link rel="stylesheet" href="<?= asset('css/design-tokens.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/global.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/animations.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/user.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/sidebar.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/player.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
  <?php if (!empty($jsonLd)): ?>
    <script type="application/ld+json"><?= $jsonLd ?></script>
  <?php endif; ?>
</head>
<body<?= !empty($flashMessage) ? ' data-flash-msg="' . e($flashMessage) . '" data-flash-type="' . e($flashType ?? 'info') . '"' : '' ?>>
  <header class="ff-header">
    <button type="button" class="btn btn-icon btn-ghost" data-sidebar-toggle aria-label="Toggle Menu"><?= icon('menu', 20) ?></button>
    <a href="<?= url('/') ?>" class="ff-brand">
      <img src="<?= asset('icons/faizan-flix-icon.svg') ?>" alt="<?= e($siteName) ?>" class="logo-glow">
      <span><?= e($siteName) ?></span>
    </a>
    <nav class="ff-header-nav" aria-label="Quick Navigation">
      <a href="<?= url('/') ?>" class="ff-header-link<?= $curPath === '/' ? ' active' : '' ?>">Home</a>
      <a href="<?= url('movies') ?>" class="ff-header-link<?= $curPath === '/movies' ? ' active' : '' ?>">Movies</a>
      <a href="<?= url('web-series') ?>" class="ff-header-link<?= $curPath === '/web-series' ? ' active' : '' ?>">Series</a>
      <a href="<?= url('tv-shows') ?>" class="ff-header-link<?= $curPath === '/tv-shows' ? ' active' : '' ?>">TV Shows</a>
    </nav>
    <?php if (SettingsService::feature('search')): ?>
    <form class="ff-search-wrap" action="<?= url('search') ?>" method="GET" role="search">
      <div class="ff-search-box">
        <?= icon('search', 17) ?>
        <input type="search" name="q" value="<?= e((string)Request::get('q', '')) ?>" placeholder="<?= e($searchPh) ?>" autocomplete="off" data-live-search aria-label="Search">
      </div>
      <div class="ff-search-suggest" data-search-suggest></div>
    </form>
    <?php endif; ?>
    <div style="margin-left:auto;display:flex;align-items:center;gap:6px;">
      <?php if (SettingsService::feature('search')): ?>
        <button type="button" class="btn btn-icon btn-ghost ff-mobile-search-trigger" data-mobile-search-open aria-label="Open Search"><?= icon('search', 20) ?></button>
      <?php endif; ?>
      <a href="<?= url('settings') ?>" class="btn btn-icon btn-ghost" title="Settings" aria-label="Settings"><?= icon('settings', 19) ?></a>
    </div>
  </header>

  <div class="ff-sidebar-backdrop"></div>

  <div class="ff-shell">
    <aside class="ff-floating-sidebar" data-sb-key="ff_user_sb" data-sb-mode="user" aria-label="Main Navigation">
      <div class="ff-sb-head">
        <div class="ff-sb-logo"><img src="<?= asset('icons/faizan-flix-icon.svg') ?>" alt="<?= e($siteName) ?>"></div>
        <span class="ff-sb-brand-text"><?= e($siteName) ?></span>
        <button type="button" class="ff-sb-toggle" data-sb-toggle aria-label="Collapse or Expand Sidebar"><?= icon('chevron-left', 14) ?></button>
      </div>

      <button type="button" class="ff-sb-search-btn" data-sb-open-search data-sb-tip="Search" aria-label="Search Sidebar">
        <?= icon('search', 16) ?>
        <span class="ff-sb-search-text">Search titles...</span>
        <span class="ff-sb-kbd">/</span>
      </button>

      <!-- Internal Sliding Search Panel -->
      <div class="ff-sidebar-panel" data-sb-panel="search">
        <div class="ff-sb-panel-head">
          <button type="button" class="ff-sb-back" data-sb-back aria-label="Back"><?= icon('chevron-left', 14) ?></button>
          <strong style="font-size:0.88rem;">Quick Search</strong>
        </div>
        <input type="search" class="ff-sb-search-input" data-sb-search-input placeholder="Search movies &amp; series...">
        <div class="ff-sb-search-results" data-sb-search-results>
          <div style="padding:10px;color:var(--sidebar-muted);font-size:0.82rem;">Type at least 2 characters to search.</div>
        </div>
      </div>

      <nav class="ff-sb-scroll" data-sb-nav>
        <div class="ff-sb-group">
          <div class="ff-sb-group-title">Discover</div>
          <a href="<?= url('/') ?>" class="ff-sidebar-item<?= $curPath === '/' ? ' is-active' : '' ?>" data-sb-tip="Home"><span class="ff-sidebar-icon"><?= icon('home', 18) ?></span><span class="ff-sidebar-label">Home</span></a>
          <a href="<?= url('trending') ?>" class="ff-sidebar-item<?= $curPath === '/trending' ? ' is-active' : '' ?>" data-sb-tip="Trending"><span class="ff-sidebar-icon"><?= icon('flame', 18) ?></span><span class="ff-sidebar-label">Trending</span></a>
          <a href="<?= url('recent') ?>" class="ff-sidebar-item<?= $curPath === '/recent' ? ' is-active' : '' ?>" data-sb-tip="Recently Added"><span class="ff-sidebar-icon"><?= icon('clock', 18) ?></span><span class="ff-sidebar-label">Recently Added</span></a>
          <a href="<?= url('popular') ?>" class="ff-sidebar-item<?= $curPath === '/popular' ? ' is-active' : '' ?>" data-sb-tip="Popular"><span class="ff-sidebar-icon"><?= icon('star', 18) ?></span><span class="ff-sidebar-label">Popular</span></a>
        </div>

        <div class="ff-sb-group">
          <div class="ff-sb-group-title">Entertainment</div>
          <?php if (SettingsService::feature('movies')): ?>
            <a href="<?= url('movies') ?>" class="ff-sidebar-item<?= $curPath === '/movies' ? ' is-active' : '' ?>" data-sb-tip="Movies"><span class="ff-sidebar-icon"><?= icon('film', 18) ?></span><span class="ff-sidebar-label">Movies</span></a>
          <?php endif; ?>
          <?php if (SettingsService::feature('web_series')): ?>
            <a href="<?= url('web-series') ?>" class="ff-sidebar-item<?= $curPath === '/web-series' ? ' is-active' : '' ?>" data-sb-tip="Web Series"><span class="ff-sidebar-icon"><?= icon('tv', 18) ?></span><span class="ff-sidebar-label">Web Series</span></a>
          <?php endif; ?>
          <?php if (SettingsService::feature('tv_shows')): ?>
            <a href="<?= url('tv-shows') ?>" class="ff-sidebar-item<?= $curPath === '/tv-shows' ? ' is-active' : '' ?>" data-sb-tip="TV Shows"><span class="ff-sidebar-icon"><?= icon('monitor', 18) ?></span><span class="ff-sidebar-label">TV Shows</span></a>
          <?php endif; ?>
        </div>

        <div class="ff-sb-group ff-sb-submenu-wrap" data-open="false">
          <button type="button" class="ff-sidebar-item" data-sb-submenu-toggle data-sb-tip="Explore">
            <span class="ff-sidebar-icon"><?= icon('grid', 18) ?></span>
            <span class="ff-sidebar-label">Explore</span>
            <span class="ff-sb-chevron"><?= icon('chevron-down', 15) ?></span>
          </button>
          <div class="ff-sb-submenu-grid">
            <div class="ff-sb-submenu-inner">
              <a href="<?= url('explore/categories') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Categories</span></a>
              <a href="<?= url('explore/genres') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Genres</span></a>
              <a href="<?= url('explore/languages') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Languages</span></a>
              <a href="<?= url('explore/years') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Release Years</span></a>
              <a href="<?= url('explore/quality') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Quality</span></a>
            </div>
          </div>
        </div>

        <div class="ff-sb-group ff-sb-submenu-wrap" data-open="false">
          <button type="button" class="ff-sidebar-item" data-sb-submenu-toggle data-sb-tip="Library">
            <span class="ff-sidebar-icon"><?= icon('heart', 18) ?></span>
            <span class="ff-sidebar-label">Library</span>
            <span class="ff-sb-chevron"><?= icon('chevron-down', 15) ?></span>
          </button>
          <div class="ff-sb-submenu-grid">
            <div class="ff-sb-submenu-inner">
              <a href="<?= url('library/continue-watching') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Continue Watching</span></a>
              <a href="<?= url('library/history') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Watch History</span></a>
              <a href="<?= url('library/watch-later') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Watch Later</span></a>
              <a href="<?= url('library/favourites') ?>" class="ff-sidebar-item"><span class="ff-sidebar-label">Favourites</span></a>
            </div>
          </div>
        </div>

        <div class="ff-sb-group">
          <div class="ff-sb-group-title">Support</div>
          <a href="<?= url('request') ?>" class="ff-sidebar-item<?= $curPath === '/request' ? ' is-active' : '' ?>" data-sb-tip="Movie Request"><span class="ff-sidebar-icon"><?= icon('message', 18) ?></span><span class="ff-sidebar-label">Movie Request</span></a>
          <a href="<?= url('report') ?>" class="ff-sidebar-item<?= $curPath === '/report' ? ' is-active' : '' ?>" data-sb-tip="Report Broken Link"><span class="ff-sidebar-icon"><?= icon('flag', 18) ?></span><span class="ff-sidebar-label">Report Broken Link</span></a>
          <a href="<?= url('contact') ?>" class="ff-sidebar-item<?= $curPath === '/contact' ? ' is-active' : '' ?>" data-sb-tip="Contact Us"><span class="ff-sidebar-icon"><?= icon('info', 18) ?></span><span class="ff-sidebar-label">Contact Us</span></a>
          <a href="<?= url('settings') ?>" class="ff-sidebar-item<?= $curPath === '/settings' ? ' is-active' : '' ?>" data-sb-tip="Settings"><span class="ff-sidebar-icon"><?= icon('settings', 18) ?></span><span class="ff-sidebar-label">Settings</span></a>
        </div>
      </nav>
    </aside>

    <main class="ff-main">
      <?= $content ?? '' ?>

      <footer class="ff-footer">
        <div class="ff-footer-grid">
          <div>
            <a href="<?= url('/') ?>" class="ff-brand" style="margin-bottom:10px;">
              <img src="<?= asset('icons/faizan-flix-icon.svg') ?>" alt="<?= e($siteName) ?>">
              <span><?= e($siteName) ?></span>
            </a>
            <p class="text-secondary" style="font-size:0.86rem;max-width:300px;margin-top:8px;">
              <?= e(SettingsService::site('footer_description')) ?>
            </p>
          </div>
          <div>
            <h4>Explore</h4>
            <ul>
              <li><a href="<?= url('movies') ?>">Movies</a></li>
              <li><a href="<?= url('web-series') ?>">Web Series</a></li>
              <li><a href="<?= url('tv-shows') ?>">TV Shows</a></li>
              <li><a href="<?= url('trending') ?>">Trending</a></li>
            </ul>
          </div>
          <div>
            <h4>Categories</h4>
            <ul>
              <li><a href="<?= url('search?category=bollywood') ?>">Bollywood</a></li>
              <li><a href="<?= url('search?category=hollywood') ?>">Hollywood</a></li>
              <li><a href="<?= url('search?category=south-indian') ?>">South Indian</a></li>
              <li><a href="<?= url('search?category=korean') ?>">Korean</a></li>
            </ul>
          </div>
          <div>
            <h4>Support</h4>
            <ul>
              <li><a href="<?= url('request') ?>">Movie Request</a></li>
              <li><a href="<?= url('report') ?>">Report Link</a></li>
              <li><a href="<?= url('contact') ?>">Contact</a></li>
              <li><a href="<?= url('faq') ?>">FAQ</a></li>
            </ul>
          </div>
          <div>
            <h4>Legal</h4>
            <ul>
              <li><a href="<?= url('about') ?>">About Us</a></li>
              <li><a href="<?= url('privacy-policy') ?>">Privacy Policy</a></li>
              <li><a href="<?= url('terms') ?>">Terms &amp; Conditions</a></li>
              <li><a href="<?= url('copyright') ?>">Copyright &amp; Takedown</a></li>
            </ul>
          </div>
        </div>
        <div class="ff-footer-bottom">
          <span><?= e(SettingsService::site('copyright_text', '© ' . date('Y') . ' Faizan Flix. All rights reserved.')) ?></span>
          <a href="#top" class="btn btn-sm btn-ghost" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;"><?= icon('arrow-up', 14) ?> Back To Top</a>
        </div>
      </footer>
    </main>
  </div>

  <nav class="ff-bottom-nav" aria-label="Mobile Navigation">
    <a href="<?= url('/') ?>" class="ff-bottom-item<?= $curPath === '/' ? ' active' : '' ?>"><?= icon('home', 19) ?><span>Home</span></a>
    <a href="<?= url('trending') ?>" class="ff-bottom-item<?= $curPath === '/trending' ? ' active' : '' ?>"><?= icon('flame', 19) ?><span>Trending</span></a>
    <a href="<?= url('movies') ?>" class="ff-bottom-item<?= $curPath === '/movies' ? ' active' : '' ?>"><?= icon('film', 19) ?><span>Movies</span></a>
    <a href="<?= url('web-series') ?>" class="ff-bottom-item<?= $curPath === '/web-series' ? ' active' : '' ?>"><?= icon('tv', 19) ?><span>Series</span></a>
    <a href="<?= url('library/favourites') ?>" class="ff-bottom-item<?= str_starts_with($curPath, '/library') ? ' active' : '' ?>"><?= icon('heart', 19) ?><span>Library</span></a>
  </nav>

  <div id="ff-toast-container" aria-live="polite" aria-atomic="true"></div>
  <script>window.FF_BASE = <?= json_encode(rtrim(url('/'), '/')) ?>;</script>
  <script src="<?= asset('js/components/toast.js') ?>" defer></script>
  <script src="<?= asset('js/components/sidebar.js') ?>" defer></script>
  <script src="<?= asset('js/core/app.js') ?>" defer></script>
  <script src="<?= asset('js/user/library.js') ?>" defer></script>
  <script src="<?= asset('js/user/search.js') ?>" defer></script>
  <script src="<?= asset('js/player/cinema-player.js') ?>" defer></script>
</body>
</html>
