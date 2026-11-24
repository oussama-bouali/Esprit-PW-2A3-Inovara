/**
 * Validation côté client (JavaScript) et confirmations pour le module Dépenses.
 * Règle : Vérification complète avant envoi (ne pas se reposer uniquement sur les attributs HTML5).
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Validation de tous les formulaires de dépenses (création et édition)
    const depenseForms = document.querySelectorAll('.depense-form');

    depenseForms.forEach(form => {
        form.addEventListener('submit', (e) => {
            const errors = [];

            // Nettoyage des anciennes erreurs visuelles
            const errorSpans = form.querySelectorAll('.field-error');
            errorSpans.forEach(span => {
                span.textContent = '';
                span.style.display = 'none';
            });

            const summaryErrorBox = form.closest('.sheet')?.querySelector('#create-js-errors, #edit-js-errors') 
                || document.getElementById('create-js-errors') 
                || document.getElementById('edit-js-errors');

            if (summaryErrorBox) {
                summaryErrorBox.textContent = '';
                summaryErrorBox.style.display = 'none';
            }

            // Récupération des champs
            const dateInput = form.querySelector('input[name="date_depense"]');
            const catSelect = form.querySelector('select[name="categorie_id"]');
            const montantInput = form.querySelector('input[name="montant"]');
            const descInput = form.querySelector('input[name="description"]');

            const dateVal = dateInput ? dateInput.value.trim() : '';
            const catVal = catSelect ? catSelect.value.trim() : '';
            const montantRaw = montantInput ? montantInput.value.trim().replace(',', '.') : '';
            const descVal = descInput ? descInput.value.trim() : '';

            // Validation de la Date
            if (!dateVal) {
                errors.push({ field: dateInput, message: 'La date de la dépense est obligatoire.' });
            } else {
                const dateRegex = /^\d{4}-\d{2}-\d{2}$/;
                if (!dateRegex.test(dateVal)) {
                    errors.push({ field: dateInput, message: 'Le format de date doit être AAAA-MM-JJ.' });
                } else {
                    const parsed = Date.parse(dateVal);
                    if (isNaN(parsed)) {
                        errors.push({ field: dateInput, message: 'La date saisie est invalide.' });
                    } else {
                        const year = parseInt(dateVal.substring(0, 4), 10);
                        if (year < 2000 || year > 2100) {
                            errors.push({ field: dateInput, message: 'L’année doit être comprise entre 2000 et 2100.' });
                        }
                    }
                }
            }

            // Validation de la Catégorie
            if (!catVal || isNaN(catVal) || parseInt(catVal, 10) <= 0) {
                errors.push({ field: catSelect, message: 'Veuillez sélectionner une catégorie dans la liste.' });
            }

            // Validation du Montant
            if (!montantRaw) {
                errors.push({ field: montantInput, message: 'Le montant est obligatoire.' });
            } else {
                const montantNum = parseFloat(montantRaw);
                const numberRegex = /^\d+(\.\d{1,2})?$/;
                if (isNaN(montantNum)) {
                    errors.push({ field: montantInput, message: 'Le montant doit être un nombre valide.' });
                } else if (montantNum <= 0) {
                    errors.push({ field: montantInput, message: 'Le montant doit être strictement supérieur à 0 DT.' });
                } else if (!numberRegex.test(montantRaw)) {
                    errors.push({ field: montantInput, message: 'Le montant ne peut avoir que 2 chiffres après la virgule au maximum.' });
                } else if (montantNum > 9999999.99) {
                    errors.push({ field: montantInput, message: 'Le montant ne peut pas dépasser 9 999 999,99 DT.' });
                }
            }

            // Validation de la Description
            if (!descVal) {
                errors.push({ field: descInput, message: 'La description est obligatoire.' });
            } else if (descVal.length > 255) {
                errors.push({ field: descInput, message: `La description ne doit pas dépasser 255 caractères (actuellement : ${descVal.length}).` });
            }

            // S'il y a des erreurs, on bloque la soumission et affiche les messages
            if (errors.length > 0) {
                e.preventDefault();

                // Affichage dans chaque champ
                errors.forEach(err => {
                    if (err.field) {
                        const parentLabel = err.field.closest('.form-control');
                        const errorSpan = parentLabel?.querySelector('.field-error');
                        if (errorSpan) {
                            errorSpan.textContent = err.message;
                            errorSpan.style.display = 'block';
                        }
                        err.field.style.borderColor = '#b91c1c';
                    }
                });

                // Affichage d'un récapitulatif
                if (summaryErrorBox) {
                    summaryErrorBox.innerHTML = '<strong>Veuillez corriger les erreurs suivantes :</strong><ul style="margin: 6px 0 0 16px; padding: 0;">' +
                        errors.map(err => `<li>${err.message}</li>`).join('') +
                        '</ul>';
                    summaryErrorBox.style.display = 'block';
                }

                // Focus sur le premier champ en erreur
                if (errors[0] && errors[0].field) {
                    errors[0].field.focus();
                }
            }
        });

        // Effacer la bordure rouge et l'erreur quand l'utilisateur modifie un champ
        form.querySelectorAll('input, select').forEach(element => {
            element.addEventListener('input', () => {
                element.style.borderColor = '';
                const parentLabel = element.closest('.form-control');
                const errorSpan = parentLabel?.querySelector('.field-error');
                if (errorSpan) {
                    errorSpan.textContent = '';
                    errorSpan.style.display = 'none';
                }
            });
        });
    });

    // 2. Confirmation en JavaScript pour la suppression (POST)
    const deleteForms = document.querySelectorAll('.depense-delete-form');
    deleteForms.forEach(form => {
        form.addEventListener('submit', (e) => {
            const btn = form.querySelector('button[type="submit"]');
            const confirmMsg = btn?.dataset.confirmText || 'Êtes-vous sûr de vouloir supprimer cette dépense ? Cette action est irréversible.';
            
            const confirmed = window.confirm(confirmMsg);
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });
});
