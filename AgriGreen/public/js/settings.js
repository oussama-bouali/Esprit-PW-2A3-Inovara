/* Aperçu instantané et compression carrée 400x400 de la photo de profil avant upload. */
(function () {
  'use strict';
  if (typeof document === 'undefined') return;

  const form = document.querySelector('[data-avatar-form]');
  if (!form) return;

  const input = form.querySelector('[data-avatar-input]');
  const img = document.querySelector('[data-avatar-img]');
  const initials = document.querySelector('[data-avatar-initials]');
  const fileName = document.querySelector('[data-avatar-filename]');
  let previewUrl = null;
  let pending = Promise.resolve();
  let isCompressing = false;

  const compressAvatar = (file) => new Promise((resolve) => {
    if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
      resolve(file);
      return;
    }
    const image = new Image();
    const url = URL.createObjectURL(file);
    image.onload = () => {
      URL.revokeObjectURL(url);
      const size = Math.min(400, Math.max(image.width, image.height));
      const side = Math.min(image.width, image.height);
      const sx = Math.floor((image.width - side) / 2);
      const sy = Math.floor((image.height - side) / 2);
      const canvas = document.createElement('canvas');
      canvas.width = size;
      canvas.height = size;
      const ctx = canvas.getContext('2d');
      if (!ctx) { resolve(file); return; }
      ctx.drawImage(image, sx, sy, side, side, 0, 0, size, size);
      canvas.toBlob((blob) => {
        if (!blob) { resolve(file); return; }
        const base = (file.name || 'avatar').replace(/\.[^.]+$/, '');
        resolve(new File([blob], base + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
      }, 'image/jpeg', 0.85);
    };
    image.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
    image.src = url;
  });

  const showPreview = (file) => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    if (!file) return;
    previewUrl = URL.createObjectURL(file);
    if (img) {
      img.src = previewUrl;
      img.hidden = false;
    }
    if (initials) initials.hidden = true;
    if (fileName) fileName.textContent = file.name;
  };

  if (input) {
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      showPreview(file);
      if (file && typeof DataTransfer !== 'undefined') {
        isCompressing = true;
        pending = compressAvatar(file).then((optimized) => {
          if (optimized && optimized !== file) {
            const dt = new DataTransfer();
            dt.items.add(optimized);
            input.files = dt.files;
            showPreview(optimized);
          }
        }).finally(() => {
          isCompressing = false;
        });
      }
    });

    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented || !isCompressing || form.dataset.avatarReady === '1') return;
      event.preventDefault();
      pending.then(() => {
        form.dataset.avatarReady = '1';
        form.requestSubmit ? form.requestSubmit() : form.submit();
      });
    });
  }

  // Highlight selected language card immediately when clicked
  form.querySelectorAll('.stg-lang-option input[type="radio"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      form.querySelectorAll('.stg-lang-option').forEach((lbl) => {
        lbl.classList.toggle('is-selected', lbl.contains(radio) && radio.checked);
      });
    });
  });
})();
