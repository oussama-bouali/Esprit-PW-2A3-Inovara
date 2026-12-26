import { mountParcelView } from '../parcelles.js';
import { t, fmtNumber, trVal } from './i18n.js';

function esc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function fmtNum(val, decimals = 0) {
  return fmtNumber(val, decimals);
}

function renderSummaryHtml(zoneId, data) {
  if (!data) {
    return `<p class="ag3d-empty">${t(
      'Données indisponibles. Ouvrez la page complète pour réessayer.',
      'Data unavailable. Open the full page to try again.'
    )}</p>`;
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
            const loc = p.localisation || t('Localisation non précisée', 'Location not specified');
            const sol = p.sol || t('Sol standard', 'Standard soil');
            return `
              <div class="ag3d-item-card">
                <div class="ag3d-item-head">
                  <strong>${esc(p.nom)}</strong>
                  <span class="ag3d-pill">${fmtNum(p.superficie, 2)} ha</span>
                </div>
                <small>${esc(loc)} · ${esc(sol)} · ${p.crop_count} ${t('culture(s)', 'crop(s)')}</small>
                <div class="ag3d-bar" aria-label="${t('Surface cultivée', 'Cultivated area')} ${pct}%">
                  <span style="width:${pct}%"></span>
                </div>
                <small class="ag3d-muted">${t('Surface cultivée', 'Cultivated area')} : ${fmtNum(p.used_area, 2)} / ${fmtNum(p.superficie, 2)} ha (${pct}%)</small>
              </div>`;
          })
          .join('')
      : `<p class="ag3d-empty">${t(
          'Aucune parcelle active enregistrée. Utilisez l’onglet Gestion pour créer votre première parcelle.',
          'No active plots recorded. Use the Manage tab to create your first plot.'
        )}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Parcelles actives', 'Active plots')}</span><strong>${parcelles.length}</strong></div>
        <div class="ag3d-kpi"><span>${t('Cultures actives', 'Active crops')}</span><strong>${cultures.length}</strong></div>
        <div class="ag3d-kpi"><span>${t('Superficie totale', 'Total area')}</span><strong>${fmtNum(totalHa, 2)} ha</strong></div>
        <div class="ag3d-kpi"><span>${t('Surface cultivée', 'Cultivated area')}</span><strong>${fmtNum(usedHa, 2)} ha</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="parcelles">${t('Gérer les parcelles', 'Manage plots')}</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="cultures">${t('Gérer les cultures', 'Manage crops')}</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="ajouter-parcelle">${t('+ Nouvelle parcelle', '+ New plot')}</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="ajouter-culture">${t('+ Nouvelle culture', '+ New crop')}</button>
      </div>
      <h4 class="ag3d-sec-title">${t('Vos parcelles enregistrées', 'Your registered plots')}</h4>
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
              <span class="ag3d-pill ${pl.statut === 'Actif' ? 'is-ok' : ''}">${esc(trVal(pl.statut))}</span>
            </div>
            <small>${esc(trVal(pl.methode))} · ${t(`Tous les ${pl.frequence} jour(s)`, `Every ${pl.frequence} day(s)`)}</small>
          </div>`
          )
          .join('')
      : `<p class="ag3d-empty">${t('Aucun plan d’irrigation enregistré pour le moment.', 'No irrigation plans recorded yet.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Plans actifs', 'Active plans')}</span><strong>${k.active_plans ?? 0} / ${k.total_plans ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Volume cumulé', 'Total volume')}</span><strong>${fmtNum(k.total_water, 1)} m³</strong></div>
        <div class="ag3d-kpi"><span>${t('Arrosages', 'Waterings')}</span><strong>${k.total_arrosages ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('En retard', 'Overdue')}</span><strong>${k.overdue_plans ?? 0}</strong></div>
      </div>
      <h4 class="ag3d-sec-title">${t('Plans d’irrigation', 'Irrigation plans')}</h4>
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
      : `<p class="ag3d-empty">${t('Aucune dépense enregistrée.', 'No expenses recorded.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Total dépenses', 'Total expenses')}</span><strong>${fmtNum(dep.total, 2)} DT</strong></div>
        <div class="ag3d-kpi"><span>${t('Opérations', 'Transactions')}</span><strong>${dep.count ?? 0}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="depenses">${t('Saisir une dépense', 'Record an expense')}</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="budget-depenses">${t('Mon budget & graphiques', 'My budget & charts')}</button>
      </div>
      <h4 class="ag3d-sec-title">${t('Répartition par catégorie', 'Breakdown by category')}</h4>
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
                  <span class="ag3d-pill ${ok ? 'is-ok' : 'is-warn'}">${esc(trVal(item.etat))}</span>
                </div>
                <small>${esc(trVal(item.type))} · ${t('Acquis le', 'Acquired on')} ${esc(item.date_acquisition || '—')}</small>
              </div>`;
          })
          .join('')
      : `<p class="ag3d-empty">${t('Aucun équipement enregistré dans votre parc.', 'No equipment registered in your fleet.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Total parc', 'Total fleet')}</span><strong>${eq.total ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Opérationnels', 'Operational')}</span><strong>${eq.operational ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Maintenance', 'Maintenance')}</span><strong>${eq.maintenance ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('En panne', 'Broken')}</span><strong>${eq.broken ?? 0}</strong></div>
      </div>
      <h4 class="ag3d-sec-title">${t('Matériel agricole', 'Agricultural machinery')}</h4>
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
            <small>${esc(a.type)} · ${t('Statut', 'Status')} : ${esc(trVal(a.statut))}</small>
          </div>`
          )
          .join('')
      : `<p class="ag3d-empty">${t('Aucune annonce de résidu publiée pour votre compte.', 'No residue listings published for your account.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Mes annonces', 'My listings')}</span><strong>${res.count ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Volume déclaré', 'Declared volume')}</span><strong>${fmtNum(res.total_qty, 1)}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="residus">${t('Catalogue & demandes', 'Catalog & requests')}</button>
        <button type="button" class="ag3d-btn-secondary" data-crud-route="residus-recommandations">${t('Recommandations', 'Recommendations')}</button>
      </div>
      <h4 class="ag3d-sec-title">${t('Vos annonces de résidus', 'Your residue listings')}</h4>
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
              <span class="ag3d-pill">${esc(trVal(ar.categorie))}</span>
            </div>
            <small>${ar.views} ${t('vue(s)', 'view(s)')}</small>
            <div class="ag3d-item-actions">
              <a class="ag3d-inline-link" href="index.php?page=conseil&id=${ar.id}">${t('Lire l’article →', 'Read article →')}</a>
            </div>
          </div>`
          )
          .join('')
      : `<p class="ag3d-empty">${t('Aucun article écologique publié pour le moment.', 'No ecological articles published yet.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Articles publiés', 'Published articles')}</span><strong>${con.count ?? 0}</strong></div>
      </div>
      <h4 class="ag3d-sec-title">${t('Conseils écologiques récents', 'Recent ecological guides')}</h4>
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
            <small>${esc(trVal(p.type))} · ${esc(p.localisation || t('Tunisie', 'Tunisia'))} · ${t('Vendeur', 'Seller')} : ${esc(p.vendeur || '—')}</small>
          </div>`
          )
          .join('')
      : `<p class="ag3d-empty">${t('Aucune offre disponible en boutique pour le moment.', 'No marketplace offers available at the moment.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Offres actives', 'Active offers')}</span><strong>${btq.available ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Total annonces', 'Total listings')}</span><strong>${btq.total ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Commandes', 'Orders')}</span><strong>${btq.orders ?? 0}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="boutique">${t('Parcourir la boutique', 'Browse marketplace')}</button>
      </div>
      <h4 class="ag3d-sec-title">${t('Offres récentes sur le marché', 'Recent marketplace listings')}</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'forum') {
    const frm = data.forum || {};
    const topics = frm.topics || [];
    const listHtml = topics.length
      ? topics
          .map((topic) => {
            const solved = topic.statut === 'Résolu';
            return `
          <div class="ag3d-item-card">
            <div class="ag3d-item-head">
              <strong>${esc(topic.titre)}</strong>
              <span class="ag3d-pill ${solved ? 'is-ok' : ''}">${esc(trVal(topic.statut || 'Ouvert'))}</span>
            </div>
            <small>${esc(trVal(topic.categorie))} · ${t('Par', 'By')} ${esc(topic.auteur || t('Agriculteur', 'Farmer'))} · ${topic.nb_reponses ?? 0} ${t('réponse(s)', 'reply/replies')}</small>
          </div>`;
          })
          .join('')
      : `<p class="ag3d-empty">${t('Aucune discussion enregistrée sur le forum pour le moment.', 'No discussions posted on the forum yet.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Sujets', 'Topics')}</span><strong>${frm.total_topics ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Ouverts', 'Open')}</span><strong>${frm.open_topics ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Résolus', 'Resolved')}</span><strong>${frm.resolved_topics ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Réponses', 'Replies')}</span><strong>${frm.total_replies ?? 0}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="forum">${t('Ouvrir le forum', 'Open forum')}</button>
      </div>
      <h4 class="ag3d-sec-title">${t('Discussions récentes', 'Recent discussions')}</h4>
      <div class="ag3d-list">${listHtml}</div>
    `;
  }

  if (zoneId === 'elevage') {
    const elv = data.elevage || {};
    const animals = elv.animals || [];
    const listHtml = animals.length
      ? animals
          .map((a) => {
            const healthy = a.etat_sante === 'Sain';
            const unit = a.espece === 'Apiculture (Ruches)' ? t('ruche(s)', 'hive(s)') : t('tête(s)', 'head(s)');
            return `
          <div class="ag3d-item-card">
            <div class="ag3d-item-head">
              <strong>${esc(a.nom)}</strong>
              <span class="ag3d-pill ${healthy ? 'is-ok' : 'is-warn'}">${esc(trVal(a.etat_sante))}</span>
            </div>
            <small>${esc(trVal(a.espece))} · ${a.effectif ?? 0} ${unit}${a.destination ? ` · ${esc(trVal(a.destination))}` : ''}</small>
          </div>`;
          })
          .join('')
      : `<p class="ag3d-empty">${t('Aucun animal ou troupeau enregistré pour le moment.', 'No animals or herds registered yet.')}</p>`;

    return `
      <div class="ag3d-kpi-row">
        <div class="ag3d-kpi"><span>${t('Effectif total', 'Total heads')}</span><strong>${elv.total_heads ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Lots', 'Herds')}</span><strong>${elv.total_lots ?? 0}</strong></div>
        <div class="ag3d-kpi"><span>${t('Bilan sanitaire', 'Health rate')}</span><strong>${fmtNum(elv.healthy_rate ?? 100, 1)}%</strong></div>
        <div class="ag3d-kpi"><span>${t('Suivis vétérinaires', 'Vet records')}</span><strong>${elv.total_vet ?? 0}</strong></div>
      </div>
      <div class="ag3d-subactions">
        <button type="button" class="ag3d-btn-secondary" data-crud-route="elevage">${t('Gérer l’élevage', 'Manage livestock')}</button>
      </div>
      <h4 class="ag3d-sec-title">${t('Cheptel & troupeaux', 'Livestock & herds')}</h4>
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
    crudPane.innerHTML = `<div class="ag3d-crud-loading">${t('Chargement du module…', 'Loading module…')}</div>`;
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
        crudPane.innerHTML = `<p class="ag3d-empty">${t('Impossible d’afficher ce module ici.', 'Unable to display this module here.')} <a href="${esc(url)}">${t('Ouvrir la page complète', 'Open full page')}</a>.</p>`;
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
      crudPane.innerHTML = `<p class="ag3d-empty">${t('Erreur réseau.', 'Network error.')} <a href="${esc(url)}">${t('Ouvrir la page complète', 'Open full page')}</a>.</p>`;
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
