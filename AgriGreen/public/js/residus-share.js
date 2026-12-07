'use strict';

const listing = document.querySelector('[data-public-listing]');
if (listing) {
    const refresh = async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(listing.dataset.refresh, {cache:'no-store'});
            if (response.status === 404) {
                listing.hidden = true;
                document.querySelector('[data-public-removed]').hidden = false;
                clearInterval(timer);
                return;
            }
            if (!response.ok) return;
            const data = await response.json();
            const pct = Number(data.quantite) ? Math.round(1000 * Number(data.stock) / Number(data.quantite)) / 10 : 0;
            listing.querySelector('[data-stock-bar]').value = pct;
            listing.querySelector('[data-stock-percent]').textContent = pct;
            listing.querySelector('[data-stock-value]').textContent = data.stock;
            listing.querySelector('[data-stock-allocated]').textContent = data.attribue;
            listing.querySelector('[data-stock-declared]').textContent = data.quantite;
            listing.querySelectorAll('[data-stock-unit]').forEach(unit => { unit.textContent = data.unite; });
            listing.querySelector('[data-stock-state]').textContent = pct <= 0 ? 'Épuisé' : pct <= 20 ? 'Stock faible' : 'Disponible';
            listing.querySelector('[data-public-status]').textContent = data.statut;
            const closed = data.statut !== 'Publiée' || Number(data.stock) <= 0;
            const action = listing.querySelector('[data-public-request]');
            if (action) action.hidden = closed;
            listing.querySelector('[data-public-message]').textContent = closed ? 'Cette annonce ne reçoit plus de demandes.' : '';
        } catch {
            // Preserve the last displayed database values; the request action rechecks on the server.
        }
    };
    const timer = setInterval(refresh, 12000);
}

const options = document.querySelector('[data-poster-options]');
if (options) {
    const preview = document.querySelector('[data-poster-preview]');
    const paper = {A4:[210,297],A3:[297,420],A2:[420,594]};
    const art = preview.querySelector('[data-poster-art]');
    const initialArt = art.className;
    const title = preview.querySelector('[data-poster-title]');
    const description = preview.querySelector('[data-poster-description]');
    const originalTitle = title.textContent;
    const originalDescription = description.textContent;
    function update() {
        const f = options.elements;
        const [w,h] = paper[f.papier.value];
        const landscape = f.orientation.value === 'paysage';
        preview.dataset.paper = f.papier.value;
        preview.dataset.orientation = f.orientation.value;
        preview.dataset.modele = f.modele.value;
        preview.dataset.couleur = f.couleur.value;
        preview.dataset.disposition = f.disposition.value;
        title.textContent = f.titre.value.trim() || originalTitle;
        description.textContent = f.texte.value.trim() || originalDescription;
        preview.style.setProperty('--paper-w', landscape ? h : w);
        preview.style.setProperty('--paper-h', landscape ? w : h);
        const size = Math.min(75, Math.max(38, Number(f.taille.value) || 48));
        preview.style.setProperty('--qr-ratio', 100 * size / ((landscape ? h : w)-24) + '%');
        preview.querySelector('[data-poster-quantity]').hidden = !f.quantite.checked;
        preview.querySelector('[data-poster-description]').hidden = !f.description.checked;
        art.hidden = f.illustration.value === 'aucune';
        art.className = f.illustration.value === 'champs' ? 'residu-art residu-art--paysage' : initialArt;
    }
    options.addEventListener('input', update);
    document.querySelector('[data-print-poster]').addEventListener('click', () => { if (options.reportValidity()) window.print(); });
    const link = document.querySelector('[data-public-link]');
    const notice = document.querySelector('[data-share-notice]');
    async function copy() {
        try {
            await navigator.clipboard.writeText(link.value);
            notice.textContent = 'Lien copié.';
        } catch {
            link.focus();
            link.select();
            notice.textContent = 'Lien sélectionné. Utilisez Copier sur votre appareil.';
        }
    }
    document.querySelector('[data-copy-link]').addEventListener('click', copy);
    document.querySelector('[data-share-link]').addEventListener('click', async () => {
        if (!navigator.share) return copy();
        try { await navigator.share({url:link.value}); }
        catch (error) { if (error.name !== 'AbortError') await copy(); }
    });
    update();
}
for (const canvas of document.querySelectorAll('[data-qr-chart]')) {
    const points = JSON.parse(canvas.dataset.qrChart).slice(-40);
    canvas.width = 600;
    canvas.height = 24 + 24 * points.length;
    const ctx = canvas.getContext('2d');
    if (!ctx) continue;
    const max = Math.max(1, ...points.map(point => Number(point.total)));
    ctx.font = '14px sans-serif';
    points.forEach((point,index) => {
        const y = 22 + 24 * index;
        ctx.fillStyle = '#234330';
        ctx.fillText(point.label, 0, y, 200);
        ctx.fillStyle = '#317951';
        ctx.fillRect(210,y-14,350*Number(point.total)/max,15);
        ctx.fillStyle = '#172f20';
        ctx.fillText(String(point.total),565,y);
    });
    canvas.hidden = false;
}
