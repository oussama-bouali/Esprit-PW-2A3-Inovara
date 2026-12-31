'use strict';

/* Lien du site pour téléphone : copie et petit QR code. */
(() => {
    const field = document.querySelector('[data-phone-url]');
    if (!field) return;
    const status = document.querySelector('[data-phone-status]');
    document.querySelector('[data-phone-copy]').addEventListener('click', async () => {
        field.select();
        try {
            await navigator.clipboard.writeText(field.value);
            status.textContent = 'Lien copié.';
        } catch {
            status.textContent = document.execCommand('copy') ? 'Lien copié.' : 'Sélectionnez le lien et copiez-le.';
        }
    });
    const canvas = document.querySelector('[data-phone-qr]');
    if (!canvas || !window.qrcode) return;
    const qr = window.qrcode(0, 'M');
    qr.addData(field.value);
    qr.make();
    const count = qr.getModuleCount();
    const module = Math.floor(canvas.width / (count + 8));
    const inset = Math.floor((canvas.width - module * count) / 2);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#000';
    for (let row = 0; row < count; row++) {
        for (let col = 0; col < count; col++) {
            if (qr.isDark(row, col)) ctx.fillRect(inset + col * module, inset + row * module, module, module);
        }
    }
})();
