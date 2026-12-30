import * as THREE from '../vendor/three.module.js';
import { mountParcelView } from '../parcelles.js';

/**
 * Atelier 3D pour Parcelles & Cultures, Irrigation et Résidus agricoles :
 * les actions apparaissent sur le modèle 3D (comme avant) ; cliquer sur une
 * action ouvre le panneau avec la page classique du module (formulaires
 * d'origine, import des images, listes, statistiques).
 */

const STYLES_BY_PAGE = {
  irrigation: ['public/css/irrigation.css'],
  residus: ['public/css/module-c.css', 'public/css/residus-stock.css'],
  'budget-depenses': ['public/css/budget.css'],
  equipements: ['public/css/equipment-health.css'],
  boutique: ['public/css/boutique.css'],
  forum: ['public/css/forum.css'],
};

function esc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function ensureStyles(hrefs) {
  hrefs.forEach((href) => {
    if (document.querySelector(`link[data-ag3d-classic-css="${href}"]`)) return;
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = href;
    link.dataset.ag3dClassicCss = href;
    document.head.appendChild(link);
  });
}

export function createClassicStudio({
  rootEl,
  panelEl,
  onDataMutated,
  actions,
  defaultAction,
  closeSelector,
  actionDataAttr,
  layerId,
}) {
  if (!rootEl || !panelEl) {
    return {
      enter() {}, leave() {}, updatePositions() {}, isActive: () => false,
      isPanelOpen: () => false, closePanel() {}, getData: () => null,
    };
  }

  const ACTIONS = {};
  (actions || []).forEach((a) => { ACTIONS[a.id] = a; });
  const ACTION_ORDER = (actions || []).map((a) => a.id);

  const bodyEl = panelEl.querySelector('.ag3d-drawer-body');
  const titleEl = panelEl.querySelector('.ag3d-drawer-head h2');
  const subEl = panelEl.querySelector('.ag3d-drawer-head p');
  const closeBtn = closeSelector ? panelEl.querySelector(closeSelector) : null;

  const layer = document.createElement('div');
  layer.className = 'ag3d-zone-actions';
  if (layerId) layer.id = layerId;
  layer.hidden = true;
  rootEl.appendChild(layer);

  const actionBtns = new Map();
  const proj = new THREE.Vector3();
  let currentZone = null;
  let previousFocus = null;
  let stateAction = null;
  let activeHost = null;
  let seq = 0;

  function release(host) {
    if (!host) return;
    host.querySelectorAll('[data-image-input]').forEach((input) => {
      input.dispatchEvent(new Event('parcel-dispose'));
    });
  }

  function mountActions(zone) {
    layer.replaceChildren();
    actionBtns.clear();
    (zone.actions || []).forEach((a) => {
      if (!ACTIONS[a.id]) return;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ag3d-action is-off';
      btn.setAttribute(actionDataAttr, a.id);
      btn.setAttribute('aria-label', `${ACTIONS[a.id].label} — ${zone.label || ''}`);
      btn.innerHTML = `
        <span class="ag3d-action-icon" aria-hidden="true">${ACTIONS[a.id].icon}</span>
        <span class="ag3d-action-text">
          <strong>${esc(ACTIONS[a.id].label)}</strong>
          <small data-hint>…</small>
        </span>
        <span class="ag3d-action-go" aria-hidden="true">→</span>
      `;
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        showAction(a.id);
      });
      layer.appendChild(btn);
      actionBtns.set(a.id, btn);
    });
  }

  function updateHints() {
    actionBtns.forEach((btn, id) => {
      const el = btn.querySelector('[data-hint]');
      if (el) el.textContent = ACTIONS[id].subtitle || '';
    });
  }

  function setActiveActionButton(id) {
    actionBtns.forEach((btn, key) => {
      const on = key === id;
      btn.classList.toggle('is-active', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }

  function updatePositions(camera) {
    if (!currentZone || layer.hidden || !camera) return;
    const width = rootEl.clientWidth || window.innerWidth;
    const height = rootEl.clientHeight || window.innerHeight;
    (currentZone.actions || []).forEach((action) => {
      const btn = actionBtns.get(action.id);
      if (!btn) return;
      proj.copy(action.position).project(camera);
      if (proj.z > 1 || proj.z < -1) {
        btn.classList.remove('is-ready');
        btn.classList.add('is-off');
        return;
      }
      const w = btn.offsetWidth || 210;
      const h = btn.offsetHeight || 46;
      const x = Math.max(w / 2 + 8, Math.min(width - w / 2 - 8, (proj.x * 0.5 + 0.5) * width));
      const y = Math.max(104 + h, Math.min(height - 82, (-proj.y * 0.5 + 0.5) * height));
      btn.classList.remove('is-off');
      btn.classList.add('is-ready');
      btn.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) translate(-50%, -100%)`;
    });
  }

  function renderDock(active) {
    return `<nav class="irr3d-dock" aria-label="Actions">${ACTION_ORDER.map((id) => `
      <button type="button" class="irr3d-dock-btn${id === active ? ' is-active' : ''}" ${actionDataAttr}="${id}" aria-pressed="${id === active}">
        ${ACTIONS[id].icon}<span>${esc(ACTIONS[id].short)}</span>
      </button>`).join('')}</nav>`;
  }

  function wire(container, host, baseUrl) {
    // Wire rules confirmation modals (Forum & Boutique) inside 3D studio panels
    [
      ['[data-frm-post-form]', '[data-frm-rules-modal]', '[data-frm-rules-check]', '[data-frm-rules-confirm]', '[data-frm-rules-cancel]'],
      ['[data-btq-publish-form]', '[data-btq-rules-modal]', '[data-btq-rules-check]', '[data-btq-rules-confirm]', '[data-btq-rules-cancel]'],
    ].forEach(([fSel, mSel, cSel, okSel, noSel]) => {
      const pf = container.querySelector(fSel);
      const md = container.querySelector(mSel);
      const ck = md?.querySelector(cSel);
      const ok = md?.querySelector(okSel);
      const af = pf?.querySelector('input[name="accept_rules"]');
      if (!pf || !md || !ck || !ok || !af) return;
      const closeM = () => { md.hidden = true; };
      ck.addEventListener('change', () => { ok.disabled = !ck.checked; });
      md.querySelectorAll(noSel).forEach((b) => b.addEventListener('click', closeM));
      md.addEventListener('click', (ev) => { if (ev.target === md) closeM(); });
      pf.addEventListener('submit', (ev) => {
        if (af.value === '1') return;
        if (typeof pf.checkValidity === 'function' && !pf.checkValidity()) return;
        ev.preventDefault();
        ev.stopImmediatePropagation();
        ck.checked = false;
        ok.disabled = true;
        md.hidden = false;
      });
      ok.addEventListener('click', () => {
        if (!ck.checked) return;
        af.value = '1';
        closeM();
        pf.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
      });
    });

    container.querySelectorAll('form').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        if (e.defaultPrevented) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const actionAttr = form.getAttribute('action') || baseUrl;
        if (method === 'GET') {
          e.preventDefault();
          const params = new URLSearchParams(new FormData(form, e.submitter || undefined));
          const sep = actionAttr.includes('?') ? '&' : '?';
          await load(host, `${actionAttr}${sep}${params.toString()}`);
          return;
        }
        e.preventDefault();
        const body = new FormData(form, e.submitter || undefined);
        await load(host, actionAttr, { method: 'POST', body });
        if (onDataMutated) {
          try { await onDataMutated(); } catch { /* rafraîchissement secondaire */ }
        }
      });
    });

    container.querySelectorAll('a[href]').forEach((link) => {
      const href = link.getAttribute('href') || '';
      if (!href.startsWith('index.php?page=') || href.includes('export=') || link.target === '_blank') return;
      link.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        e.preventDefault();
        load(host, href);
      });
    });
  }

  async function load(host, url, fetchOptions = null) {
    if (!host) return;
    const req = ++seq;
    release(activeHost);
    activeHost = host;
    host.innerHTML = '<div class="ag3d-crud-loading">Chargement du module…</div>';
    try {
      const resp = await fetch(url, { credentials: 'same-origin', ...(fetchOptions || {}) });
      const html = await resp.text();
      if (req !== seq) return;
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const main = doc.querySelector('main#contenu') || doc.querySelector('main');
      const respUrl = new URL(resp.url || url, location.href);
      if (!main || respUrl.searchParams.get('page') === 'connexion') {
        host.innerHTML = `<p class="ag3d-empty">Impossible d’afficher ce module ici. <a href="${esc(url)}">Ouvrir la page complète</a>.</p>`;
        return;
      }
      ensureStyles(STYLES_BY_PAGE[respUrl.searchParams.get('page') || ''] || []);
      release(host);
      const wrapper = document.createElement('div');
      wrapper.className = 'ag3d-crud-embed';
      wrapper.innerHTML = main.innerHTML;
      host.replaceChildren(wrapper);
      if (main.classList.contains('ma-main')) {
        wrapper.classList.add('ma');
        mountParcelView(wrapper);
      }
      wire(wrapper, host, resp.url || url);
      if (bodyEl) bodyEl.scrollTop = 0;
    } catch {
      if (req !== seq) return;
      host.innerHTML = `<p class="ag3d-empty">Erreur réseau. <a href="${esc(url)}">Ouvrir la page complète</a>.</p>`;
    }
  }

  function showAction(id) {
    if (!ACTIONS[id]) return;
    stateAction = id;
    const action = ACTIONS[id];
    if (titleEl) titleEl.textContent = action.title;
    if (subEl) subEl.textContent = action.subtitle;
    setActiveActionButton(id);
    if (panelEl.hidden) openShell();
    bodyEl.innerHTML = `${renderDock(id)}<div class="irr3d-view"><div class="ag3d-classic-host" data-classic-host></div></div>`;
    const host = bodyEl.querySelector('[data-classic-host]');
    activeHost = host;
    const url = `index.php?page=${encodeURIComponent(action.page)}`;
    load(host, url).then(() => {
      if (action.anchor) {
        const target = host?.querySelector(action.anchor);
        if (target) target.scrollIntoView({ block: 'start' });
      }
    });
  }

  function openShell() {
    previousFocus = document.activeElement;
    for (const sib of rootEl.children) {
      if (sib !== panelEl) sib.inert = true;
    }
    panelEl.hidden = false;
    document.body.classList.add('ag3d-drawer-open');
    requestAnimationFrame(() => panelEl.classList.add('is-open'));
    if (closeBtn) closeBtn.focus({ preventScroll: true });
  }

  function closePanel() {
    if (panelEl.hidden) return;
    seq++;
    release(activeHost);
    activeHost = null;
    panelEl.classList.remove('is-open');
    panelEl.hidden = true;
    for (const sib of rootEl.children) sib.inert = false;
    document.body.classList.remove('ag3d-drawer-open');
    stateAction = null;
    setActiveActionButton(null);
    const back = previousFocus;
    previousFocus = null;
    if (back && typeof back.focus === 'function') back.focus({ preventScroll: true });
  }

  function enter(zone) {
    currentZone = zone;
    if (layer.dataset.zone !== (zone && zone.id)) {
      layer.dataset.zone = zone.id;
      mountActions(zone);
    }
    layer.hidden = false;
    updateHints();
    if (defaultAction && !panelEl.hidden) showAction(defaultAction);
  }

  function leave() {
    if (!panelEl.hidden) closePanel();
    layer.hidden = true;
    currentZone = null;
    stateAction = null;
    setActiveActionButton(null);
  }

  function onBodyClick(e) {
    const target = e.target instanceof Element ? e.target : null;
    if (!target) return;
    const act = target.closest(`[${actionDataAttr}]`);
    if (act) {
      e.preventDefault();
      if (act.disabled) return;
      showAction(act.getAttribute(actionDataAttr));
      return;
    }
    if (target.closest(closeSelector)) {
      closePanel();
      return;
    }
  }

  if (bodyEl) bodyEl.addEventListener('click', onBodyClick);
  if (closeBtn) closeBtn.addEventListener('click', closePanel);

  return {
    enter,
    leave,
    updatePositions,
    isActive: () => currentZone !== null,
    isPanelOpen: () => !panelEl.hidden,
    closePanel,
    getData: () => null,
  };
}
