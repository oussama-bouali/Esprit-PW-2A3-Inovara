import { createClassicStudio } from './classic.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  list: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>',
  wrench: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14.7 6.3a4 4 0 0 0 5 5L21 10l-7 7-3 3-3-3 3-3 7-7-2.3-1.7z"/></svg>',
  history: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5M12 7v5l3 2"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
};

export function createEquipementsStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-eqp-close]',
    actionDataAttr: 'data-eqp-action',
    layerId: 'ag3d-equipements-actions',
    defaultAction: 'list',
    actions: [
      { id: 'create', label: 'Ajouter un équipement', short: 'Ajouter', title: 'Ajouter un équipement', subtitle: 'Enregistrer un matériel du parc', icon: I.plus, page: 'equipements' },
      { id: 'list', label: 'Mes équipements', short: 'Équipements', title: 'Mes équipements', subtitle: 'Liste et gestion du parc matériel', icon: I.list, page: 'equipements' },
      { id: 'maintenance', label: 'Enregistrer une maintenance', short: 'Maintenance', title: 'Enregistrer une maintenance', subtitle: 'Saisir une intervention réalisée', icon: I.wrench, page: 'equipements' },
      { id: 'history', label: 'Historique maintenance', short: 'Historique', title: 'Historique des maintenances', subtitle: 'Interventions documentées', icon: I.history, page: 'equipements' },
      { id: 'stats', label: 'Statistiques', short: 'Stats', title: 'Statistiques équipements', subtitle: 'Indicateurs et synthèse du parc', icon: I.chart, page: 'equipements' },
    ],
  });
}
