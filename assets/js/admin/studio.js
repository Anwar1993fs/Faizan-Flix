/**
 * Faizan Flix Studio — Admin Helper JS
 */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    // Select-all checkboxes for bulk operations
    const allCb = document.querySelector('[data-select-all]');
    if (allCb) {
      allCb.addEventListener('change', () => {
        document.querySelectorAll('[data-row-check]').forEach((cb) => {
          cb.checked = allCb.checked;
        });
      });
    }

    // Inline confirmation dialog (no browser alert/confirm for standard actions where possible)
    document.querySelectorAll('[data-confirm]').forEach((el) => {
      el.addEventListener('click', (e) => {
        const msg = el.getAttribute('data-confirm') || 'Are you sure?';
        if (!window.confirm(msg)) {
          e.preventDefault();
        }
      });
    });

    // Auto-slugify title fields
    const titleInput = document.querySelector('[data-slug-source]');
    const slugInput = document.querySelector('[data-slug-target]');
    if (titleInput && slugInput && !slugInput.value) {
      titleInput.addEventListener('input', () => {
        if (slugInput.dataset.touched === '1') return;
        slugInput.value = titleInput.value.toLowerCase().trim()
          .replace(/[^a-z0-9\s-]/g, '')
          .replace(/[\s-]+/g, '-')
          .replace(/^-|-$/g, '');
      });
      slugInput.addEventListener('input', () => { slugInput.dataset.touched = '1'; });
    }
  });
})();
