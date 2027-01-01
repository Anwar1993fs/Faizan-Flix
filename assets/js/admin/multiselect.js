/**
 * Faizan Flix Studio — Global Reusable Multi-Selection System
 * Supports: individual select, Select All visible (with indeterminate state),
 * Shift-click range selection, Invert Selection, Clear Selection,
 * mobile long-press toggle, row highlighting, and animated floating bulk toolbar.
 */
(function () {
  'use strict';

  function initMultiSelect(form) {
    const master = form.querySelector('[data-ms-all]');
    const checks = Array.from(form.querySelectorAll('[data-ms-item]'));
    const bar = form.querySelector('[data-ms-bar]') || document.querySelector('[data-ms-bar-for="' + (form.id || '') + '"]');
    const countEls = form.querySelectorAll('[data-ms-count]');
    const barCountEls = bar ? bar.querySelectorAll('[data-ms-count]') : [];
    const actionInput = form.querySelector('[data-ms-action]');
    let lastIndex = -1;

    if (!checks.length) return;

    function sync() {
      const selected = checks.filter((c) => c.checked);
      const n = selected.length;
      checks.forEach((c) => {
        const row = c.closest('tr, .ms-card');
        if (row) row.classList.toggle('is-selected', c.checked);
      });
      if (master) {
        master.checked = n > 0 && n === checks.length;
        master.indeterminate = n > 0 && n < checks.length;
      }
      countEls.forEach((el) => { el.textContent = String(n); });
      barCountEls.forEach((el) => { el.textContent = String(n); });
      if (bar) bar.classList.toggle('visible', n > 0);
    }

    if (master) {
      master.addEventListener('change', () => {
        checks.forEach((c) => { c.checked = master.checked; });
        sync();
      });
    }

    checks.forEach((cb, idx) => {
      cb.addEventListener('click', (e) => {
        if (e.shiftKey && lastIndex >= 0 && lastIndex !== idx) {
          const start = Math.min(lastIndex, idx);
          const end = Math.max(lastIndex, idx);
          for (let i = start; i <= end; i++) {
            checks[i].checked = cb.checked;
          }
        }
        lastIndex = idx;
        sync();
      });

      // Mobile long-press selection on parent row
      const row = cb.closest('tr, .ms-card');
      if (row) {
        let pressTimer = null;
        row.addEventListener('touchstart', (e) => {
          if (e.target.closest('a, button, input')) return;
          pressTimer = setTimeout(() => {
            cb.checked = !cb.checked;
            sync();
          }, 480);
        }, { passive: true });
        row.addEventListener('touchend', () => clearTimeout(pressTimer), { passive: true });
        row.addEventListener('touchmove', () => clearTimeout(pressTimer), { passive: true });
      }
    });

    // Clear / Invert buttons
    const clearBtns = Array.from(form.querySelectorAll('[data-ms-clear]')).concat(bar ? Array.from(bar.querySelectorAll('[data-ms-clear]')) : []);
    clearBtns.forEach((btn) => btn.addEventListener('click', () => {
      checks.forEach((c) => { c.checked = false; });
      sync();
    }));

    const invertBtns = Array.from(form.querySelectorAll('[data-ms-invert]')).concat(bar ? Array.from(bar.querySelectorAll('[data-ms-invert]')) : []);
    invertBtns.forEach((btn) => btn.addEventListener('click', () => {
      checks.forEach((c) => { c.checked = !c.checked; });
      sync();
    }));

    // Bulk action buttons
    const actionBtns = Array.from(form.querySelectorAll('[data-ms-submit]')).concat(bar ? Array.from(bar.querySelectorAll('[data-ms-submit]')) : []);
    actionBtns.forEach((btn) => btn.addEventListener('click', (e) => {
      e.preventDefault();
      const act = btn.getAttribute('data-ms-submit');
      const n = checks.filter((c) => c.checked).length;
      if (n === 0) {
        if (window.FFToast) window.FFToast.warning('Please select at least one record.');
        return;
      }
      const confirmMsg = btn.getAttribute('data-ms-confirm');
      if (confirmMsg) {
        const msg = confirmMsg.replace('{count}', String(n));
        if (!window.confirm(msg)) return;
      }
      if (actionInput) actionInput.value = act;
      form.submit();
    }));

    sync();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-multiselect-form]').forEach(initMultiSelect);
  });
})();
