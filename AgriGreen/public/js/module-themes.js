/* ==========================================================================
   AgriGreen — Per-Module Animated Hero Artwork, Staggered Reveals & KPI Count-Up
   Enhances every module page cleanly without touching existing forms or data.
   ========================================================================== */
(function () {
  'use strict';
  if (typeof document === 'undefined') return;

  const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const page = document.body.dataset.modulePage || '';

  // Bespoke animated vector illustrations tailored to each agricultural module
  const MODULE_ART = {
    // 1. Livestock (Élevage): Pastoral cow silhouette, rolling hills, swaying pasture grass & heart health pulse
    elevage: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
          <linearGradient id="elvHill" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#10b981" stop-opacity="0.32"/>
            <stop offset="100%" stop-color="#065f46" stop-opacity="0.62"/>
          </linearGradient>
          <linearGradient id="elvCow" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#1f6d4a"/>
            <stop offset="100%" stop-color="#103824"/>
          </linearGradient>
        </defs>
        <!-- Warm rising sun -->
        <circle cx="222" cy="42" r="24" fill="#fbbf24" opacity="0.22"/>
        <circle cx="222" cy="42" r="14" fill="#f59e0b" opacity="0.72"/>
        <!-- Rolling green hills -->
        <path d="M12 162 Q82 118 158 144 T272 138 L272 174 L12 174 Z" fill="url(#elvHill)"/>
        <path d="M0 168 Q95 142 185 160 T280 154 L280 178 L0 178 Z" fill="#006c49" opacity="0.35"/>
        <!-- Stylized cattle / cow illustration -->
        <g class="ag-svg-cow">
          <!-- Tail -->
          <path class="ag-svg-cow-tail" d="M84 102 Q66 112 70 132" stroke="#133320" stroke-width="3.5" stroke-linecap="round"/>
          <ellipse cx="70" cy="134" rx="4.5" ry="6" fill="#0f3321"/>
          <!-- Back & front legs -->
          <rect x="92" y="128" width="9" height="32" rx="4" fill="#123825"/>
          <rect x="110" y="130" width="9" height="30" rx="4" fill="#1a5338"/>
          <rect x="156" y="128" width="9" height="32" rx="4" fill="#123825"/>
          <rect x="172" y="130" width="9" height="30" rx="4" fill="#1a5338"/>
          <!-- Cow torso -->
          <path d="M84 102 C84 82, 108 76, 146 78 C176 79, 192 88, 192 108 C192 128, 174 136, 138 136 C100 136, 84 124, 84 102 Z" fill="url(#elvCow)" stroke="#86efac" stroke-width="2" stroke-opacity="0.45"/>
          <!-- Organic cream Holstein patches -->
          <path d="M114 82 C126 84, 136 96, 128 112 C120 124, 102 118, 102 102 C102 90, 106 82, 114 82 Z" fill="#ecfdf5" opacity="0.9"/>
          <path d="M158 84 C172 86, 180 98, 174 110 C166 116, 152 108, 152 96 Z" fill="#ecfdf5" opacity="0.82"/>
          <!-- Head, ears & warm golden horns -->
          <path d="M186 92 C194 74, 212 72, 226 86 C234 94, 232 108, 220 112 C206 116, 192 108, 186 92 Z" fill="#175237" stroke="#86efac" stroke-width="1.8" stroke-opacity="0.45"/>
          <path d="M198 76 Q192 60 202 58" stroke="#f59e0b" stroke-width="3.2" stroke-linecap="round"/>
          <path d="M210 76 Q216 60 224 64" stroke="#f59e0b" stroke-width="3.2" stroke-linecap="round"/>
          <ellipse cx="222" cy="103" rx="10" ry="7" fill="#d1fae5"/>
          <circle cx="209" cy="89" r="2.6" fill="#ffffff"/>
          <circle cx="209.6" cy="89" r="1.3" fill="#0c1f15"/>
        </g>
        <!-- Swaying grass tufts -->
        <g class="ag-svg-grass">
          <path d="M44 166 Q38 148 32 140 M46 166 Q48 146 52 138 M48 166 Q58 152 64 146" stroke="#34d399" stroke-width="2.6" stroke-linecap="round"/>
        </g>
        <g class="ag-svg-grass" style="animation-delay:0.8s">
          <path d="M236 164 Q232 148 226 142 M238 164 Q242 146 248 140" stroke="#34d399" stroke-width="2.4" stroke-linecap="round"/>
        </g>
        <!-- Floating vet-health heart pulse badge -->
        <g class="ag-svg-heart">
          <circle cx="152" cy="44" r="16" fill="#006c49" opacity="0.22"/>
          <path d="M152 52 C152 52 140 44.5 140 38.5 C140 35 142.8 32.5 146 32.5 C148.5 32.5 150.7 34 152 36 C153.3 34 155.5 32.5 158 32.5 C161.2 32.5 164 35 164 38.5 C164 44.5 152 52 152 52 Z" fill="#34d399"/>
        </g>
      </svg>`,

    // 2. Irrigation: Crystalline falling droplets, concentric ripples & gentle water wave
    irrigation: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
          <linearGradient id="irrDrop" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#38bdf8"/>
            <stop offset="100%" stop-color="#0284c7"/>
          </linearGradient>
        </defs>
        <!-- Drip line pipe -->
        <rect x="34" y="34" width="212" height="8" rx="4" fill="#0f5132" opacity="0.8"/>
        <circle cx="88" cy="42" r="4" fill="#38bdf8"/>
        <circle cx="144" cy="42" r="4" fill="#38bdf8"/>
        <circle cx="200" cy="42" r="4" fill="#38bdf8"/>
        <!-- Animated falling drops -->
        <path class="ag-svg-drop-1" d="M88 52 C88 52 78 66 78 72 A10 10 0 0 0 98 72 C98 66 88 52 88 52 Z" fill="url(#irrDrop)"/>
        <path class="ag-svg-drop-2" d="M144 52 C144 52 132 68 132 76 A12 12 0 0 0 156 76 C156 68 144 52 144 52 Z" fill="url(#irrDrop)"/>
        <path class="ag-svg-drop-3" d="M200 52 C200 52 190 66 190 72 A10 10 0 0 0 210 72 C210 66 200 52 200 52 Z" fill="url(#irrDrop)"/>
        <!-- Expanding surface ripples -->
        <ellipse class="ag-svg-ripple-1" cx="144" cy="144" rx="44" ry="12" stroke="#38bdf8" stroke-width="2.4"/>
        <ellipse class="ag-svg-ripple-2" cx="88" cy="148" rx="30" ry="8" stroke="#34d399" stroke-width="2"/>
        <!-- Undulating water wave -->
        <path class="ag-svg-wave" d="M14 146 Q68 128 124 144 T244 142 L268 168 L14 168 Z" fill="#0284c7" opacity="0.22"/>
        <path class="ag-svg-wave" d="M24 156 Q82 142 144 154 T266 150 L266 174 L24 174 Z" fill="#10b981" opacity="0.26"/>
      </svg>`,

    // 3. Equipment (Équipements): Interlocking spinning gears + tractor silhouette
    equipements: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <!-- Spinning precision gears -->
        <g class="ag-svg-gear-cw" stroke="#d97706" stroke-width="3.2">
          <circle cx="84" cy="64" r="22" fill="#f59e0b" fill-opacity="0.16"/>
          <circle cx="84" cy="64" r="8" fill="#d97706"/>
          <path d="M84 34 V42 M84 86 V94 M54 64 H62 M106 64 H114 M63 43 L69 49 M99 79 L105 85 M105 43 L99 49 M69 79 L63 85" stroke-linecap="round"/>
        </g>
        <g class="ag-svg-gear-ccw" stroke="#10b981" stroke-width="2.8">
          <circle cx="130" cy="48" r="14" fill="#10b981" fill-opacity="0.16"/>
          <circle cx="130" cy="48" r="5" fill="#059669"/>
          <path d="M130 28 V34 M130 62 V68 M110 48 H116 M144 48 H150 M116 34 L120 38 M140 58 L144 62 M144 34 L140 38 M120 58 L116 62" stroke-linecap="round"/>
        </g>
        <!-- Tractor silhouette with idle vibration -->
        <g class="ag-svg-tractor">
          <rect x="116" y="76" width="46" height="40" rx="7" fill="#006c49" opacity="0.9"/>
          <rect x="123" y="83" width="32" height="19" rx="4" fill="#d1fae5" opacity="0.85"/>
          <path d="M162 92 H214 Q224 92 224 102 V126 H162 Z" fill="#133320"/>
          <rect x="202" y="70" width="7" height="24" rx="3" fill="#b45309"/>
          <!-- Big rear wheel -->
          <circle cx="138" cy="134" r="28" fill="#133320" stroke="#86efac" stroke-width="3"/>
          <circle cx="138" cy="134" r="11" fill="#f59e0b"/>
          <!-- Front wheel -->
          <circle cx="212" cy="144" r="18" fill="#133320" stroke="#86efac" stroke-width="2.6"/>
          <circle cx="212" cy="144" r="7" fill="#f59e0b"/>
        </g>
        <line x1="48" y1="164" x2="254" y2="164" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" opacity="0.4"/>
      </svg>`,

    // 4. Expenses & Budget (Dépenses): Rising emerald/gold financial bars & floating coin
    depenses: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect class="ag-svg-bar-1" x="62" y="104" width="28" height="54" rx="7" fill="#10b981" opacity="0.72"/>
        <rect class="ag-svg-bar-2" x="104" y="78" width="28" height="80" rx="7" fill="#006c49" opacity="0.86"/>
        <rect class="ag-svg-bar-3" x="146" y="54" width="28" height="104" rx="7" fill="#d97706" opacity="0.88"/>
        <!-- Trend arc -->
        <path d="M52 106 Q110 70 186 38" stroke="#fbbf24" stroke-width="3.2" stroke-linecap="round" stroke-dasharray="6 5"/>
        <!-- Floating Tunisian Dinar coin -->
        <g class="ag-svg-coin">
          <circle cx="218" cy="64" r="28" fill="#f59e0b" opacity="0.2"/>
          <circle cx="218" cy="64" r="21" fill="#d97706" stroke="#fde68a" stroke-width="2.5"/>
          <text x="218" y="70" text-anchor="middle" font-size="15" font-weight="800" fill="#ffffff" font-family="Plus Jakarta Sans, sans-serif">DT</text>
        </g>
        <line x1="46" y1="160" x2="246" y2="160" stroke="#10b981" stroke-width="2.4" stroke-linecap="round" opacity="0.45"/>
      </svg>`,

    // 5. Residues (Résidus): Upgraded circular bio-economy orbits, drifting leaves & golden-green olive sprout
    residus: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
          <linearGradient id="resOrb" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#34d399"/>
            <stop offset="100%" stop-color="#84cc16"/>
          </linearGradient>
        </defs>
        <!-- Soft circular bio glow -->
        <circle cx="152" cy="94" r="66" fill="#10b981" opacity="0.11"/>
        <!-- Outer rotating recycling arc ring -->
        <g class="ag-svg-orbit">
          <circle cx="152" cy="94" r="58" stroke="url(#resOrb)" stroke-width="4" stroke-dasharray="62 28" stroke-linecap="round"/>
          <!-- Orbiting mini golden leaf particles -->
          <circle cx="152" cy="36" r="5.5" fill="#fbbf24"/>
          <circle cx="204" cy="122" r="5" fill="#34d399"/>
          <circle cx="100" cy="122" r="5" fill="#84cc16"/>
        </g>
        <!-- Counter-rotating inner eco ring -->
        <g class="ag-svg-gear-ccw">
          <circle cx="152" cy="94" r="41" stroke="#059669" stroke-width="2.5" stroke-dasharray="34 20" stroke-linecap="round" opacity="0.72"/>
        </g>
        <!-- Central breathing sprout & soil mound -->
        <ellipse cx="152" cy="126" rx="28" ry="8" fill="#133320" opacity="0.28"/>
        <g class="ag-svg-grass">
          <path d="M152 124 V74" stroke="#059669" stroke-width="4" stroke-linecap="round"/>
          <path d="M152 98 C134 98 122 84 122 68 C138 68 152 80 152 98 Z" fill="#10b981" stroke="#a7f3d0" stroke-width="1.6"/>
          <path d="M152 86 C170 86 184 72 184 56 C168 56 152 68 152 86 Z" fill="#047857" stroke="#a7f3d0" stroke-width="1.6"/>
        </g>
        <!-- Sparkling eco stars -->
        <path class="ag-svg-star-1" d="M232 42 L235 49 L242 52 L235 55 L232 62 L229 55 L222 52 L229 49 Z" fill="#fbbf24"/>
        <path class="ag-svg-star-2" d="M74 48 L77 54 L83 57 L77 60 L74 66 L71 60 L65 57 L71 54 Z" fill="#34d399"/>
      </svg>`,

    // 9. Plots & Crops (Parcelles & Cultures): Terraced sunlit fields, swaying wheat/olive sprouts & pulsing map pin
    parcelles: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
          <linearGradient id="parFieldA" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#34d399" stop-opacity="0.45"/>
            <stop offset="100%" stop-color="#006c49" stop-opacity="0.82"/>
          </linearGradient>
          <linearGradient id="parFieldB" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#84cc16" stop-opacity="0.38"/>
            <stop offset="100%" stop-color="#15803d" stop-opacity="0.72"/>
          </linearGradient>
        </defs>
        <!-- Sun -->
        <circle cx="228" cy="40" r="24" fill="#fbbf24" opacity="0.22"/>
        <circle cx="228" cy="40" r="13" fill="#f59e0b" opacity="0.82"/>
        <!-- Isometric fertile plot grid -->
        <path d="M22 142 L134 94 L262 134 L152 174 Z" fill="url(#parFieldA)" stroke="#86efac" stroke-width="2" stroke-opacity="0.6"/>
        <path d="M46 132 L134 94 L196 113 L108 152 Z" fill="url(#parFieldB)"/>
        <!-- Crop furrow lines -->
        <path d="M68 144 L158 106 M96 153 L188 114 M124 162 L218 122" stroke="#d1fae5" stroke-width="2" stroke-linecap="round" opacity="0.55"/>
        <!-- Swaying crop sprouts emerging from the plot -->
        <g class="ag-svg-grass">
          <path d="M98 128 V100" stroke="#047857" stroke-width="3" stroke-linecap="round"/>
          <ellipse cx="90" cy="108" rx="9" ry="4.5" transform="rotate(-26 90 108)" fill="#34d399"/>
          <ellipse cx="106" cy="104" rx="9" ry="4.5" transform="rotate(24 106 104)" fill="#10b981"/>
        </g>
        <g class="ag-svg-grass" style="animation-delay:0.6s">
          <path d="M188 134 V108" stroke="#047857" stroke-width="2.8" stroke-linecap="round"/>
          <ellipse cx="181" cy="116" rx="8" ry="4" transform="rotate(-24 181 116)" fill="#6ee7b7"/>
          <ellipse cx="195" cy="112" rx="8" ry="4" transform="rotate(22 195 112)" fill="#34d399"/>
        </g>
        <!-- Floating geo-parcel pin pulsing above the center -->
        <g class="ag-svg-float-a">
          <ellipse cx="144" cy="114" rx="14" ry="5" fill="#133320" opacity="0.28"/>
          <path d="M144 42 C128 42 116 54 116 69 C116 88 144 110 144 110 C144 110 172 88 172 69 C172 54 160 42 144 42 Z" fill="#006c49" stroke="#a7f3d0" stroke-width="2.5"/>
          <circle cx="144" cy="68" r="10" fill="#fef3c7"/>
          <circle cx="144" cy="68" r="4.5" fill="#006c49"/>
        </g>
      </svg>`,

    // 6. Guides (Conseils): Open agronomy journal, sprouting olive branch & insight stars
    conseils: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <!-- Open book -->
        <path d="M56 126 Q104 112 146 128 V158 Q104 142 56 154 Z" fill="#006c49" opacity="0.82"/>
        <path d="M236 126 Q188 112 146 128 V158 Q188 142 236 154 Z" fill="#10b981" opacity="0.72"/>
        <!-- Sprouting olive branch -->
        <g class="ag-svg-grass">
          <path d="M146 126 Q148 86 168 56" stroke="#047857" stroke-width="3.5" stroke-linecap="round"/>
          <ellipse cx="136" cy="92" rx="14" ry="7" transform="rotate(-28 136 92)" fill="#34d399"/>
          <ellipse cx="164" cy="86" rx="14" ry="7" transform="rotate(24 164 86)" fill="#059669"/>
          <ellipse cx="152" cy="66" rx="12" ry="6" transform="rotate(-20 152 66)" fill="#6ee7b7"/>
        </g>
        <!-- Sparkling stars -->
        <path class="ag-svg-star-1" d="M206 42 L210 52 L220 56 L210 60 L206 70 L202 60 L192 56 L202 52 Z" fill="#fbbf24"/>
        <path class="ag-svg-star-2" d="M96 52 L99 59 L106 62 L99 65 L96 72 L93 65 L86 62 L93 59 Z" fill="#34d399"/>
      </svg>`,

    // 7. Marketplace (Boutique): Striped artisan farm stall & floating golden tag
    boutique: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <g class="ag-svg-float-a">
          <!-- Stall canopy -->
          <path d="M62 76 L78 44 H212 L228 76 Z" fill="#006c49"/>
          <path d="M92 44 L84 76 H112 L116 44 Z M142 44 L142 76 H168 L164 44 Z M190 44 L196 76 H224 L212 44 Z" fill="#fbbf24" opacity="0.88"/>
          <!-- Scallops -->
          <circle cx="78" cy="78" r="14" fill="#006c49"/>
          <circle cx="106" cy="78" r="14" fill="#d97706"/>
          <circle cx="134" cy="78" r="14" fill="#006c49"/>
          <circle cx="162" cy="78" r="14" fill="#d97706"/>
          <circle cx="190" cy="78" r="14" fill="#006c49"/>
          <circle cx="214" cy="78" r="14" fill="#d97706"/>
          <!-- Market counter & crate -->
          <rect x="78" y="96" width="134" height="58" rx="10" fill="#133320" opacity="0.88"/>
          <rect x="96" y="112" width="44" height="30" rx="6" fill="#34d399" opacity="0.8"/>
          <rect x="150" y="112" width="44" height="30" rx="6" fill="#fbbf24" opacity="0.82"/>
        </g>
        <path class="ag-svg-star-1" d="M242 44 L245 52 L253 55 L245 58 L242 66 L239 58 L231 55 L239 52 Z" fill="#fbbf24"/>
      </svg>`,

    // 8. Forum: Floating community dialogue bubbles & wheat ear
    forum: `
      <svg viewBox="0 0 280 185" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <g class="ag-svg-float-a">
          <rect x="64" y="42" width="128" height="68" rx="18" fill="#006c49" opacity="0.9"/>
          <path d="M88 110 L76 128 L108 110 Z" fill="#006c49" opacity="0.9"/>
          <line x1="88" y1="68" x2="168" y2="68" stroke="#a7f3d0" stroke-width="5" stroke-linecap="round"/>
          <line x1="88" y1="84" x2="142" y2="84" stroke="#d1fae5" stroke-width="4" stroke-linecap="round" opacity="0.75"/>
        </g>
        <g class="ag-svg-float-b">
          <rect x="128" y="88" width="114" height="58" rx="16" fill="#d97706" opacity="0.92"/>
          <path d="M214 146 L226 162 L196 146 Z" fill="#d97706" opacity="0.92"/>
          <circle cx="166" cy="117" r="4.5" fill="#ffffff"/>
          <circle cx="185" cy="117" r="4.5" fill="#ffffff" opacity="0.85"/>
          <circle cx="204" cy="117" r="4.5" fill="#ffffff" opacity="0.7"/>
        </g>
      </svg>`
  };

  // Map route names to their bespoke art key
  const resolveArtKey = () => {
    const hero = document.querySelector('.workspace .hero');
    const heroAttr = hero ? (hero.dataset.hero || '') : '';
    const map = {
      'elevage': 'elevage', 'admin-elevage': 'elevage',
      'irrigation': 'irrigation', 'admin-irrigation': 'irrigation', 'admin-suivi-modules': 'irrigation',
      'equipements': 'equipements', 'admin-equipements': 'equipements', 'admin-maintenance': 'equipements',
      'depenses': 'depenses', 'budget-depenses': 'depenses', 'admin-budget': 'depenses', 'admin-categories': 'depenses',
      'residus': 'residus', 'residus-recommandations': 'residus', 'admin-annonces': 'residus', 'admin-residus-statistiques': 'residus',
      'conseils': 'conseils', 'conseil': 'conseils', 'admin-articles': 'conseils',
      'boutique': 'boutique', 'admin-boutique': 'boutique',
      'forum': 'forum', 'admin-forum': 'forum',
      'parcelles': 'parcelles', 'cultures': 'parcelles', 'ajouter-parcelle': 'parcelles',
      'ajouter-culture': 'parcelles', 'statistiques': 'parcelles', 'archives': 'parcelles', 'admin-exploitations': 'parcelles'
    };
    return map[page] || map[heroAttr] || '';
  };

  // 1. Enhance module hero with signature styling + animated SVG art
  const hero = document.querySelector('.workspace .hero');
  const artKey = resolveArtKey();
  if (hero && artKey && MODULE_ART[artKey]) {
    hero.classList.add('ag-mod-hero', 'has-mod-art');
    if (!hero.querySelector('.ag-mod-art')) {
      const artWrap = document.createElement('div');
      artWrap.className = 'ag-mod-art';
      artWrap.setAttribute('aria-hidden', 'true');
      artWrap.innerHTML = MODULE_ART[artKey];
      hero.append(artWrap);
    }
  } else if (hero) {
    hero.classList.add('ag-mod-hero');
  }

  // 2. Staggered smooth entrance on KPI strips & item grids
  if (!reduced) {
    const groups = [
      '.kpi-grid > .kpi',
      '.ag-kpi-strip > .ag-kpi-card',
      '.bd-kpis > .bd-kpi',
      '.ma-metrics > .ma-metric',
      '.btq-grid > .btq-card',
      '.elv-grid > .elv-card',
      '.elv-species-grid > .elv-sp-card',
      '.frm-list > .frm-thread',
      '.ce-grid > .ce-article-card',
      '.ma-grid > .ma-card',
      '.residu-grid > .residu-card',
      '.residu-stack > .residu-record',
      '.residu-stack > .residu-request',
      '.residu-ui > .residu-panel'
    ];
    groups.forEach(sel => {
      const nodes = document.querySelectorAll(sel);
      nodes.forEach((el, idx) => {
        if (idx > 14) return;
        el.style.setProperty('--ag-stagger', (idx * 55) + 'ms');
        el.classList.add('ag-mod-stagger');
      });
    });

    // 3. Smooth numeric KPI count-up on page load
    const kpiNums = document.querySelectorAll('.kpi strong, .ag-kpi-val, .bd-kpi strong, .ma-metric strong');
    kpiNums.forEach(el => {
      const raw = (el.textContent || '').trim();
      const match = raw.match(/^([\d\s.,]+)(.*)$/);
      if (!match) return;
      const numStr = match[1].trim();
      const suffix = match[2] || '';
      const hasComma = numStr.includes(',');
      const decimals = (numStr.split(/[.,]/)[1] || '').length;
      const target = Number(numStr.replace(/\s+/g, '').replace(',', '.'));
      if (!Number.isFinite(target) || target <= 0 || target > 10000000) return;

      const duration = 680;
      const start = performance.now();
      const tick = now => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        const val = target * eased;
        let formatted = decimals > 0 ? val.toFixed(decimals) : String(Math.round(val));
        if (hasComma) formatted = formatted.replace('.', ',');
        el.textContent = formatted + suffix;
        if (p < 1) requestAnimationFrame(tick);
        else el.textContent = raw;
      };
      requestAnimationFrame(tick);
    });
  }
})();
