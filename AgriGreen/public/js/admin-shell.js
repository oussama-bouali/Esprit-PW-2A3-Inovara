/* Gestion du tiroir latéral mobile du Back Office Admin (compatible CSP strict). */
(function () {
  'use strict';
  if (typeof document === 'undefined') return;
  const toggle = document.querySelector('[data-adm-toggle]');
  const backdrop = document.querySelector('[data-adm-backdrop]');
  if (!toggle) return;

  const setOpen = (open) => {
    document.body.classList.toggle('adm-sidebar-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  toggle.addEventListener('click', () => {
    setOpen(!document.body.classList.contains('adm-sidebar-open'));
  });
  if (backdrop) {
    backdrop.addEventListener('click', () => setOpen(false));
  }
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setOpen(false);
  });
})();
