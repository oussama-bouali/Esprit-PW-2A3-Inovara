import { createClassicStudio } from './classic.js';
import { t } from './i18n.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  herd: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 11c0-3 2.5-5 8-5s8 2 8 5v4a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3v-4Z"/><path d="M8 6 6 3M16 6l2-3M9 12h.01M15 12h.01"/></svg>',
  vet: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 4v16M4 12h16"/><rect x="3" y="3" width="18" height="18" rx="4"/></svg>',
  prod: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 3h8l1 5v11a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V8l1-5Z"/><path d="M7 10h10"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
};

export function createElevageStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-elv-close]',
    actionDataAttr: 'data-elv-action',
    layerId: 'ag3d-elevage-actions',
    defaultAction: 'herd',
    actions: [
      {
        id: 'add',
        label: t('Ajouter un animal / lot', 'Add animal / herd'),
        short: t('Ajouter', 'Add'),
        title: t('Ajouter un animal ou troupeau', 'Add an animal or herd'),
        subtitle: t('Bovins, ovins, caprins, volailles, ruches', 'Cattle, sheep, goats, poultry, hives'),
        icon: I.plus,
        page: 'elevage',
        anchor: '#ajouter-animal',
      },
      {
        id: 'herd',
        label: t('Mon cheptel', 'My livestock'),
        short: t('Cheptel', 'Herds'),
        title: t('Cheptel & troupeaux', 'Livestock & herds'),
        subtitle: t('Suivi des lots, effectifs et santé', 'Track herds, headcount and health'),
        icon: I.herd,
        page: 'elevage',
      },
      {
        id: 'vet',
        label: t('Carnet vétérinaire', 'Veterinary log'),
        short: t('Vétérinaire', 'Vet care'),
        title: t('Carnet sanitaire & soins', 'Veterinary log & care'),
        subtitle: t('Vaccinations, traitements et rappels', 'Vaccinations, treatments and reminders'),
        icon: I.vet,
        page: 'elevage',
        anchor: '#carnet-veterinaire',
      },
      {
        id: 'production',
        label: t('Productions', 'Productions'),
        short: t('Productions', 'Output'),
        title: t('Journal des productions', 'Production journal'),
        subtitle: t('Lait, œufs, miel, laine et naissances', 'Milk, eggs, honey, wool and births'),
        icon: I.prod,
        page: 'elevage',
        anchor: '#journal-production',
      },
      {
        id: 'stats',
        label: t('Statistiques', 'Statistics'),
        short: t('Stats', 'Stats'),
        title: t('Indicateurs d’élevage', 'Livestock overview'),
        subtitle: t('Effectifs, bilan sanitaire et coûts', 'Headcount, health rate and costs'),
        icon: I.chart,
        page: 'elevage',
        anchor: '.ag-kpi-strip',
      },
    ],
  });
}
