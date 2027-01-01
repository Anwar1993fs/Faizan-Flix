/**
 * Faizan Flix Studio — Admin Dashboard V40 Motion & SVG Chart Engine
 * Zero external dependencies. Animates only real DB-backed metrics.
 * Respects prefers-reduced-motion.
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Animated count-up statistics (requestAnimationFrame)
    document.querySelectorAll('[data-v40-count]').forEach((el) => {
      const target = parseInt(el.getAttribute('data-v40-count') || '0', 10) || 0;
      const suffix = el.getAttribute('data-v40-suffix') || '';
      if (reduced || target === 0) {
        el.textContent = target.toLocaleString() + suffix;
        return;
      }
      const duration = 620;
      const start = performance.now();
      const step = (now) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(target * eased).toLocaleString() + suffix;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });

    // 2. Animated SVG Area Line draw
    document.querySelectorAll('.v40-area-line').forEach((path) => {
      try {
        const len = path.getTotalLength();
        path.style.strokeDasharray = String(len);
        path.style.strokeDashoffset = reduced ? '0' : String(len);
        if (!reduced) {
          requestAnimationFrame(() => {
            requestAnimationFrame(() => {
              path.style.strokeDashoffset = '0';
            });
          });
        }
      } catch {}
    });

    // 3. Animated Semicircular Gauge Arc
    document.querySelectorAll('[data-v40-gauge]').forEach((arc) => {
      const pct = Math.max(0, Math.min(100, parseFloat(arc.getAttribute('data-v40-gauge') || '0')));
      try {
        const len = arc.getTotalLength();
        arc.style.strokeDasharray = String(len);
        const targetOffset = len - (len * pct) / 100;
        arc.style.strokeDashoffset = reduced ? String(targetOffset) : String(len);
        if (!reduced) {
          requestAnimationFrame(() => {
            requestAnimationFrame(() => {
              arc.style.strokeDashoffset = String(targetOffset);
            });
          });
        }
      } catch {}
    });

    // 4. Animated Bar Chart heights
    document.querySelectorAll('[data-v40-bar]').forEach((bar) => {
      const pct = Math.max(4, Math.min(100, parseFloat(bar.getAttribute('data-v40-bar') || '4')));
      if (reduced) {
        bar.style.height = pct + '%';
      } else {
        bar.style.height = '4%';
        setTimeout(() => { bar.style.height = pct + '%'; }, 90);
      }
    });
  });
})();
