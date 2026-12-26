import { mountParcelView } from '../parcelles.js';

function esc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function fmtNum(val, decimals = 0) {
  return Number(val || 0).toLocaleString('fr-FR', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  });
}

function renderSummaryHtml(zoneId, data) {
  if (!data) {
    return '<p class="ag3d-empty">Données indisponibles. Ouvrez la page complète pour réessayer.</p>';
  }

  if (zoneId === 'parcelles') {
    const parcelles = data.parcelles || [];
    const cultures = data.cultures || [];
    const totalHa = parcelles.reduce((s, p) => s + Number(p.superficie || 0), 0);
    const usedHa = parcelles.reduce((s, p) => s + Number(p.used_area || 0), 0);
    const listHtml = parcelles.length
      ? parcelles
          .map((p) => {
            const pct = p.superficie > 0 ? Math.min(100, Math.round((p.used_area / p.superficie) * 100)) : 0;
            return `
              <div class="ag3d-item-card">
                <div class="ag3d-item-head">
                  <strong>${esc(p.nom)}</strong>
                  <span class="ag3d-pill">${fmtNum(p.superficie, 2)} ha</span>
                </div>
                <small>${esc(p.localisation || 'Localisation non précisée')} · ${esc(p.sol || 'Sol standard')} · ${p.crop_count} culture(s)</small>
                <div class="ag3d-bar" aria-label="Surface cultivée ${pct}%">
                  <span style="width:${pct}%"></span>
                </div>
                <small class="ag3d-muted">Surface cultivée : ${fmtNum(p.used_area, 2)} / ${fmtNum(p.superficie, 2)} ha (${pct}%)</small>
              </div>`;
          })
          .join('')
      : '<p class="ag3d-empty">Aucune parcelle active enregistrée. Utilisez l’onglet Gestion pour créer votre première parcelle.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Parcelles actives</span><strong>${parcelles.length}</strong></div>
        <div class="ag3d-kpi"><span>Cultures actives</span><strong>${cultures.length}</strong></div>
        <div class="ag3d-kpi"><span>Superficie totale</span><strong>${fmtNum(totalHa, 2)} ha</strong></div>
        <div class="ag3d-kpi"><span>Surface cultivée</span><strong>${fmtNum(usedHa, 2)} ha</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="parcelles">Gérer les parcelles</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="cultures">Gérer les cultures</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="ajouter-parcelle">+ Nouvelle parcelle</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="ajouter-culture">+ Nouvelle culture</button>
      </div>
      <h4 class="ag3d-sec-title">Vos parcelles enregistrées</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'irrigation') {
    const irr = data.irrigation || {};
    const k = irr.kpis || {};
    const plans = irr.plans || [];
    const listHtml = plans.length
      ? plans
          .map(
            (pl) => `
          <div class="ag3d-item-card">
            <div class="ag3d-item-head">
              <strong>${esc(pl.nom)}</strong>
              <span class="ag3d-pill ${pl.statut === 'Actif' ? 'is-ok' : ''}">${esc(pl.statut)}</span>
            </div>
            <small>${esc(pl.methode)} · Tous les ${pl.frequence} jour(s)</small>
          </div>`
          )
          .join('')
      : '<p class="ag3d-empty">Aucun plan d’irrigation enregistré pour le moment.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Plans actifs</span><strong>${k.active_plans ?? 0} / ${k.total_plans ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Volume cumulé</span><strong>${fmtNum(k.total_water, 1)} m³</strong></div>
        <div class="ag3d-kpi"><span>Arrosages</span><strong>${k.total_arrosages ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>En retard</span><strong>${k.overdue_plans ?? 0}</strong></div>
      </div>
      <h4 class="ag3d-sec-title">Plans d’irrigation</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'depenses') {
    const dep = data.depenses || {};
    const cats = dep.by_category || [];
    const maxCat = cats.reduce((m, c) => Math.max(m, Number(c.total || 0)), 1);
    const chartHtml = cats.length
      ? cats
          .map((c) => {
            const pct = Math.round((Number(c.total || 0) / maxCat) * 100);
            return `
              <div class="ag3d-chart-row">
                <div class="ag3d-chart-meta"><span>${esc(c.categorie)}</span><strong>${fmtNum(c.total, 2)} DT</strong></div>
                <div class="ag3d-bar"><span style="width:${pct}%"></span></div>
              </div>`;
          })
          .join('')
      : '<p class="ag3d-empty">Aucune dépense enregistrée.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Total dépenses</span><strong>${fmtNum(dep.total, 2)} DT</strong></div>
        <div class="ag3d-kpi"><span>Opérations</span><strong>${dep.count ?? 0}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="depenses">Saisir une dépense</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="budget-depenses">Mon budget &amp; graphiques</button>
      </div>
      <h4 class="ag3d-sec-title">Répartition par catégorie</h4>
      <div class="ag3d-list">${chartHtml}</div>
    `;
  }

  if (zoneId === 'equipements') {
    const eq = data.equipements || {};
    const items = eq.items || [];
    const listHtml = items.length
      ? items
          .map((item) => {
            const ok = item.etat === 'Opérationnel';
            return `
              <div class="ag3d-item-card">
                <div class="ag3d-item-head">
                  <strong>${esc(item.nom)}</strong>
                  <span class="ag3d-pill ${ok ? 'is-ok' : 'is-warn'}">${esc(item.etat)}</span>
                </div>
                <small>${esc(item.type)} · Acquis le ${esc(item.date_acquisition || '—')}</small>
              </div>`;
          })
          .join('')
      : '<p class="ag3d-empty">Aucun équipement enregistré dans votre parc.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Total parc</span><strong>${eq.total ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Opérationnels</span><strong>${eq.operational ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Maintenance</span><strong>${eq.maintenance ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>En panne</span><strong>${eq.broken ?? 0}</strong></div>
      </div>
      <h4 class="ag3d-sec-title">Matériel agricole</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'residus') {
    const res = data.residus || {};
    const annonces = res.annonces || [];
    const listHtml = annonces.length
      ? annonces
          .map(
            (a) => `
          <div class="ag3d-item-card">
            <div class="ag3d-item-head">
              <strong>${esc(a.titre)}</strong>
              <span class="ag3d-pill">${fmtNum(a.quantite, 1)} ${esc(a.unite)}</span>
            </div>
            <small>${esc(a.type)} · Statut : ${esc(a.statut)}</small>
          </div>`
          )
          .join('')
      : '<p class="ag3d-empty">Aucune annonce de résidu publiée pour votre compte.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Mes annonces</span><strong>${res.count ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Volume déclaré</span><strong>${fmtNum(res.total_qty, 1)}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="residus">Catalogue &amp; demandes</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="residus-recommandations">Recommandations</button>
      </div>
      <h4 class="ag3d-sec-title">Vos annonces de résidus</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'conseils') {
    const con = data.conseils || {};
    const articles = con.articles || [];
    const listHtml = articles.length
      ? articles
          .map(
            (ar) => `
          <div class="ag3d-item-card">
            <div class="ag3d-item-head">
              <strong>${esc(ar.titre)}</strong>
              <span class="ag3d-pill">${esc(ar.categorie)}</span>
            </div>
            <small>${ar.views} vue(s)</small>
            <div class="ag3d-item-actions">
              <a class="ag3d-inline-link" href="index.php?page=conseil&id=${ar.id}">Lire l’article →</a>
            </div>
          </div>`
          )
          .join('')
      : '<p class="ag3d-empty">Aucun article écologique publié pour le moment.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Articles publiés</span><strong>${con.count ?? 0}</strong></div>
      </div>
      <h4 class="ag3d-sec-title">Conseils écologiques récents</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'boutique') {
    const btq = data.boutique || {};
    const products = btq.products || [];
    const listHtml = products.length
      ? products
          .map(
            (p) => `
          <div class="ag3d-item-card">
            <div class="ag3d-item-head">
              <strong>${esc(p.nom)}</strong>
              <span class="ag3d-pill is-ok">${fmtNum(p.prix, 2)} DT</span>
            </div>
            <small>${esc(p.type)} · ${esc(p.localisation || 'Tunisie')} · Vendeur : ${esc(p.vendeur || '—')}</small>
          </div>`
          )
          .join('')
      : '<p class="ag3d-empty">Aucune offre disponible en boutique pour le moment.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Offres actives</span><strong>${btq.available ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Total annonces</span><strong>${btq.total ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Commandes</span><strong>${btq.orders ?? 0}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="boutique">Parcourir la boutique</button>
      </div>
      <h4 class="ag3d-sec-title">Offres récentes sur le marché</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'forum') {
    const frm = data.forum || {};
    const topics = frm.topics || [];
    const listHtml = topics.length
      ? topics
          .map((t) => {
            const solved = t.statut === 'Résolu';
            return `
          <div class="ag3d-item-card">
            <div class="ag3d-item-head">
              <strong>${esc(t.titre)}</strong>
              <span class="ag3d-pill ${solved ? 'is-ok' : ''}">${esc(t.statut || 'Ouvert')}</span>
            </div>
            <small>${esc(t.categorie)} · Par ${esc(t.auteur || 'Agriculteur')} · ${t.nb_reponses ?? 0} réponse(s)</small>
          </div>`;
          })
          .join('')
      : '<p class="ag3d-empty">Aucune discussion enregistrée sur le forum pour le moment.</p>';

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>Sujets</span><strong>${frm.total_topics ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Ouverts</span><strong>${frm.open_topics ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Résolus</span><strong>${frm.resolved_topics ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>Réponses</span><strong>${frm.total_replies ?? 0}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="forum">Ouvrir le forum</button>
      </div>
      <h4 class="ag3d-sec-title">Discussions récentes</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  return '';
}

/**
 * Controls the slide-over Module Drawer with live summary + real PHP MVC CRUD integration.
 */
export function createModuleDrawer({ drawerEl, onClose, onDataMutated }) {
  const titleEl = drawerEl.querySelector('[data-drawer-title]');
  const subEl = drawerEl.querySelector('[data-drawer-subtitle]');
  const fullLinkEl = drawerEl.querySelector('[data-drawer-fulllink]');
  const closeBtn = drawerEl.querySelector('[data-drawer-close]');
  const tabSummaryBtn = drawerEl.querySelector('[data-drawer-tab="summary"]');
  const tabCrudBtn = drawerEl.querySelector('[data-drawer-tab="crud"]');
  const summaryPane = drawerEl.querySelector('[data-drawer-pane="summary"]');
  const crudPane = drawerEl.querySelector('[data-drawer-pane="crud"]');

  let currentZone = null;
  let currentData = null;
  const scrollArea = drawerEl.querySelector('.ag3d-drawer-body');
  const releaseImages = () => crudPane.querySelectorAll('[data-image-input]').forEach(input =>
    input.dispatchEvent(new Event('parcel-dispose')));
  let previousFocus;
  let currentCrudUrl = '';
  let requestNumber = 0;

  function setTab(tab, route = currentZone?.route) {
    scrollArea.scrollTop = 0;
    fullLinkEl.href = tab === 'crud' && currentCrudUrl ? currentCrudUrl : 'index.php?page=' + currentZone.route;
    tabSummaryBtn.classList.toggle('is-active', tab === 'summary');
    tabCrudBtn.classList.toggle('is-active', tab === 'crud');
    tabSummaryBtn.setAttribute('aria-selected', tab === 'summary' ? 'true' : 'false');
    tabCrudBtn.setAttribute('aria-selected', tab === 'crud' ? 'true' : 'false');
    summaryPane.hidden = tab !== 'summary';
    crudPane.hidden = tab !== 'crud';
    if (tab === 'crud' && currentZone && !crudPane.dataset.loadedFor) {
      loadCrudRoute(`index.php?page=${encodeURIComponent(route)}`);
    }
  }

  async function loadCrudRoute(url, fetchOptions = null) {
    const request = ++requestNumber;
    releaseImages();
    scrollArea.scrollTop = 0;
    currentCrudUrl = url;
    if (!crudPane.hidden) fullLinkEl.href = url;
    crudPane.innerHTML = '<div class="ag3d-crud-loading">Chargement du module…</div>';
    try {
      const resp = await fetch(url, {
        credentials: 'same-origin',
        ...fetchOptions,
      });
      const html = await resp.text();
      if (request !== requestNumber) return;
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const main = doc.querySelector('main#contenu') || doc.querySelector('main');
      if (!main || new URL(resp.url).searchParams.get('page') === 'connexion') {
        crudPane.innerHTML = `<p class="ag3d-empty">Impossible d’afficher ce module ici. <a href="${esc(url)}">Ouvrir la page complète</a>.</p>`;
        return;
      }
      crudPane.innerHTML = '';
      const wrapper = document.createElement('div');
      wrapper.className = 'ag3d-crud-embed';
      wrapper.innerHTML = main.innerHTML;
      crudPane.appendChild(wrapper);
      currentCrudUrl = resp.url || url;
      if (!crudPane.hidden) fullLinkEl.href = currentCrudUrl;
      if (main.classList.contains('ma-main')) {
        wrapper.classList.add('ma');
        prepareParcelView(wrapper);
        mountParcelView(wrapper);
      }
      crudPane.dataset.loadedFor = currentCrudUrl;
      scrollArea.scrollTop = 0;
      wireCrudInteractions(wrapper, resp.url || url);
    } catch {
      if (request !== requestNumber) return;
      crudPane.innerHTML = `<p class="ag3d-empty">Erreur réseau. <a href="${esc(url)}">Ouvrir la page complète</a>.</p>`;
    }
  }

  function prepareParcelView(wrapper) {
    const uploads = wrapper.querySelector('.ma-uploads');
    if (!uploads) return;
    const details = document.createElement('details');
    details.className = 'farm-media';
    const summary = document.createElement('summary');
    const crop = wrapper.querySelector('[data-crop-choice]');
    const en = document.documentElement.lang === 'en';
    summary.textContent = crop ? (en ? 'Photo and illustrations' : 'Photo et illustrations')
      : (en ? 'Photo and map' : 'Photo et carte');
    uploads.before(details);
    details.append(summary, uploads);
    const preview = wrapper.querySelector('.ma-preview');
    if (preview) details.append(preview);
  }

  function wireCrudInteractions(container, baseUrl) {
    container.querySelectorAll('form').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        if (e.defaultPrevented) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const actionAttr = form.getAttribute('action') || baseUrl;
        if (method === 'GET') {
          e.preventDefault();
          const params = new URLSearchParams(new FormData(form, e.submitter || undefined));
          const sep = actionAttr.includes('?') ? '&' : '?';
          await loadCrudRoute(`${actionAttr}${sep}${params.toString()}`);
          return;
        }
        e.preventDefault();
        const body = new FormData(form, e.submitter || undefined);
        await loadCrudRoute(actionAttr, {
          method: 'POST',
          body,
        });
        if (onDataMutated) await onDataMutated();
      });
    });

    container.querySelectorAll('a[href]').forEach((link) => {
      const href = link.getAttribute('href') || '';
      if (!href || href.startsWith('#') || href.includes('export=')) return;
      if (container.classList.contains('ma') && !['parcelles','cultures','ajouter-culture','ajouter-parcelle','archives','statistiques'].includes(new URL(href, location.href).searchParams.get('page'))) return;
      if (href.startsWith('index.php?page=')) {
        link.addEventListener('click', (e) => {
          e.preventDefault();
          loadCrudRoute(href);
        });
      }
    });
  }

  function renderSummary() {
    if (!currentZone) return;
    summaryPane.innerHTML = renderSummaryHtml(currentZone.id, currentData);
    summaryPane.querySelectorAll('[data-crud-route]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const routeName = btn.getAttribute('data-crud-route');
        if (!routeName) return;
        crudPane.dataset.loadedFor = '';
        setTab('crud', routeName);
      });
    });
  }

  function open(zone, farmData) {
    requestNumber++;
    if (!currentZone) previousFocus = document.activeElement;
    for (const sibling of drawerEl.parentElement.children) {
      if (sibling !== drawerEl) sibling.inert = true;
    }
    releaseImages();
    currentCrudUrl = '';
    currentZone = zone;
    currentData = farmData;
    titleEl.textContent = zone.label;
    subEl.textContent = zone.subtitle;
    fullLinkEl.href = `index.php?page=${encodeURIComponent(zone.route)}`;
    crudPane.dataset.loadedFor = '';
    crudPane.innerHTML = '';
    renderSummary();
    setTab('summary');
    document.body.classList.add('ag3d-drawer-open');
    drawerEl.hidden = false;
    requestAnimationFrame(() => drawerEl.classList.add('is-open'));
    closeBtn.focus({ preventScroll: true });
  }

  function close() {
    document.body.classList.remove('ag3d-drawer-open');
    drawerEl.classList.remove('is-open');
    drawerEl.hidden = true;
    requestNumber++;
    releaseImages();
    crudPane.replaceChildren();
    currentZone = null;
    for (const sibling of drawerEl.parentElement.children) sibling.inert = false;
    previousFocus?.focus({preventScroll:true});
    if (onClose) onClose();
  }

  function updateData(farmData) {
    currentData = farmData;
    if (currentZone) {
      renderSummary();
    }
  }

  closeBtn.addEventListener('click', close);
  tabSummaryBtn.addEventListener('click', () => setTab('summary'));
  tabCrudBtn.addEventListener('click', () => setTab('crud'));

  return {
    open,
    close,
    updateData,
    isOpen: () => currentZone !== null,
    getCurrentCrudUrl: () => currentCrudUrl,
  };
}
