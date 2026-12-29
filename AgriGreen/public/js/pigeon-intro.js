(function () {
  'use strict';
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const OPEN_KEY = 'ag_inovara_pigeon_opened_v2';
  let running = false;

  function playInovaraPigeonIntro() {
    if (running || !document.body) return;
    running = true;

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
    hands.src = 'public/img/inovara-open-hands.png';
    hands.alt = '';
    hands.decoding = 'async';

    const star = document.createElement('img');
    star.className = 'ag-pigeon-star';
    star.src = 'public/img/inovara-star-8pt.png';
    star.alt = '';
    star.decoding = 'async';

    // Articulated 3-layer front-facing illustrated dove
    const flight = document.createElement('div');
    flight.className = 'ag-dove-flight';

    const rig = document.createElement('div');
    rig.className = 'ag-dove-rig';

    const wingLeft = document.createElement('img');
    wingLeft.className = 'ag-dove-layer ag-dove-layer--wing-left';
    wingLeft.src = 'public/img/inovara-dove-wing-left.png';
    wingLeft.alt = '';
    wingLeft.decoding = 'async';

    const wingRight = document.createElement('img');
    wingRight.className = 'ag-dove-layer ag-dove-layer--wing-right';
    wingRight.src = 'public/img/inovara-dove-wing-right.png';
    wingRight.alt = '';
    wingRight.decoding = 'async';

    const body = document.createElement('img');
    body.className = 'ag-dove-layer ag-dove-layer--body';
    body.src = 'public/img/inovara-dove-body.png';
    body.alt = '';
    body.decoding = 'async';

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

    const cleanup = () => {
      if (!running) return;
      running = false;
      overlay.remove();
      document.removeEventListener('keydown', onKey);
    };

    const onKey = e => {
      if (e.key === 'Escape') cleanup();
    };

    overlay.addEventListener('click', cleanup);
    document.addEventListener('keydown', onKey);
    setTimeout(cleanup, 3100);
  }

  window.playInovaraPigeonIntro = playInovaraPigeonIntro;

  const boot = () => {
    const loginMeta = document.querySelector('meta[name="ag-pigeon-trigger"][content="login"]');
    let alreadyOpened = false;
    try {
      alreadyOpened = sessionStorage.getItem(OPEN_KEY) === '1';
    } catch (_) {}

    if (loginMeta) {
      try { sessionStorage.setItem(OPEN_KEY, '1'); } catch (_) {}
      playInovaraPigeonIntro();
      return;
    }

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
