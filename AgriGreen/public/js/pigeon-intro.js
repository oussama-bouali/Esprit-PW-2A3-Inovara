(function () {
  'use strict';
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const OPEN_KEY = 'ag_inovara_pigeon_opened_v3';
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

  async function playInovaraPigeonIntro() {
    if (running || !document.body) return;
    running = true;

    // Wait for all 5 PNG layers to finish loading & decoding so animation never pops in half-loaded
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

    const brand = document.createElement('div');
    brand.className = 'ag-pigeon-brand';
    brand.textContent = 'INOVARA';

    const particles = document.createElement('div');
    particles.className = 'ag-pigeon-particles';
    const sparks = [
      { tx: '175px', ty: '-140px', sz: '10px', delay: '0.38s', emerald: false },
      { tx: '-175px', ty: '-140px', sz: '10px', delay: '0.42s', emerald: false },
      { tx: '210px', ty: '-35px', sz: '8px', delay: '0.48s', emerald: true },
      { tx: '-210px', ty: '-35px', sz: '8px', delay: '0.50s', emerald: true },
      { tx: '125px', ty: '-185px', sz: '7px', delay: '0.56s', emerald: false },
      { tx: '-125px', ty: '-185px', sz: '7px', delay: '0.58s', emerald: false },
      { tx: '190px', ty: '85px', sz: '9px', delay: '0.66s', emerald: true },
      { tx: '-190px', ty: '85px', sz: '9px', delay: '0.68s', emerald: true },
      { tx: '85px', ty: '140px', sz: '7px', delay: '0.74s', emerald: false },
      { tx: '-85px', ty: '140px', sz: '7px', delay: '0.78s', emerald: false },
      { tx: '235px', ty: '-105px', sz: '8px', delay: '0.84s', emerald: true },
      { tx: '-235px', ty: '-105px', sz: '8px', delay: '0.86s', emerald: true }
    ];
    sparks.forEach(s => {
      const dot = document.createElement('span');
      dot.className = 'ag-pigeon-spark' + (s.emerald ? ' ag-pigeon-spark--emerald' : '');
      dot.style.setProperty('--tx', s.tx);
      dot.style.setProperty('--ty', s.ty);
      dot.style.setProperty('--sz', s.sz);
      dot.style.setProperty('--delay', s.delay);
      particles.append(dot);
    });

    stage.append(aura, rays, hands, star, particles, flight, brand);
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

    // Start all keyframes together on a clean frame after paint
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        if (!running) return;
        overlay.classList.add('is-playing');
        fallbackTimer = setTimeout(cleanup, 3400);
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
