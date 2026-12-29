(function () {
  'use strict';
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const OPEN_KEY = 'ag_inovara_pigeon_opened_v1';

  const DOVE_SVG = `
    <svg class="ag-dove-svg" viewBox="0 0 360 360" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <defs>
        <linearGradient id="agDoveWingDark" x1="0%" y1="0%" x2="100%" y2="100%">
          <stop offset="0%" stop-color="#379367"/>
          <stop offset="48%" stop-color="#1c6845"/>
          <stop offset="100%" stop-color="#103824"/>
        </linearGradient>
        <linearGradient id="agDoveWingLight" x1="0%" y1="0%" x2="100%" y2="100%">
          <stop offset="0%" stop-color="#69c293"/>
          <stop offset="52%" stop-color="#277a52"/>
          <stop offset="100%" stop-color="#133d28"/>
        </linearGradient>
        <linearGradient id="agDoveBreast" x1="15%" y1="15%" x2="88%" y2="85%">
          <stop offset="0%" stop-color="#ffffff"/>
          <stop offset="68%" stop-color="#eef8f2"/>
          <stop offset="100%" stop-color="#bce2cc"/>
        </linearGradient>
        <linearGradient id="agDoveBeak" x1="0%" y1="0%" x2="100%" y2="50%">
          <stop offset="0%" stop-color="#f6cc68"/>
          <stop offset="100%" stop-color="#c98e27"/>
        </linearGradient>
      </defs>

      <!-- Back (upper-right) wing -->
      <g class="ag-dove-wing-back">
        <path d="M188 168 C162 126, 152 68, 174 28 C184 52, 194 82, 202 110 C206 86, 212 62, 218 44 C224 72, 226 112, 218 158 Z"
              fill="url(#agDoveWingDark)" stroke="#0f3120" stroke-width="4" stroke-linejoin="round"/>
        <path d="M174 44 C178 86, 186 124, 196 154 M198 66 C198 98, 202 128, 206 152 M213 62 C214 96, 212 126, 210 152"
              stroke="#7fd4a4" stroke-width="2.2" stroke-linecap="round" opacity="0.72"/>
      </g>

      <!-- Forked emerald tail feathers -->
      <g class="ag-dove-tail">
        <path d="M144 218 C110 246, 72 268, 34 274 C60 256, 86 238, 108 218 C80 248, 56 280, 48 308 C78 290, 106 266, 128 242 C110 272, 92 298, 86 324 C118 302, 146 270, 168 232 Z"
              fill="url(#agDoveWingDark)" stroke="#0f3120" stroke-width="4" stroke-linejoin="round"/>
        <path d="M132 232 C104 256, 78 272, 54 284 M142 236 C122 264, 104 288, 94 310"
              stroke="#68c191" stroke-width="2.2" stroke-linecap="round" opacity="0.75"/>
      </g>

      <!-- Main dove body, neck, white breast & head -->
      <g class="ag-dove-body">
        <path d="M134 224 C150 188, 184 156, 224 140 C244 132, 266 128, 286 142 C298 151, 300 166, 290 176 C276 190, 266 208, 250 226 C228 250, 186 260, 144 242 Z"
              fill="url(#agDoveBreast)" stroke="#0f3120" stroke-width="4.2" stroke-linejoin="round"/>
        <!-- Emerald back/shoulder shading -->
        <path d="M138 220 C156 184, 194 156, 238 140 C252 135, 264 134, 274 138 C252 146, 230 162, 212 184 C192 208, 168 224, 140 232 Z"
              fill="url(#agDoveWingLight)" opacity="0.88"/>
        <!-- Subtle green belly contour shadow -->
        <path d="M156 238 C192 248, 228 238, 254 210 C236 244, 196 258, 152 244 Z"
              fill="#1f6b47" opacity="0.45"/>
        <!-- Golden beak -->
        <path d="M294 152 L322 158 L293 166 Z"
              fill="url(#agDoveBeak)" stroke="#0f3120" stroke-width="3.2" stroke-linejoin="round"/>
        <!-- Crisp dark eye with glint -->
        <ellipse cx="276" cy="153" rx="5.2" ry="4.4" fill="#0d261a"/>
        <circle cx="277.6" cy="151.6" r="1.5" fill="#ffffff"/>
      </g>

      <!-- Front (large outstretched) emerald-and-white feathered wing -->
      <g class="ag-dove-wing-front">
        <path d="M206 184 C172 158, 134 114, 96 52 C88 68, 92 94, 108 118 C82 96, 62 76, 46 66 C48 92, 66 122, 92 142 C68 130, 50 124, 38 122 C48 146, 74 166, 106 178 C84 176, 66 178, 56 184 C82 202, 124 214, 174 206 C190 203, 200 196, 206 184 Z"
              fill="url(#agDoveWingLight)" stroke="#0f3120" stroke-width="4.2" stroke-linejoin="round"/>
        <!-- Crisp primary feather highlight strokes matching INOVARA woodcut style -->
        <path d="M100 66 C126 112, 156 148, 194 176 M60 80 C94 118, 136 154, 186 182 M52 132 C90 156, 134 176, 182 190 M74 184 C110 194, 146 198, 184 196"
              stroke="#9ef0c0" stroke-width="2.5" stroke-linecap="round" opacity="0.82"/>
        <path d="M116 96 C140 128, 166 154, 194 174 M82 114 C112 142, 146 164, 184 184"
              stroke="#0e3321" stroke-width="2.2" stroke-linecap="round" opacity="0.55"/>
      </g>
    </svg>
  `;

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

    const hand = document.createElement('img');
    hand.className = 'ag-pigeon-hand';
    hand.src = 'public/img/inovara-hand.png';
    hand.alt = '';
    hand.decoding = 'async';

    const star = document.createElement('img');
    star.className = 'ag-pigeon-star';
    star.src = 'public/img/inovara-star.png';
    star.alt = '';
    star.decoding = 'async';

    const flight = document.createElement('div');
    flight.className = 'ag-dove-flight';
    flight.innerHTML = DOVE_SVG;

    const brand = document.createElement('div');
    brand.className = 'ag-pigeon-brand';
    brand.textContent = 'INOVARA';

    const particles = document.createElement('div');
    particles.className = 'ag-pigeon-particles';
    const sparks = [
      { tx: '130px', ty: '-140px', sz: '9px', delay: '0.35s', emerald: false },
      { tx: '-145px', ty: '-110px', sz: '7px', delay: '0.45s', emerald: true },
      { tx: '165px', ty: '-65px', sz: '10px', delay: '0.52s', emerald: false },
      { tx: '-120px', ty: '80px', sz: '8px', delay: '0.58s', emerald: true },
      { tx: '95px', ty: '-170px', sz: '6px', delay: '0.62s', emerald: false },
      { tx: '180px', ty: '40px', sz: '9px', delay: '0.70s', emerald: true },
      { tx: '-160px', ty: '-30px', sz: '7px', delay: '0.76s', emerald: false },
      { tx: '60px', ty: '125px', sz: '8px', delay: '0.82s', emerald: true },
      { tx: '-85px', ty: '-155px', sz: '10px', delay: '0.88s', emerald: false },
      { tx: '150px', ty: '-115px', sz: '7px', delay: '0.96s', emerald: true }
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

    stage.append(aura, hand, star, particles, flight, brand);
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
    setTimeout(cleanup, 2900);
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
