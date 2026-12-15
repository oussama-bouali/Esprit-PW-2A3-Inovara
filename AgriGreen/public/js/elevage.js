/* AgriGreen Élevage & Santé Animale : aperçu/compression photo, unité auto production, synchro naissances & validation inline rouge. */
(function () {
  'use strict';

  const isEn = () => document.documentElement.lang === 'en';
  const msg = (fr, en) => (isEn() ? en : fr);

  const UNIT_BY_PROD = {
    'Lait': ['L', 'L'],
    'Œufs': ['œuf(s)', 'egg(s)'],
    'Miel': ['kg', 'kg'],
    'Laine': ['kg', 'kg'],
    'Naissances': ['tête(s)', 'head(s)']
  };
  const DEFAULT_DEST_BY_SPECIES = {
    'Ovins (Moutons / Brebis)': 'Viande',
    'Bovins (Vaches / Veaux)': 'Lait',
    'Caprins (Chèvres)': 'Lait',
    'Volailles': 'Œufs',
    'Apiculture (Ruches)': 'Miel',
    'Équidés': 'Mixte',
    'Autre': 'Mixte'
  };

  // 1. Suggestion automatique de la destination selon l'espèce lors de la création
  document.querySelectorAll('[data-elv-create-form] select[name="espece"]').forEach((spSelect) => {
    const form = spSelect.closest('form');
    const destSelect = form?.querySelector('select[name="destination"]');
    if (!destSelect) return;
    spSelect.addEventListener('change', () => {
      const suggested = DEFAULT_DEST_BY_SPECIES[spSelect.value];
      if (suggested) {
        destSelect.value = suggested;
        destSelect.dispatchEvent(new Event('change', { bubbles: true }));
      }
    });
  });

  // 2. Unité automatique + case "Ajouter les naissances à l'effectif" sur le formulaire de production
  document.querySelectorAll('[data-elv-prod-type]').forEach((select) => {
    const form = select.closest('form');
    const badge = form?.querySelector('[data-elv-unit-badge]');
    const birthWrap = form?.querySelector('[data-elv-birth-sync]');
    const qtyInput = form?.querySelector('input[name="quantite"]');
    const sync = () => {
      const pair = UNIT_BY_PROD[select.value] || ['unité(s)', 'unit(s)'];
      if (badge) badge.textContent = isEn() ? pair[1] : pair[0];
      const isBirth = select.value === 'Naissances';
      const isIntOnly = isBirth || select.value === 'Œufs';
      if (birthWrap) birthWrap.hidden = !isBirth;
      if (qtyInput) qtyInput.step = isIntOnly ? '1' : '0.01';
    };
    select.addEventListener('change', sync);
    sync();
  });

  // 3. Aperçu et compression automatique des photos (< 700 Ko pour MySQL) + bouton Annuler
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
        const base = (file.name || 'animal').replace(/\.[^.]+$/, '');
        resolve(new File([blob], base + '.jpg', { type: 'image/jpeg' }));
      }, 'image/jpeg', 0.82);
    };
    img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
    img.src = url;
  });

  document.querySelectorAll('[data-elv-photo-input]').forEach((input) => {
    const row = input.closest('.elv-photo-row');
    const preview = row?.querySelector('[data-elv-photo-preview]');
    const removeCheck = row?.querySelector('[data-elv-remove-photo]');
    if (!preview) return;

    input.addEventListener('change', async () => {
      const file = input.files && input.files[0];
      if (!file) return;
      if (removeCheck) {
        removeCheck.checked = false;
        preview.classList.remove('is-removing');
      }
      const reader = new FileReader();
      reader.onload = () => {
        preview.innerHTML = '';
        const img = document.createElement('img');
        img.src = String(reader.result || '');
        img.alt = '';
        preview.appendChild(img);
      };
      reader.readAsDataURL(file);

      if (typeof DataTransfer !== 'undefined' && file.size > 300 * 1024) {
        const compressed = await compressImage(file);
        if (compressed && compressed.size < file.size) {
          const dt = new DataTransfer();
          dt.items.add(compressed);
          input.files = dt.files;
        }
      }
    });

    removeCheck?.addEventListener('change', () => {
      preview.classList.toggle('is-removing', removeCheck.checked);
      if (removeCheck.checked && input.value) {
        input.value = '';
        const origSrc = preview.dataset.originalSrc;
        if (origSrc) {
          preview.innerHTML = '';
          const img = document.createElement('img');
          img.src = origSrc;
          img.alt = preview.dataset.originalAlt || '';
          preview.appendChild(img);
        }
      }
    });
  });

  document.querySelectorAll('[data-elv-edit-cancel]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const form = btn.closest('form');
      const details = btn.closest('details');
      if (form) {
        form.reset();
        const preview = form.querySelector('[data-elv-photo-preview]');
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
        form.querySelectorAll('.validation-error').forEach((e) => e.remove());
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
      }
      if (details) details.open = false;
    });
  });

  // 4. Contrôle de saisie inline rouge sous les champs (règles métiers vétérinaires & production)
  const setErr = (field, text) => {
    const anchor = field.closest('.elv-qty-wrap') || field;
    let small = anchor.parentElement?.querySelector(':scope > small.validation-error');
    if (!text) {
      field.classList.remove('is-invalid');
      field.removeAttribute('aria-invalid');
      small?.remove();
      return true;
    }
    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');
    if (!small) {
      small = document.createElement('small');
      small.className = 'validation-error';
      anchor.insertAdjacentElement('afterend', small);
    }
    small.textContent = text;
    return false;
  };

  document.querySelectorAll('[data-elv-vet-form]').forEach((form) => {
    const today = form.dataset.today || new Date().toISOString().slice(0, 10);
    const dInt = form.elements.namedItem('date_intervention');
    const dRap = form.elements.namedItem('prochain_rappel');
    const checkDates = () => {
      let ok = true;
      if (dInt && dInt.value) {
        if (dInt.value > today) {
          ok = setErr(dInt, msg('La date d’intervention ne peut pas être dans le futur.', 'Intervention date cannot be in the future.')) && ok;
        } else {
          setErr(dInt, '');
        }
      }
      if (dRap && dRap.value && dInt && dInt.value && dRap.value < dInt.value) {
        ok = setErr(dRap, msg('Le prochain rappel doit suivre la date d’intervention.', 'Next reminder must be on or after the intervention date.')) && ok;
      } else if (dRap) {
        setErr(dRap, '');
      }
      return ok;
    };
    dInt?.addEventListener('change', checkDates);
    dRap?.addEventListener('change', checkDates);
    form.addEventListener('submit', (e) => {
      if (!checkDates()) {
        e.preventDefault();
        e.stopImmediatePropagation();
      }
    });
  });

  document.querySelectorAll('[data-elv-prod-form]').forEach((form) => {
    const today = form.dataset.today || new Date().toISOString().slice(0, 10);
    const dProd = form.elements.namedItem('date_production');
    const qty = form.elements.namedItem('quantite');
    const typeSel = form.elements.namedItem('type_production');
    const checkProd = () => {
      let ok = true;
      if (dProd && dProd.value && dProd.value > today) {
        ok = setErr(dProd, msg('La date de production ne peut pas être dans le futur.', 'Production date cannot be in the future.')) && ok;
      } else if (dProd) {
        setErr(dProd, '');
      }
      if (qty && qty.value) {
        const v = Number(qty.value);
        const intReq = typeSel && (typeSel.value === 'Naissances' || typeSel.value === 'Œufs');
        if (!(v > 0)) {
          ok = setErr(qty, msg('Veuillez saisir un nombre positif.', 'Please enter a positive number.')) && ok;
        } else if (intReq && !Number.isInteger(v)) {
          ok = setErr(qty, msg('Veuillez saisir un nombre entier positif.', 'Please enter a positive whole number.')) && ok;
        } else {
          setErr(qty, '');
        }
      }
      return ok;
    };
    dProd?.addEventListener('change', checkProd);
    qty?.addEventListener('input', checkProd);
    typeSel?.addEventListener('change', checkProd);
    form.addEventListener('submit', (e) => {
      if (!checkProd()) {
        e.preventDefault();
        e.stopImmediatePropagation();
      }
    });
  });
})();
