/* AgriGreen Boutique : aperçu + compression photo client, calcul total achat et modale d'avertissement obligatoire. */
(function () {
  'use strict';

  // 1. Aperçu et compression automatique de la photo produit (< 700 Ko pour MySQL)
  const compressImage = (file) => new Promise((resolve) => {
    if (!file || !file.type || !file.type.startsWith('image/')) return resolve(file);
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      URL.revokeObjectURL(url);
      const maxDim = 900;
      let w = img.naturalWidth || maxDim;
      let h = img.naturalHeight || maxDim;
      if (w > maxDim || h > maxDim) {
        const ratio = Math.min(maxDim / w, maxDim / h);
        w = Math.max(1, Math.round(w * ratio));
        h = Math.max(1, Math.round(h * ratio));
      }
      const canvas = document.createElement('canvas');
      canvas.width = w;
      canvas.height = h;
      const ctx = canvas.getContext('2d');
      if (!ctx) return resolve(file);
      ctx.drawImage(img, 0, 0, w, h);
      canvas.toBlob((blob) => {
        if (!blob) return resolve(file);
        const base = (file.name || 'produit').replace(/\.[^.]+$/, '');
        resolve(new File([blob], base + '.jpg', { type: 'image/jpeg' }));
      }, 'image/jpeg', 0.82);
    };
    img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
    img.src = url;
  });

  const photoInput = document.querySelector('[data-btq-photo-input]');
  const photoPreview = document.querySelector('[data-btq-photo-preview]');
  if (photoInput && photoPreview) {
    photoInput.addEventListener('change', async () => {
      const file = photoInput.files && photoInput.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = () => {
        photoPreview.innerHTML = '';
        const img = document.createElement('img');
        img.src = String(reader.result || '');
        img.alt = '';
        photoPreview.appendChild(img);
      };
      reader.readAsDataURL(file);

      if (typeof DataTransfer !== 'undefined' && file.size > 300 * 1024) {
        const compressed = await compressImage(file);
        if (compressed && compressed.size < file.size) {
          const dt = new DataTransfer();
          dt.items.add(compressed);
          photoInput.files = dt.files;
        }
      }
    });
  }

  // 2. Calcul en direct du montant total sur les formulaires d'achat
  document.querySelectorAll('[data-btq-buy-form]').forEach((form) => {
    const unit = Number(form.dataset.unitPrice || 0);
    const qtyInput = form.querySelector('input[name="quantite"]');
    const totalEl = form.querySelector('[data-btq-total]');
    const update = () => {
      const q = Math.max(1, parseInt(qtyInput?.value || '1', 10) || 1);
      if (totalEl) totalEl.textContent = (unit * q).toFixed(2).replace('.', ',') + ' DT';
    };
    qtyInput?.addEventListener('input', update);
    update();
  });

  // 3. Modale d'avertissement obligatoire avant publication d'une annonce
  const publishForm = document.querySelector('[data-btq-publish-form]');
  const modal = document.querySelector('[data-btq-rules-modal]');
  const checkbox = document.querySelector('[data-btq-rules-check]');
  const confirmBtn = document.querySelector('[data-btq-rules-confirm]');
  const cancelBtns = document.querySelectorAll('[data-btq-rules-cancel]');
  const acceptField = publishForm?.querySelector('input[name="accept_rules"]');

  if (publishForm && modal && checkbox && confirmBtn && acceptField) {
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
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.hidden) closeModal();
    });

    // Intercepter la soumission après validation des champs (capture=false sur le formulaire)
    publishForm.addEventListener('submit', (e) => {
      if (confirmed) return;
      // Vérifier la validité minimale des champs requis avant d'afficher l'avertissement
      const nom = publishForm.elements.namedItem('nom')?.value?.trim() || '';
      const type = publishForm.elements.namedItem('type')?.value || '';
      const prix = publishForm.elements.namedItem('prix')?.value || '';
      const loc = publishForm.elements.namedItem('localisation')?.value?.trim() || '';
      const contact = publishForm.elements.namedItem('contact')?.value?.trim() || '';
      if (nom.length < 3 || !type || prix === '' || Number(prix) < 0 || !loc || !/^[0-9+\s\-()]{8,30}$/.test(contact)) {
        return; // laisser form-validation.js afficher les erreurs de saisie
      }
      e.preventDefault();
      e.stopImmediatePropagation();
      openModal();
    });

    confirmBtn.addEventListener('click', () => {
      if (!checkbox.checked) return;
      confirmed = true;
      acceptField.value = '1';
      closeModal();
      publishForm.submit();
    });
  }
})();
