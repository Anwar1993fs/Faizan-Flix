/**
 * Faizan Flix Global Toast Notification System
 * Mandatory Spec:
 * - Position: Exact Screen Center
 * - Duration: 3000ms
 * - Animation: Soft Fade In / Soft Fade Out
 * - One visible toast at a time, queued, duplicate prevented
 * - Sound: Disabled | Progress Bar: Disabled | Background Overlay: Disabled
 */
(function (global) {
  'use strict';

  const DURATION_MS = 3000;
  const ICONS = {
    success: '<svg class="ff-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>',
    error: '<svg class="ff-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
    warning: '<svg class="ff-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    info: '<svg class="ff-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
    processing: '<svg class="ff-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>',
    download: '<svg class="ff-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>'
  };

  let container = null;
  let queue = [];
  let active = false;
  let lastKey = '';
  let lastTime = 0;

  function ensureContainer() {
    if (!container) {
      container = document.getElementById('ff-toast-container');
      if (!container) {
        container = document.createElement('div');
        container.id = 'ff-toast-container';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'true');
        document.body.appendChild(container);
      }
    }
    return container;
  }

  function showNext() {
    if (active || queue.length === 0) return;
    active = true;
    const item = queue.shift();
    const root = ensureContainer();
    root.innerHTML = '';

    const el = document.createElement('div');
    el.className = 'ff-toast ff-toast-' + item.type;
    el.setAttribute('role', item.type === 'error' ? 'alert' : 'status');
    el.innerHTML = (ICONS[item.type] || ICONS.info) + '<span></span>';
    el.querySelector('span').textContent = item.message;
    root.appendChild(el);

    requestAnimationFrame(() => el.classList.add('visible'));

    setTimeout(() => {
      el.classList.remove('visible');
      setTimeout(() => {
        if (el.parentNode) el.parentNode.removeChild(el);
        active = false;
        showNext();
      }, 300);
    }, DURATION_MS);
  }

  function toast(message, type) {
    if (!message) return;
    const safeType = ICONS[type] ? type : 'info';
    const key = safeType + ':' + String(message);
    const now = Date.now();
    // Prevent duplicate spam
    if (key === lastKey && now - lastTime < 1500) return;
    lastKey = key;
    lastTime = now;
    queue.push({ message: String(message), type: safeType });
    showNext();
  }

  global.FFToast = {
    show: toast,
    success: (m) => toast(m, 'success'),
    error: (m) => toast(m, 'error'),
    warning: (m) => toast(m, 'warning'),
    info: (m) => toast(m, 'info'),
    processing: (m) => toast(m, 'processing'),
    download: (m) => toast(m, 'download'),
  };
})(window);
