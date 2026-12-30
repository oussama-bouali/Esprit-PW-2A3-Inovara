/* Interactions Back Office pour Conseil Écologique : aperçu d'image, glisser-déposer et compteurs. */
(() => {
  'use strict';

  const form = document.querySelector('[data-ce-article-form]');
  if (!form) return;
  const isEn = () => document.documentElement.lang === 'en';
  const t = (fr, en) => (isEn() ? en : fr);

  // Compteurs de caractères en direct
  form.querySelectorAll('[data-ce-counter]').forEach(field => {
    const key = field.dataset.ceCounter;
    const display = form.querySelector(`[data-ce-counter-display="${key}"]`);
    if (!display) return;
    const max = field.maxLength > 0 ? field.maxLength : null;
    const refreshCount = () => {
      const len = [...field.value].length;
      if (key === 'titre' && max) {
        display.textContent = `${len} / ${max}`;
        display.classList.toggle('is-warning', len >= max - 20 && len < max);
        display.classList.toggle('is-limit', len >= max);
      } else {
        display.textContent = isEn()
          ? `${len} character${len > 1 ? 's' : ''}`
          : `${len} caractère${len > 1 ? 's' : ''}`;
      }
    };
    field.addEventListener('input', refreshCount);
    refreshCount();
  });

  // Aperçu et glisser-déposer de l'image
  const input = form.querySelector('[data-ce-image-input]');
  const dropzone = form.querySelector('[data-ce-dropzone]');
  const previewImg = form.querySelector('[data-ce-image-preview]');
  const previewBox = form.querySelector('[data-ce-preview-box]');
  const fileNameLabel = form.querySelector('[data-ce-file-name]');
  const clearBtn = form.querySelector('[data-ce-clear-file]');
  const removeCheck = form.querySelector('[data-ce-remove-check]');

  if (!input || !previewImg) return;

  const originalSrc = previewImg.dataset.originalSrc || '';
  const fallbackSrc = previewImg.dataset.fallbackSrc || '';
  let objectUrl = null;

  const formatBytes = bytes => {
    if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(2).replace('.', isEn() ? '.' : ',') + (isEn() ? ' MB' : ' Mo');
    return Math.max(1, Math.round(bytes / 1024)) + (isEn() ? ' KB' : ' Ko');
  };

  const resetPreview = () => {
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }
    const baseSrc = (removeCheck && removeCheck.checked) ? fallbackSrc : (originalSrc || fallbackSrc);
    previewImg.src = baseSrc;
    if (previewBox) {
      previewBox.classList.toggle('is-removing', Boolean(removeCheck && removeCheck.checked));
    }
    if (fileNameLabel) {
      if (removeCheck && removeCheck.checked) {
        fileNameLabel.textContent = t('L’image actuelle sera supprimée à l’enregistrement.', 'The current image will be removed upon saving.');
      } else if (originalSrc) {
        fileNameLabel.textContent = t('Image actuelle enregistrée', 'Current saved image');
      } else {
        fileNameLabel.textContent = t('Aucune image sélectionnée (visuel par défaut utilisé)', 'No image selected (default visual used)');
      }
    }
    if (clearBtn) clearBtn.hidden = true;
  };

  const handleFileChange = () => {
    const file = input.files && input.files[0];
    if (!file) {
      resetPreview();
      return;
    }

    const validator = window.AgriGreenValidation;
    const error = validator && validator.validateImageFile ? validator.validateImageFile(file) : '';
    if (error) {
      resetPreview();
      if (fileNameLabel) fileNameLabel.textContent = file.name + t(' (fichier non valide)', ' (invalid file)');
      return;
    }

    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = URL.createObjectURL(file);
    previewImg.src = objectUrl;
    if (previewBox) previewBox.classList.remove('is-removing');
    if (removeCheck) removeCheck.checked = false;
    if (fileNameLabel) {
      fileNameLabel.textContent = `${file.name} (${formatBytes(file.size)})`;
    }
    if (clearBtn) clearBtn.hidden = false;
  };

  input.addEventListener('change', handleFileChange);

  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      input.value = '';
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  if (removeCheck) {
    removeCheck.addEventListener('change', () => {
      if (removeCheck.checked && input.files && input.files.length) {
        input.value = '';
      }
      resetPreview();
    });
  }

  if (dropzone) {
    dropzone.addEventListener('dragover', event => {
      event.preventDefault();
      dropzone.classList.add('is-dragging');
    });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragging'));
    dropzone.addEventListener('drop', event => {
      event.preventDefault();
      dropzone.classList.remove('is-dragging');
      if (!event.dataTransfer || !event.dataTransfer.files.length) return;
      const dt = new DataTransfer();
      dt.items.add(event.dataTransfer.files[0]);
      input.files = dt.files;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  form.addEventListener('reset', () => {
    setTimeout(() => {
      if (removeCheck) removeCheck.checked = false;
      resetPreview();
      form.querySelectorAll('[data-ce-counter]').forEach(f => f.dispatchEvent(new Event('input')));
      form.querySelectorAll('.validation-error').forEach(el => { el.textContent = ''; });
      form.querySelectorAll('[aria-invalid]').forEach(el => el.setAttribute('aria-invalid', 'false'));
    }, 0);
  });
})();
