import { isWebGLAvailable, createFarmScene } from './scene.js';
import { createPalette } from './objects.js';
import { createFarmEnvironment } from './environment.js';
import { createAgriculturalZones } from './zones.js';
import { createCameraRig } from './camera.js';
import { createFarmInteractions } from './interactions.js';
import { createModuleDrawer } from './drawer.js';
import { createIrrigationStudio } from './irrigation3d.js';
import { createResidusStudio } from './residus3d.js';
import { createParcellesStudio } from './parcelles3d.js';
import { createDepensesStudio } from './depenses3d.js';
import { createEquipementsStudio } from './equipements3d.js';
import { createConseilsStudio } from './conseils3d.js';
import { createBoutiqueStudio } from './boutique3d.js';
import { createForumStudio } from './forum3d.js';
import { createElevageStudio } from './elevage3d.js';
import { playZoneSound, stopZoneSound } from './sounds.js';
import { t } from './i18n.js';

const rootEl = document.getElementById('ag3d-root');
const stageEl = document.getElementById('ag3d-stage');
const hotspotLayer = document.getElementById('ag3d-hotspots');
const preloaderEl = document.getElementById('ag3d-preloader');
const preloaderBar = document.getElementById('ag3d-progress-bar');
const preloaderPct = document.getElementById('ag3d-progress-pct');
const drawerEl = document.getElementById('ag3d-drawer');
const fallbackEl = document.getElementById('ag2d-fallback');
const toggle2dBtn = document.getElementById('ag3d-mode-2d');
const toggle3dBtn = document.getElementById('ag3d-mode-3d');
const irrPanelEl = document.getElementById('ag3d-irr-panel');
const resPanelEl = document.getElementById('ag3d-res-panel');
const parPanelEl = document.getElementById('ag3d-par-panel');
const depPanelEl = document.getElementById('ag3d-dep-panel');
const eqpPanelEl = document.getElementById('ag3d-eqp-panel');
const conPanelEl = document.getElementById('ag3d-con-panel');
const btqPanelEl = document.getElementById('ag3d-btq-panel');
const frmPanelEl = document.getElementById('ag3d-frm-panel');
const elvPanelEl = document.getElementById('ag3d-elv-panel');
const resetCamBtn = document.getElementById('ag3d-reset-cam');
const zoneNavBtns = document.querySelectorAll('[data-ag3d-zone]');

