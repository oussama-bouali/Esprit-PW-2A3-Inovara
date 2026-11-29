'use strict';

const residuActions = new Set([
    'publier', 'modifier', 'envoyer', 'accepter', 'refuser', 'annuler', 'fermer', 'masquer', 'retablir',
]);

for (const form of document.querySelectorAll('form[data-residu-form]')) {
    const fields = form.querySelectorAll('input:not([type="hidden"]), textarea');
    const error = document.createElement('p');
    error.setAttribute('role', 'alert');
    error.hidden = true;
    form.append(error);

    form.addEventListener('input', (event) => {
        event.target.setCustomValidity?.('');
        error.textContent = '';
        error.hidden = true;
    });

    form.addEventListener('submit', (event) => {
        const action = event.submitter?.value;
        const id = form.elements.namedItem('id')?.value.trim();
        const csrf = form.elements.namedItem('csrf')?.value;
        error.textContent = '';
        error.hidden = true;
        if (!residuActions.has(action) || !/^[a-f0-9]{64}$/.test(csrf ?? '')
            || (action !== 'publier' && (!/^[1-9][0-9]{0,9}$/.test(id ?? '') || Number(id) > 2147483647))) {
            event.preventDefault();
            error.hidden = false;
            error.textContent = 'Ce formulaire est incomplet. Rechargez la page et réessayez.';
            return;
        }

        for (const field of fields) {
            const value = field.value.trim();
            if (field.required && !value) {
                field.setCustomValidity('Ce champ est obligatoire.');
            } else if (field.maxLength >= 0 && [...value].length > field.maxLength) {
                field.setCustomValidity(`Saisissez au maximum ${field.maxLength} caractères.`);
            } else if (field.name === 'quantite' && value) {
                const quantity = Number(value.replace(',', '.'));
                if (!/^[0-9]{1,9}(?:[.,][0-9]{1,3})?$/.test(value) || quantity <= 0) {
                    field.setCustomValidity('Indiquez une quantité positive avec au plus trois décimales.');
                } else if (form.dataset.available && quantity > Number(form.dataset.available)) {
                    field.setCustomValidity('La quantité souhaitée dépasse la quantité affichée.');
                }
            }
        }
        if (!form.reportValidity()) {
            event.preventDefault();
        }
    });
}
