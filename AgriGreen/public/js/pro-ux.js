/**
 * AgriGreen — Executive Global UX Engine
 * - Top reading/scroll progress bar
 * - Floating Back-to-Top button (auto-avoids Support/AI FAB & 3D mode)
 * - Sticky header glass elevation on scroll
 * - Password strength meter on account sign-up
 * - Global toast notifications (Export feedback, Copy link, etc.)
 * - Dismissible flash/alert banners
 * - Smart form double-submit guard with inline spinner
 * - Automatic responsive table scroll wrappers
 */
(function () {
  'use strict';

  const isEn = () => document.documentElement.lang === 'en';
  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Global Toast Helper
  let toastContainer = null;
  const showToast = (message, tone) => {
    if (!message) return;
    if (!toastContainer) {
      toastContainer = document.createElement('div');
      toastContainer.className = 'ag-ux-toast-stack';
      toastContainer.setAttribute('aria-live', 'polite');
      document.body.appendChild(toastContainer);
    }
    const item = document.createElement('div');
    item.className = 'ag-ux-toast' + (tone ? ' ag-ux-toast--' + tone : '');
    const icon = tone === 'error' ? '!' : (tone === 'info' ? '↓' : '✓');
    const icoSpan = document.createElement('span');
    icoSpan.className = 'ag-ux-toast-ico';
    icoSpan.setAttribute('aria-hidden', 'true');
    icoSpan.textContent = icon;
    const textSpan = document.createElement('span');
    textSpan.textContent = message;
    item.append(icoSpan, textSpan);
    toastContainer.appendChild(item);

    requestAnimationFrame(() => item.classList.add('is-visible'));
    window.setTimeout(() => {
      item.classList.remove('is-visible');
      window.setTimeout(() => item.remove(), 260);
    }, 3200);
  };
  window.agToast = showToast;

  // 2. Top Scroll Progress Bar + Back-to-Top Pill + Sticky Header Elevation
  const progressBar = document.createElement('div');
  progressBar.className = 'ag-scroll-progress';
  progressBar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progressBar);

  const hasSupportFab = Boolean(document.querySelector('.ag-support-fab, [data-support-fab]'));
  const backTopBtn = document.createElement('button');
  backTopBtn.type = 'button';
  backTopBtn.className = 'ag-back-top' + (hasSupportFab ? ' has-support-fab' : '');
  backTopBtn.setAttribute('aria-label', isEn() ? 'Back to top' : 'Retour en haut');
  backTopBtn.title = isEn() ? 'Back to top' : 'Retour en haut';
  backTopBtn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>';
  backTopBtn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
  });
  document.body.appendChild(backTopBtn);

  const stickyHeaders = document.querySelectorAll('.space-bar, .adm-topbar');
  const farm3dRoot = document.getElementById('ag3d-root');
  let scrollRaf = 0;
  let cachedDocH = 0;
  let lastScrolledState = null;
  let lastBackTopState = null;
  let lastProgressActive = null;

  const measureDocHeight = () => {
    cachedDocH = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
  };
  measureDocHeight();
  if (typeof ResizeObserver !== 'undefined') {
    new ResizeObserver(measureDocHeight).observe(document.body);
  }

  const updateScrollUi = () => {
    scrollRaf = 0;
    const is3dVisible = farm3dRoot && !farm3dRoot.hidden;
    const y = window.scrollY || 0;
    const docH = cachedDocH;

    const scrolled = y > 12;
    if (scrolled !== lastScrolledState) {
      lastScrolledState = scrolled;
      stickyHeaders.forEach(h => h.classList.toggle('is-scrolled', scrolled));
    }

    if (is3dVisible || docH < 240) {
      if (lastProgressActive !== false) {
        lastProgressActive = false;
        progressBar.style.transform = 'scaleX(0)';
        progressBar.classList.remove('is-active');
      }
    } else {
      const pct = Math.min(1, Math.max(0, y / docH));
      progressBar.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
      const active = y > 24;
      if (active !== lastProgressActive) {
        lastProgressActive = active;
        progressBar.classList.toggle('is-active', active);
      }
    }

    const showTop = !is3dVisible && y > 380;
    if (showTop !== lastBackTopState) {
      lastBackTopState = showTop;
      backTopBtn.classList.toggle('is-visible', showTop);
    }
  };

  const onScroll = () => {
    if (!scrollRaf) scrollRaf = requestAnimationFrame(updateScrollUi);
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', () => {
    measureDocHeight();
    onScroll();
  }, { passive: true });
  updateScrollUi();

  // 3. Password Strength Meter (Account Sign-up)
  document.querySelectorAll('[data-pw-strength]').forEach(input => {
    const wrap = input.closest('label, .form-control');
    const meter = wrap?.querySelector('[data-pw-meter]');
    const labelEl = meter?.querySelector('[data-pw-label]');
    if (!meter || !labelEl) return;

    const evaluate = () => {
      const val = input.value || '';
      if (!val.length) {
        meter.hidden = true;
        meter.dataset.level = '0';
        return;
      }
      meter.hidden = false;
      let score = 0;
      if (val.length >= 8) score++;
      if (val.length >= 12) score++;
      if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score++;
      if (/\d/.test(val)) score++;
      if (/[^a-zA-Z0-9]/.test(val)) score++;
      const level = val.length < 6 ? 1 : Math.min(4, Math.max(1, Math.ceil(score * 0.8)));
      meter.dataset.level = String(level);
      const labels = isEn()
        ? ['', 'Weak — add more characters', 'Fair — mix numbers & letters', 'Good — solid password', 'Strong — excellent security']
        : ['', 'Faible — ajoutez des caractères', 'Moyen — ajoutez chiffres & majuscules', 'Bon — mot de passe solide', 'Excellent — sécurité optimale'];
      labelEl.textContent = labels[level] || '';
    };

    input.addEventListener('input', evaluate);
    evaluate();
  });

  // 4. Instant Export Feedback Toast (Excel / PDF / Word)
  document.addEventListener('click', e => {
    const opt = e.target.closest('[data-export-dropdown] a.ag-export-opt');
    if (!opt) return;
    const href = (opt.getAttribute('href') || '').toLowerCase();
    const en = isEn();
    if (href.includes('pdf')) {
      showToast(en ? 'Opening A4 PDF report…' : 'Ouverture du rapport PDF A4…', 'info');
    } else if (href.includes('word')) {
      showToast(en ? 'Preparing Word (.doc) document…' : 'Préparation du document Word (.doc)…', 'info');
    } else {
      showToast(en ? 'Downloading Excel (.xlsx) workbook…' : 'Téléchargement du classeur Excel (.xlsx)…', 'info');
    }
  });

  // 5. Copy Link & Print Guide Actions (Ecological Guides & Reports)
  document.addEventListener('click', e => {
    const copyBtn = e.target.closest('[data-copy-link]');
    if (copyBtn) {
      e.preventDefault();
      const url = copyBtn.dataset.copyLink || window.location.href;
      const done = () => showToast(isEn() ? 'Article link copied to clipboard!' : 'Lien de l’article copié !', 'success');
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(done).catch(done);
      } else {
        const ta = document.createElement('textarea');
        ta.value = url;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (_) {}
        ta.remove();
        done();
      }
      return;
    }

    const printBtn = e.target.closest('[data-print-page]');
    if (printBtn) {
      e.preventDefault();
      window.print();
    }
  });

  // 6. Dismissible Flash Banners
  const alertNodes = document.querySelectorAll('.ag-flash-banner, .irr-alert, .ce-alert, .ma-notice, section.sheet[role="status"], section.sheet[role="alert"], p.sheet[role="status"], p.sheet[role="alert"]');
  alertNodes.forEach(node => {
    if (node.querySelector('.ag-dismiss-btn') || node.closest('.ag3d-root, .notification-panel')) return;
    node.classList.add('ag-dismissible');
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'ag-dismiss-btn';
    close.setAttribute('aria-label', isEn() ? 'Dismiss message' : 'Fermer le message');
    close.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
    close.addEventListener('click', () => {
      node.classList.add('is-dismissing');
      window.setTimeout(() => node.remove(), 220);
    });
    node.appendChild(close);
  });

  // 7. Smart Double-Submit Guard & Tactile Loading State
  document.addEventListener('submit', e => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.method || 'get').toLowerCase() !== 'post') return;
    if (form.dataset.noLoading === '1' || form.classList.contains('ag-support-form') || form.closest('.ag-support-panel')) return;
    if (e.defaultPrevented) return;
    if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;

    const btn = e.submitter instanceof HTMLElement ? e.submitter : form.querySelector('button[type="submit"], button:not([type])');
    if (!btn || btn.classList.contains('is-loading')) return;

    btn.classList.add('is-loading');
    btn.setAttribute('aria-busy', 'true');
    window.setTimeout(() => {
      btn.classList.remove('is-loading');
      btn.removeAttribute('aria-busy');
    }, 6500);
  });

  window.addEventListener('pageshow', () => {
    document.querySelectorAll('.is-loading[aria-busy="true"]').forEach(btn => {
      btn.classList.remove('is-loading');
      btn.removeAttribute('aria-busy');
    });
  });

  // 8. Responsive Table Scroll Wrappers (prevents horizontal page overflow on narrow viewports)
  document.querySelectorAll('.space-main table, .adm-main table').forEach(tbl => {
    if (tbl.closest('.table-wrap, .ag-table-scroll, .adm-table-wrap, .irr-table-wrap, .bd-table-wrap')) return;
    const parent = tbl.parentElement;
    if (!parent) return;
    const wrapper = document.createElement('div');
    wrapper.className = 'ag-table-scroll';
    parent.insertBefore(wrapper, tbl);
    wrapper.appendChild(tbl);
  });
})();
