'use strict';

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const moduleRoot = document.querySelector('[data-c-module]');
const hero = moduleRoot?.querySelector('[data-residu-hero]');
if (hero && !reduceMotion.matches) {
    let pendingFrame = false;
    window.addEventListener('scroll', () => {
        if (pendingFrame) return;
        pendingFrame = true;
        requestAnimationFrame(() => {
            const offset = Math.min(16, Math.max(0, -hero.getBoundingClientRect().top * .08));
            hero.style.setProperty('--hero-shift', offset + 'px');
            pendingFrame = false;
        });
    }, { passive: true });
}

if (moduleRoot && !reduceMotion.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
        for (const { target, isIntersecting } of entries) {
            if (!isIntersecting) continue;
            target.classList.add('residu-reveal-done');
            target.classList.remove('residu-reveal-pending');
            observer.unobserve(target);
        }
    }, { rootMargin: '0px 0px 30px 0px' });
    for (const section of moduleRoot.querySelectorAll('[data-residu-reveal]')) {
        if (section.getBoundingClientRect().top > window.innerHeight) section.classList.add('residu-reveal-pending');
        observer.observe(section);
    }
}
const toast = moduleRoot?.querySelector('[data-residu-toast]');
if (toast) {
    toast.classList.add('residu-toast-live');
    const dismiss = toast.querySelector('[data-residu-dismiss]');
    dismiss.hidden = false;
    dismiss.addEventListener('click', () => {
        toast.classList.remove('residu-toast-live');
        dismiss.hidden = true;
    });
}

