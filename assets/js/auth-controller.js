/**
 * Code.XR Cyber Glass Login — Staged View Transition Controller
 * Supports: login <-> forgot, mfa <-> recovery.
 * Coordinates fade-out -> fragment convergence -> circular energy ring -> reveal.
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    const card = document.querySelector('[data-auth-card]');
    const ring = document.querySelector('[data-auth-ring]');
    if (!card) return;

    let busy = false;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function switchView(targetName) {
      if (busy) return;
      const current = card.querySelector('.ff-auth-view.is-active');
      const target = card.querySelector('.ff-auth-view[data-view="' + targetName + '"]');
      if (!target || current === target) return;

      busy = true;

      const finish = () => {
        if (current) {
          current.classList.remove('is-active', 'is-exiting');
          current.setAttribute('aria-hidden', 'true');
        }
        target.classList.add('is-active', 'is-entering');
        target.setAttribute('aria-hidden', 'false');
        card.classList.remove('is-converging');

        const firstInput = target.querySelector('input:not([type="hidden"])');
        if (firstInput) firstInput.focus();

        setTimeout(() => {
          target.classList.remove('is-entering');
          busy = false;
        }, reduced ? 20 : 420);
      };

      if (reduced) {
        finish();
        return;
      }

      // Stage B: Fade & blur outgoing form
      if (current) current.classList.add('is-exiting');
      // Stage C: Converge geometric fragments
      card.classList.add('is-converging');
      // Stage D: Trigger circular cyan energy ring
      if (ring) {
        ring.classList.remove('is-animating');
        void ring.offsetWidth;
        ring.classList.add('is-animating');
      }

      // Stage E: Reveal incoming form
      setTimeout(finish, 260);
    }

    card.querySelectorAll('[data-auth-switch]').forEach((btn) => {
      btn.addEventListener('click', () => {
        switchView(btn.getAttribute('data-auth-switch'));
      });
    });

    // Show/hide password toggle
    card.querySelectorAll('[data-auth-pw-toggle]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
      });
    });

    // Prevent duplicate form submission & show loading label
    card.querySelectorAll('form').forEach((form) => {
      form.addEventListener('submit', () => {
        const submit = form.querySelector('.ff-auth-submit');
        if (submit) {
          submit.disabled = true;
          submit.dataset.orig = submit.textContent;
          submit.textContent = 'Verifying...';
        }
      });
    });

    // 6-digit MFA boxes sync into hidden input
    const mfaHidden = card.querySelector('[data-mfa-combined]');
    const mfaDigits = Array.from(card.querySelectorAll('.ff-mfa-digit'));
    if (mfaDigits.length && mfaHidden) {
      const syncMfa = () => {
        mfaHidden.value = mfaDigits.map((d) => d.value.replace(/\D/g, '')).join('');
      };
      mfaDigits.forEach((inp, idx) => {
        inp.addEventListener('input', () => {
          inp.value = inp.value.replace(/\D/g, '').slice(0, 1);
          syncMfa();
          if (inp.value && mfaDigits[idx + 1]) mfaDigits[idx + 1].focus();
        });
        inp.addEventListener('keydown', (e) => {
          if (e.key === 'Backspace' && !inp.value && mfaDigits[idx - 1]) {
            mfaDigits[idx - 1].focus();
          }
        });
      });
    }
  });
})();
