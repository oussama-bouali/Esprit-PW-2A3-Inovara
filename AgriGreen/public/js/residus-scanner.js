'use strict';

const scanner = document.querySelector('[data-residu-scanner]');
if (scanner) {
    const input = scanner.querySelector('[data-scan-link]');
    const status = scanner.querySelector('[data-scan-status]');
    const video = scanner.querySelector('[data-scan-video]');
    const stopButton = scanner.querySelector('[data-scan-stop]');
    const startButton = scanner.querySelector('[data-scan-camera]');
    const pagePath = new URL('index.php',location.href).pathname;
    const canonical = scanner.dataset.canonical ? new URL(scanner.dataset.canonical) : null;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', {willReadFrequently:true});
    let stream, timer;

    function stop() {
        clearInterval(timer);
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
        video.hidden = true;
        stopButton.hidden = true;
        startButton.disabled = false;
    }
    function open(raw) {
        let url;
        try { url = new URL(raw.trim()); } catch { throw new Error('Lien QR invalide.'); }
        const allowed = (url.origin === location.origin && url.pathname === pagePath)
            || (canonical && url.origin === canonical.origin && url.pathname === canonical.pathname);
        const id = url.searchParams.get('id');
        if (!allowed || url.username || url.password || url.searchParams.get('page') !== 'residu-public' || !/^[1-9]\d{0,9}$/.test(id ?? '')) {
            throw new Error('Utilisez un lien d’annonce AgriGreen de ce site.');
        }
        stop();
        location.assign('index.php?page=residu-public&id=' + id);
    }
    function readImage(image,w,h) {
        const scale = Math.min(1,1440/Math.max(w,h));
        canvas.width = Math.max(1,Math.floor(w*scale));
        canvas.height = Math.max(1,Math.floor(h*scale));
        ctx.drawImage(image,0,0,canvas.width,canvas.height);
        const sample = ctx.getImageData(0,0,canvas.width,canvas.height);
        return window.jsQR(sample.data,sample.width,sample.height)?.data;
    }
    scanner.querySelector('[data-scan-form]').addEventListener('submit',event => {
        event.preventDefault();
        try { open(input.value); } catch(error) { status.textContent = error.message; }
    });
    scanner.querySelector('[data-scan-image]').addEventListener('change',async event => {
        const file = event.target.files[0];
        if (!file) return;
        if (file.size > 10*1024*1024) { status.textContent = 'Image trop grande (10 Mo maximum).'; return; }
        let bitmap;
        try {
            bitmap = await createImageBitmap(file);
            const code = readImage(bitmap,bitmap.width,bitmap.height);
            if (!code) throw new Error('Aucun QR Code trouvé.');
            open(code);
        } catch(error) {
            status.textContent = error.message || 'Impossible de lire cette image.';
        } finally { bitmap?.close(); }
    });
    startButton.addEventListener('click',async () => {
        if (!navigator.mediaDevices?.getUserMedia || !ctx) {
            status.textContent = 'Caméra indisponible. Utilisez HTTPS, une image ou la caméra native.';
            return;
        }
        startButton.disabled = true;
        try {
            stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}},audio:false});
            video.srcObject = stream;
            video.hidden = false;
            stopButton.hidden = false;
            await video.play();
            timer = setInterval(() => {
                if (!video.videoWidth) return;
                const code = readImage(video,video.videoWidth,video.videoHeight);
                if (!code) return;
                try { open(code); } catch(error) { stop(); status.textContent = error.message; }
            },250);
        } catch {
            stop();
            status.textContent = 'Accès à la caméra refusé ou indisponible.';
        }
    });
    stopButton.addEventListener('click',stop);
    window.addEventListener('pagehide',stop);
}
