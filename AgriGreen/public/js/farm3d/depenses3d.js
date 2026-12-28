import { createClassicStudio } from './classic.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  list: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>',
  budget: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
  analyse: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 3v18h18M7 14l4-4 3 3 5-6"/></svg>',
};

export function createDepensesStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-dep-close]',
    actionDataAttr: 'data-dep-action',
    layerId: 'ag3d-depenses-actions',
    defaultAction: 'list',
    actions: [
      { id: 'create', label: 'Ajouter une dépense', short: 'Ajouter', title: 'Ajouter une dépense', subtitle: 'Enregistrer une nouvelle dépense', icon: I.plus, page: 'depenses' },
      { id: 'list', label: 'Mes dépenses', short: 'Dépenses', title: 'Mes dépenses', subtitle: 'Liste et gestion des dépenses', icon: I.list, page: 'depenses' },
      { id: 'budget', label: 'Mon budget', short: 'Budget', title: 'Mon budget & mes dépenses', subtitle: 'Suivi du budget mensuel', icon: I.budget, page: 'budget-depenses' },
      { id: 'stats', label: 'Statistiques', short: 'Stats', title: 'Statistiques dépenses', subtitle: 'Indicateurs et synthèse', icon: I.chart, page: 'depenses' },
      { id: 'analyse', label: 'Analyse', short: 'Analyse', title: 'Analyse des dépenses', subtitle: 'Répartition et tendances', icon: I.analyse, page: 'depenses' },
    ],
  });
}
