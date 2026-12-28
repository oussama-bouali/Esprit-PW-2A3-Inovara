import { createClassicStudio } from './classic.js';
import { t } from './i18n.js';

const I = {
  plus: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  store: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 9l2-5h14l2 5M4 9h16v11H4zM9 20v-6h6v6"/></svg>',
  tag: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.2"/></svg>',
  bag: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 7h12l1 13H5L6 7zM9 7V5a3 3 0 0 1 6 0v2"/></svg>',
  chart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10M10 20V4M16 20v-6M22 20H2"/></svg>',
};

export function createBoutiqueStudio({ rootEl, panelEl, onDataMutated }) {
  return createClassicStudio({
    rootEl,
    panelEl,
    onDataMutated,
    closeSelector: '[data-btq-close]',
    actionDataAttr: 'data-btq-action',
    layerId: 'ag3d-boutique-actions',
    defaultAction: 'browse',
    actions: [
      {
        id: 'publish',
        label: t('Publier une annonce', 'Post a listing'),
        short: t('Publier', 'Post'),
        title: t('Publier une annonce', 'Post a listing'),
        subtitle: t('Vendre un produit agricole', 'Sell an agricultural product'),
        icon: I.plus,
        page: 'boutique',
        anchor: '#publier-produit',
      },
      {
        id: 'browse',
        label: t('Parcourir le marché', 'Browse marketplace'),
        short: t('Marché', 'Market'),
        title: t('Boutique agricole', 'Agricultural Marketplace'),
        subtitle: t('Offres disponibles et filtres', 'Available offers and filters'),
        icon: I.store,
        page: 'boutique',
      },
      {
        id: 'mine',
        label: t('Mes annonces', 'My listings'),
        short: t('Annonces', 'Listings'),
        title: t('Mes annonces en boutique', 'My marketplace listings'),
        subtitle: t('Gérer vos produits publiés', 'Manage your published products'),
        icon: I.tag,
        page: 'boutique',
        anchor: '#mes-annonces-boutique',
      },
      {
        id: 'orders',
        label: t('Mes commandes', 'My orders'),
        short: t('Commandes', 'Orders'),
        title: t('Commandes envoyées et reçues', 'Sent & received orders'),
        subtitle: t('Suivi des achats et ventes', 'Track purchases and sales'),
        icon: I.bag,
        page: 'boutique',
        anchor: '#mes-commandes',
      },
      {
        id: 'stats',
        label: t('Statistiques', 'Statistics'),
        short: t('Stats', 'Stats'),
        title: t('Indicateurs de la boutique', 'Marketplace overview'),
        subtitle: t('Offres actives et activité', 'Active offers and activity'),
        icon: I.chart,
        page: 'boutique',
        anchor: '.ag-kpi-strip',
      },
    ],
  });
}
