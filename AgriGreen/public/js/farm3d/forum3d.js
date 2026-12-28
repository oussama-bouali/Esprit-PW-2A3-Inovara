import { createClassicStudio } from './classic.js';
import { t } from './i18n.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  chat: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
  search: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
};

export function createForumStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-frm-close]',
    actionDataAttr: 'data-frm-action',
    layerId: 'ag3d-forum-actions',
    defaultAction: 'discussions',
    actions: [
      {
        id: 'ask',
        label: t('Poser une question', 'Ask a question'),
        short: t('Question', 'Ask'),
        title: t('Poser une question', 'Ask a question'),
        subtitle: t('Demander conseil à la communauté', 'Ask the farming community'),
        icon: I.plus,
        page: 'forum',
        anchor: '#poser-question',
      },
      {
        id: 'discussions',
        label: t('Discussions', 'Discussions'),
        short: t('Sujets', 'Topics'),
        title: t('Discussions de la communauté', 'Community discussions'),
        subtitle: t('Lire et répondre aux agriculteurs', 'Read and reply to farmers'),
        icon: I.chat,
        page: 'forum',
        anchor: '#discussions-forum',
      },
      {
        id: 'search',
        label: t('Filtrer par thème', 'Filter by topic'),
        short: t('Filtrer', 'Filter'),
        title: t('Rechercher sur le forum', 'Search the forum'),
        subtitle: t('Cultures, élevage, irrigation, matériel', 'Crops, livestock, irrigation, equipment'),
        icon: I.search,
        page: 'forum',
        anchor: '#discussions-forum',
      },
      {
        id: 'stats',
        label: t('Statistiques', 'Statistics'),
        short: t('Stats', 'Stats'),
        title: t('Activité du forum', 'Forum activity'),
        subtitle: t('Sujets ouverts, résolus et réponses', 'Open, resolved topics and replies'),
        icon: I.chart,
        page: 'forum',
        anchor: '.ag-kpi-strip',
      },
    ],
  });
}
