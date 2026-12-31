'use strict';

/* Dessine l'affiche A4 (1240 × 1754 unités, rendue en 2480 × 3508 px = 300 ppp) avec son QR code. */
(() => {
    const canvas = document.querySelector('[data-affiche]');
    if (!canvas) return;
    const data = JSON.parse(canvas.dataset.affiche);
    const status = document.querySelector('[data-affiche-status]');
    const downloadButtons = document.querySelectorAll('[data-affiche-download]');
    const printButton = document.querySelector('[data-affiche-print]');
    const W = 1240;
    const H = 1754;
    const SANS = 'system-ui, -apple-system, "Segoe UI", Arial, sans-serif';
    canvas.width = W * 2;
    canvas.height = H * 2;
    const ctx = canvas.getContext('2d');
    ctx.scale(2, 2);

    const loadImage = src => new Promise(resolve => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => resolve(null);
        image.src = src;
    });

    function wrap(text, width) {
        const lines = [];
        let line = '';
        for (const word of text.split(/\s+/)) {
            const next = line ? line + ' ' + word : word;
            if (ctx.measureText(next).width <= width) { line = next; continue; }
            if (line) lines.push(line);
            line = '';
            for (const char of word) {
                if (line && ctx.measureText(line + char).width > width) { lines.push(line); line = ''; }
                line += char;
            }
        }
        if (line) lines.push(line);
        return lines;
    }

    /* Réduit la taille du texte jusqu'à ce qu'il tienne dans le nombre de lignes demandé. */
    function fit(text, { width, lines, size, min, font }) {
        for (;;) {
            ctx.font = font.replace('SIZE', size + 'px');
            const result = wrap(text, width);
            if (result.length <= lines) return { rows: result, size };
            if (size <= min) {
                const rows = result.slice(0, lines);
                while (ctx.measureText(rows[lines - 1] + '…').width > width) rows[lines - 1] = rows[lines - 1].slice(0, -1);
                rows[lines - 1] += '…';
                return { rows, size };
            }
            size -= 2;
        }
    }

    function text(value, x, y, options) {
        const { rows, size } = fit(value, options);
        const leading = options.leading || 1.25;
        ctx.fillStyle = options.color;
        rows.forEach((row, index) => ctx.fillText(row, x, y + size + index * size * leading));
        return y + rows.length * size * leading;
    }

    function drawQr(x, y, size) {
        const qr = window.qrcode(0, 'M');
        qr.addData(data.url);
        qr.make();
        const count = qr.getModuleCount();
        // Modules alignés sur la grille de pixels (demi-unités) ; marge blanche de 4 modules.
        const module = Math.floor(size * 2 / (count + 8)) / 2;
        const inset = (size - module * count) / 2;
        const left = Math.round((x + inset) * 2) / 2;
        const top = Math.round((y + inset) * 2) / 2;
        ctx.fillStyle = '#fff';
        ctx.fillRect(x, y, size, size);
        ctx.fillStyle = '#000';
        for (let row = 0; row < count; row++) {
            for (let col = 0; col < count; col++) {
                if (qr.isDark(row, col)) ctx.fillRect(left + col * module, top + row * module, module, module);
            }
        }
    }

    const HEAVY = '"Segoe UI Black", "Arial Black", system-ui, -apple-system, Arial, sans-serif';

    function shape(points) {
        ctx.beginPath();
        ctx.moveTo(points[0], points[1]);
        for (let i = 2; i < points.length; i += 6) ctx.bezierCurveTo(...points.slice(i, i + 6));
        ctx.closePath();
    }

    /* Forêt vue du ciel : couronnes d'arbres dessinées avec un tirage fixe, donc identique à chaque affichage. */
    function drawForest(top, bottom) {
        let seed = 7;
        const random = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
        ctx.fillStyle = '#12301a';
        ctx.fillRect(0, top, W, bottom - top);
        const greens = ['#1d4a24', '#26592b', '#316a31', '#3f7a36', '#547f35', '#1a4023'];
        for (let i = 0; i < 2600; i++) {
            const x = random() * W;
            const y = top + random() * (bottom - top);
            const radius = 12 + random() * 26;
            ctx.fillStyle = 'rgba(6,22,11,.42)';
            ctx.beginPath();
            ctx.arc(x + radius * .28, y + radius * .34, radius, 0, 7);
            ctx.fill();
            ctx.fillStyle = greens[Math.floor(random() * greens.length)];
            for (let leaf = 0; leaf < 7; leaf++) {
                const angle = leaf * .9 + random();
                ctx.beginPath();
                ctx.arc(x + Math.cos(angle) * radius * .5, y + Math.sin(angle) * radius * .5, radius * .52, 0, 7);
                ctx.fill();
            }
            ctx.fillStyle = 'rgba(190,220,110,.2)';
            for (let dot = 0; dot < 5; dot++) {
                ctx.beginPath();
                ctx.arc(x - radius * .3 + (random() - .5) * radius, y - radius * .3 + (random() - .5) * radius, radius * .13, 0, 7);
                ctx.fill();
            }
        }
    }

    /* Étiquette à bords irréguliers (« ÉTAPE 1 », « À PROPOS »…). Renvoie sa largeur. */
    function label(value, x, y, size, { background = '#fff', color = '#1c4a22', align = 'left' } = {}) {
        ctx.font = '900 ' + size + 'px ' + HEAVY;
        const width = ctx.measureText(value).width + size * 1.1;
        const height = size * 1.5;
        const left = align === 'center' ? x - width / 2 : x;
        ctx.fillStyle = background;
        ctx.beginPath();
        ctx.moveTo(left, y + 4);
        for (let i = 1; i <= 8; i++) ctx.lineTo(left + width * i / 8, y + (i % 2 ? 0 : 5));
        ctx.lineTo(left + width - 7, y + height * .35);
        ctx.lineTo(left + width + 3, y + height * .65);
        for (let i = 8; i >= 0; i--) ctx.lineTo(left + width * i / 8, y + height - (i % 2 ? 0 : 5));
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = color;
        ctx.fillText(value, left + size * .55, y + size * 1.12);
        return width;
    }

    function gold(x0, x1) {
        const gradient = ctx.createLinearGradient(x0, 0, x1, 0);
        gradient.addColorStop(0, '#c99b52');
        gradient.addColorStop(.45, '#f3dca6');
        gradient.addColorStop(1, '#bf8c45');
        return gradient;
    }

    /* Grand texte à contour épais, comme un titre de jeu. */
    function outlined(value, x, y, stroke, fill, outline) {
        ctx.lineJoin = 'round';
        ctx.lineWidth = stroke;
        ctx.save();
        ctx.shadowColor = 'rgba(5,25,12,.55)';
        ctx.shadowBlur = 18;
        ctx.shadowOffsetY = 12;
        ctx.strokeStyle = outline;
        ctx.strokeText(value, x, y);
        ctx.restore();
        ctx.fillStyle = fill;
        ctx.fillText(value, x, y);
    }

    function drawPhone(x, y, size) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(.14);
        ctx.lineWidth = 7;
        ctx.strokeStyle = '#fff';
        ctx.fillStyle = 'rgba(255,255,255,.14)';
        ctx.beginPath();
        ctx.roundRect(0, 0, size * .56, size, 14);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = '#fff';
        ctx.fillRect(size * .2, 12, size * .16, 5);
        ctx.fillRect(size * .15, size * .34, size * .1, size * .1);
        ctx.fillRect(size * .32, size * .34, size * .1, size * .1);
        ctx.fillRect(size * .15, size * .51, size * .1, size * .1);
        ctx.fillRect(size * .32, size * .51, size * .1, size * .1);
        ctx.restore();
    }

    async function draw() {
        const [photo, logo, leaf] = await Promise.all([
            loadImage(data.photo), loadImage(data.logo), loadImage(data.feuille),
        ]);
        const split = 1290;
        ctx.textBaseline = 'alphabetic';
        drawForest(0, split + 20);

        // Colonne gauche assombrie pour la lecture
        const veil = ctx.createLinearGradient(0, 0, 420, 0);
        veil.addColorStop(0, 'rgba(12,52,26,.94)');
        veil.addColorStop(.72, 'rgba(12,52,26,.86)');
        veil.addColorStop(1, 'rgba(12,52,26,0)');
        ctx.fillStyle = veil;
        ctx.fillRect(0, 0, 420, split + 20);

        // Deux « lacs » en forme de pas : la photo du résidu apparaît à travers
        const lakes = [
            [560, 520, 650, 500, 655, 640, 635, 740, 615, 840, 650, 900, 640, 1010, 630, 1160, 520, 1250, 440, 1200,
                350, 1140, 400, 1010, 375, 900, 350, 780, 400, 560, 560, 520],
            [735, 500, 850, 470, 925, 590, 925, 720, 925, 850, 880, 920, 885, 1010, 895, 1130, 830, 1225, 750, 1205,
                660, 1180, 700, 1040, 705, 940, 710, 840, 665, 780, 675, 670, 680, 580, 690, 520, 735, 500],
        ];
        for (const lake of lakes) {
            shape(lake);
            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,.6)';
            ctx.shadowBlur = 40;
            ctx.lineWidth = 26;
            ctx.strokeStyle = '#d9cba2';
            ctx.stroke();
            ctx.restore();
            ctx.save();
            ctx.clip();
            ctx.fillStyle = '#4b8fc0';
            ctx.fillRect(330, 460, 640, 800);
            if (photo) {
                const scale = Math.max(620 / photo.width, 780 / photo.height);
                const sw = 620 / scale;
                const sh = 780 / scale;
                ctx.drawImage(photo, (photo.width - sw) * data.cadrage, (photo.height - sh) / 2, sw, sh, 340, 475, 620, 780);
            }
            ctx.restore();
            shape(lake);
            ctx.lineWidth = 5;
            ctx.strokeStyle = 'rgba(255,255,255,.85)';
            ctx.stroke();
        }

        // Vague verte de l'en-tête
        const wave = ctx.createLinearGradient(0, 0, W, 0);
        wave.addColorStop(0, '#2f7a2c');
        wave.addColorStop(1, '#8cbb3d');
        ctx.fillStyle = 'rgba(255,255,255,.28)';
        shape([0, 0, 0, 0, W, 0, W, 0, W, 60, W, 120, W, 170, 900, 130, 420, 300, 0, 262, 0, 180, 0, 90, 0, 0]);
        ctx.fill();
        ctx.fillStyle = wave;
        shape([0, 0, 0, 0, W, 0, W, 0, W, 40, W, 100, W, 142, 900, 108, 420, 276, 0, 236, 0, 160, 0, 80, 0, 0]);
        ctx.fill();
        if (logo) ctx.drawImage(logo, 44, 34, 122, 140);
        ctx.fillStyle = '#fff';
        ctx.font = 'italic 900 68px ' + HEAVY;
        ctx.fillText('AgriGreen', 186, 116);
        ctx.font = '600 25px ' + SANS;
        ctx.fillText('Résidus agricoles à valoriser', 190, 154);
        ctx.beginPath();
        ctx.arc(W - 104, 104, 66, 0, 7);
        ctx.fill();
        ctx.fillStyle = '#1c5a26';
        ctx.textAlign = 'center';
        ctx.font = '700 21px ' + SANS;
        ctx.fillText('Annonce', W - 104, 90);
        const number = fit('n° ' + data.id, { width: 112, lines: 1, size: 38, min: 18, font: '900 SIZE ' + HEAVY });
        ctx.fillText(number.rows[0], W - 104, 130);

        // Titre de l'annonce, incliné
        const title = fit(data.titre.toLocaleUpperCase('fr'), { width: 770, lines: 3, size: 104, min: 50, font: '900 SIZE ' + HEAVY });
        ctx.save();
        ctx.translate(790, 268);
        ctx.rotate(-.055);
        const paint = ctx.createLinearGradient(0, 0, 0, 200);
        paint.addColorStop(0, '#1f6b2b');
        paint.addColorStop(1, '#7db52f');
        const first = title.rows.length === 1 ? 50 : 0;
        const leading = title.size * 1.04;
        title.rows.forEach((row, index) => outlined(row, 0, first + index * leading, 30, paint, '#fff'));
        // Les lettres repassent au-dessus du contour de la ligne suivante.
        title.rows.forEach((row, index) => ctx.fillText(row, 0, first + index * leading));
        ctx.restore();

        // Quantité, à la place du montant
        ctx.save();
        ctx.translate(1030, 520);
        ctx.rotate(-.055);
        ctx.font = '900 30px ' + HEAVY;
        outlined('DISPONIBLE', 0, 0, 12, '#1c4a22', '#fff');
        const amount = fit(data.disponible, { width: 340, lines: 1, size: 84, min: 40, font: '900 SIZE ' + HEAVY });
        outlined(amount.rows[0], 0, 14 + amount.size * .9, 18, gold(-170, 170), '#17401f');
        ctx.restore();
        ctx.textAlign = 'left';

        // ÉTAPE 1 : informations
        label('ÉTAPE 1', 0, 300, 42, { background: gold(0, 260) });
        let y = 398;
        for (const [name, value] of data.faits) {
            label(name.toLocaleUpperCase('fr'), 26, y, 25);
            y = text(value, 30, y + 46, { width: 300, lines: 3, size: 33, min: 24, font: '700 SIZE ' + SANS, color: '#fff', leading: 1.2 }) + 30;
        }

        // Feuille dorée : date de l'annonce
        ctx.save();
        ctx.translate(250, 1150);
        shape([0, -128, 100, -66, 108, 54, 0, 128, -108, 54, -100, -66, 0, -128]);
        ctx.fillStyle = gold(-80, 80);
        ctx.shadowColor = 'rgba(0,0,0,.5)';
        ctx.shadowBlur = 20;
        ctx.fill();
        ctx.shadowBlur = 0;
        ctx.textAlign = 'center';
        ctx.fillStyle = '#23401f';
        ctx.font = '900 21px ' + HEAVY;
        ctx.fillText('STOCK AU', 0, -8);
        ctx.font = '900 19px ' + HEAVY;
        ctx.fillText(data.jour, 0, 22);
        ctx.restore();

        // À PROPOS
        ctx.fillStyle = 'rgba(12,52,26,.9)';
        ctx.beginPath();
        ctx.roundRect(912, 730, 300, 520, 22);
        ctx.fill();
        label('À PROPOS', 1062, 706, 34, { background: gold(940, 1180), align: 'center' });
        ctx.textAlign = 'center';
        const after = text(data.description || 'Réservez la quantité dont vous avez besoin directement auprès de l’agriculteur.', 1062, 780,
            { width: 264, lines: 9, size: 29, min: 21, font: '600 SIZE ' + SANS, color: '#fff', leading: 1.26 });
        ctx.textAlign = 'left';
        const room = Math.min(170, 1236 - after);
        if (leaf && room > 70) ctx.drawImage(leaf, 1062 - room / 2, 1240 - room, room, room);

        // Bas de l'affiche
        const ground = ctx.createLinearGradient(0, split, W, H);
        ground.addColorStop(0, '#8fbf45');
        ground.addColorStop(1, '#2d7a31');
        ctx.fillStyle = ground;
        ctx.fillRect(0, split, W, H - split);
        label('ÉTAPE 2', 0, split - 6, 42, { background: gold(0, 260) });
        let line = text('Scannez le code !', 30, split + 80, { width: 480, lines: 1, size: 54, min: 34, font: '900 SIZE ' + HEAVY, color: '#123d1b' });
        ctx.save();
        ctx.textAlign = 'right';
        ctx.direction = 'rtl';
        ctx.fillStyle = '#123d1b';
        ctx.font = '700 36px ' + SANS;
        ctx.fillText('امسح الرمز للرد على الإعلان', 500, line + 34);
        ctx.restore();
        line = text('Connectez-vous à AgriGreen, choisissez votre quantité, puis acceptez ou refusez l’annonce.', 30, line + 66,
            { width: 470, lines: 5, size: 33, min: 26, font: '700 SIZE ' + SANS, color: '#123d1b', leading: 1.25 });

        // Carte du QR code
        ctx.fillStyle = '#1f5d2a';
        ctx.strokeStyle = '#e6f2c8';
        ctx.lineWidth = 7;
        ctx.beginPath();
        ctx.roundRect(536, split - 28, 676, 460, 30);
        ctx.fill();
        ctx.stroke();
        ctx.textAlign = 'center';
        text('DÉCOUVREZ L’ANNONCE SUR VOTRE TÉLÉPHONE', 874, split - 10, { width: 600, lines: 2, size: 29, min: 22, font: '900 SIZE ' + HEAVY, color: '#dff0a8', leading: 1.2 });
        drawQr(562, split + 72, 336);
        const host = new URL(data.url).host;
        const afterFlash = text('Flashez le QR code ou rendez-vous sur', 1056, split + 82, { width: 270, lines: 3, size: 29, min: 22, font: '600 SIZE ' + SANS, color: '#fff', leading: 1.25 });
        text(host, 1056, afterFlash + 4, { width: 280, lines: 2, size: 27, min: 17, font: '800 SIZE ' + SANS, color: '#fff', leading: 1.2 });
        ctx.textAlign = 'left';
        drawPhone(1020, split + 268, 128);
    }

    draw().then(() => {
        status.textContent = '';
        downloadButtons.forEach(button => { button.disabled = false; });
        printButton.disabled = false;
    }).catch(error => {
        console.error(error);
        status.textContent = 'L’affiche n’a pas pu être créée. Rechargez la page.';
    });

    const toBlob = (type, quality) => new Promise((resolve, reject) =>
        canvas.toBlob(blob => (blob ? resolve(blob) : reject(new Error('Image vide'))), type, quality));

    /* PDF A4 d'une page contenant l'affiche en JPEG pleine page (aucune bibliothèque nécessaire). */
    async function toPdf() {
        const jpeg = await toBlob('image/jpeg', .93);
        const page = 'q 595.28 0 0 841.89 0 0 cm /Im0 Do Q';
        const objects = [
            ['<< /Type /Catalog /Pages 2 0 R >>'],
            ['<< /Type /Pages /Kids [3 0 R] /Count 1 >>'],
            ['<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Contents 4 0 R /Resources << /XObject << /Im0 5 0 R >> >> >>'],
            ['<< /Length ' + page.length + ' >>\nstream\n' + page + '\nendstream'],
            ['<< /Type /XObject /Subtype /Image /Width ' + canvas.width + ' /Height ' + canvas.height
                + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + jpeg.size + ' >>\nstream\n', jpeg, '\nendstream'],
        ];
        const parts = ['%PDF-1.4\n'];
        const offsets = [];
        let size = parts[0].length;
        const push = part => { parts.push(part); size += part instanceof Blob ? part.size : part.length; };
        objects.forEach((content, index) => {
            offsets.push(size);
            push((index + 1) + ' 0 obj\n');
            content.forEach(push);
            push('\nendobj\n');
        });
        const start = size;
        push('xref\n0 6\n0000000000 65535 f \n' + offsets.map(offset => String(offset).padStart(10, '0') + ' 00000 n \n').join(''));
        push('trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + start + '\n%%EOF');
        return new Blob(parts, { type: 'application/pdf' });
    }

    downloadButtons.forEach(button => button.addEventListener('click', async () => {
        const format = button.dataset.afficheDownload;
        try {
            const blob = format === 'pdf' ? await toPdf() : await toBlob('image/png');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'affiche-residu-' + data.id + '.' + format;
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(link.href), 60000);
            status.textContent = '';
        } catch (error) {
            console.error(error);
            status.textContent = 'Le téléchargement a échoué. Utilisez le bouton Imprimer.';
        }
    }));
    printButton.addEventListener('click', () => window.print());
})();
