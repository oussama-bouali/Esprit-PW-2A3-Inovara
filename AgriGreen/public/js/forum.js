/* AgriGreen Forum : modale d'avertissement règlement agricole obligatoire avant publication d'une question. */
(function () {
  'use strict';

  const postForm = document.querySelector('[data-frm-post-form]');
  const modal = document.querySelector('[data-frm-rules-modal]');
  const checkbox = document.querySelector('[data-frm-rules-check]');
  const confirmBtn = document.querySelector('[data-frm-rules-confirm]');
  const cancelBtns = document.querySelectorAll('[data-frm-rules-cancel]');
  const acceptField = postForm?.querySelector('input[name="accept_rules"]');

  if (postForm && modal && checkbox && confirmBtn && acceptField) {
    let confirmed = false;

    const closeModal = () => {
      modal.hidden = true;
      document.body.style.overflow = '';
    };

    const openModal = () => {
      checkbox.checked = false;
      confirmBtn.disabled = true;
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      checkbox.focus();
    };

    checkbox.addEventListener('change', () => {
      confirmBtn.disabled = !checkbox.checked;
    });

    cancelBtns.forEach((btn) => btn.addEventListener('click', closeModal));
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });

    postForm.addEventListener('submit', (e) => {
      if (confirmed || (acceptField.type === 'checkbox' && acceptField.checked)) return;
      const titre = postForm.elements.namedItem('titre')?.value?.trim() || '';
      const cat = postForm.elements.namedItem('categorie')?.value || '';
      const contenu = postForm.elements.namedItem('contenu')?.value?.trim() || '';
      if (titre.length < 5 || !cat || contenu.length < 10) {
        return; // laisser form-validation.js afficher les erreurs inline en rouge
      }
      e.preventDefault();
      e.stopImmediatePropagation();
      openModal();
    });

    confirmBtn.addEventListener('click', () => {
      if (!checkbox.checked) return;
      confirmed = true;
      if (acceptField.type === 'checkbox') acceptField.checked = true;
      else acceptField.value = '1';
      closeModal();
      postForm.submit();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.hidden) {
        closeModal();
      }
    });
  }
})();
