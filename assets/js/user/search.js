/**
 * Faizan Flix Live Search & Combined Filter Toggle
 */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const input = document.querySelector('[data-live-search]');
    const box = document.querySelector('[data-search-suggest]');
    const wrap = document.querySelector('.ff-search-wrap');
    const mobileTrigger = document.querySelector('[data-mobile-search-open]');

    if (mobileTrigger && wrap && input) {
      mobileTrigger.addEventListener('click', () => {
        wrap.classList.toggle('mobile-open');
        if (wrap.classList.contains('mobile-open')) input.focus();
      });
    }

    const filterBtn = document.querySelector('[data-filter-toggle]');
    const filterPanel = document.querySelector('[data-filter-panel]');
    if (filterBtn && filterPanel) {
      filterBtn.addEventListener('click', () => filterPanel.classList.toggle('open'));
    }

    if (!input || !box) return;
    let timer = null;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { box.classList.remove('open'); box.innerHTML = ''; return; }
      timer = setTimeout(() => {
        const base = window.FF_BASE || '';
        fetch(base + '/api/search?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
          .then((r) => r.json())
          .then((data) => {
            const items = (data && data.items) || [];
            if (!items.length) {
              box.innerHTML = '<div style="padding:12px;color:var(--ff-text-muted);font-size:0.86rem;">No matching results found.</div>';
            } else {
              box.innerHTML = items.map((it) => {
                const thumb = it.thumbnail_url ? '<img class="ff-suggest-thumb" src="' + it.thumbnail_url.replace(/"/g, '&quot;') + '" alt="">' : '<div class="ff-suggest-thumb"></div>';
                const href = base + (it.content_type === 'movie' ? '/movie/' : '/series/') + encodeURIComponent(it.slug);
                return '<a class="ff-suggest-item" href="' + href + '">' + thumb +
                  '<div style="min-width:0"><div style="font-weight:600;font-size:0.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' +
                  it.title.replace(/</g, '&lt;') + '</div><div style="font-size:0.75rem;color:var(--ff-text-secondary);">' +
                  (it.release_year || '') + ' • ' + (it.quality_label || it.content_type) + '</div></div></a>';
              }).join('');
            }
            box.classList.add('open');
          }).catch(() => {});
      }, 260);
    });

    document.addEventListener('click', (e) => {
      if (!e.target.closest('.ff-search-wrap')) {
        box.classList.remove('open');
      }
    });
  });
})();
