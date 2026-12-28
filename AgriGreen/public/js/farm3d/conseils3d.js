import { createClassicStudio } from './classic.js';

const I = {
  book: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5zM19 19H6"/></svg>',
  search: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>',
  leaf: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10zM2 21c0-3 1.9-5.4 5.1-6"/></svg>',
  download: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3v12M7 10l5 5 5-5M4 21h16"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
};

export function createConseilsStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-con-close]',
    actionDataAttr: 'data-con-action',
    layerId: 'ag3d-conseils-actions',
    defaultAction: 'browse',
    actions: [
      { id: 'browse', label: 'Parcourir les conseils', short: 'Conseils', title: 'Conseils écologiques', subtitle: 'Guides pratiques et techniques agroécologiques', icon: I.book, page: 'conseils' },
      { id: 'search', label: 'Rechercher un conseil', short: 'Rechercher', title: 'Rechercher un conseil', subtitle: 'Filtrer par mot-clé, catégorie et date', icon: I.search, page: 'conseils', anchor: '.ce-filter-toolbar' },
      { id: 'categories', label: 'Thématiques', short: 'Thématiques', title: 'Thématiques disponibles', subtitle: 'Irrigation, sol, compostage, biodiversité', icon: I.leaf, page: 'conseils', anchor: '.ce-public-grid' },
      { id: 'export', label: 'Exporter les conseils', short: 'Exporter', title: 'Exporter les conseils', subtitle: 'Télécharger la liste en Excel ou CSV', icon: I.download, page: 'conseils', anchor: '.ag-export-bar' },
      { id: 'stats', label: 'Statistiques', short: 'Stats', title: 'Statistiques des conseils', subtitle: 'Articles publiés, thématiques et lectures', icon: I.chart, page: 'conseils', anchor: '.ag-kpi-strip' },
    ],
  });
}