if (rootEl && stageEl && fallbackEl) {
  const params = new URLSearchParams(window.location.search);
  const modeParam = params.get('mode');
  const login2D = rootEl.getAttribute('data-login-2d') === '1' || rootEl.dataset.login2d === '1';
  if (login2D || modeParam === '2d') {
    localStorage.setItem('agrigreen_view_mode', '2d');
  }
  if (modeParam && window.history?.replaceState) {
    params.delete('mode');
    const qs = params.toString();
    window.history.replaceState(null, '', `${window.location.pathname}${qs ? `?${qs}` : ''}${window.location.hash}`);
  }
  const want3D = modeParam === '3d' || (modeParam !== '2d' && !login2D && localStorage.getItem('agrigreen_view_mode') === '3d');
  let farmState = null;
  let engine = null;
  let initializing = false;
  let animFrameId = null;

  function setProgress(pct) {
    if (preloaderBar) preloaderBar.style.width = `${pct}%`;
    if (preloaderPct) preloaderPct.textContent = `${pct}%`;
  }

  function hidePreloader() {
    if (!preloaderEl) return;
    preloaderEl.classList.add('is-done');
    setTimeout(() => {
      preloaderEl.hidden = true;
    }, 450);
  }

  function show2DMode(reason = '') {
    stopZoneSound();
    if (reason === 'user') localStorage.setItem('agrigreen_view_mode', '2d');
    rootEl.hidden = true;
    fallbackEl.hidden = false;
    document.body.classList.remove('ag3d-active');
    if (toggle3dBtn) {
      toggle3dBtn.hidden = !isWebGLAvailable() || reason === 'webgl-unavailable';
    }
    if (reason && preloaderEl) {
      preloaderEl.hidden = true;
    }
    if (animFrameId) {
      cancelAnimationFrame(animFrameId);
      animFrameId = null;
    }
  }

  async function fetchFarmData() {
    try {
      const res = await fetch('index.php?page=agriculteur&format=json', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      if (!res.ok) return null;
      return await res.json();
    } catch {
      return null;
    }
  }

  async function init3D() {
    if (initializing) return;
    if (!isWebGLAvailable()) {
      show2DMode('webgl-unavailable');
      if (typeof window.agToast === 'function') {
        window.agToast(t('WebGL est désactivé dans votre navigateur.', 'WebGL is disabled in your browser.'), 'error');
      }
      return;
    }

    localStorage.setItem('agrigreen_view_mode', '3d');
    fallbackEl.hidden = true;
    rootEl.hidden = false;
    document.body.classList.add('ag3d-active');
    window.scrollTo({ top: 0, behavior: 'auto' });

    if (engine) {
      engine.resume();
      requestAnimationFrame(() => engine?.resume());
      return;
    }

    initializing = true;
    try {
      if (preloaderEl) {
        preloaderEl.hidden = false;
        preloaderEl.classList.remove('is-done');
      }
      setProgress(20);
      const farmScene = createFarmScene(stageEl);
    farmScene.bindLight(document.getElementById('ag3d-light'));
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const palette = createPalette();
    setProgress(45);
    const environment = createFarmEnvironment(farmScene.scene, palette);
    const zoneSystem = createAgriculturalZones(farmScene.scene, palette);
    const cameraRig = createCameraRig(farmScene.camera, farmScene.renderer.domElement);
    setProgress(70);

    let interactions = null;
    async function refreshFarmData() {
      const fresh = await fetchFarmData();
      if (fresh) {
        farmState = fresh;
        zoneSystem.updateFromData(fresh);
        interactions?.updateHotspotMetrics(fresh);
        drawer.updateData(fresh);
      }
    }
    const drawer = createModuleDrawer({
      drawerEl,
      onClose: () => {
        stopZoneSound();
        interactions?.clearSelection();
        if (resetCamBtn) resetCamBtn.hidden = true;
      },
      onDataMutated: refreshFarmData,
    });

    // Ateliers 3D : toutes les actions se font depuis les modèles Irrigation et Résidus.
    const studio = createIrrigationStudio({
      rootEl,
      panelEl: irrPanelEl,
      onDataMutated: refreshFarmData,
      onGoToZone: (zoneId) => interactions?.selectZone(zoneId),
    });
    const resStudio = createResidusStudio({
      rootEl,
      panelEl: resPanelEl,
      onDataMutated: refreshFarmData,
    });
    const parStudio = createParcellesStudio({
      rootEl,
      panelEl: parPanelEl,
      onDataMutated: refreshFarmData,
    });
    const depStudio = createDepensesStudio({
      rootEl,
      panelEl: depPanelEl,
      onDataMutated: refreshFarmData,
    });
    const eqpStudio = createEquipementsStudio({
      rootEl,
      panelEl: eqpPanelEl,
      onDataMutated: refreshFarmData,
    });
    const conStudio = createConseilsStudio({
      rootEl,
      panelEl: conPanelEl,
      onDataMutated: refreshFarmData,
    });
    const btqStudio = createBoutiqueStudio({
      rootEl,
      panelEl: btqPanelEl,
      onDataMutated: refreshFarmData,
    });
    const frmStudio = createForumStudio({
      rootEl,
      panelEl: frmPanelEl,
      onDataMutated: refreshFarmData,
    });
    const elvStudio = createElevageStudio({
      rootEl,
      panelEl: elvPanelEl,
      onDataMutated: refreshFarmData,
    });
    const allStudios = [studio, resStudio, parStudio, depStudio, eqpStudio, conStudio, btqStudio, frmStudio, elvStudio];
    const studioByZone = {
      parcelles: parStudio,
      irrigation: studio,
      residus: resStudio,
      depenses: depStudio,
      equipements: eqpStudio,
      conseils: conStudio,
      boutique: btqStudio,
      forum: frmStudio,
      elevage: elvStudio,
    };

    interactions = createFarmInteractions({
      camera: farmScene.camera,
      domElement: farmScene.renderer.domElement,
      zones: zoneSystem.zones,
      hotspotLayer,
      cameraRig,
      onSelectZone: (zone) => {
        playZoneSound(zone.id);
        if (resetCamBtn) resetCamBtn.hidden = false;
        const targetStudio = studioByZone[zone.id] || null;
        allStudios.forEach((s) => {
          if (s !== targetStudio) s.leave();
        });
        if (targetStudio) {
          if (drawer.isOpen()) drawer.close();
          targetStudio.enter(zone);
        } else {
          drawer.open(zone, farmState);
        }
      },
      onEscape: () => {
        const activeStudio = allStudios.find((s) => s.isPanelOpen())
          || allStudios.find((s) => s.isActive())
          || null;
        if (activeStudio) {
          if (activeStudio.isPanelOpen()) {
            activeStudio.closePanel();
          } else {
            activeStudio.leave();
            stopZoneSound();
            interactions.clearSelection();
            if (resetCamBtn) resetCamBtn.hidden = true;
          }
        } else if (drawer.isOpen()) {
          drawer.close();
        } else {
          interactions.clearSelection();
        }
      },
    });

    zoneNavBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const zid = btn.getAttribute('data-ag3d-zone');
        if (zid) interactions.selectZone(zid);
      });
    });

    if (resetCamBtn) {
      resetCamBtn.addEventListener('click', () => {
        allStudios.forEach((s) => s.leave());
        if (drawer.isOpen()) {
          drawer.close();
        } else {
          stopZoneSound();
          interactions.clearSelection();
          if (resetCamBtn) resetCamBtn.hidden = true;
        }
      });
    }

    farmState = await fetchFarmData();
    if (farmState) {
      zoneSystem.updateFromData(farmState);
      interactions.updateHotspotMetrics(farmState);
    }
    if (!farmState) hotspotLayer.querySelectorAll('[data-hotspot-metric]').forEach(el=>el.textContent=t('Données indisponibles', 'Data unavailable'));
    setProgress(100);
    hidePreloader();

    const header = document.getElementById('ws-header');
    const layout = new ResizeObserver(()=>{
      if (header) rootEl.style.setProperty('--farm-header', header.offsetHeight+'px');
      if (!rootEl.hidden) farmScene.resize();
    });
    if (header) layout.observe(header);
    layout.observe(rootEl);

    let lastTime = performance.now();
    let elapsed = 0;

    function tick(now) {
      if (rootEl.hidden || document.hidden) {
        animFrameId = null;
        return;
      }
      const dt = Math.min(0.05, (now - lastTime) / 1000);
      lastTime = now;
      elapsed += dt;

      cameraRig.update(dt);
      const duskFactor = farmScene.updateAtmosphere ? farmScene.updateAtmosphere(dt) : 0;
      if (!reduced.matches) {
        environment.update(elapsed, duskFactor);
        zoneSystem.animate(elapsed, interactions.getHoveredZoneId());
      }
      farmScene.camera.updateMatrixWorld();
      interactions.updateHotspotPositions();
      allStudios.forEach((s) => s.updatePositions(farmScene.camera));
      farmScene.checkPerformance(now);
      farmScene.renderer.render(farmScene.scene, farmScene.camera);

      animFrameId = requestAnimationFrame(tick);
    }

    function resume() {
      if (!animFrameId && !rootEl.hidden && !document.hidden) {
        lastTime = performance.now();
        farmScene.resize();
        animFrameId = requestAnimationFrame(tick);
      }
    }

    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) resume();
    });

    engine = {
      resume,
      leaveAll: () => {
        allStudios.forEach((s) => s.leave());
        if (drawer.isOpen()) drawer.close();
        interactions?.clearSelection();
        if (resetCamBtn) resetCamBtn.hidden = true;
      },
      dispose: () => {
        if (animFrameId) cancelAnimationFrame(animFrameId);
        layout.disconnect();
        interactions.destroy();
        cameraRig.destroy();
        farmScene.dispose();
      },
    };

    resume();
    requestAnimationFrame(() => farmScene.resize());
    } finally {
      initializing = false;
    }
  }

  function start() {
    init3D().catch((error) => {
      console.error('AgriGreen 3D error:', error);
      show2DMode('user');
      if (typeof window.agToast === 'function') {
        window.agToast(
          t('Impossible de lancer la vue 3D (WebGL) : ', 'Unable to launch 3D view (WebGL): ') + (error?.message || 'error'),
          'error'
        );
      }
    });
  }

  if (toggle2dBtn) {
    toggle2dBtn.addEventListener('click', () => {
      engine?.leaveAll?.();
      show2DMode('user');
    });
  }
  document.addEventListener('click', (e) => {
    if (e.target && e.target.closest && e.target.closest('#ag3d-mode-3d')) {
      e.preventDefault();
      start();
    }
  });

  if (!want3D || !isWebGLAvailable()) {
    show2DMode(want3D ? 'webgl-unavailable' : 'user');
  } else {
    start();
  }
}
