/* AgriGreen — Ajoute automatiquement un bouton Afficher / Masquer à chaque champ mot de passe du site. */
(function () {
  'use strict';

  const EYE_OPEN = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
  const EYE_OFF = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.4 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c6.4 0 10 7 10 7a21.8 21.8 0 0 1-3.17 4.49"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M2 2l20 20"/></svg>';

  const isEn = () => document.documentElement.lang === 'en';
  const showLabel = () => isEn() ? 'Show password' : 'Afficher le mot de passe';
  const hideLabel = () => isEn() ? 'Hide password' : 'Masquer le mot de passe';

  const enhanceInput = (input) => {
    if (!(input instanceof HTMLInputElement) || input.dataset.pwEnhanced === '1') return;
    if (input.parentElement?.classList.contains('pw-field-wrap')) return;
    input.dataset.pwEnhanced = '1';

    const wrap = document.createElement('span');
    wrap.className = 'pw-field-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle-btn';
    btn.setAttribute('aria-pressed', 'false');
    btn.setAttribute('aria-label', showLabel());
    btn.title = showLabel();
    btn.innerHTML = EYE_OPEN;

    btn.addEventListener('click', () => {
      const revealing = input.type === 'password';
      input.type = revealing ? 'text' : 'password';
      btn.setAttribute('aria-pressed', revealing ? 'true' : 'false');
      const lbl = revealing ? hideLabel() : showLabel();
      btn.setAttribute('aria-label', lbl);
      btn.title = lbl;
      btn.innerHTML = revealing ? EYE_OFF : EYE_OPEN;
      input.focus({ preventScroll: true });
    });

    wrap.appendChild(btn);
  };

  const scan = (root = document) => {
    root.querySelectorAll('input[type="password"]').forEach(enhanceInput);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => scan());
  } else {
    scan();
  }
})();
