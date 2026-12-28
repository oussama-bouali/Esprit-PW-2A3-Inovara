import { createClassicStudio } from './classic.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  water: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3c-4 5-7 8.5-7 12a7 7 0 0 0 14 0c0-3.5-3-7-7-12z"/></svg>',
  list: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>',
  history: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5M12 7v5l3 2"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
};

export function createIrrigationStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-irr-close]',
    actionDataAttr: 'data-irr-action',
    layerId: 'ag3d-irrigation-actions',
    defaultAction: 'plans',
    actions: [
      { id: 'plan-create', label: 'Créer un plan', short: 'Créer plan', title: 'Créer un plan d’irrigation', subtitle: 'Ajouter un plan d’arrosage', icon: I.plus, page: 'irrigation', anchor: '#ajouter-plan' },
      { id: 'arrosage-create', label: 'Enregistrer un arrosage', short: 'Arrosage', title: 'Enregistrer un arrosage', subtitle: 'Saisir un arrosage réalisé', icon: I.water, page: 'irrigation', anchor: '#enregistrer-arrosage' },
      { id: 'plans', label: 'Mes plans', short: 'Plans', title: 'Mes plans d’irrigation', subtitle: 'Liste et gestion des plans', icon: I.list, page: 'irrigation' },
      { id: 'history', label: 'Historique', short: 'Historique', title: 'Historique des arrosages', subtitle: 'Arrosages enregistrés', icon: I.history, page: 'irrigation', anchor: '#historique-arrosages' },
      { id: 'stats', label: 'Statistiques', short: 'Stats', title: 'Statistiques irrigation', subtitle: 'Indicateurs et synthèse', icon: I.chart, page: 'irrigation', anchor: '#statistiques-irrigation' },
    ],
  });
}
