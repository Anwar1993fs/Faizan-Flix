/**
 * Faizan Flix Core UI Controller
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    // Sticky header compact transition
    const header = document.querySelector('.ff-header');
    if (header) {
      window.addEventListener('scroll', () => {
        header.classList.toggle('scrolled', window.scrollY > 18);
      }, { passive: true });
    }

    // Sidebar toggle (desktop collapse / mobile drawer)
    const menuBtn = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.querySelector('.ff-sidebar, .adm-sidebar');
    const backdrop = document.querySelector('.ff-sidebar-backdrop');
    if (menuBtn && sidebar) {
      menuBtn.addEventListener('click', () => {
        if (window.innerWidth <= 1023) {
          sidebar.classList.toggle('open');
          if (backdrop) backdrop.classList.toggle('open');
        } else {
          document.body.classList.toggle('sidebar-collapsed');
        }
      });
    }
    if (backdrop && sidebar) {
      backdrop.addEventListener('click', () => {
        sidebar.classList.remove('open');
        backdrop.classList.remove('open');
      });
    }

    // Liquid ripple click effect
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn, .ff-capsule, .ff-player-btn');
      if (!btn || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      const rect = btn.getBoundingClientRect();
      const size = Math.max(rect.width, rect.height);
      const circle = document.createElement('span');
      circle.className = 'ripple-effect';
      circle.style.width = circle.style.height = size + 'px';
      circle.style.left = (e.clientX - rect.left - size / 2) + 'px';
      circle.style.top = (e.clientY - rect.top - size / 2) + 'px';
      btn.appendChild(circle);
      setTimeout(() => circle.remove(), 550);
    });

    // Hero slider
    const hero = document.querySelector('[data-hero-slider]');
    if (hero) {
      const slides = hero.querySelectorAll('.ff-hero-slide');
      const dots = hero.querySelectorAll('.ff-hero-dot');
      let idx = 0;
      const show = (i) => {
        idx = (i + slides.length) % slides.length;
        slides.forEach((s, n) => s.classList.toggle('active', n === idx));
        dots.forEach((d, n) => d.classList.toggle('active', n === idx));
      };
      dots.forEach((d, n) => d.addEventListener('click', () => show(n)));
      if (slides.length > 1) {
        setInterval(() => show(idx + 1), 6500);
      }
    }

    // Generic tabs
    document.querySelectorAll('[data-tabs]').forEach((group) => {
      const buttons = group.querySelectorAll('.tab-btn');
      const targetId = group.getAttribute('data-tabs');
      const scope = targetId ? document.getElementById(targetId) : document;
      buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
          const panel = btn.getAttribute('data-tab');
          buttons.forEach((b) => b.classList.toggle('active', b === btn));
          if (scope) {
            scope.querySelectorAll('[data-tab-panel]').forEach((p) => {
              p.style.display = p.getAttribute('data-tab-panel') === panel ? '' : 'none';
            });
          }
        });
      });
    });

    // Flash toast from data attribute
    const flash = document.body.getAttribute('data-flash-msg');
    const flashType = document.body.getAttribute('data-flash-type') || 'info';
    if (flash && window.FFToast) {
      window.FFToast.show(flash, flashType);
    }

    // Show/hide password toggle
    document.querySelectorAll('[data-pw-toggle]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
      });
    });

    // Register service worker on public pages only
    if ('serviceWorker' in navigator && !location.pathname.includes('/admin') && !location.pathname.includes('/installer')) {
      const base = window.FF_BASE || '';
      navigator.serviceWorker.register(base + '/service-worker.js').catch(() => {});
    }
  });
})();
