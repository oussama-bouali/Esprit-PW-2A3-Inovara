/* Validation des vrais formulaires MVC d'AgriGreen (connexion incluse).
 * Pas de dépendance aux seules contraintes HTML5 : règles spécifiques dans validation-rules.js.
 */
(function () {
  'use strict';
  if (typeof document === 'undefined' || !window.AgriGreenValidation) return;
  const rules = window.AgriGreenValidation;
  const formSelector = 'form[method="post"], form[method="POST"]';
  const decimalFields = new Set(['superficie', 'montant', 'quantite', 'quantite_eau', 'cout']);
  const integerFields = new Set(['frequence', 'duree_minutes', 'parcelle_id', 'plan_id', 'equipement_id']);

  const formKind = form => form.dataset.validationKind || '';
  const fieldLabel = field => field.closest('label')?.querySelector('span')?.textContent?.trim()
    || field.closest('label')?.textContent?.replace(/\s+/g, ' ').trim().slice(0, 60)
    || field.name;
  const messageNode = field => {
    let message = field.nextElementSibling;
    if (!message || !message.classList.contains('validation-error')) {
      message = document.createElement('small');
      message.className = 'validation-error';
      message.setAttribute('role', 'alert');
      field.insertAdjacentElement('afterend', message);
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
    if (field.type === 'checkbox' || field.type === 'radio') return true;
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
      label: fieldLabel(field), type: field.type, kind
    });
    if (!error && integerFields.has(name) && !rules.isPositiveId(field.value.trim())) {
      error = fieldLabel(field) + ' : entier positif requis.';
    }
    if (!error && decimalFields.has(name) && field.hasAttribute('min') && Number(field.value.replace(',', '.')) < Number(field.min)) {
      error = fieldLabel(field) + ' : valeur trop petite.';
    }
    // La parcelle choisie doit pouvoir contenir la culture (vérification reprise en PHP).
    if (!error && name === 'superficie' && kind === 'culture') {
      const parcel = form.elements.namedItem('parcelle_id');
      const opt = parcel?.selectedOptions?.[0];
      const parcelArea = Number(opt?.dataset.area);
      if (opt?.dataset.area && Number(field.value.replace(',', '.')) > parcelArea) {
        error = 'La culture dépasse la superficie de la parcelle choisie.';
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
    if (action === 'request' && !rules.isPositiveId(form.querySelector('input[name="annonce_id"]')?.value || '')) {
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
        field.addEventListener('input', () => { if (field.getAttribute('aria-invalid') === 'true') validate(field, form); });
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
    if ((['delete', 'child_delete'].includes(action) || form.matches('[data-confirm-delete]')) &&
        !window.confirm('Confirmer la suppression définitive ?')) event.preventDefault();
  });
})();
