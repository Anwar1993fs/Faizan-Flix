/**
 * Faizan Flix — Floating Morphing Liquid Glass Sidebar Controller
 * Powers both User and Admin sidebars:
 * - Expand / collapse morphing capsule (persisted in localStorage)
 * - Non-clipped floating hover/focus tooltips when collapsed
 * - Smooth nested submenu accordions
 * - Internal glass panel transitions (Search / Library / Notifications)
 * - Admin profile popover menu
 */
(function () {
  'use strict';

  let tooltipEl = null;
  function ensureTooltip() {
    if (!tooltipEl) {
      tooltipEl = document.createElement('div');
      tooltipEl.id = 'ff-sb-tooltip';
      document.body.appendChild(tooltipEl);
    }
    return tooltipEl;
  }

  function showTooltip(target, text) {
    if (!text) return;
    const tip = ensureTooltip();
    const r = target.getBoundingClientRect();
    tip.textContent = text;
    tip.style.left = (r.right + 12) + 'px';
    tip.style.top = (r.top + r.height / 2 - tip.offsetHeight / 2) + 'px';
    tip.classList.add('visible');
  }
  function hideTooltip() {
    if (tooltipEl) tooltipEl.classList.remove('visible');
  }

  function initSidebar(sidebar) {
    const storageKey = sidebar.getAttribute('data-sb-key') || 'ff_sb_collapsed';
    const toggleBtn = sidebar.querySelector('[data-sb-toggle]');
    const headerMenuBtn = document.querySelector('[data-sidebar-toggle]');
    const backdrop = document.querySelector('.ff-sidebar-backdrop');
    const navBody = sidebar.querySelector('[data-sb-nav]');
    const searchBtn = sidebar.querySelector('[data-sb-open-search]');
    const searchPanel = sidebar.querySelector('[data-sb-panel="search"]');
    const searchInput = sidebar.querySelector('[data-sb-search-input]');
    const searchResults = sidebar.querySelector('[data-sb-search-results]');
    const profileBtn = sidebar.querySelector('[data-sb-profile-btn]');
    const profileMenu = sidebar.querySelector('[data-sb-profile-menu]');

    const applyState = (collapsed) => {
      if (window.innerWidth > 1023) {
        sidebar.classList.toggle('is-collapsed', collapsed);
        document.body.classList.toggle('ff-sb-collapsed', collapsed);
        if (collapsed) closePanel();
      }
      hideTooltip();
    };

    try {
      if (localStorage.getItem(storageKey) === '1' && window.innerWidth > 1023) {
        applyState(true);
      }
    } catch {}

    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        const next = !sidebar.classList.contains('is-collapsed');
        applyState(next);
        try { localStorage.setItem(storageKey, next ? '1' : '0'); } catch {}
      });
    }

    if (headerMenuBtn) {
      headerMenuBtn.addEventListener('click', (e) => {
        if (window.innerWidth <= 1023) {
          e.stopImmediatePropagation();
          sidebar.classList.toggle('open');
          if (backdrop) backdrop.classList.toggle('open');
        } else if (toggleBtn) {
          e.stopImmediatePropagation();
          toggleBtn.click();
        }
      }, true);
    }

    if (backdrop) {
      backdrop.addEventListener('click', () => {
        sidebar.classList.remove('open');
        backdrop.classList.remove('open');
      });
    }

    // Nested submenus
    sidebar.querySelectorAll('[data-sb-submenu-toggle]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (sidebar.classList.contains('is-collapsed')) {
          applyState(false);
          try { localStorage.setItem(storageKey, '0'); } catch {}
        }
        const wrap = btn.closest('.ff-sb-submenu-wrap');
        if (!wrap) return;
        const isOpen = wrap.getAttribute('data-open') === 'true';
        wrap.setAttribute('data-open', isOpen ? 'false' : 'true');
      });
    });

    // Internal panel transitions
    function openPanel(panel) {
      if (!panel || !navBody) return;
      if (sidebar.classList.contains('is-collapsed')) {
        applyState(false);
        try { localStorage.setItem(storageKey, '0'); } catch {}
      }
      navBody.style.display = 'none';
      sidebar.querySelectorAll('.ff-sidebar-panel').forEach((p) => p.classList.remove('is-open'));
      panel.classList.add('is-open');
      if (panel === searchPanel && searchInput) {
        setTimeout(() => searchInput.focus(), 80);
      }
    }
    function closePanel() {
      sidebar.querySelectorAll('.ff-sidebar-panel').forEach((p) => p.classList.remove('is-open'));
      if (navBody) navBody.style.display = '';
    }

    if (searchBtn && searchPanel) {
      searchBtn.addEventListener('click', () => openPanel(searchPanel));
    }
    sidebar.querySelectorAll('[data-sb-back]').forEach((b) => b.addEventListener('click', closePanel));

    // Functional live search inside sidebar panel
    if (searchInput && searchResults) {
      const mode = sidebar.getAttribute('data-sb-mode') || 'user';
      let timer = null;
      searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        const q = searchInput.value.trim().toLowerCase();
        if (mode === 'admin') {
          const items = Array.from(sidebar.querySelectorAll('.ff-sidebar-item[href]'));
          const matches = q
            ? items.filter((a) => (a.textContent || '').toLowerCase().includes(q))
            : items.slice(0, 8);
          searchResults.innerHTML = matches.length
            ? matches.map((a) => '<a class="ff-sidebar-item" href="' + a.getAttribute('href') + '"><span class="ff-sidebar-label">' + (a.textContent || '').trim().replace(/</g, '&lt;') + '</span></a>').join('')
            : '<div style="padding:10px;color:var(--sidebar-muted);font-size:0.82rem;">No matching admin modules.</div>';
          return;
        }
        if (q.length < 2) {
          searchResults.innerHTML = '<div style="padding:10px;color:var(--sidebar-muted);font-size:0.82rem;">Type at least 2 characters to search movies &amp; series.</div>';
          return;
        }
        timer = setTimeout(() => {
          const base = window.FF_BASE || '';
          fetch(base + '/api/search?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
            .then((r) => r.json())
            .then((data) => {
              const items = (data && data.items) || [];
              searchResults.innerHTML = items.length
                ? items.map((it) => {
                    const href = base + (it.content_type === 'movie' ? '/movie/' : '/series/') + encodeURIComponent(it.slug);
                    return '<a class="ff-sidebar-item" href="' + href + '"><span class="ff-sidebar-label">' + String(it.title).replace(/</g, '&lt;') + '</span></a>';
                  }).join('')
                : '<div style="padding:10px;color:var(--sidebar-muted);font-size:0.82rem;">No results found.</div>';
            }).catch(() => {});
        }, 240);
      });
    }

    // Tooltips on hover/focus when collapsed
    sidebar.querySelectorAll('[data-sb-tip]').forEach((el) => {
      const label = el.getAttribute('data-sb-tip');
      el.addEventListener('mouseenter', () => {
        if (sidebar.classList.contains('is-collapsed') && window.innerWidth > 1023) showTooltip(el, label);
      });
      el.addEventListener('mouseleave', hideTooltip);
      el.addEventListener('focus', () => {
        if (sidebar.classList.contains('is-collapsed') && window.innerWidth > 1023) showTooltip(el, label);
      });
      el.addEventListener('blur', hideTooltip);
    });

    // Admin profile popover
    if (profileBtn && profileMenu) {
      profileBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        profileMenu.classList.toggle('open');
      });
      document.addEventListener('click', (e) => {
        if (!e.target.closest('.ff-sb-footer')) profileMenu.classList.remove('open');
      });
    }

    // Escape closes internal panel or mobile drawer
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closePanel();
        if (profileMenu) profileMenu.classList.remove('open');
        sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('open');
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.ff-floating-sidebar').forEach(initSidebar);
  });
})();
