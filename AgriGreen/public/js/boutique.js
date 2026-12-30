/* AgriGreen Boutique : aperçu/compression photo, unité auto selon type, calcul total et modales de confirmation. */
(function () {
  'use strict';

  const isEn = () => document.documentElement.lang === 'en';
  const UNIT_BY_TYPE = {
    'Animal / Élevage': ['tête(s)', 'head(s)'],
    'Véhicule & Matériel': ['unité(s)', 'unit(s)'],
    'Culture & Récolte': ['kg', 'kg'],
    'Semences & Plants': ['kg', 'kg'],
    'Engrais & Compost': ['kg', 'kg'],
    'Irrigation & Eau': ['unité(s)', 'unit(s)'],
    'Autre agricole': ['unité(s)', 'unit(s)']
  };
  const unitForType = (type) => {
    const pair = UNIT_BY_TYPE[type] || ['unité(s)', 'unit(s)'];
    return isEn() ? pair[1] : pair[0];
  };

  // 0. Unité automatique sur les formulaires Publication / Modification selon Type agricole
  document.querySelectorAll('[data-btq-type-select]').forEach((select) => {
    const form = select.closest('form');
    const badge = form?.querySelector('[data-btq-unit-badge]');
    if (!badge) return;
    const syncUnit = () => { badge.textContent = unitForType(select.value); };
    select.addEventListener('change', syncUnit);
    syncUnit();
  });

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

  document.querySelectorAll('[data-btq-photo-input]').forEach((photoInput) => {
    const row = photoInput.closest('.btq-photo-row');
    const photoPreview = row?.querySelector('[data-btq-photo-preview]');
    const removeCheck = row?.querySelector('[data-btq-remove-photo]');
    if (!photoPreview) return;

    photoInput.addEventListener('change', async () => {
      const file = photoInput.files && photoInput.files[0];
      if (!file) return;
      if (removeCheck) {
        removeCheck.checked = false;
        photoPreview.classList.remove('is-removing');
      }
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

    removeCheck?.addEventListener('change', () => {
      photoPreview.classList.toggle('is-removing', removeCheck.checked);
      if (removeCheck.checked && photoInput.value) {
        photoInput.value = '';
        const origSrc = photoPreview.dataset.originalSrc;
        if (origSrc) {
          photoPreview.innerHTML = '';
          const img = document.createElement('img');
          img.src = origSrc;
          img.alt = photoPreview.dataset.originalAlt || '';
          photoPreview.appendChild(img);
        }
      }
    });
  });

  // Bouton Annuler dans l'édition d'une annonce : réinitialise le formulaire, restaure la photo et referme le panneau
  document.querySelectorAll('[data-btq-edit-cancel]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const form = btn.closest('form');
      const details = btn.closest('details');
      if (form) {
        form.reset();
        const typeSelect = form.querySelector('[data-btq-type-select]');
        typeSelect?.dispatchEvent(new Event('change'));
        const preview = form.querySelector('[data-btq-photo-preview]');
        if (preview) {
          preview.classList.remove('is-removing');
          const origSrc = preview.dataset.originalSrc;
          if (origSrc) {
            preview.innerHTML = '';
            const img = document.createElement('img');
            img.src = origSrc;
            img.alt = preview.dataset.originalAlt || '';
            preview.appendChild(img);
          }
        }
        form.querySelectorAll('.validation-error').forEach((err) => err.remove());
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
      }
      if (details) {
        details.open = false;
      }
    });
  });

  // 2. Calcul en direct du montant total + Modale polie de confirmation commande (Acheteur)
  const orderModal = document.querySelector('[data-btq-order-modal]');
  const orderConfirmBtn = document.querySelector('[data-btq-order-confirm]');
  const orderCancelBtns = document.querySelectorAll('[data-btq-order-cancel]');
  let pendingBuyForm = null;

  const closeOrderModal = () => {
    if (!orderModal) return;
    orderModal.hidden = true;
    document.body.style.overflow = '';
    pendingBuyForm = null;
  };
  orderCancelBtns.forEach((b) => b.addEventListener('click', closeOrderModal));
  orderModal?.addEventListener('click', (e) => { if (e.target === orderModal) closeOrderModal(); });
  orderConfirmBtn?.addEventListener('click', () => {
    const f = pendingBuyForm;
    closeOrderModal();
    if (f) {
      f.dataset.orderConfirmed = '1';
      f.submit();
    }
  });

  document.querySelectorAll('[data-btq-buy-form]').forEach((form) => {
    const unitPrice = Number(form.dataset.unitPrice || 0);
    const qtyInput = form.querySelector('input[name="quantite"]');
    const totalEl = form.querySelector('[data-btq-total]');
    const updateTotal = () => {
      const q = Math.max(1, parseInt(qtyInput?.value || '1', 10) || 1);
      if (totalEl) totalEl.textContent = (unitPrice * q).toFixed(2).replace('.', ',') + ' DT';
    };
    qtyInput?.addEventListener('input', updateTotal);
    updateTotal();

    form.addEventListener('submit', (e) => {
      if (form.dataset.orderConfirmed === '1' || !orderModal) return;
      const qty = parseInt(qtyInput?.value || '0', 10);
      const maxQty = parseInt(qtyInput?.max || '1000000', 10) || 1000000;
      const phone = form.elements.namedItem('telephone')?.value?.trim() || '';
      const validPhone = /^[0-9+\s\-()]{8,30}$/.test(phone) && phone.replace(/\D/g, '').length >= 8;
      if (!qty || qty < 1 || qty > maxQty || !validPhone) {
        return; // laisser form-validation.js afficher les erreurs inline en rouge
      }
      e.preventDefault();
      e.stopImmediatePropagation();
      pendingBuyForm = form;
      const unitLbl = form.dataset.unit || 'unité(s)';
      orderModal.querySelector('[data-om-product]').textContent = form.dataset.productName || '—';
      orderModal.querySelector('[data-om-seller]').textContent = form.dataset.sellerName || '—';
      orderModal.querySelector('[data-om-qty]').textContent = qty + ' ' + unitLbl;
      orderModal.querySelector('[data-om-total]').textContent = (unitPrice * qty).toFixed(2).replace('.', ',') + ' DT';
      orderModal.querySelector('[data-om-phone]').textContent = phone;
      orderModal.hidden = false;
      document.body.style.overflow = 'hidden';
      orderConfirmBtn?.focus();
    });
  });

  // 3. Modale polie de vérification avant acceptation d'une commande (Vendeur)
  const acceptModal = document.querySelector('[data-btq-accept-modal]');
  const acceptConfirmBtn = document.querySelector('[data-btq-accept-confirm]');
  const acceptCancelBtns = document.querySelectorAll('[data-btq-accept-cancel]');
  let pendingAcceptForm = null;

  const closeAcceptModal = () => {
    if (!acceptModal) return;
    acceptModal.hidden = true;
    document.body.style.overflow = '';
    pendingAcceptForm = null;
  };
  acceptCancelBtns.forEach((b) => b.addEventListener('click', closeAcceptModal));
  acceptModal?.addEventListener('click', (e) => { if (e.target === acceptModal) closeAcceptModal(); });
  acceptConfirmBtn?.addEventListener('click', () => {
    const f = pendingAcceptForm;
    closeAcceptModal();
    if (f) {
      f.dataset.acceptConfirmed = '1';
      f.submit();
    }
  });

  document.querySelectorAll('[data-btq-accept-form]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (form.dataset.acceptConfirmed === '1' || !acceptModal) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      pendingAcceptForm = form;

      const buyer = form.dataset.buyerName || '—';
      const email = form.dataset.buyerEmail || '';
      const phone = form.dataset.buyerPhone || '—';
      const msg = form.dataset.buyerMsg || '';
      const product = form.dataset.productName || '—';
      const qty = parseInt(form.dataset.orderQty || '1', 10) || 1;
      const unit = form.dataset.unit || 'unité(s)';
      const total = form.dataset.total || '—';
      const stockRaw = form.dataset.stockRemaining;

      acceptModal.querySelector('[data-am-buyer]').textContent = buyer;
      const phoneEl = acceptModal.querySelector('[data-am-phone]');
      phoneEl.textContent = '📞 ' + phone;
      phoneEl.href = phone && phone !== '—' ? ('tel:' + phone.replace(/\s+/g, '')) : '#';

      const emailRow = acceptModal.querySelector('[data-am-email-row]');
      if (emailRow) {
        emailRow.hidden = !email;
        acceptModal.querySelector('[data-am-email]').textContent = email;
      }
      const msgRow = acceptModal.querySelector('[data-am-msg-row]');
      if (msgRow) {
        msgRow.hidden = !msg;
        acceptModal.querySelector('[data-am-msg]').textContent = msg;
      }

      acceptModal.querySelector('[data-am-product]').textContent = product;
      acceptModal.querySelector('[data-am-qty-total]').textContent = qty + ' ' + unit + ' · ' + total;

      const impactEl = acceptModal.querySelector('[data-am-stock-impact]');
      if (impactEl) {
        if (stockRaw !== undefined && stockRaw !== '') {
          const cur = parseInt(stockRaw, 10);
          const rem = Math.max(0, cur - qty);
          if (rem <= 0) {
            impactEl.textContent = isEn()
              ? `Stock update: ${cur} → 0 ${unit}. This listing will automatically move to "Sold" and be hidden from the Market.`
              : `Impact stock : ${cur} → 0 ${unit}. L'annonce passera automatiquement en « Vendu » et ne sera plus visible dans la Boutique.`;
          } else {
            impactEl.textContent = isEn()
              ? `Stock update: accepting this order will deduct ${qty} ${unit} (${cur} → ${rem} ${unit} remaining).`
              : `Impact stock : accepter cette commande déduira ${qty} ${unit} (${cur} → ${rem} ${unit} restant(s)).`;
          }
        } else {
          impactEl.textContent = isEn()
            ? 'Accepting this order will automatically mark this listing as "Sold" and remove it from the active Market.'
            : 'Accepter cette commande marquera automatiquement cette annonce comme « Vendu » et la retirera de la Boutique.';
        }
      }

      acceptModal.hidden = false;
      document.body.style.overflow = 'hidden';
      acceptConfirmBtn?.focus();
    });
  });

  // 4. Modale d'avertissement obligatoire avant publication d'une annonce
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

    publishForm.addEventListener('submit', (e) => {
      if (confirmed || (acceptField.type === 'checkbox' && acceptField.checked)) return;
      const nom = publishForm.elements.namedItem('nom')?.value?.trim() || '';
      const type = publishForm.elements.namedItem('type')?.value || '';
      const prix = publishForm.elements.namedItem('prix')?.value || '';
      const loc = publishForm.elements.namedItem('localisation')?.value?.trim() || '';
      const contact = publishForm.elements.namedItem('contact')?.value?.trim() || '';
      const rawQty = publishForm.elements.namedItem('quantite')?.value?.trim() || '';
      const validQty = rawQty === '' || (/^\d+$/.test(rawQty) && Number(rawQty) >= 1);
      const validPhone = /^[0-9+\s\-()]{8,30}$/.test(contact) && contact.replace(/\D/g, '').length >= 8;
      if (nom.length < 3 || !type || prix === '' || Number(prix) < 0 || !loc || !validPhone || !validQty) {
        return; // laisser form-validation.js afficher les erreurs de saisie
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
      publishForm.submit();
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (modal && !modal.hidden) { modal.hidden = true; document.body.style.overflow = ''; }
      if (orderModal && !orderModal.hidden) closeOrderModal();
      if (acceptModal && !acceptModal.hidden) closeAcceptModal();
    }
  });
})();
