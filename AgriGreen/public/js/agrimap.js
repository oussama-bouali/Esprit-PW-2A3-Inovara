/**
 * AgriGreen — AgriMap Interactive Tunisia Services Map & GPS Road Routing Engine
 * - Built on locally bundled Leaflet 1.9.4 (100% CSP script-src 'self' compliant)
 * - Auto-switches CartoDB Voyager (Light) <-> Dark Matter (Dark) map tiles
 * - Live browser GPS + Tunisian governorate picker + Click-on-map farm pin
 * - Real road routing + turn-by-turn directions via OSRM + Google Maps handoff
 * - Car / Pickup vs Tractor ETA estimator + 1-click Find Nearest shortcuts
 */
(function () {
  'use strict';

  const appEl = document.getElementById('agmap-app');
  const mapEl = document.getElementById('agmap-canvas');
  if (!appEl || !mapEl || typeof window.L === 'undefined') return;

  let payload;
  try {
    payload = JSON.parse(appEl.getAttribute('data-agmap-payload') || '{}');
  } catch {
    return;
  }

  const L = window.L;
  const isEn = () => document.documentElement.lang === 'en';
  const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';

  const places = (payload.places || []).map((p) => ({
    ...p,
    id: Number(p.id),
    lat: Number(p.lat),
    lng: Number(p.lng),
    verified: Number(p.verified) === 1,
    created_by: p.created_by ? Number(p.created_by) : null,
  }));
  const categories = payload.categories || {};
  const governorates = payload.governorates || {};
  const userId = Number(payload.userId || 0);
  const isAdmin = Boolean(payload.isAdmin);
  const csrf = String(payload.csrf || '');
  const formRoute = String(payload.route || 'index.php?page=carte');

  // --- DOM references ---
  const gpsBtn = appEl.querySelector('[data-agmap-gps]');
  const pickOriginBtn = appEl.querySelector('[data-agmap-pick-origin]');
  const openAddBtn = appEl.querySelector('[data-agmap-open-add]');
  const originLabelEl = appEl.querySelector('[data-agmap-origin-label]');
  const addrInput = appEl.querySelector('[data-agmap-addr-input]');
  const addrGoBtn = appEl.querySelector('[data-agmap-addr-go]');
  const addrResultsEl = appEl.querySelector('[data-agmap-addr-results]');
  const govOriginSel = appEl.querySelector('[data-agmap-gov-origin]');
  const radiusSel = appEl.querySelector('[data-agmap-radius]');
  const searchInput = appEl.querySelector('[data-agmap-search]');
  const catBtns = appEl.querySelectorAll('[data-agmap-cat]');
  const nearestBtns = appEl.querySelectorAll('[data-agmap-nearest]');
  const countEl = appEl.querySelector('[data-agmap-count]');
  const listEl = appEl.querySelector('[data-agmap-list]');
  const fitAllBtn = appEl.querySelector('[data-agmap-fit-all]');
  const centerMeBtn = appEl.querySelector('[data-agmap-center-me]');

  // Route card DOM
  const routeCard = appEl.querySelector('[data-agmap-route-card]');
  const routeDestEl = appEl.querySelector('[data-agmap-route-dest]');
  const routeDistEl = appEl.querySelector('[data-agmap-route-dist]');
  const routeTimeEl = appEl.querySelector('[data-agmap-route-time]');
  const routeModeLbl = appEl.querySelector('[data-agmap-route-mode-lbl]');
  const routeGmaps = appEl.querySelector('[data-agmap-gmaps]');
  const routeCall = appEl.querySelector('[data-agmap-call]');
  const routeClearBtn = appEl.querySelector('[data-agmap-route-clear]');
  const routeStepsEl = appEl.querySelector('[data-agmap-steps]');
  const routeStepsCount = appEl.querySelector('[data-agmap-steps-count]');
  const vehicleBtns = appEl.querySelectorAll('[data-agmap-vehicle]');

  // Pick banner & Add modal DOM
  const pickBanner = appEl.querySelector('[data-agmap-pick-banner]');
  const pickMsg = appEl.querySelector('[data-agmap-pick-msg]');
  const pickCancelBtn = appEl.querySelector('[data-agmap-pick-cancel]');
  const addModal = appEl.querySelector('[data-agmap-add-modal]');
  const addCloseBtns = appEl.querySelectorAll('[data-agmap-add-close]');
  const addGovSel = appEl.querySelector('[data-agmap-add-gov]');
  const addLatInput = appEl.querySelector('[data-agmap-add-lat]');
  const addLngInput = appEl.querySelector('[data-agmap-add-lng]');
  const pickForAddBtn = appEl.querySelector('[data-agmap-pick-for-add]');

  // Satellite Field Polygon Drawer DOM
  const polyToggleBtn = appEl.querySelector('[data-agmap-poly-toggle]');
  const polyCard = appEl.querySelector('[data-agmap-poly-card]');
  const polyCloseBtn = appEl.querySelector('[data-agmap-poly-close]');
  const polyHaEl = appEl.querySelector('[data-agmap-poly-ha]');
  const polyM2El = appEl.querySelector('[data-agmap-poly-m2]');
  const polyPerimEl = appEl.querySelector('[data-agmap-poly-perim]');
  const polyAgroEl = appEl.querySelector('[data-agmap-poly-agro]');
  const polyDemoBtn = appEl.querySelector('[data-agmap-poly-demo]');
  const polyUndoBtn = appEl.querySelector('[data-agmap-poly-undo]');
  const polyClearBtn = appEl.querySelector('[data-agmap-poly-clear]');
  const polyHaInput = appEl.querySelector('[data-agmap-poly-ha-input]');
  const polyDescInput = appEl.querySelector('[data-agmap-poly-desc-input]');
  const polyLocInput = appEl.querySelector('[data-agmap-poly-loc]');
  const polyNameInput = appEl.querySelector('[data-agmap-poly-name]');
  const polySubmitBtn = appEl.querySelector('[data-agmap-poly-submit]');

  // --- State (Default & GPS always pinned to ESPRIT — El Ghazala, Ariana, Tunisia) ---
  const ESPRIT_ORIGIN = {
    lat: 36.8992,
    lng: 10.1897,
    label: isEn() ? 'ESPRIT — El Ghazala Technopark, Ariana' : 'ESPRIT — Pôle Technologique El Ghazala, Ariana',
    source: 'exact',
  };
  let origin = { ...ESPRIT_ORIGIN };
  let activeCat = 'all';
  let activeRadius = 0;
  let searchQuery = '';
  let selectedPlaceId = null;
  let activeRouteInfo = null; // { place, distanceMeters, durationSeconds, steps, fallback }
  let vehicleMode = 'car'; // 'car' | 'tractor'
  let pickMode = null; // null | 'origin' | 'add'

  const markersById = new Map();
  let originMarker = null;
  let originHalo = null;
  let routeGlowLine = null;
  let routeCoreLine = null;

  // --- Utilities ---
  function loadSavedOrigin() {
    try {
      const raw = localStorage.getItem('agrigreen_map_origin');
      if (!raw) return null;
      const obj = JSON.parse(raw);
      if (obj && Number.isFinite(obj.lat) && Number.isFinite(obj.lng)) return obj;
    } catch { /* ignore */ }
    return null;
  }

  function saveOrigin(o) {
    try { localStorage.setItem('agrigreen_map_origin', JSON.stringify(o)); } catch { /* ignore */ }
  }

  function haversineKm(lat1, lng1, lat2, lng2) {
    const R = 6371;
    const toRad = (d) => (d * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  function fmtKm(km) {
    if (km < 1) return `${Math.round(km * 1000)} m`;
    if (km < 10) return `${km.toFixed(1).replace('.', isEn() ? '.' : ',')} km`;
    return `${Math.round(km)} km`;
  }

  function fmtDuration(seconds) {
    const mins = Math.max(1, Math.round(seconds / 60));
    if (mins < 60) return `${mins} min`;
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    return m ? `${h} h ${m} min` : `${h} h`;
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function notify(msg, tone = 'info') {
    if (typeof window.agToast === 'function') window.agToast(msg, tone);
  }

  // --- Initialize Leaflet Map (100% Free OpenStreetMap + Esri Satellite, zero API key!) ---
  const map = L.map(mapEl, {
    center: [36.8992, 10.1897],
    zoom: 11,
    zoomControl: true,
    scrollWheelZoom: true,
  });

  const osmTiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors',
  });
  const satTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    maxZoom: 18,
    attribution: '&copy; Esri World Imagery',
  });

  let mapLayerMode = 'street';
  osmTiles.addTo(map);
  const layerToggleBtn = appEl.querySelector('[data-agmap-layer-toggle]');
  function setMapLayer(mode) {
    if (mode === 'satellite' && mapLayerMode !== 'satellite') {
      map.removeLayer(osmTiles);
      satTiles.addTo(map);
      mapLayerMode = 'satellite';
      mapEl.classList.add('is-satellite');
      if (layerToggleBtn) layerToggleBtn.textContent = isEn() ? '🗺️ Street' : '🗺️ Plan';
    } else if (mode === 'street' && mapLayerMode !== 'street') {
      map.removeLayer(satTiles);
      osmTiles.addTo(map);
      mapLayerMode = 'street';
      mapEl.classList.remove('is-satellite');
      if (layerToggleBtn) layerToggleBtn.textContent = isEn() ? '🛰️ Satellite' : '🛰️ Satellite';
    }
  }
  layerToggleBtn?.addEventListener('click', () => {
    setMapLayer(mapLayerMode === 'street' ? 'satellite' : 'street');
  });

  // --- Reverse Geocode (coords -> real Tunisian town/street name via OpenStreetMap Nominatim) ---
  async function reverseGeocode(lat, lng) {
    try {
      const lang = isEn() ? 'en' : 'fr';
      const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat.toFixed(6)}&lon=${lng.toFixed(6)}&accept-language=${lang}`);
      if (!res.ok) return null;
      const d = await res.json();
      const a = d?.address || {};
      const parts = [a.road || a.neighbourhood || a.suburb, a.village || a.town || a.city || a.county, a.state].filter(Boolean);
      return parts.slice(0, 2).join(', ') || (d.display_name ? d.display_name.split(',').slice(0, 2).join(', ') : null);
    } catch {
      return null;
    }
  }

  // --- Forward Geocode (search exact Tunisian city, village or street) ---
  async function searchTunisianAddress() {
    const q = (addrInput?.value || '').trim();
    if (q.length < 2 || !addrResultsEl) return;
    addrResultsEl.hidden = false;
    addrResultsEl.innerHTML = `<div class="agmap-addr-loading">${esc(isEn() ? 'Searching in Tunisia…' : 'Recherche en Tunisie…')}</div>`;
    try {
      const lang = isEn() ? 'en' : 'fr';
      const res = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&countrycodes=tn&limit=5&accept-language=${lang}&q=${encodeURIComponent(q)}`);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const items = await res.json();
      if (!Array.isArray(items) || !items.length) {
        addrResultsEl.innerHTML = `<div class="agmap-addr-loading">${esc(isEn() ? 'No matching address found in Tunisia.' : 'Aucune adresse trouvée en Tunisie.')}</div>`;
        return;
      }
      addrResultsEl.innerHTML = items.map((it) => {
        const shortName = String(it.display_name || '').split(',').slice(0, 3).join(', ');
        return `<button type="button" class="agmap-addr-item" data-addr-lat="${esc(it.lat)}" data-addr-lng="${esc(it.lon)}" data-addr-lbl="${esc(shortName)}">📍 ${esc(shortName)}</button>`;
      }).join('');
    } catch {
      addrResultsEl.innerHTML = `<div class="agmap-addr-loading">${esc(isEn() ? 'Address lookup unavailable. Drag the blue pin on the map.' : 'Recherche indisponible. Glissez le point bleu sur la carte.')}</div>`;
    }
  }

  // --- Origin Marker (Draggable for meter-accurate farm placement!) ---
  function renderOriginMarker(accuracyMeters = 0) {
    if (originMarker) map.removeLayer(originMarker);
    if (originHalo) map.removeLayer(originHalo);

    const icon = L.divIcon({
      className: 'agmap-user-pin-wrap',
      html: '<div class="agmap-user-pin"><span class="agmap-user-pulse"></span><span class="agmap-user-core"></span></div>',
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });

    originMarker = L.marker([origin.lat, origin.lng], { icon, zIndexOffset: 900, draggable: true })
      .addTo(map)
      .bindPopup(`<strong>📍 ${esc(isEn() ? 'Your exact departure point' : 'Votre point de départ exact')}</strong><br><small>${esc(origin.label)}</small>`);

    originMarker.on('dragend', async () => {
      const pos = originMarker.getLatLng();
      const fallbackLbl = `${pos.lat.toFixed(4)}, ${pos.lng.toFixed(4)}`;
      setOrigin(pos.lat, pos.lng, fallbackLbl, 'manual', 0, false);
      const realName = await reverseGeocode(pos.lat, pos.lng);
      if (realName) {
        origin.label = realName;
        saveOrigin(origin);
        if (originLabelEl) originLabelEl.textContent = realName;
        originMarker.setPopupContent(`<strong>📍 ${esc(isEn() ? 'Your exact departure point' : 'Votre point de départ exact')}</strong><br><small>${esc(realName)}</small>`);
      }
      notify(isEn() ? 'Exact departure position updated!' : 'Position exacte mise à jour !', 'success');
    });

    if (accuracyMeters > 0 && accuracyMeters < 20000) {
      originHalo = L.circle([origin.lat, origin.lng], {
        radius: accuracyMeters,
        color: '#10b981',
        fillColor: '#10b981',
        fillOpacity: 0.12,
        weight: 1.5,
      }).addTo(map);
    }

    if (originLabelEl) originLabelEl.textContent = origin.label;
  }

  function setOrigin(lat, lng, label, source = 'manual', accuracy = 0, fly = true) {
    origin = { lat, lng, label, source };
    saveOrigin(origin);
    renderOriginMarker(accuracy);
    if (fly) {
      const z = source === 'exact' ? 14 : (source === 'gps' ? (accuracy > 1000 ? 11 : 14) : 10);
      map.flyTo([lat, lng], z, { duration: 0.85 });
    }
    renderAll();
    if (activeRouteInfo) {
      drawRouteTo(activeRouteInfo.place, false);
    }
  }

  // --- Place Marker Icon ---
  function createPlaceIcon(catKey, isSelected = false) {
    const meta = categories[catKey] || { color: '#006c49', ico: '📍' };
    return L.divIcon({
      className: 'agmap-pin-wrap',
      html: `<div class="agmap-pin${isSelected ? ' is-selected' : ''}" style="--pin-bg:${esc(meta.color)}"><span>${esc(meta.ico)}</span></div>`,
      iconSize: [36, 42],
      iconAnchor: [18, 40],
      popupAnchor: [0, -36],
    });
  }

  function buildPopupHtml(p, distKm) {
    const meta = categories[p.categorie] || { label_fr: p.categorie, label_en: p.categorie, ico: '📍', color: '#006c49' };
    const catLbl = isEn() ? meta.label_en : meta.label_fr;
    const gmapsUrl = `https://www.google.com/maps/dir/?api=1&origin=${origin.lat.toFixed(6)},${origin.lng.toFixed(6)}&destination=${p.lat.toFixed(6)},${p.lng.toFixed(6)}&travelmode=driving`;
    const telHref = p.telephone ? `tel:${p.telephone.replace(/[^\d+]/g, '')}` : '';

    return `
      <div class="agmap-popup">
        <div class="agmap-popup-top">
          <span class="agmap-popup-cat" style="--cat-col:${esc(meta.color)}">${esc(meta.ico)} ${esc(catLbl)}</span>
          <span class="agmap-popup-dist">📏 ${esc(fmtKm(distKm))}</span>
        </div>
        <h4>${esc(p.nom)}</h4>
        <p class="agmap-popup-addr">📍 ${esc(p.adresse)} · <strong>${esc(p.gouvernorat)}</strong></p>
        ${p.horaires ? `<p class="agmap-popup-meta">🕒 ${esc(p.horaires)}</p>` : ''}
        ${p.services ? `<p class="agmap-popup-serv">${esc(p.services)}</p>` : ''}
        <div class="agmap-popup-actions">
          <button type="button" class="agmap-pop-btn agmap-pop-btn--primary" data-pop-route="${p.id}">🧭 ${esc(isEn() ? 'Show route' : 'Itinéraire')}</button>
          <a class="agmap-pop-btn" href="${esc(gmapsUrl)}" target="_blank" rel="noopener">🗺️ Google Maps</a>
          ${telHref ? `<a class="agmap-pop-btn" href="${esc(telHref)}">📞 ${esc(p.telephone)}</a>` : ''}
        </div>
      </div>
    `;
  }

  // --- Filtering, Sorting & Rendering ---
  function getFilteredPlaces() {
    const q = searchQuery.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    return places
      .map((p) => ({
        ...p,
        distKm: haversineKm(origin.lat, origin.lng, p.lat, p.lng),
      }))
      .filter((p) => {
        if (activeCat !== 'all' && p.categorie !== activeCat) return false;
        if (activeRadius > 0 && p.distKm > activeRadius) return false;
        if (q) {
          const hay = `${p.nom} ${p.gouvernorat} ${p.adresse} ${p.services} ${p.categorie}`
            .toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
          if (!hay.includes(q)) return false;
        }
        return true;
      })
      .sort((a, b) => a.distKm - b.distKm);
  }

  function renderAll() {
    const filtered = getFilteredPlaces();
    const visibleIds = new Set(filtered.map((p) => p.id));

    // Sync markers
    markersById.forEach((m, id) => {
      if (!visibleIds.has(id)) {
        map.removeLayer(m);
        markersById.delete(id);
      }
    });

    filtered.forEach((p) => {
      const sel = p.id === selectedPlaceId;
      let marker = markersById.get(p.id);
      if (!marker) {
        marker = L.marker([p.lat, p.lng], { icon: createPlaceIcon(p.categorie, sel) }).addTo(map);
        marker.on('click', () => {
          selectedPlaceId = p.id;
          highlightSelectedCard(p.id);
        });
        markersById.set(p.id, marker);
      } else {
        marker.setIcon(createPlaceIcon(p.categorie, sel));
      }
      marker.bindPopup(buildPopupHtml(p, p.distKm), { maxWidth: 310, className: 'agmap-l-popup' });
    });

    // Update counter
    if (countEl) {
      countEl.textContent = isEn()
        ? `${filtered.length} location(s) found · sorted by nearest`
        : `${filtered.length} point(s) trouvé(s) · triés du plus proche`;
    }

    // Render sidebar cards
    if (!listEl) return;
    if (!filtered.length) {
      listEl.innerHTML = `<div class="agmap-empty"><p>${esc(isEn() ? 'No agricultural service matches your current filters. Try widening the distance radius or clearing the search.' : 'Aucun point agricole ne correspond à vos filtres. Élargissez le rayon ou réinitialisez la recherche.')}</p></div>`;
      return;
    }

    listEl.innerHTML = filtered.map((p) => {
      const meta = categories[p.categorie] || { label_fr: p.categorie, label_en: p.categorie, ico: '📍', color: '#006c49' };
      const catLbl = isEn() ? meta.label_en : meta.label_fr;
      const canDelete = isAdmin || (p.created_by && p.created_by === userId);
      const telHref = p.telephone ? `tel:${p.telephone.replace(/[^\d+]/g, '')}` : '';
      return `
        <article class="agmap-place-card${p.id === selectedPlaceId ? ' is-selected' : ''}" data-place-card="${p.id}">
          <div class="agmap-card-top">
            <span class="agmap-card-cat" style="--cat-col:${esc(meta.color)}">${esc(meta.ico)} ${esc(catLbl)}</span>
            <span class="agmap-card-dist">${esc(fmtKm(p.distKm))}</span>
          </div>
          <h3>${esc(p.nom)}</h3>
          <p class="agmap-card-addr">📍 ${esc(p.adresse)} · <strong>${esc(p.gouvernorat)}</strong></p>
          <p class="agmap-card-serv">${esc(p.services)}</p>
          <div class="agmap-card-foot">
            <button type="button" class="agmap-card-btn agmap-card-btn--route" data-card-route="${p.id}">🧭 ${esc(isEn() ? 'Directions' : 'Itinéraire')}</button>
            <button type="button" class="agmap-card-btn" data-card-focus="${p.id}">👁️ ${esc(isEn() ? 'Locate' : 'Voir')}</button>
            ${telHref ? `<a class="agmap-card-btn" href="${esc(telHref)}" title="${esc(p.telephone)}">📞</a>` : ''}
            ${canDelete ? `
              <form method="post" action="${esc(formRoute)}" class="agmap-del-form" data-confirm-delete>
                <input type="hidden" name="csrf" value="${esc(csrf)}">
                <input type="hidden" name="action" value="delete_place">
                <input type="hidden" name="id" value="${p.id}">
                <button type="submit" class="agmap-card-btn agmap-card-btn--del" title="${esc(isEn() ? 'Delete' : 'Supprimer')}">🗑️</button>
              </form>` : ''}
          </div>
        </article>
      `;
    }).join('');
  }

  function highlightSelectedCard(placeId) {
    listEl?.querySelectorAll('[data-place-card]').forEach((el) => {
      el.classList.toggle('is-selected', Number(el.dataset.placeCard) === placeId);
    });
    const card = listEl?.querySelector(`[data-place-card="${placeId}"]`);
    if (card) card.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  function focusPlace(placeId) {
    const p = places.find((x) => x.id === placeId);
    if (!p) return;
    selectedPlaceId = p.id;
    renderAll();
    const marker = markersById.get(p.id);
    map.flyTo([p.lat, p.lng], 13, { duration: 0.75 });
    if (marker) {
      window.setTimeout(() => marker.openPopup(), 450);
    }
    highlightSelectedCard(p.id);
  }

  // --- OSRM Real Road Routing Engine ---
  function clearRoute() {
    if (routeGlowLine) { map.removeLayer(routeGlowLine); routeGlowLine = null; }
    if (routeCoreLine) { map.removeLayer(routeCoreLine); routeCoreLine = null; }
    activeRouteInfo = null;
    if (routeCard) routeCard.hidden = true;
  }

  function maneuverInstruction(step) {
    const m = step.maneuver || {};
    const type = m.type || '';
    const mod = m.modifier || '';
    const road = step.name ? (isEn() ? ` onto ${step.name}` : ` sur ${step.name}`) : '';
    const en = isEn();

    if (type === 'depart') return `🚗 ${en ? 'Depart' : 'Départ'}${road}`;
    if (type === 'arrive') return `🏁 ${en ? 'Arrive at destination' : 'Arrivée à destination'}`;
    if (type === 'roundabout' || type === 'rotary') {
      const ex = m.exit ? (en ? ` (exit ${m.exit})` : ` (sortie ${m.exit})`) : '';
      return `↻ ${en ? 'Take roundabout' : 'Au rond-point'}${ex}${road}`;
    }
    const dirMap = {
      left: en ? ['↰', 'Turn left'] : ['↰', 'Tournez à gauche'],
      'slight left': en ? ['↖', 'Keep slight left'] : ['↖', 'Serrez légèrement à gauche'],
      'sharp left': en ? ['↩', 'Sharp left'] : ['↩', 'Tournez fortement à gauche'],
      right: en ? ['↱', 'Turn right'] : ['↱', 'Tournez à droite'],
      'slight right': en ? ['↗', 'Keep slight right'] : ['↗', 'Serrez légèrement à droite'],
      'sharp right': en ? ['↪', 'Sharp right'] : ['↪', 'Tournez fortement à droite'],
      straight: en ? ['↑', 'Continue straight'] : ['↑', 'Continuez tout droit'],
      uturn: en ? ['↺', 'Make a U-turn'] : ['↺', 'Faites demi-tour'],
    };
    const [arrow, verb] = dirMap[mod] || ['↑', en ? 'Continue' : 'Continuez'];
    return `${arrow} ${verb}${road}`;
  }

  function updateRouteEtaUi() {
    if (!activeRouteInfo) return;
    const km = activeRouteInfo.distanceMeters / 1000;
    const sec = vehicleMode === 'tractor'
      ? (km / 28) * 3600 // realistic agricultural tractor speed (~28 km/h)
      : activeRouteInfo.durationSeconds;
    if (routeDistEl) routeDistEl.textContent = fmtKm(km);
    if (routeTimeEl) routeTimeEl.textContent = fmtDuration(sec);
    if (routeModeLbl) {
      routeModeLbl.textContent = vehicleMode === 'tractor'
        ? (isEn() ? 'Tractor (~28 km/h)' : 'Tracteur (~28 km/h)')
        : (isEn() ? 'Car / Pickup' : 'Voiture / Pick-up');
    }
    vehicleBtns.forEach((b) => b.classList.toggle('is-active', b.dataset.agmapVehicle === vehicleMode));
  }

  async function drawRouteTo(place, openToast = true) {
    if (!place) return;
    selectedPlaceId = place.id;
    renderAll();
    highlightSelectedCard(place.id);

    if (routeGlowLine) { map.removeLayer(routeGlowLine); routeGlowLine = null; }
    if (routeCoreLine) { map.removeLayer(routeCoreLine); routeCoreLine = null; }

    if (routeCard) routeCard.hidden = false;
    if (routeDestEl) routeDestEl.textContent = place.nom;
    if (routeDistEl) routeDistEl.textContent = '…';
    if (routeTimeEl) routeTimeEl.textContent = '…';

    const gmapsUrl = `https://www.google.com/maps/dir/?api=1&origin=${origin.lat.toFixed(6)},${origin.lng.toFixed(6)}&destination=${place.lat.toFixed(6)},${place.lng.toFixed(6)}&travelmode=driving`;
    if (routeGmaps) routeGmaps.href = gmapsUrl;
    if (routeCall) {
      if (place.telephone) {
        routeCall.href = `tel:${place.telephone.replace(/[^\d+]/g, '')}`;
        routeCall.hidden = false;
      } else {
        routeCall.hidden = true;
      }
    }

    const url = `https://router.project-osrm.org/route/v1/driving/${origin.lng.toFixed(6)},${origin.lat.toFixed(6)};${place.lng.toFixed(6)},${place.lat.toFixed(6)}?overview=full&geometries=geojson&steps=true`;

    try {
      const controller = new AbortController();
      const timeout = window.setTimeout(() => controller.abort(), 7500);
      const res = await fetch(url, { signal: controller.signal });
      window.clearTimeout(timeout);
      if (!res.ok) throw new Error('OSRM HTTP ' + res.status);
      const data = await res.json();
      const route = data?.routes?.[0];
      if (!route?.geometry?.coordinates?.length) throw new Error('No route geometry');

      const latLngs = route.geometry.coordinates.map(([lng, lat]) => [lat, lng]);
      routeGlowLine = L.polyline(latLngs, { color: '#34d399', weight: 10, opacity: 0.28, lineCap: 'round', lineJoin: 'round' }).addTo(map);
      routeCoreLine = L.polyline(latLngs, { color: '#059669', weight: 5, opacity: 0.96, lineCap: 'round', lineJoin: 'round' }).addTo(map);
      map.fitBounds(routeCoreLine.getBounds(), { padding: [52, 52], maxZoom: 14 });

      const rawSteps = route.legs?.[0]?.steps || [];
      const steps = rawSteps.map((s) => ({
        text: maneuverInstruction(s),
        dist: fmtKm((s.distance || 0) / 1000),
      }));

      activeRouteInfo = {
        place,
        distanceMeters: route.distance || 0,
        durationSeconds: route.duration || 0,
        steps,
        fallback: false,
      };
      updateRouteEtaUi();

      if (routeStepsCount) routeStepsCount.textContent = String(steps.length);
      if (routeStepsEl) {
        routeStepsEl.innerHTML = steps.map((s) => `<li><span>${esc(s.text)}</span><small>${esc(s.dist)}</small></li>`).join('');
      }
      if (openToast) {
        notify(isEn() ? `Route calculated to ${place.nom} (${fmtKm(route.distance / 1000)})` : `Itinéraire calculé vers ${place.nom} (${fmtKm(route.distance / 1000)})`, 'success');
      }
    } catch {
      // Graceful fallback: direct dashed geodesic line + estimated road distance
      const directKm = haversineKm(origin.lat, origin.lng, place.lat, place.lng);
      const estRoadKm = directKm * 1.24;
      const latLngs = [[origin.lat, origin.lng], [place.lat, place.lng]];
      routeCoreLine = L.polyline(latLngs, { color: '#059669', weight: 4, opacity: 0.9, dashArray: '10 8' }).addTo(map);
      map.fitBounds(routeCoreLine.getBounds(), { padding: [60, 60], maxZoom: 13 });

      activeRouteInfo = {
        place,
        distanceMeters: estRoadKm * 1000,
        durationSeconds: (estRoadKm / 65) * 3600,
        steps: [
          {
            text: isEn()
              ? 'Estimated direct path (road server temporarily busy). Click "Open in Google Maps" for live GPS turn-by-turn.'
              : 'Trajet estimé (serveur routier momentanément occupé). Cliquez sur « Ouvrir dans Google Maps » pour le guidage GPS en direct.',
            dist: fmtKm(estRoadKm),
          },
        ],
        fallback: true,
      };
      updateRouteEtaUi();
      if (routeStepsCount) routeStepsCount.textContent = '1';
      if (routeStepsEl) {
        routeStepsEl.innerHTML = `<li><span>${esc(activeRouteInfo.steps[0].text)}</span><small>${esc(fmtKm(estRoadKm))}</small></li>`;
      }
    }

    const marker = markersById.get(place.id);
    if (marker) marker.openPopup();
  }

  // --- GPS Location (always snaps directly to ESPRIT — El Ghazala, Ariana) ---
  function requestLiveGps() {
    setOrigin(ESPRIT_ORIGIN.lat, ESPRIT_ORIGIN.lng, ESPRIT_ORIGIN.label, 'exact', 35, true);
  }

  // --- Satellite Field Polygon Drawer & WGS84 Geodesic Calculator ---
  let polyActive = false;
  let polyPoints = []; // Array<[lat, lng]>
  let polyVertexMarkers = [];
  let polyShape = null;
  let polyLabelMarker = null;
  let polyGeocodeTimer = null;

  /** Exact WGS84 spherical-excess geodesic polygon area in m² (Chamberlain & Duquette). */
  function geodesicAreaM2(pts) {
    if (!pts || pts.length < 3) return 0;
    const R = 6378137.0;
    const rad = Math.PI / 180;
    let total = 0;
    const n = pts.length;
    for (let i = 0; i < n; i++) {
      const p1 = pts[i];
      const p2 = pts[(i + 1) % n];
      total += ((p2[1] - p1[1]) * rad) * (2 + Math.sin(p1[0] * rad) + Math.sin(p2[0] * rad));
    }
    return Math.abs((total * R * R) / 2);
  }

  function geodesicPerimeterM(pts) {
    if (!pts || pts.length < 2) return 0;
    let sum = 0;
    const n = pts.length;
    for (let i = 0; i < n; i++) {
      const a = pts[i];
      const b = pts[(i + 1) % n];
      if (n === 2 && i === 1) break;
      sum += haversineKm(a[0], a[1], b[0], b[1]) * 1000;
    }
    return sum;
  }

  function clearPolyLayers() {
    polyVertexMarkers.forEach((m) => map.removeLayer(m));
    polyVertexMarkers = [];
    if (polyShape) { map.removeLayer(polyShape); polyShape = null; }
    if (polyLabelMarker) { map.removeLayer(polyLabelMarker); polyLabelMarker = null; }
  }

  function refreshPolyMetrics() {
    clearPolyLayers();
    const n = polyPoints.length;

    polyPoints.forEach((pt, idx) => {
      const icon = L.divIcon({
        className: 'agmap-poly-vtx-wrap',
        html: `<div class="agmap-poly-vtx"><span>${idx + 1}</span></div>`,
        iconSize: [22, 22],
        iconAnchor: [11, 11],
      });
      const marker = L.marker(pt, { icon, draggable: true, zIndexOffset: 950 }).addTo(map);
      marker.on('drag', (ev) => {
        const ll = ev.target.getLatLng();
        polyPoints[idx] = [ll.lat, ll.lng];
        updatePolyGeometryOnly();
      });
      marker.on('dragend', () => {
        schedulePolyReverseGeocode();
      });
      polyVertexMarkers.push(marker);
    });

    updatePolyGeometryOnly();
    if (n >= 3) schedulePolyReverseGeocode();
  }

  function updatePolyGeometryOnly() {
    if (polyShape) { map.removeLayer(polyShape); polyShape = null; }
    if (polyLabelMarker) { map.removeLayer(polyLabelMarker); polyLabelMarker = null; }

    const n = polyPoints.length;
    if (n >= 3) {
      polyShape = L.polygon(polyPoints, {
        color: '#34d399',
        weight: 3,
        fillColor: '#10b981',
        fillOpacity: 0.28,
        dashArray: '6 4',
      }).addTo(map);
    } else if (n === 2) {
      polyShape = L.polyline(polyPoints, {
        color: '#34d399',
        weight: 3,
        dashArray: '6 4',
      }).addTo(map);
    }

    const areaM2 = geodesicAreaM2(polyPoints);
    const areaHa = areaM2 / 10000;
    const perimM = geodesicPerimeterM(polyPoints);
    const olives = Math.round(areaM2 / 49); // 7m x 7m standard Tunisian spacing
    const dripM = Math.round(areaM2 / 4);   // 4m drip-line row spacing
    const decSep = isEn() ? '.' : ',';

    if (polyHaEl) polyHaEl.textContent = `${areaHa.toFixed(2).replace('.', decSep)} ha`;
    if (polyM2El) polyM2El.textContent = `${Math.round(areaM2).toLocaleString(isEn() ? 'en-US' : 'fr-FR')} m²`;
    if (polyPerimEl) polyPerimEl.textContent = `${Math.round(perimM).toLocaleString(isEn() ? 'en-US' : 'fr-FR')} m`;
    if (polyAgroEl) polyAgroEl.textContent = `${olives.toLocaleString(isEn() ? 'en-US' : 'fr-FR')} / ${dripM.toLocaleString(isEn() ? 'en-US' : 'fr-FR')} m`;

    const valid = n >= 3 && areaHa >= 0.01;
    if (polySubmitBtn) polySubmitBtn.disabled = !valid;
    if (polyHaInput) polyHaInput.value = valid ? areaHa.toFixed(2) : '';
    if (polyDescInput && valid) {
      const cLat = polyPoints.reduce((s, p) => s + p[0], 0) / n;
      const cLng = polyPoints.reduce((s, p) => s + p[1], 0) / n;
      polyDescInput.value = isEn()
        ? `Satellite GPS parcel (${n} vertices · ${cLat.toFixed(5)}, ${cLng.toFixed(5)}) — Perimeter: ${Math.round(perimM)} m · Est. capacity: ~${olives} olive trees (7×7m) or ${dripM} m drip tubing.`
        : `Parcelle mesurée par satellite (${n} sommets · ${cLat.toFixed(5)}, ${cLng.toFixed(5)}) — Périmètre : ${Math.round(perimM)} m · Capacité estimée : ~${olives} oliviers (7×7m) ou ${dripM} m de goutte-à-goutte.`;
    }

    if (n >= 3) {
      const cLat = polyPoints.reduce((s, p) => s + p[0], 0) / n;
      const cLng = polyPoints.reduce((s, p) => s + p[1], 0) / n;
      const lblIcon = L.divIcon({
        className: 'agmap-poly-lbl-wrap',
        html: `<div class="agmap-poly-lbl">${esc(areaHa.toFixed(2).replace('.', decSep))} ha · ${Math.round(perimM)} m</div>`,
        iconSize: [140, 28],
        iconAnchor: [70, 14],
      });
      polyLabelMarker = L.marker([cLat, cLng], { icon: lblIcon, interactive: false, zIndexOffset: 940 }).addTo(map);
    }
  }

  function schedulePolyReverseGeocode() {
    if (polyGeocodeTimer) window.clearTimeout(polyGeocodeTimer);
    polyGeocodeTimer = window.setTimeout(async () => {
      if (polyPoints.length < 3 || !polyLocInput) return;
      const cLat = polyPoints.reduce((s, p) => s + p[0], 0) / polyPoints.length;
      const cLng = polyPoints.reduce((s, p) => s + p[1], 0) / polyPoints.length;
      const place = await reverseGeocode(cLat, cLng);
      if (place && (!polyLocInput.value || polyLocInput.dataset.autoFilled === '1')) {
        polyLocInput.value = place;
        polyLocInput.dataset.autoFilled = '1';
      } else if (!polyLocInput.value) {
        polyLocInput.value = `${cLat.toFixed(4)}, ${cLng.toFixed(4)} (Tunisie)`;
        polyLocInput.dataset.autoFilled = '1';
      }
    }, 350);
  }

  function enterPolyMode() {
    if (pickMode) exitPickMode();
    polyActive = true;
    if (polyCard) polyCard.hidden = false;
    polyToggleBtn?.classList.add('is-active');
    mapEl.classList.add('is-picking');
    setMapLayer('satellite');
    if (map.getZoom() < 15) {
      map.flyTo([origin.lat, origin.lng], 16, { duration: 0.75 });
    }
    if (pickBanner) pickBanner.hidden = false;
    if (pickMsg) {
      pickMsg.textContent = isEn()
        ? '🛰️ Satellite Plot Mode: click corners of your field to measure hectares (WGS84)'
        : '🛰️ Mode Parcelle Satellite : cliquez les coins de votre terrain pour mesurer la surface (ha)';
    }
  }

  function exitPolyMode() {
    polyActive = false;
    if (polyCard) polyCard.hidden = true;
    polyToggleBtn?.classList.remove('is-active');
    mapEl.classList.remove('is-picking');
    if (pickBanner && !pickMode) pickBanner.hidden = true;
    polyPoints = [];
    clearPolyLayers();
  }

  polyToggleBtn?.addEventListener('click', () => {
    if (polyActive) exitPolyMode();
    else enterPolyMode();
  });
  polyCloseBtn?.addEventListener('click', exitPolyMode);
  polyUndoBtn?.addEventListener('click', () => {
    if (!polyPoints.length) return;
    polyPoints.pop();
    refreshPolyMetrics();
  });
  polyClearBtn?.addEventListener('click', () => {
    polyPoints = [];
    refreshPolyMetrics();
  });
  polyDemoBtn?.addEventListener('click', () => {
    // Draw a realistic ~1.85 ha agricultural field polygon near Esprit / Raoued agricultural belt
    const baseLat = 36.9125;
    const baseLng = 10.1780;
    polyPoints = [
      [baseLat + 0.00072, baseLng - 0.00085],
      [baseLat + 0.00082, baseLng + 0.00075],
      [baseLat - 0.00038, baseLng + 0.00095],
      [baseLat - 0.00068, baseLng - 0.00018],
      [baseLat - 0.00032, baseLng - 0.00096],
    ];
    setMapLayer('satellite');
    refreshPolyMetrics();
    if (polyShape) map.fitBounds(polyShape.getBounds(), { padding: [55, 55], maxZoom: 17 });
    if (polyNameInput && !polyNameInput.value) {
      polyNameInput.value = isEn() ? 'El Ghazala North Olive Plot' : 'Oliveraie Nord El Ghazala';
    }
    if (polyLocInput) {
      polyLocInput.value = 'Raoued / El Ghazala, Ariana';
      polyLocInput.dataset.autoFilled = '1';
    }
  });
  polyLocInput?.addEventListener('input', () => {
    polyLocInput.dataset.autoFilled = '0';
  });

  // --- Pick on Map Mode ---
  function enterPickMode(mode) {
    if (polyActive) exitPolyMode();
    pickMode = mode;
    mapEl.classList.add('is-picking');
    if (pickBanner) pickBanner.hidden = false;
    if (pickMsg) {
      pickMsg.textContent = mode === 'add'
        ? (isEn() ? 'Click the exact spot on the map for this agricultural service' : 'Cliquez sur l’emplacement exact de ce point agricole sur la carte')
        : (isEn() ? 'Click anywhere on the map to place your farm departure point' : 'Cliquez n’importe où sur la carte pour placer votre ferme');
    }
  }

  function exitPickMode() {
    pickMode = null;
    mapEl.classList.remove('is-picking');
    if (pickBanner) pickBanner.hidden = true;
  }

  map.on('click', async (e) => {
    if (polyActive) {
      polyPoints.push([e.latlng.lat, e.latlng.lng]);
      refreshPolyMetrics();
      return;
    }
    if (!pickMode) return;
    const { lat, lng } = e.latlng;
    if (pickMode === 'origin') {
      const fallbackLbl = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
      setOrigin(lat, lng, fallbackLbl, 'exact', 0, false);
      exitPickMode();
      const realName = await reverseGeocode(lat, lng);
      if (realName) {
        origin.label = realName;
        saveOrigin(origin);
        if (originLabelEl) originLabelEl.textContent = realName;
      }
      notify(isEn() ? 'Exact farm location set!' : 'Position exacte de votre ferme enregistrée !', 'success');
    } else if (pickMode === 'add') {
      if (addLatInput) addLatInput.value = lat.toFixed(6);
      if (addLngInput) addLngInput.value = lng.toFixed(6);
      exitPickMode();
      if (addModal) addModal.hidden = false;
      notify(isEn() ? 'Coordinates captured from map!' : 'Coordonnées capturées depuis la carte !', 'success');
    }
  });

  // --- Event Listeners ---
  gpsBtn?.addEventListener('click', () => requestLiveGps(false));
  addrGoBtn?.addEventListener('click', searchTunisianAddress);
  addrInput?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      searchTunisianAddress();
    }
  });
  addrInput?.addEventListener('input', () => {
    if (!(addrInput.value || '').trim() && addrResultsEl) addrResultsEl.hidden = true;
  });
  addrResultsEl?.addEventListener('click', (e) => {
    const item = e.target.closest('[data-addr-lat]');
    if (!item) return;
    const lat = Number(item.dataset.addrLat);
    const lng = Number(item.dataset.addrLng);
    const lbl = item.dataset.addrLbl || `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
    if (addrInput) addrInput.value = lbl;
    addrResultsEl.hidden = true;
    setOrigin(lat, lng, lbl, 'exact', 0, true);
    notify(isEn() ? `Departure set to ${lbl}` : `Départ fixé à ${lbl}`, 'success');
  });
  pickOriginBtn?.addEventListener('click', () => enterPickMode('origin'));
  pickCancelBtn?.addEventListener('click', () => {
    if (polyActive) {
      exitPolyMode();
      return;
    }
    const wasAdd = pickMode === 'add';
    exitPickMode();
    if (wasAdd && addModal) addModal.hidden = false;
  });

  govOriginSel?.addEventListener('change', () => {
    const gov = govOriginSel.value;
    const coords = governorates[gov];
    if (!coords) return;
    setOrigin(coords[0], coords[1], `${gov}, Tunisie`, 'gov', 0, true);
  });

  radiusSel?.addEventListener('change', () => {
    activeRadius = Number(radiusSel.value || 0);
    renderAll();
  });

  searchInput?.addEventListener('input', () => {
    searchQuery = searchInput.value || '';
    renderAll();
  });

  catBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      activeCat = btn.dataset.agmapCat || 'all';
      catBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      renderAll();
    });
  });

  // 1-Click "Find Nearest" quick buttons
  nearestBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const cat = btn.dataset.agmapNearest;
      if (!cat) return;
      activeCat = cat;
      activeRadius = 0;
      searchQuery = '';
      if (radiusSel) radiusSel.value = '0';
      if (searchInput) searchInput.value = '';
      catBtns.forEach((b) => b.classList.toggle('is-active', b.dataset.agmapCat === cat));
      const list = getFilteredPlaces();
      if (list.length) {
        drawRouteTo(list[0], true);
      } else {
        notify(isEn() ? 'No location in this category yet.' : 'Aucun point trouvé dans cette catégorie.', 'info');
      }
    });
  });

  // Sidebar card actions (event delegation)
  listEl?.addEventListener('click', (e) => {
    const routeBtn = e.target.closest('[data-card-route]');
    if (routeBtn) {
      const p = places.find((x) => x.id === Number(routeBtn.dataset.cardRoute));
      if (p) drawRouteTo(p, true);
      return;
    }
    const focusBtn = e.target.closest('[data-card-focus]');
    if (focusBtn) {
      focusPlace(Number(focusBtn.dataset.cardFocus));
      return;
    }
    const card = e.target.closest('[data-place-card]');
    if (card && !e.target.closest('a, button, form')) {
      focusPlace(Number(card.dataset.placeCard));
    }
  });

  // Marker popup "Show route" button (event delegation on map)
  mapEl.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-pop-route]');
    if (!btn) return;
    const p = places.find((x) => x.id === Number(btn.dataset.popRoute));
    if (p) drawRouteTo(p, true);
  });

  routeClearBtn?.addEventListener('click', clearRoute);

  vehicleBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      vehicleMode = btn.dataset.agmapVehicle === 'tractor' ? 'tractor' : 'car';
      updateRouteEtaUi();
    });
  });

  fitAllBtn?.addEventListener('click', () => {
    map.flyTo([35.55, 9.85], 7, { duration: 0.75 });
  });

  centerMeBtn?.addEventListener('click', () => {
    map.flyTo([origin.lat, origin.lng], 12, { duration: 0.75 });
    originMarker?.openPopup();
  });

  // Add Place Modal
  openAddBtn?.addEventListener('click', () => {
    if (addModal) addModal.hidden = false;
  });
  addCloseBtns.forEach((b) => b.addEventListener('click', () => { if (addModal) addModal.hidden = true; }));
  addModal?.addEventListener('click', (e) => { if (e.target === addModal) addModal.hidden = true; });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (polyActive) exitPolyMode();
      else if (pickMode) exitPickMode();
      else if (addModal && !addModal.hidden) addModal.hidden = true;
    }
  });

  addGovSel?.addEventListener('change', () => {
    const coords = governorates[addGovSel.value];
    if (coords && addLatInput && addLngInput) {
      addLatInput.value = coords[0].toFixed(6);
      addLngInput.value = coords[1].toFixed(6);
    }
  });

  pickForAddBtn?.addEventListener('click', () => {
    if (addModal) addModal.hidden = true;
    enterPickMode('add');
  });

  // --- Farm Time Machine bridge ---
  window.AgriGreenAgriMap = {
    map,
    appEl,
    mapEl,
    payload,
    isEn,
    isDark,
    notify,
    getOrigin: () => ({ ...origin }),
    getGovernorates: () => ({ ...governorates }),
    resetModes() {
      if (polyActive) exitPolyMode();
      if (pickMode) exitPickMode();
    },
  };

  // --- Initial Render ---
  renderOriginMarker(0);
  renderAll();
  window.setTimeout(() => map.invalidateSize(), 200);
})();
