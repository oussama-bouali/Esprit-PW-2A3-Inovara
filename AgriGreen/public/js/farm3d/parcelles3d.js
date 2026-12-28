import { createClassicStudio } from './classic.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  leaf: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 19c9-1 14-6 14-14-8 0-13 5-14 14z"/></svg>',
  list: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
};

export function createParcellesStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-par-close]',
    actionDataAttr: 'data-par-action',
    layerId: 'ag3d-parcelles-actions',
    defaultAction: 'parcelles',
    actions: [
      { id: 'parcelle-create', label: 'Créer une parcelle', short: 'Créer parcelle', title: 'Créer une parcelle', subtitle: 'Ajouter une nouvelle parcelle', icon: I.plus, page: 'ajouter-parcelle' },
      { id: 'culture-create', label: 'Créer une culture', short: 'Créer culture', title: 'Créer une culture', subtitle: 'Ajouter une culture à une parcelle', icon: I.leaf, page: 'ajouter-culture' },
      { id: 'parcelles', label: 'Mes parcelles', short: 'Parcelles', title: 'Mes parcelles', subtitle: 'Gérer vos parcelles', icon: I.list, page: 'parcelles' },
      { id: 'cultures', label: 'Mes cultures', short: 'Cultures', title: 'Mes cultures', subtitle: 'Gérer vos cultures', icon: I.leaf, page: 'cultures' },
      { id: 'stats', label: 'Statistiques', short: 'Stats', title: 'Statistiques', subtitle: 'Vue d’ensemble parcelles & cultures', icon: I.chart, page: 'statistiques' },
    ],
  });
}
