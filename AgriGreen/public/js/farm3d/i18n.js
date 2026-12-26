/**
 * Bilingual FR/EN helpers for AgriGreen 3D client-side components.
 */
export function isEn() {
  return typeof document !== 'undefined' && document.documentElement.lang === 'en';
}

export function t(fr, en) {
  return isEn() ? en : fr;
}

export function fmtNumber(val, decimals = 0) {
  return Number(val || 0).toLocaleString(isEn() ? 'en-US' : 'fr-FR', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  });
}

const VALUE_EN = {
  Actif: 'Active',
  Active: 'Active',
  Inactif: 'Inactive',
  Opérationnel: 'Operational',
  Maintenance: 'Maintenance',
  'En maintenance': 'In maintenance',
  'En panne': 'Out of order',
  'Hors service': 'Out of service',
  Publiée: 'Published',
  Disponible: 'Available',
  Vendu: 'Sold',
  Ouvert: 'Open',
  Résolu: 'Resolved',
  'Goutte-à-goutte': 'Drip irrigation',
  Aspersion: 'Sprinkler',
  Gravitaire: 'Gravity',
  Manuel: 'Manual',
  Tracteur: 'Tractor',
  Écologie: 'Ecology',
  'Cultures & Sols': 'Crops & Soils',
  'Élevage & Santé animale': 'Livestock & Animal Health',
  'Irrigation & Eau': 'Irrigation & Water',
  'Maladies & Traitements': 'Diseases & Treatments',
  'Matériel & Équipements': 'Machinery & Equipment',
  'Conseils généraux': 'General Advice',
  'Animal / Élevage': 'Livestock / Animals',
  'Véhicule & Matériel': 'Vehicles & Equipment',
  'Culture & Récolte': 'Crops & Harvest',
  'Semences & Plants': 'Seeds & Seedlings',
  'Engrais & Compost': 'Fertilizers & Compost',
  'Autre agricole': 'Other Agricultural',
};

export function trVal(val, fallback = '') {
  const raw = String(val ?? fallback);
  return isEn() ? (VALUE_EN[raw] || raw) : raw;
}
