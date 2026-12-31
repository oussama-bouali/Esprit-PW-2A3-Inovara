/**
 * Farm Time Machine — cinematic season replay on AgriMap (Leaflet).
 *
 * Additive layer over public/js/agrimap.js (uses the window.AgriGreenAgriMap bridge) and
 * public/js/farm-time-machine-engine.js. Replays the farm's real season day by day:
 * weather FX, parcel moisture / crop growth on the map, irrigation pulses, carbon counter.
 * CSP-safe: no inline scripts, all DOM built with trusted helpers + escaping.
 */
(function () {
  'use strict';

  const bridge = window.AgriGreenAgriMap;
  const engine = window.FarmTimeMachineEngine;
  const appEl = document.getElementById('agmap-app');
  if (!bridge || !engine || !appEl || typeof window.L === 'undefined') return;
  const root = appEl.querySelector('[data-agftm-root]');
  const map = bridge.map;
  if (!root || !map) return;
  const L = window.L;

  const payload = bridge.payload || {};
  const tmData = payload.timeMachine || null;
  const SPEED_MS = { 1: 620, 2: 330, 4: 160 };

  const isEn = () => document.documentElement.lang === 'en' || (typeof bridge.isEn === 'function' && bridge.isEn());
  const t = (fr, en) => (isEn() ? en : fr);

  const $ = (sel) => root.querySelector(sel);
  const hud = $('[data-agftm-hud]');
  const intro = $('[data-agftm-intro]');
  const empty = $('[data-agftm-empty]');
  const fx = $('[data-agftm-fx]');
  const particlesEl = $('[data-agftm-particles]');
  const captionEl = $('[data-agftm-caption]');
  const dateEl = $('[data-agftm-date]');
  const dayEl = $('[data-agftm-day]');
  const wIconEl = $('[data-agftm-w-icon]');
  const wTempEl = $('[data-agftm-w-temp]');
  const wDetailEl = $('[data-agftm-w-detail]');
  const moistureEl = $('[data-agftm-moisture]');
  const moistureBarEl = $('[data-agftm-moisture-bar]');
  const waterEl = $('[data-agftm-water]');
  const waterSubEl = $('[data-agftm-water-sub]');
  const growthEl = $('[data-agftm-growth]');
  const growthBarEl = $('[data-agftm-growth-bar]');
  const carbonEl = $('[data-agftm-carbon]');
  const carbonSubEl = $('[data-agftm-carbon-sub]');
  const chartCanvas = $('[data-agftm-chart]');
  const playBtn = $('[data-agftm-play]');
  const restartBtn = $('[data-agftm-restart]');
  const scrubEl = $('[data-agftm-scrub]');
  const progressEl = $('[data-agftm-progress]');
  const startBtn = $('[data-agftm-start]');
  const speedBtns = root.querySelectorAll('[data-agftm-speed]');

  const state = {
    active: false,
    playing: false,
    dayIndex: 0,
    speed: 1,
    timer: null,
    savedView: null,
    layer: null,
    parcelViews: [],
    session: 0,
  };
  let season = null;

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }
  function clampNum(v, min, max) {
    return v < min ? min : v > max ? max : v;
  }
  function clamp01(v) {
    return clampNum(Number(v) || 0, 0, 1);
  }
  function fmtNum(v, digits) {
    const d = digits === undefined ? 1 : digits;
    const n = Number(v) || 0;
    try {
      return n.toLocaleString(isEn() ? 'en-US' : 'fr-FR', { minimumFractionDigits: d, maximumFractionDigits: d });
    } catch {
      return n.toFixed(d);
    }
  }
  function parseIso(iso) {
    return engine.parseIsoDate ? engine.parseIsoDate(iso) : new Date(String(iso) + 'T00:00:00Z');
  }
  function fmtDate(iso) {
    const d = parseIso(iso);
    if (!d || isNaN(d.getTime())) return String(iso || '');
    try {
      return d.toLocaleDateString(isEn() ? 'en-GB' : 'fr-FR', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
    } catch {
      return String(iso);
    }
  }
  function fmtDateShort(iso) {
    const d = parseIso(iso);
    if (!d || isNaN(d.getTime())) return String(iso || '');
    try {
      return d.toLocaleDateString(isEn() ? 'en-GB' : 'fr-FR', { day: '2-digit', month: 'short', timeZone: 'UTC' });
    } catch {
      return String(iso);
    }
  }

  // --- Season (built lazily from the server-prepared payload) ---
  function ensureSeason() {
    if (season) return season;
    if (!tmData) {
      season = engine.createSeason({ parcels: [] }, {});
      return season;
    }
    const origin = typeof bridge.getOrigin === 'function' ? bridge.getOrigin() : null;
    const governorates = typeof bridge.getGovernorates === 'function' ? bridge.getGovernorates() : (payload.governorates || {});
    season = engine.createSeason(tmData, { origin: origin, governorates: governorates });
    return season;
  }

  // --- Map layer: organic parcels sized by area + crop labels ---
  function ensurePane(name, zIndex) {
    let pane = map.getPane(name);
    if (!pane) {
      pane = map.createPane(name);
      pane.style.zIndex = String(zIndex);
    }
    pane.style.pointerEvents = 'none';
    return pane;
  }

  function parcelRing(parcel) {
    const lat = parcel.lat;
    const lng = parcel.lng;
    const areaHa = Math.max(0.05, Number(parcel.areaHa) || 0.1);
    const radius = clampNum(Math.sqrt((areaHa * 10000 * 5) / Math.PI), 180, 1600);
    const verts = 12;
    const rotation = ((engine.hashStr('poly|' + parcel.id + '|' + parcel.nom) % 360) * Math.PI) / 180;
    const cosLat = Math.max(0.2, Math.cos((lat * Math.PI) / 180));
    const pts = [];
    for (let i = 0; i < verts; i++) {
      const angle = rotation + (i / verts) * Math.PI * 2;
      const jitter = (engine.hashStr('v|' + parcel.id + '|' + i) % 1000) / 1000;
      const r = radius * (0.78 + 0.3 * jitter);
      pts.push([
        lat + (Math.sin(angle) * r) / 111320,
        lng + (Math.cos(angle) * r) / (111320 * cosLat),
      ]);
    }
    return pts;
  }

  function labelHtml(parcel, dp) {
    const crop = parcel.crops && parcel.crops[0] ? parcel.crops[0] : null;
    const icon = crop ? crop.profile.icon : '🌱';
    const cropName = crop ? (isEn() ? (crop.profile.en || crop.nom) : crop.nom) : t('Sans culture', 'No crop');
    const primary = dp.crops && dp.crops[0] ? dp.crops[0] : null;
    const stageKey = primary ? primary.stage : 'preparation';
    const stageMeta = (engine.STAGE_LABELS && engine.STAGE_LABELS[stageKey]) || { fr: stageKey, en: stageKey };
    const stageLabel = isEn() ? stageMeta.en : stageMeta.fr;
    const cls = ['agftm-label'];
    if (dp.stressed) cls.push('is-stressed');
    if (dp.irrigated) cls.push('is-irrigated');
    if (dp.stage === 'harvested') cls.push('is-harvested');
    if ((dp.growth || 0) > 0.72) cls.push('is-lush');
    return (
      '<div class="' + cls.join(' ') + '">' +
      '<span class="agftm-label-ico" style="--agftm-g:' + clamp01(dp.growth).toFixed(2) + '">' + esc(icon) + '</span>' +
      '<div class="agftm-label-txt"><strong>' + esc(parcel.nom) + '</strong>' +
      '<small>' + esc(cropName) + ' · ' + Math.round((Number(dp.growthPct) || 0)) + '% · ' + esc(stageLabel) + '</small></div>' +
      '</div>'
    );
  }

  function makeIcon(html) {
    return L.divIcon({ className: 'agftm-label-icon', html: html, iconSize: [0, 0], iconAnchor: [0, 0] });
  }

  function buildMapLayer(s) {
    if (state.layer) {
      map.removeLayer(state.layer);
      state.layer = null;
    }
    state.parcelViews = [];
    ensurePane('agftmPoly', 640);
    ensurePane('agftmLabel', 645);
    const layer = L.featureGroup().addTo(map);
    state.layer = layer;

    s.parcels.forEach((parcel) => {
      const polygon = L.polygon(parcelRing(parcel), {
        pane: 'agftmPoly',
        className: 'agftm-parcel',
        color: '#34d399',
        weight: 2,
        fillColor: '#10b981',
        fillOpacity: 0.26,
        interactive: false,
      });
      layer.addLayer(polygon);

      const marker = L.marker([parcel.lat, parcel.lng], {
        pane: 'agftmLabel',
        interactive: false,
        keyboard: false,
        icon: makeIcon(labelHtml(parcel, { crops: [], growth: 0, growthPct: 0, stage: 'preparation', stressed: false, irrigated: false })),
      });
      layer.addLayer(marker);
      state.parcelViews.push({ parcel: parcel, polygon: polygon, marker: marker });
    });
  }

  function updateMapDay(day) {
    for (let i = 0; i < state.parcelViews.length; i++) {
      const view = state.parcelViews[i];
      const dp = day.parcels[i];
      if (!dp) continue;
      let style;
      if (dp.stressed) {
        style = { color: '#fb7185', fillColor: '#ef4444', fillOpacity: 0.34, weight: 2.4 };
      } else if (dp.irrigated) {
        style = { color: '#7dd3fc', fillColor: '#0ea5e9', fillOpacity: 0.34, weight: 2.4 };
      } else if (dp.stage === 'harvested') {
        style = { color: '#fde047', fillColor: '#eab308', fillOpacity: 0.28, weight: 2.2 };
      } else {
        style = { color: '#34d399', fillColor: '#10b981', fillOpacity: 0.16 + 0.22 * clamp01(dp.growth), weight: 2 };
      }
      view.polygon.setStyle(style);
      const pathEl = typeof view.polygon.getElement === 'function' ? view.polygon.getElement() : null;
      if (pathEl && pathEl.classList) {
        pathEl.classList.toggle('is-irrigated', !!dp.irrigated);
        pathEl.classList.toggle('is-stressed', !!dp.stressed);
      }
      const html = labelHtml(view.parcel, dp);
      const el = typeof view.marker.getElement === 'function' ? view.marker.getElement() : null;
      if (el) {
        el.innerHTML = html;
      } else {
        view.marker.setIcon(makeIcon(html));
      }
    }
  }

  // --- HUD ---
  function setBar(el, pct) {
    if (el) el.style.width = clampNum(pct, 0, 100).toFixed(1) + '%';
  }

  function drawChart(dayIndex) {
    if (!chartCanvas || typeof chartCanvas.getContext !== 'function' || !season || !season.days.length) return;
    const ctx = chartCanvas.getContext('2d');
    if (!ctx) return;
    const dpr = window.devicePixelRatio || 1;
    const cssW = chartCanvas.clientWidth || 640;
    const cssH = chartCanvas.clientHeight || 120;
    if (!cssW || !cssH) return;
    if (chartCanvas.width !== Math.round(cssW * dpr) || chartCanvas.height !== Math.round(cssH * dpr)) {
      chartCanvas.width = Math.round(cssW * dpr);
      chartCanvas.height = Math.round(cssH * dpr);
    }
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, cssW, cssH);
    const pad = { l: 6, r: 6, t: 8, b: 6 };
    const w = cssW - pad.l - pad.r;
    const h = cssH - pad.t - pad.b;
    const n = season.days.length;
    const x = (i) => pad.l + (n <= 1 ? 0 : (i / (n - 1)) * w);
    const y = (v) => pad.t + h - clamp01(v) * h;

    ctx.strokeStyle = 'rgba(255,255,255,0.08)';
    ctx.lineWidth = 1;
    for (let g = 0; g <= 3; g++) {
      const gy = pad.t + (h * g) / 3;
      ctx.beginPath();
      ctx.moveTo(pad.l, gy);
      ctx.lineTo(pad.l + w, gy);
      ctx.stroke();
    }

    const carbonMax = Math.max(1, season.chart.carbon[n - 1] || 1);
    const series = [
      { data: season.chart.moisture, max: 100, color: '#38bdf8' },
      { data: season.chart.growth, max: 100, color: '#a3e635' },
      { data: season.chart.carbon, max: carbonMax, color: '#fbbf24' },
    ];
    series.forEach((s) => {
      ctx.beginPath();
      s.data.forEach((v, i) => {
        const px = x(i);
        const py = y((Number(v) || 0) / s.max);
        if (i === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      });
      ctx.strokeStyle = s.color;
      ctx.lineWidth = 2;
      ctx.lineJoin = 'round';
      ctx.lineCap = 'round';
      ctx.stroke();
    });

    const cx = x(clampNum(dayIndex, 0, n - 1));
    ctx.strokeStyle = 'rgba(255,255,255,0.55)';
    ctx.lineWidth = 1;
    ctx.setLineDash([4, 4]);
    ctx.beginPath();
    ctx.moveTo(cx, pad.t);
    ctx.lineTo(cx, pad.t + h);
    ctx.stroke();
    ctx.setLineDash([]);
    series.forEach((s) => {
      const py = y((Number(s.data[dayIndex]) || 0) / s.max);
      ctx.beginPath();
      ctx.arc(cx, py, 3.5, 0, Math.PI * 2);
      ctx.fillStyle = s.color;
      ctx.fill();
      ctx.strokeStyle = '#0b1f16';
      ctx.lineWidth = 1.5;
      ctx.stroke();
    });
  }

  function clearParticles() {
    if (particlesEl) particlesEl.innerHTML = '';
  }

  function spawnFloaters(day) {
    if (!particlesEl) return;
    const items = [];
    if (day.totals.waterToday > 0) {
      items.push({ cls: 'is-water', text: '💧 +' + fmtNum(day.totals.waterToday, 1) + ' m³' });
    }
    if (day.totals.carbonToday >= 1) {
      items.push({ cls: 'is-carbon', text: '🌍 +' + fmtNum(day.totals.carbonToday, 1) + ' kg' });
    }
    if (day.weather.sirocco) {
      items.push({ cls: 'is-heat', text: '🔥 Sirocco' });
    }
    if (day.totals.stressedParcels > 0) {
      items.push({ cls: 'is-stress', text: '⚠️ ' + t('Stress hydrique', 'Water stress') });
    }
    items.slice(0, 4).forEach((item, i) => {
      const el = document.createElement('span');
      el.className = 'agftm-floater ' + item.cls;
      el.textContent = item.text;
      const h = (engine.hashStr(day.date + '|' + i) % 1000) / 1000;
      el.style.left = (16 + h * 68).toFixed(1) + '%';
      el.style.animationDelay = (i * 0.22).toFixed(2) + 's';
      particlesEl.appendChild(el);
      window.setTimeout(() => {
        if (el.parentNode) el.parentNode.removeChild(el);
      }, 3200);
    });
  }

  function showCaption(day) {
    if (!captionEl || !day.headline) return;
    const hl = day.headline;
    captionEl.innerHTML =
      '<span class="agftm-caption-ico">' + esc(hl.icon || '✨') + '</span>' +
      '<span>' + esc(isEn() ? hl.en : hl.fr) + '</span>';
    captionEl.hidden = false;
    captionEl.classList.remove('is-pop');
    void captionEl.offsetWidth;
    captionEl.classList.add('is-pop');
  }

  function applyWeatherFx(day) {
    if (!fx) return;
    const w = day.weather;
    fx.classList.toggle('is-rain', w.rainMm >= 1);
    fx.classList.toggle('is-storm', w.condition === 'storm');
    fx.classList.toggle('is-cloudy', w.condition === 'cloudy' || w.condition === 'rain' || w.condition === 'storm');
    fx.classList.toggle('is-sunny', w.condition === 'sunny' || w.condition === 'partly');
    fx.classList.toggle('is-heat', w.tempMax >= 36 || !!w.sirocco);
    fx.classList.toggle('is-sirocco', !!w.sirocco);
    fx.style.setProperty('--agftm-rain', clamp01(w.rainMm / 18).toFixed(2));
    fx.style.setProperty('--agftm-cloud', clamp01(w.cloud).toFixed(2));
    fx.style.setProperty('--agftm-heat', w.sirocco ? '1' : w.tempMax >= 36 ? '0.65' : '0');
    fx.dataset.condition = w.condition;
  }

  function updatePlayButton() {
    if (!playBtn) return;
    if (state.playing) {
      playBtn.textContent = '⏸';
      playBtn.setAttribute('aria-label', t('Pause', 'Pause'));
    } else if (season && season.hasFarm && state.dayIndex >= season.days.length - 1) {
      playBtn.textContent = '↻';
      playBtn.setAttribute('aria-label', t('Rejouer', 'Replay'));
    } else {
      playBtn.textContent = '▶';
      playBtn.setAttribute('aria-label', t('Lecture', 'Play'));
    }
  }

  function renderDay(index) {
    if (!season || !season.hasFarm) return;
    const days = season.days;
    const idx = clampNum(Math.round(index), 0, days.length - 1);
    state.dayIndex = idx;
    const day = days[idx];
    const totals = day.totals;
    const w = day.weather;

    if (dateEl) dateEl.textContent = fmtDate(day.date);
    if (dayEl) dayEl.textContent = t('Jour ', 'Day ') + (idx + 1) + ' / ' + days.length;
    if (progressEl) progressEl.textContent = t('Jour ', 'Day ') + (idx + 1);
    if (wIconEl) wIconEl.textContent = w.icon;
    if (wTempEl) wTempEl.textContent = Math.round(w.tempMin) + '° / ' + Math.round(w.tempMax) + '°C';
    if (wDetailEl) {
      wDetailEl.textContent = [
        isEn() ? w.labelEn : w.labelFr,
        fmtNum(w.rainMm, 1) + ' mm',
        Math.round(w.windKmh) + ' km/h',
        Math.round(w.humidity) + ' % HR',
      ].join(' · ');
    }

    if (moistureEl) moistureEl.textContent = Math.round(totals.moistureAvg) + ' %';
    setBar(moistureBarEl, totals.moistureAvg);
    if (moistureBarEl) {
      moistureBarEl.classList.toggle('is-low', totals.moistureAvg < 35);
    }
    if (waterEl) waterEl.textContent = fmtNum(totals.waterToday, 1) + ' m³';
    if (waterSubEl) {
      waterSubEl.textContent = t('Cumul ', 'Season ') + fmtNum(totals.waterCum, 0) + ' m³ · ' + totals.irrigatedParcels + t(' parc.', ' plots');
    }
    if (growthEl) growthEl.textContent = totals.growthPct + ' %';
    setBar(growthBarEl, totals.growthPct);
    if (carbonEl) carbonEl.textContent = fmtNum(totals.carbonCum, 0) + ' kg CO₂e';
    if (carbonSubEl) {
      carbonSubEl.textContent =
        totals.treesEquivalent + ' 🌳 · ' +
        fmtNum(totals.residueCum, 0) + ' ' + t('résidus', 'residue') + ' + ' +
        fmtNum(totals.uptakeCum, 0) + ' ' + t('cultures', 'crops');
    }

    if (scrubEl) {
      scrubEl.value = String(idx);
      const pct = days.length > 1 ? (idx / (days.length - 1)) * 100 : 0;
      scrubEl.style.setProperty('--agftm-pct', pct.toFixed(1) + '%');
    }

    applyWeatherFx(day);
    showCaption(day);
    updateMapDay(day);
    drawChart(idx);
    clearParticles();
    spawnFloaters(day);
    updatePlayButton();
  }

  // --- Playback ---
  function stopTimer() {
    if (state.timer) {
      window.clearTimeout(state.timer);
      state.timer = null;
    }
  }

  function pause() {
    state.playing = false;
    stopTimer();
    updatePlayButton();
  }

  function tick() {
    stopTimer();
    if (!state.playing || !season || !season.hasFarm) return;
    const session = state.session;
    const delay = SPEED_MS[state.speed] || SPEED_MS[1];
    state.timer = window.setTimeout(() => {
      if (!state.playing || session !== state.session) return;
      if (state.dayIndex >= season.days.length - 1) {
        pause();
        return;
      }
      renderDay(state.dayIndex + 1);
      tick();
    }, delay);
  }

  function play() {
    if (!state.active || !season || !season.hasFarm) return;
    if (state.dayIndex >= season.days.length - 1) renderDay(0);
    state.playing = true;
    updatePlayButton();
    tick();
  }

  function togglePlay() {
    if (state.playing) pause();
    else play();
  }

  function restart() {
    if (!season || !season.hasFarm) return;
    renderDay(0);
    if (state.playing) {
      stopTimer();
      tick();
    }
  }

  // --- Intro / empty overlays ---
  function fillIntro(s) {
    const set = (sel, text) => {
      const el = $(sel);
      if (el) el.textContent = text;
    };
    set('[data-agftm-intro-range]', fmtDateShort(s.startDate) + ' → ' + fmtDateShort(s.endDate));
    set('[data-agftm-intro-parcels]', s.summary.parcels + ' ' + t('parcelle(s)', 'plot(s)'));
    set('[data-agftm-intro-crops]', s.summary.crops + ' ' + t('culture(s)', 'crop(s)'));
    set('[data-agftm-intro-water]', fmtNum(s.summary.totalWaterM3, 0) + ' m³');
    set('[data-agftm-intro-carbon]', fmtNum(s.summary.totalCarbonKg, 0) + ' kg CO₂e');
  }

  function showIntro() {
    if (intro) intro.hidden = false;
    if (hud) hud.hidden = true;
    if (empty) empty.hidden = true;
  }

  function beginMovie() {
    const s = ensureSeason();
    if (!s.hasFarm) return;
    if (intro) intro.hidden = true;
    if (empty) empty.hidden = true;
    if (hud) hud.hidden = false;
    renderDay(0);
    drawChart(0);
    play();
  }

  // --- Open / close ---
  function open() {
    if (state.active) return;
    const s = ensureSeason();
    state.session++;
    bridge.resetModes();
    state.active = true;
    root.hidden = false;
    root.classList.add('is-open');
    appEl.classList.add('is-timemachine');
    clearParticles();

    if (!s.hasFarm) {
      root.classList.add('is-empty');
      if (empty) empty.hidden = false;
      if (intro) intro.hidden = true;
      if (hud) hud.hidden = true;
      return;
    }

    root.classList.remove('is-empty');
    state.savedView = { center: map.getCenter(), zoom: map.getZoom() };
    state.dayIndex = 0;
    state.playing = false;
    stopTimer();
    if (scrubEl) scrubEl.max = String(s.days.length - 1);
    fillIntro(s);
    buildMapLayer(s);
    if (state.layer) {
      const bounds = state.layer.getBounds();
      if (bounds && bounds.isValid()) {
        map.fitBounds(bounds, {
          paddingTopLeft: [48, 96],
          paddingBottomRight: [48, 196],
          maxZoom: 14,
          animate: true,
          duration: 0.7,
        });
      }
    }
    map.invalidateSize();
    renderDay(0);
    showIntro();
  }

  function close() {
    if (!state.active) return;
    state.session++;
    pause();
    state.active = false;
    clearParticles();
    appEl.classList.remove('is-timemachine');
    root.classList.remove('is-open', 'is-empty');
    root.hidden = true;
    if (hud) hud.hidden = true;
    if (intro) intro.hidden = true;
    if (empty) empty.hidden = true;
    if (captionEl) captionEl.hidden = true;
    if (fx) {
      fx.className = 'agftm-fx';
      fx.removeAttribute('data-condition');
    }
    if (state.layer) {
      map.removeLayer(state.layer);
      state.layer = null;
    }
    state.parcelViews = [];
    if (state.savedView) {
      map.setView(state.savedView.center, state.savedView.zoom, { animate: true });
      state.savedView = null;
    }
    if (window.location.hash === '#farm-time-machine' && window.history && window.history.replaceState) {
      window.history.replaceState(null, '', window.location.pathname + window.location.search);
    }
  }

  // --- Events ---
  appEl.querySelectorAll('[data-agftm-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (state.active) close();
      else open();
    });
  });
  root.querySelectorAll('[data-agftm-close]').forEach((btn) => {
    btn.addEventListener('click', close);
  });
  if (startBtn) startBtn.addEventListener('click', beginMovie);
  if (playBtn) playBtn.addEventListener('click', togglePlay);
  if (restartBtn) restartBtn.addEventListener('click', restart);

  speedBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const sp = Number(btn.getAttribute('data-agftm-speed')) || 1;
      state.speed = sp;
      speedBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      if (state.playing) tick();
    });
  });

  if (scrubEl) {
    scrubEl.addEventListener('input', () => {
      if (!season || !season.hasFarm) return;
      const wasPlaying = state.playing;
      if (wasPlaying) {
        state.playing = false;
        stopTimer();
      }
      renderDay(Number(scrubEl.value));
      if (wasPlaying) {
        state.playing = true;
        tick();
      }
      updatePlayButton();
    });
  }

  document.addEventListener('keydown', (e) => {
    if (!state.active) return;
    const tag = (e.target && e.target.tagName ? e.target.tagName : '').toLowerCase();
    if (e.key === 'Escape') {
      close();
      return;
    }
    if (intro && !intro.hidden) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        beginMovie();
      }
      return;
    }
    if (empty && !empty.hidden) return;
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || tag === 'button') {
      if (e.key === ' ' && tag !== 'input' && tag !== 'textarea') return;
    }
    if (!season || !season.hasFarm) return;
    if (e.key === ' ' || e.code === 'Space') {
      e.preventDefault();
      togglePlay();
    } else if (e.key === 'ArrowRight') {
      e.preventDefault();
      pause();
      renderDay(state.dayIndex + 1);
    } else if (e.key === 'ArrowLeft') {
      e.preventDefault();
      pause();
      renderDay(state.dayIndex - 1);
    }
  });

  window.addEventListener('resize', () => {
    if (!state.active || !season || !season.hasFarm) return;
    drawChart(state.dayIndex);
  });

  function maybeAutoOpen() {
    if (window.location.hash === '#farm-time-machine' && !state.active) {
      window.setTimeout(() => {
        if (!state.active && window.location.hash === '#farm-time-machine') open();
      }, 280);
    }
  }
  window.addEventListener('hashchange', () => {
    if (window.location.hash === '#farm-time-machine' && !state.active) open();
  });
  maybeAutoOpen();

  window.AgriGreenFarmTimeMachine = {
    open: open,
    close: close,
    play: play,
    pause: pause,
    getSeason: () => ensureSeason(),
    isActive: () => state.active,
  };
})();
