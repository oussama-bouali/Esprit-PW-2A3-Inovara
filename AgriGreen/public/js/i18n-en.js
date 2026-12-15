/* Traduction client FR -> EN pour les messages JS dynamiques (validation, confirmations, notifications). */
(function () {
  'use strict';
  if (typeof document === 'undefined' || document.documentElement.lang !== 'en') return;

  const exactMap = {
    'Les deux mots de passe ne correspondent pas.': 'The two passwords do not match.',
    'Confirmer la suppression définitive ?': 'Confirm permanent deletion?',
    'Supprimer votre photo de profil ?': 'Remove your profile picture?',
    'Identifiant : 3 à 50 lettres, chiffres, tirets ou tirets bas.': 'Username: 3 to 50 letters, digits, hyphens, or underscores.',
    'Saisissez une adresse e-mail valide.': 'Please enter a valid email address.',
    'Numéro de téléphone invalide (au moins 8 chiffres requis).': 'Invalid phone number (at least 8 digits required).',
    'Mot de passe : 72 octets maximum.': 'Password: 72 bytes maximum.',
    'Mot de passe : au moins 8 caractères.': 'Password: at least 8 characters.',
    'Veuillez saisir un nombre positif.': 'Please enter a positive number.',
    'Veuillez saisir un nombre entier positif.': 'Please enter a positive whole number.',
    'Fréquence : entre 1 et 365 jours.': 'Frequency: between 1 and 365 days.',
    'Durée : entre 1 et 100000 minutes.': 'Duration: between 1 and 100,000 minutes.',
    'Titre : saisissez au moins 3 caractères.': 'Title: enter at least 3 characters.',
    'Contenu : saisissez au moins 10 caractères.': 'Content: enter at least 10 characters.',
    'Règle métier : la date d’arrosage ne peut pas être dans le futur.': 'Business rule: watering date cannot be in the future.',
    'Règle métier : choisissez un plan d’irrigation actif.': 'Business rule: choose an active irrigation plan.',
    'La superficie doit couvrir la somme des cultures actives.': 'Plot area must cover the sum of active crops.',
    'La superficie cumulée des cultures actives dépasserait celle de la parcelle.': 'Combined area of active crops would exceed the plot area.',
    'Identifiant d’enregistrement invalide. Actualisez la page.': 'Invalid record ID. Please refresh the page.',
    'Annonce invalide. Actualisez la page.': 'Invalid listing. Please refresh the page.',
    'Image : extension non autorisée. Utilisez JPG, JPEG, PNG ou WEBP.': 'Image: unsupported extension. Use JPG, JPEG, PNG, or WEBP.',
    'Image : nom de fichier non autorisé.': 'Image: invalid filename.',
    'Image : format non supporté. Choisissez JPG, JPEG, PNG ou WEBP.': 'Image: unsupported format. Choose JPG, JPEG, PNG, or WEBP.',
    'Image : la taille maximale autorisée est de 5 Mo.': 'Image: maximum allowed size is 5 MB.',
    'Image : le fichier sélectionné est vide.': 'Image: selected file is empty.',
    'Aucune notification pour le moment.': 'No notifications at the moment.',
    'Impossible de charger les notifications.': 'Unable to load notifications.',
    'Marquer comme lu': 'Mark as read',
    'Lu': 'Read',
    'Non lu': 'Unread'
  };

  const translateMsg = (msg) => {
    if (typeof msg !== 'string' || !msg) return msg;
    const norm = msg.replace(/\u2019/g, "'").trim();
    if (exactMap[msg]) return exactMap[msg];
    if (exactMap[norm]) return exactMap[norm];
    return msg
      .replace(/ : champ obligatoire\.$/, ': required field.')
      .replace(/ : caractères interdits\.$/, ': invalid characters.')
      .replace(/ : (\d+) octets maximum\.$/, ': $1 bytes maximum.')
      .replace(/ : entier positif requis\.$/, ': positive integer required.')
      .replace(/ : valeur trop petite\.$/, ': value is too small.')
      .replace(/ : identifiant invalide\.$/, ': invalid identifier.')
      .replace(/ : date invalide\.$/, ': invalid date.')
      .replace(/ : sélection invalide\.$/, ': invalid selection.')
      .replace(/ : nombre positif ou nul, 2 décimales maximum\.$/, ': non-negative number, up to 2 decimals.')
      .replace(/ : nombre positif, 2 décimales maximum\.$/, ': positive number, up to 2 decimals.');
  };

  // Wrap AgriGreenValidation.check & validateImageFile if present
  const patchValidation = () => {
    if (window.AgriGreenValidation && !window.AgriGreenValidation.__i18nPatched) {
      const origCheck = window.AgriGreenValidation.check;
      window.AgriGreenValidation.check = function (name, value, options) {
        return translateMsg(origCheck.call(this, name, value, options));
      };
      if (window.AgriGreenValidation.validateImageFile) {
        const origImg = window.AgriGreenValidation.validateImageFile;
        window.AgriGreenValidation.validateImageFile = function (file, options) {
          return translateMsg(origImg.call(this, file, options));
        };
      }
      window.AgriGreenValidation.__i18nPatched = true;
    }
  };

  // Wrap window.confirm & window.alert
  const origConfirm = window.confirm.bind(window);
  window.confirm = (message) => origConfirm(translateMsg(String(message || '')));
  const origAlert = window.alert.bind(window);
  window.alert = (message) => origAlert(translateMsg(String(message || '')));

  // Observe dynamic validation-error and notification-list nodes
  const observeDynamic = () => {
    patchValidation();
    const observer = new MutationObserver((mutations) => {
      for (const m of mutations) {
        if (m.type === 'characterData' || m.type === 'childList') {
          const el = m.target.nodeType === 1 ? m.target : m.target.parentElement;
          if (!el) continue;
          if (el.classList && (el.classList.contains('validation-error') || el.classList.contains('notification-empty'))) {
            const next = translateMsg(el.textContent || '');
            if (next !== el.textContent) el.textContent = next;
          }
        }
      }
    });
    observer.observe(document.body, { childList: true, subtree: true, characterData: true });
  };

  patchValidation();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', observeDynamic);
  else observeDynamic();
})();