const catalogue = document.querySelector('[data-residus-catalogue]');
if (catalogue) {
    const form = catalogue.querySelector('[data-residus-search]');
    const results = catalogue.querySelector('[data-residus-results]');
    const status = catalogue.querySelector('[data-residus-search-status]');
    const skeleton = catalogue.querySelector('[data-residu-skeleton]');
    let current;
    let timer;

    async function search(page = '1') {
        current?.abort();
        const controller = new AbortController();
        current = controller;
        const params = new URLSearchParams(new FormData(form));
        if (form.elements.namedItem('quantite') && !form.checkValidity()) params.delete('quantite');
        params.set('p', page);
        params.set('format', 'fragment');
        status.textContent = 'Chargement…';
        results.setAttribute('aria-busy', 'true');
        skeleton.hidden = false;
        try {
            const response = await fetch('index.php?' + params, { signal: controller.signal, redirect: 'error' });
            const body = await response.text();
            if (controller.signal.aborted) return;
            if (!response.ok) throw new Error(response.status === 422 ? body : 'Recherche indisponible.');
            results.innerHTML = body;
            if (!reduceMotion.matches) {
                results.animate([{ opacity: .4, transform: 'translateY(5px)' }, { opacity: 1, transform: 'none' }], 190);
            }
            status.textContent = '';
        } catch (error) {
            if (!controller.signal.aborted) {
                status.textContent = error instanceof TypeError ? 'Recherche indisponible.' : error.message;
            }
        } finally {
            if (current === controller) {
                results.removeAttribute('aria-busy');
                skeleton.hidden = true;
            }
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        clearTimeout(timer);
        search();
    });
    form.addEventListener('input', () => {
        clearTimeout(timer);
        current?.abort();
        if (form.checkValidity()) timer = setTimeout(() => search(), 250);
        else {
            results.removeAttribute('aria-busy');
            skeleton.hidden = true;
            status.textContent = 'Vérifiez les critères et les quantités.';
        }
    });
    catalogue.querySelector('[data-residus-reset]').addEventListener('click', event => {
        event.preventDefault();
        for (const input of form.querySelectorAll('input:not([type=hidden])')) input.value = '';
        for (const select of form.querySelectorAll('select')) {
            select.selectedIndex = 0;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        clearTimeout(timer);
        search();
    });
    results.addEventListener('click', event => {
        const link = event.target.closest('[data-residus-page]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        search(new URL(link.href).searchParams.get('p'));
    });
}

const confirmations = {
    delete: 'Supprimer définitivement cette annonce ?',
    close: 'Fermer cette annonce ? Elle ne recevra plus de demandes.',
    cancel: 'Annuler cette demande ? Son historique sera conservé.'
};
const confirmedForms = new WeakSet();
const confirmationDialog = moduleRoot?.querySelector('[data-residu-dialog]');
document.addEventListener('submit', event => {
    const form = event.target.closest('[data-residus-write]');
    if (!form) return;
    const location = form.elements.namedItem('localisation');
    if (location && !/\p{L}/u.test(location.value)) {
        event.preventDefault();
        location.setCustomValidity('La localisation doit contenir au moins une lettre.');
        location.reportValidity();
        return;
    }
    const encoder = new TextEncoder();
    for (const field of form.querySelectorAll('[maxlength]')) {
        if (encoder.encode(field.value.trim()).length > field.maxLength || (field.required && !field.value.trim())) {
            event.preventDefault();
            field.setCustomValidity('Ce champ est obligatoire et doit respecter la longueur maximale.');
            field.reportValidity();
            return;
        }
    }
    const action = form.elements.namedItem('action')?.value;
    if (!Object.hasOwn(confirmations, action) || confirmedForms.delete(form)) return;
    if (typeof confirmationDialog?.showModal !== 'function') {
        if (!window.confirm(confirmations[action])) event.preventDefault();
        return;
    }
    event.preventDefault();
    if (confirmationDialog.open) return;
    const submitter = event.submitter;
    confirmationDialog.querySelector('[data-residu-confirm-text]').textContent = confirmations[action];
    confirmationDialog.returnValue = '';
    confirmationDialog.showModal();
    confirmationDialog.addEventListener('close', () => {
        if (confirmationDialog.returnValue !== 'confirm') return;
        confirmedForms.add(form);
        form.requestSubmit(submitter || undefined);
    }, { once: true });
});
document.addEventListener('input', event => {
    if (event.target.closest('[data-residus-write]') && typeof event.target.setCustomValidity === 'function') {
        event.target.setCustomValidity('');
    }
});

const stats = document.querySelector('[data-residus-stats]');
if (stats) {
    const form = stats.querySelector('[data-residus-period]');
    const status = stats.querySelector('[data-residus-chart-status]');
    const charts = new Map();
    const colors = ['#14532d', '#4b8d58', '#ba7935', '#895442', '#557b75'];
    const demandColors = { 'En attente': '#9a661d', 'Acceptée': '#216546', 'Refusée': '#9b4c37', 'Annulée': '#59695f' };
    const counterFrames = new WeakMap();

    function countUp(element, value, first) {
        const previous = counterFrames.get(element);
        if (previous) cancelAnimationFrame(previous);
        if (reduceMotion.matches || typeof value !== 'number' || value === 0) {
            element.textContent = value;
            return;
        }
        const started = performance.now();
        const from = first ? 0 : Number(element.textContent) || 0;
        function tick(now) {
            const progress = Math.min(1, (now - started) / 350);
            element.textContent = Math.round(from + (value - from) * progress);
            if (progress < 1) counterFrames.set(element, requestAnimationFrame(tick));
            else counterFrames.delete(element);
        }
        counterFrames.set(element, requestAnimationFrame(tick));
    }

    function drawOffline(canvas, rows, type) {
        const width = 360;
        const rowHeight = 28;
        const height = type === 'pie' ? 220 : 16 + rows.length * rowHeight;
        const scale = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = width * scale;
        canvas.height = height * scale;
        canvas.style.width = '100%';
        canvas.style.height = 'auto';
        const context = canvas.getContext('2d');
        if (!context) return;
        context.scale(scale, scale);
        context.font = '13px system-ui';
        const values = rows.map(row => Number(row.total));
        if (type === 'pie') {
            const total = values.reduce((sum, value) => sum + value, 0);
            let angle = -Math.PI / 2;
            values.forEach((value, index) => {
                if (!value) return;
                const next = angle + 2 * Math.PI * value / total;
                context.beginPath();
                context.moveTo(width / 2, height / 2);
                context.arc(width / 2, height / 2, 95, angle, next);
                context.closePath();
                context.fillStyle = demandColors[rows[index].label] || colors[index % colors.length];
                context.fill();
                angle = next;
            });
            return;
        }
        const max = Math.max(...values);
        rows.forEach((row, index) => {
            const y = 12 + index * rowHeight;
            const length = 165 * values[index] / max;
            const ink = document.documentElement.getAttribute('data-theme') === 'dark' ? '#e6f4ea' : '#26382f';
            context.fillStyle = ink;
            context.fillText(row.label, 6, y + 12, 122);
            context.fillStyle = colors[index % colors.length];
            context.fillRect(132, y, length, 16);
            context.fillStyle = ink;
            context.fillText(String(values[index]), 138 + length, y + 12, 54);
        });
    }

    const isEn = document.documentElement.lang === 'en';
    const trLabel = lbl => {
        if (!isEn) return lbl;
        const map = {
            'En attente': 'Pending', 'Acceptée': 'Accepted', 'Refusée': 'Rejected', 'Annulée': 'Cancelled',
            'Fumier composté': 'Composted manure', 'Marc végétal': 'Plant pomace', 'Paille de blé': 'Wheat straw',
            'Palmes broyées': 'Shredded palm fronds', 'Résidus de verger': 'Orchard prunings',
            'Tailles d’olivier': 'Olive prunings', "Grignons d'olive": 'Olive pomace', 'Grignons d’olive': 'Olive pomace',
        };
        return map[lbl] || lbl;
    };

    function updateSeries(key, rows, type) {
        const list = document.querySelector('[data-residus-series="' + key + '"]');
        list.replaceChildren();
        const mapped = rows.map(row => ({ ...row, rawLabel: row.label, label: trLabel(row.label) }));
        for (const row of mapped.length ? mapped : [{ label: isEn ? 'No data.' : 'Aucune donnée.', total: null }]) {
            const entry = document.createElement('li');
            entry.textContent = row.total === null ? row.label : row.label + ' · ' + row.total;
            if (type === 'pie' && row.total !== null) {
                entry.style.color = demandColors[row.rawLabel] || colors[list.children.length % colors.length];
            }
            list.append(entry);
        }
        const canvas = document.querySelector('[data-residus-chart="' + key + '"]');
        charts.get(key)?.destroy();
        charts.delete(key);
        canvas.hidden = !mapped.some(row => Number(row.total) > 0);
        if (canvas.hidden) return;
        if (!window.Chart) {
            drawOffline(canvas, mapped, type);
            if (!reduceMotion.matches) canvas.animate([{ opacity: .15 }, { opacity: 1 }], 310);
            return;
        }
        const chart = new window.Chart(canvas, {
            type,
            data: {
                labels: mapped.map(row => row.label),
                datasets: [{
                    data: mapped.map(row => Number(row.total)),
                    backgroundColor: mapped.map((row, index) => (type === 'pie' && demandColors[row.rawLabel]) || colors[index % colors.length])
                }]
            },
            options: {
                responsive: true,
                animation: reduceMotion.matches ? false : { duration: 450 },
                plugins: { legend: { display: type === 'pie' } },
                scales: type === 'bar' ? { y: { beginAtZero: true, ticks: { precision: 0 } } } : {}
            }
        });
        charts.set(key, chart);
    }

    function render(data, first = false) {
        if (stats.hasAttribute('data-impact')) {
            for (const [key, value] of Object.entries(data.totals)) {
                const unit = key === 'taux' ? ' %' : ' kg';
                stats.querySelector('[data-metric="' + key + '"]').textContent =
                    value === null ? '—' : Number(value).toLocaleString(isEn ? 'en-US' : 'fr-FR') + unit;
            }
            for (const key of ['types', 'months']) {
                updateSeries(key, data[key].map(row => ({ label: row.label, total: Number(row.publie) })), 'bar');
                const table = document.querySelector('[data-impact-table="' + key + '"]');
                table.replaceChildren();
                for (const row of data[key]) {
                    const line = table.insertRow();
                    const heading = document.createElement('th');
                    heading.scope = 'row';
                    heading.textContent = trLabel(row.label);
                    line.append(heading);
                    const cols = isEn
                        ? [['publie','Published (kg)'], ['attribue','Allocated (kg)'], ['disponible','Available (kg)']]
                        : [['publie','Publiée (kg)'], ['attribue','Attribuée (kg)'], ['disponible','Disponible (kg)']];
                    for (const [field, label] of cols) {
                        const cell = line.insertCell();
                        cell.dataset.label = label;
                        cell.textContent = Number(row[field]).toLocaleString(isEn ? 'en-US' : 'fr-FR');
                    }
                }
            }
            status.textContent = isEn ? 'Published mass charts in kg.' : 'Graphiques des masses publiées en kg.';
            return;
        }
        const metrics = {
            annonces: data.ann.total, publiees: data.ann.publiees, fermees: data.ann.fermees,
            masquees: data.ann.masquees, demandes: Object.values(data.dem).reduce((sum, value) => sum + value, 0),
            attente: data.dem['En attente'], acceptees: data.dem['Acceptée'], refusees: data.dem['Refusée'],
            taux: data.rate === null ? '—' : data.rate + ' %'
        };
        for (const [key, value] of Object.entries(metrics)) {
            countUp(stats.querySelector('[data-metric="' + key + '"]'), value, first);
        }
        updateSeries('demandes', Object.entries(data.dem).map(([label, total]) => ({ label, total })), 'pie');
        updateSeries('monthly', data.monthly, 'bar');
        updateSeries('types', data.types, 'bar');
        status.textContent = window.Chart ? '' : (isEn ? 'Charts rendered in offline mode.' : 'Graphiques affichés en mode hors ligne.');
    }

    const initial = JSON.parse(stats.dataset.initial);
    if (initial?.ann || initial?.totals) render(initial, true);
    let current;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        current?.abort();
        const controller = new AbortController();
        current = controller;
        const params = new URLSearchParams(new FormData(form));
        params.set('format', 'json');
        status.textContent = 'Chargement…';
        try {
            const response = await fetch('index.php?' + params, { signal: controller.signal, redirect: 'error' });
            if (!response.ok && response.status !== 422) throw new Error('Statistiques indisponibles.');
            const data = await response.json();
            if (controller.signal.aborted) return;
            if (!response.ok) throw new Error(data.error);
            render(data);
        } catch (error) {
            if (!controller.signal.aborted) {
                status.textContent = error instanceof TypeError ? 'Statistiques indisponibles.' : error.message;
            }
        }
    });
}
