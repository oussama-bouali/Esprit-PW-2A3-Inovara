import { createClassicStudio } from './classic.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  market: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 9h18l-2 11H5L3 9zM7 9V6a5 5 0 0 1 10 0v3"/></svg>',
  mine: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 4h16v4H4zM4 10h16v10H4zM8 14h8"/></svg>',
  demands: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
  impact: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>',
};

export function createResidusStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-res-close]',
    actionDataAttr: 'data-res-action',
    layerId: 'ag3d-residus-actions',
    defaultAction: 'mine',
    actions: [
      { id: 'publish', label: 'Publier un résidu', short: 'Publier', title: 'Publier un résidu', subtitle: 'Mettre une annonce de résidu', icon: I.plus, page: 'residus', anchor: '#publier-residu' },
      { id: 'market', label: 'Marché des résidus', short: 'Marché', title: 'Marché des résidus', subtitle: 'Trouver des matières à valoriser', icon: I.market, page: 'residus' },
      { id: 'mine', label: 'Mes annonces', short: 'Mes annonces', title: 'Mes annonces', subtitle: 'Gérer vos annonces', icon: I.mine, page: 'residus', anchor: '#mes-annonces' },
      { id: 'demands', label: 'Mes demandes', short: 'Demandes', title: 'Mes demandes', subtitle: 'Demandes de résidus', icon: I.demands, page: 'residus', anchor: '#mes-demandes' },
      { id: 'impact', label: 'Impact environnemental', short: 'Impact', title: 'Impact environnemental', subtitle: 'Indicateurs et synthèse', icon: I.impact, page: 'residus' },
    ],
  });
}
