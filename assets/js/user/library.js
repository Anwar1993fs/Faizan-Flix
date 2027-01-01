/**
 * Faizan Flix Local Visitor Library (Device/Browser-Specific — No User Login Required)
 */
(function (global) {
  'use strict';

  const KEYS = {
    fav: 'ff_favourites',
    later: 'ff_watch_later',
    history: 'ff_watch_history',
    progress: 'ff_continue_watching',
    searches: 'ff_recent_searches',
  };

  function read(key) {
    try {
      const raw = localStorage.getItem(key);
      const val = raw ? JSON.parse(raw) : [];
      return Array.isArray(val) ? val : [];
    } catch { return []; }
  }
  function write(key, val) {
    try { localStorage.setItem(key, JSON.stringify(val)); } catch {}
  }

  function toggleItem(key, item, label) {
    const list = read(key);
    const idx = list.findIndex((x) => String(x.id) === String(item.id));
    let added = false;
    if (idx >= 0) {
      list.splice(idx, 1);
      if (global.FFToast) global.FFToast.info('Removed from ' + label);
    } else {
      list.unshift(Object.assign({}, item, { saved_at: Date.now() }));
      added = true;
      if (global.FFToast) global.FFToast.success('Added to ' + label);
    }
    write(key, list.slice(0, 200));
    return added;
  }

  global.FFLibrary = {
    list: (type) => read(KEYS[type] || KEYS.history),
    has: (type, id) => read(KEYS[type] || KEYS.fav).some((x) => String(x.id) === String(id)),
    toggleFav: (item) => toggleItem(KEYS.fav, item, 'Favourites'),
    toggleLater: (item) => toggleItem(KEYS.later, item, 'Watch Later'),
    recordHistory: (item) => {
      const list = read(KEYS.history).filter((x) => String(x.id) !== String(item.id));
      list.unshift(Object.assign({}, item, { viewed_at: Date.now() }));
      write(KEYS.history, list.slice(0, 100));
    },
    saveProgress: (item, currentTime, duration) => {
      if (!duration || duration < 10) return;
      const pct = Math.min(100, Math.round((currentTime / duration) * 100));
      const list = read(KEYS.progress).filter((x) => String(x.id) !== String(item.id));
      if (pct < 96) {
        list.unshift(Object.assign({}, item, { time: Math.floor(currentTime), duration: Math.floor(duration), percent: pct, updated_at: Date.now() }));
      }
      write(KEYS.progress, list.slice(0, 40));
    },
    remove: (type, id) => {
      const key = KEYS[type];
      if (!key) return;
      write(key, read(key).filter((x) => String(x.id) !== String(id)));
    },
    clear: (type) => {
      if (type === 'all') {
        Object.values(KEYS).forEach((k) => localStorage.removeItem(k));
        if (global.FFToast) global.FFToast.success('All local library data cleared');
      } else if (KEYS[type]) {
        localStorage.removeItem(KEYS[type]);
        if (global.FFToast) global.FFToast.success('Cleared successfully');
      }
    },
    addSearch: (q) => {
      q = String(q || '').trim();
      if (!q) return;
      const list = read(KEYS.searches).filter((x) => x.toLowerCase() !== q.toLowerCase());
      list.unshift(q);
      write(KEYS.searches, list.slice(0, 10));
    },
    getSearches: () => read(KEYS.searches),
  };

  // Wire up save buttons via event delegation
  document.addEventListener('click', (e) => {
    const favBtn = e.target.closest('[data-fav-btn]');
    if (favBtn) {
      e.preventDefault();
      const item = JSON.parse(favBtn.getAttribute('data-item') || '{}');
      const added = global.FFLibrary.toggleFav(item);
      favBtn.classList.toggle('active', added);
    }
    const laterBtn = e.target.closest('[data-later-btn]');
    if (laterBtn) {
      e.preventDefault();
      const item = JSON.parse(laterBtn.getAttribute('data-item') || '{}');
      const added = global.FFLibrary.toggleLater(item);
      laterBtn.classList.toggle('active', added);
    }
    const shareBtn = e.target.closest('[data-share-btn]');
    if (shareBtn) {
      e.preventDefault();
      const shareUrl = shareBtn.getAttribute('data-url') || location.href;
      if (navigator.share) {
        navigator.share({ title: document.title, url: shareUrl }).catch(() => {});
      } else if (navigator.clipboard) {
        navigator.clipboard.writeText(shareUrl).then(() => global.FFToast && global.FFToast.success('Link copied to clipboard'));
      }
    }
  });
})(window);
