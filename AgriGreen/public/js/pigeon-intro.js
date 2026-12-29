(function () {
  'use strict';
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const OPEN_KEY = 'ag_inovara_pigeon_opened_v4';
  const ASSETS = [
    'public/img/inovara-open-hands.png',
    'public/img/inovara-star-8pt.png',
    'public/img/inovara-dove-wing-left.png',
    'public/img/inovara-dove-wing-right.png',
    'public/img/inovara-dove-body.png'
  ];

  let running = false;

  const preloadImage = src => new Promise(resolve => {
    const img = new Image();
    img.decoding = 'async';
    let settled = false;
    const done = () => {
      if (settled) return;
      settled = true;
      resolve(img);
    };
    img.onload = () => {
      if (typeof img.decode === 'function') {
        img.decode().then(done).catch(done);
      } else {
        done();
      }
    };
    img.onerror = done;
    img.src = src;
    setTimeout(done, 2200);
  });

  // Subtle crystalline starlight chime + airy wing whoosh (plays only if browser audio is unlocked)
  const playIntroWhoosh = () => {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      if (ctx.state === 'suspended') {
        ctx.close().catch(() => {});
        return;
      }
      const now = ctx.currentTime;

      // 1. Soft airy wing-whoosh (bandpass-filtered noise sweeps synced to takeoff beats)
      const bufSize = Math.floor(ctx.sampleRate * 1.4);
      const buf = ctx.createBuffer(1, bufSize, ctx.sampleRate);
      const data = buf.getChannelData(0);
      for (let i = 0; i < bufSize; i++) {
        data[i] = (Math.random() * 2 - 1) * 0.6;
      }

      [0.85, 1.45, 2.0].forEach((offset, idx) => {
        const src = ctx.createBufferSource();
        src.buffer = buf;
        const filter = ctx.createBiquadFilter();
        filter.type = 'bandpass';
        filter.Q.value = 1.6;
        filter.frequency.setValueAtTime(260 + idx * 90, now + offset);
        filter.frequency.exponentialRampToValueAtTime(920 + idx * 140, now + offset + 0.24);
        filter.frequency.exponentialRampToValueAtTime(220, now + offset + 0.44);

        const gain = ctx.createGain();
        gain.gain.setValueAtTime(0.0001, now + offset);
        gain.gain.linearRampToValueAtTime(0.065 + idx * 0.015, now + offset + 0.12);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + offset + 0.45);

        src.connect(filter);
        filter.connect(gain);
        gain.connect(ctx.destination);
        src.start(now + offset);
        src.stop(now + offset + 0.48);
      });

      // 2. Warm golden-emerald shimmer arpeggio (D5 -> F#5 -> A5 -> D6)
      [587.33, 739.99, 880.0, 1174.66].forEach((freq, i) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        const t0 = now + 0.35 + i * 0.11;
        osc.frequency.setValueAtTime(freq, t0);
        gain.gain.setValueAtTime(0.0001, t0);
        gain.gain.exponentialRampToValueAtTime(0.032, t0 + 0.04);
        gain.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.85);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(t0);
        osc.stop(t0 + 0.9);
      });

      setTimeout(() => ctx.close().catch(() => {}), 3100);
    } catch (_) {}
  };

  async function playInovaraPigeonIntro() {
    if (running || !document.body) return;
    running = true;

    await Promise.all(ASSETS.map(preloadImage));
    if (!document.body) {
      running = false;
      return;
    }

    const overlay = document.createElement('div');
    overlay.className = 'ag-pigeon-overlay';
    overlay.setAttribute('aria-hidden', 'true');

    const stage = document.createElement('div');
    stage.className = 'ag-pigeon-stage';

    const aura = document.createElement('div');
    aura.className = 'ag-pigeon-aura';

    const rays = document.createElement('div');
    rays.className = 'ag-pigeon-rays';

    const raysAlt = document.createElement('div');
    raysAlt.className = 'ag-pigeon-rays ag-pigeon-rays--alt';

    const ring1 = document.createElement('div');
    ring1.className = 'ag-pigeon-ring';

    const ring2 = document.createElement('div');
    ring2.className = 'ag-pigeon-ring ag-pigeon-ring--second';

    const hands = document.createElement('img');
    hands.className = 'ag-pigeon-hands';
    hands.src = ASSETS[0];
    hands.alt = '';

    const star = document.createElement('img');
    star.className = 'ag-pigeon-star';
    star.src = ASSETS[1];
    star.alt = '';

    const flight = document.createElement('div');
    flight.className = 'ag-dove-flight';

    const rig = document.createElement('div');
    rig.className = 'ag-dove-rig';

    const wingLeft = document.createElement('img');
    wingLeft.className = 'ag-dove-layer ag-dove-layer--wing-left';
    wingLeft.src = ASSETS[2];
    wingLeft.alt = '';

    const wingRight = document.createElement('img');
    wingRight.className = 'ag-dove-layer ag-dove-layer--wing-right';
    wingRight.src = ASSETS[3];
    wingRight.alt = '';

    const body = document.createElement('img');
    body.className = 'ag-dove-layer ag-dove-layer--body';
    body.src = ASSETS[4];
    body.alt = '';

    rig.append(wingLeft, wingRight, body);
    flight.append(rig);

    const brandWrap = document.createElement('div');
    brandWrap.className = 'ag-pigeon-brand-wrap';
    const brand = document.createElement('div');
    brand.className = 'ag-pigeon-brand';
    brand.textContent = 'INOVARA';
    const brandSub = document.createElement('div');
    brandSub.className = 'ag-pigeon-brand-sub';
    brandSub.textContent = 'AGRIGREEN';
    brandWrap.append(brand, brandSub);

    const particles = document.createElement('div');
    particles.className = 'ag-pigeon-particles';
    const sparks = [
      { tx: '185px', ty: '-145px', sz: '10px', delay: '0.55s', feather: false },
      { tx: '-185px', ty: '-145px', sz: '10px', delay: '0.58s', feather: false },
      { tx: '225px', ty: '-45px', sz: '16px', delay: '0.72s', feather: true },
      { tx: '-225px', ty: '-45px', sz: '16px', delay: '0.74s', feather: true },
      { tx: '130px', ty: '-195px', sz: '7px', delay: '0.78s', feather: false },
      { tx: '-130px', ty: '-195px', sz: '7px', delay: '0.80s', feather: false },
      { tx: '205px', ty: '90px', sz: '14px', delay: '0.92s', feather: true },
      { tx: '-205px', ty: '90px', sz: '14px', delay: '0.94s', feather: true },
      { tx: '95px', ty: '150px', sz: '8px', delay: '1.02s', feather: false },
      { tx: '-95px', ty: '150px', sz: '8px', delay: '1.05s', feather: false },
      { tx: '245px', ty: '-115px', sz: '15px', delay: '1.12s', feather: true },
      { tx: '-245px', ty: '-115px', sz: '15px', delay: '1.14s', feather: true },
      { tx: '155px', ty: '25px', sz: '7px', delay: '1.22s', feather: false },
      { tx: '-155px', ty: '25px', sz: '7px', delay: '1.24s', feather: false }
    ];
    sparks.forEach(s => {
      const dot = document.createElement('span');
      dot.className = 'ag-pigeon-spark' + (s.feather ? ' ag-pigeon-spark--feather' : '');
      dot.style.setProperty('--tx', s.tx);
      dot.style.setProperty('--ty', s.ty);
      dot.style.setProperty('--sz', s.sz);
      dot.style.setProperty('--delay', s.delay);
      particles.append(dot);
    });

    stage.append(aura, rays, raysAlt, ring1, ring2, hands, star, particles, flight, brandWrap);
    overlay.append(stage);
    document.body.append(overlay);

    let fallbackTimer = null;
    const cleanup = () => {
      if (!running) return;
      running = false;
      if (fallbackTimer) clearTimeout(fallbackTimer);
      overlay.remove();
      document.removeEventListener('keydown', onKey);
    };

    const onKey = e => {
      if (e.key === 'Escape') cleanup();
    };

    overlay.addEventListener('click', cleanup);
    overlay.addEventListener('animationend', e => {
      if (e.target === overlay && e.animationName === 'agIntroBackdrop') {
        cleanup();
      }
    });
    document.addEventListener('keydown', onKey);

    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        if (!running) return;
        overlay.classList.add('is-playing');
        playIntroWhoosh();
        fallbackTimer = setTimeout(cleanup, 3600);
      });
    });
  }

  window.playInovaraPigeonIntro = playInovaraPigeonIntro;

  const boot = () => {
    const loginMeta = document.querySelector('meta[name="ag-pigeon-trigger"][content="login"]');
    if (loginMeta) {
      try { sessionStorage.setItem(OPEN_KEY, '1'); } catch (_) {}
      playInovaraPigeonIntro();
      return;
    }

    let alreadyOpened = false;
    try {
      alreadyOpened = sessionStorage.getItem(OPEN_KEY) === '1';
    } catch (_) {}

    if (!alreadyOpened) {
      try { sessionStorage.setItem(OPEN_KEY, '1'); } catch (_) {}
      playInovaraPigeonIntro();
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
  } else {
    boot();
  }
})();
