/* Validation des vrais formulaires MVC d'AgriGreen (connexion incluse).
 * Pas de dépendance aux seules contraintes HTML5 : règles spécifiques dans validation-rules.js.
 */
(function () {
  'use strict';
  if (typeof document === 'undefined' || !window.AgriGreenValidation) return;
  const rules = window.AgriGreenValidation;
  // Parcel and crop forms mount their own area, date and upload checks.
  const formSelector = 'form[method="post" i]:not([data-fiche-form])';
  const decimalFields = new Set(['superficie', 'montant', 'quantite', 'quantite_eau', 'cout', 'poids_moyen_kg', 'ration_jour_kg']);
  const integerFields = new Set(['frequence', 'duree_minutes', 'parcelle_id', 'plan_id', 'equipement_id', 'proprietaire_id', 'categorie_id', 'effectif', 'animal_id', 'owner_id']);

  const formKind = form => form.dataset.validationKind || '';
  const dedupeLabel = text => {
    const t = String(text || '').replace(/\s+/g, ' ').trim().slice(0, 60);
    if (!t) return t;
    for (let len = 1; len <= Math.floor(t.length / 2); len++) {
      const chunk = t.slice(0, len);
      if (chunk.repeat(Math.ceil(t.length / len)).startsWith(t) && t.length % len === 0) return chunk.trim();
    }
    return t;
  };
  // Read only the real label text: ignore inserted error messages and buttons.
  const cleanLabel = label => {
    if (!label) return '';
    const clone = label.cloneNode(true);
    clone.querySelectorAll('.validation-error, button, input, select, textarea, svg').forEach(node => node.remove());
    return clone.textContent.replace(/\s+/g, ' ').trim().slice(0, 60);
  };
  const fieldLabel = field => dedupeLabel(field.closest('label')?.querySelector('span')?.textContent?.trim()
    || cleanLabel(field.closest('label'))
    || field.closest('.form-control')?.querySelector('label span')?.textContent?.trim()
    || field.name);
  const messageNode = field => {
    const anchor = field.closest('[data-ce-dropzone], .pw-field-wrap, .btq-qty-wrap, .elv-qty-wrap, .ag-terms-check') || field;
    // Remove any duplicate validation-error nodes that may have accumulated.
    const parent = anchor.parentNode;
    if (parent) {
      Array.from(parent.querySelectorAll('.validation-error')).forEach(node => {
        if (node !== anchor.nextElementSibling) node.remove();
      });
    }
    let message = anchor.nextElementSibling;
    if (!message || !message.classList.contains('validation-error')) {
      message = document.createElement('small');
      message.className = 'validation-error';
      message.setAttribute('role', 'alert');
      anchor.insertAdjacentElement('afterend', message);
    }
    return message;
  };
  const display = (field, error) => {
    field.setAttribute('aria-invalid', error ? 'true' : 'false');
    messageNode(field).textContent = error;
    return !error;
  };
  const validate = (field, form) => {
    if (!field.name || field.disabled || field.type === 'hidden' || field.type === 'submit') return true;
    if (field.type === 'checkbox') {
      if (field.required && !field.checked) {
        const isEn = document.documentElement.lang === 'en';
        return display(field, isEn
          ? 'You must agree to the Terms of Service and Privacy Policy to create an account.'
          : 'Vous devez accepter les conditions d’utilisation et la politique de confidentialité pour créer un compte.');
      }
      return display(field, '');
    }
    if (field.type === 'radio') return true;
    if (field.type === 'file') {
      if (field.dataset.imageUpload === 'article' && rules.validateImageFile) {
        return display(field, rules.validateImageFile(field.files && field.files[0]));
      }
      return true;
    }
    const name = field.name;
    const kind = formKind(form);
    const choices = field.tagName === 'SELECT' ? Array.from(field.options).map(o => o.value) : undefined;
    const maxBytes = {
      name: 50, email: 150, nom: name === 'nom' && kind === 'category' ? 80 : 100,
      titre: kind === 'article' ? 150 : 120,
      categorie: 80, description: name === 'description' && kind === 'category' ? 250 : 250,
      type: 80, localisation: 150, contenu: 10000
    }[name] || (field.maxLength > 0 ? field.maxLength : undefined);
    const max = field.hasAttribute('max') && Number.isFinite(Number(field.max)) ? Number(field.max) : undefined;
    let error = rules.check(name, field.value, {
      required: field.required, maxBytes, max, choices,
      label: fieldLabel(field), type: field.type, kind,
      today: form.dataset.today || undefined
    });
    const trimmedVal = field.value.trim();
    if (!error && trimmedVal !== '' && integerFields.has(name) && !rules.isPositiveId(trimmedVal)) {
      error = fieldLabel(field) + ' : entier positif requis.';
    }
    if (!error && trimmedVal !== '' && decimalFields.has(name) && field.hasAttribute('min') && Number(trimmedVal.replace(',', '.')) < Number(field.min)) {
      error = fieldLabel(field) + ' : valeur trop petite.';
    }
    if (!error && name === 'superficie' && kind === 'parcelle') {
      const occupied = Number(form.dataset.occupied || 0);
      if (occupied > Number(field.value.replace(',', '.')) + 0.00001) {
        error = 'La superficie doit couvrir la somme des cultures actives.';
      }
    }
    // La parcelle choisie doit pouvoir contenir la culture (vérification reprise en PHP).
    if (!error && name === 'superficie' && kind === 'culture') {
      const parcel = form.elements.namedItem('parcelle_id');
      const opt = parcel?.selectedOptions?.[0];
      const parcelArea = Number(opt?.dataset.area);
      const occupied = Number(opt?.dataset.used || 0);
      const oldArea = form.dataset.originalParcelId === opt?.value
        ? Number(form.dataset.originalArea || 0) : 0;
      const requested = Number(field.value.replace(',', '.'));
      if (opt?.dataset.area && !rules.fitsArea(parcelArea, occupied, requested, oldArea)) {
        error = 'La superficie cumulée des cultures actives dépasserait celle de la parcelle.';
      }
    }
    // Règle métier Irrigation : un arrosage ne peut être enregistré que sur un plan actif.
    if (!error && kind === 'arrosage' && name === 'plan_id') {
      const opt = field.selectedOptions?.[0];
      const action = form.querySelector('input[name="action"]')?.value || '';
      const isChangingPlan = action === 'child_create' || (form.dataset.originalPlanId && form.dataset.originalPlanId !== opt?.value);
      if (isChangingPlan && opt?.dataset.statut === 'Inactif') {
        error = 'Règle métier : choisissez un plan d’irrigation actif.';
      }
    }
    // Confirmation du mot de passe (inscription & paramètres).
    if (!error && name === 'password_confirm') {
      const pw = form.elements.namedItem('password');
      if (pw && field.value !== pw.value) {
        error = 'Les deux mots de passe ne correspondent pas.';
      }
    }
    return display(field, error);
  };

  const checkForm = (form, submitter) => {
    const action = form.querySelector('input[name="action"]')?.value || submitter?.value || '';
    const needsId = ['update', 'delete', 'archive', 'restore', 'child_update', 'child_delete', 'cancel', 'accept', 'reject', 'hide', 'show'].includes(action);
    if (needsId && !rules.isPositiveId(form.querySelector('input[name="id"]')?.value || '')) {
      alert('Identifiant d’enregistrement invalide. Actualisez la page.');
      return false;
    }
    const listingIdField = form.hasAttribute('data-residus-write') ? 'id' : 'annonce_id';
    if (action === 'request' && !rules.isPositiveId(form.querySelector(`input[name="${listingIdField}"]`)?.value || '')) {
      alert('Annonce invalide. Actualisez la page.');
      return false;
    }
    const fields = Array.from(form.querySelectorAll('input:not([type="hidden"]), select, textarea'));
    let firstInvalid = null;
    for (const field of fields) {
      if (!validate(field, form) && !firstInvalid) firstInvalid = field;
    }
    if (firstInvalid) { firstInvalid.focus(); return false; }
    return true;
  };

  const init = () => {
    document.querySelectorAll(formSelector).forEach(form => {
      // Force notre logique explicite au lieu de laisser HTML5 bloquer submit avant le JS.
      form.noValidate = true;
      form.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(field => {
        field.addEventListener('input', () => {
          if (field.getAttribute('aria-invalid') === 'true') validate(field, form);
          if (field.name === 'password') {
            const confirm = form.elements.namedItem('password_confirm');
            if (confirm && confirm.value) validate(confirm, form);
          }
        });
        field.addEventListener('blur', () => validate(field, form));
        field.addEventListener('change', () => validate(field, form));
      });
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches(formSelector)) return;
    const submitter = event.submitter;
    if (!checkForm(form, submitter)) { event.preventDefault(); return; }
    const action = form.querySelector('input[name="action"]')?.value || submitter?.value || '';
    const confirmMsg = form.dataset.confirmMessage || 'Confirmer la suppression définitive ?';
    if ((['delete', 'child_delete'].includes(action) || form.matches('[data-confirm-delete]')) &&
        !window.confirm(confirmMsg)) event.preventDefault();
  });
})();
