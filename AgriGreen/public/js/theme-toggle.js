/* AgriGreen — Theme manager (Light / Dark) with animated Sun <-> Moon toggle and 3D Dusk sync. */
(function () {
  'use strict';
  const STORAGE_KEY = 'agrigreen_theme';
  const root = document.documentElement;

  function getSavedTheme() {
    try {
      return localStorage.getItem(STORAGE_KEY) === 'dark' ? 'dark' : 'light';
    } catch {
      return 'light';
    }
  }

  function applyTheme(theme, animate = false) {
    const dark = theme === 'dark';
    if (animate) {
      root.classList.add('is-theme-switching');
      window.setTimeout(() => root.classList.remove('is-theme-switching'), 420);
    }
    if (dark) {
      root.setAttribute('data-theme', 'dark');
    } else {
      root.removeAttribute('data-theme');
    }
    try {
      localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light');
    } catch {}
    syncButtons(dark);
    window.dispatchEvent(new CustomEvent('agrigreen:theme-change', { detail: { dark } }));
  }

  function syncButtons(dark) {
    const en = root.lang === 'en';
    const label = dark
      ? (en ? 'Switch to light mode' : 'Passer en mode clair')
      : (en ? 'Switch to dark mode' : 'Passer en mode sombre');
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
    });
  }

  // Apply saved theme immediately before first paint to avoid flash.
  const initialDark = getSavedTheme() === 'dark';
  if (initialDark) {
    root.setAttribute('data-theme', 'dark');
  }

  function wire() {
    syncButtons(root.getAttribute('data-theme') === 'dark');
    document.addEventListener('click', (e) => {
      const target = e.target instanceof Element ? e.target.closest('[data-theme-toggle]') : null;
      if (!target) return;
      e.preventDefault();
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      target.classList.remove('is-animating');
      void target.offsetWidth;
      target.classList.add('is-animating');
      window.setTimeout(() => target.classList.remove('is-animating'), 520);
      applyTheme(next, true);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', wire);
  } else {
    wire();
  }
})();
