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
const toggle3dBtn = document.getElementById('ag3d-mode-3d');
const irrPanelEl = document.getElementById('ag3d-irr-panel');
const resPanelEl = document.getElementById('ag3d-res-panel');
const parPanelEl = document.getElementById('ag3d-par-panel');
const depPanelEl = document.getElementById('ag3d-dep-panel');
const eqpPanelEl = document.getElementById('ag3d-eqp-panel');
const conPanelEl = document.getElementById('ag3d-con-panel');
const resetCamBtn = document.getElementById('ag3d-reset-cam');
const zoneNavBtns = document.querySelectorAll('[data-ag3d-zone]');

if (rootEl && stageEl && fallbackEl) {
  const params = new URLSearchParams(window.location.search);
  const modeParam = params.get('mode');
  const login2D = rootEl.dataset.login2d === '1';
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
    if (!isWebGLAvailable()) {
      show2DMode('webgl-unavailable');
      return;
    }

    fallbackEl.hidden = true;
    rootEl.hidden = false;
    document.body.classList.add('ag3d-active');

    if (engine) {
      engine.resume();
      return;
    }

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

    interactions = createFarmInteractions({
      camera: farmScene.camera,
      domElement: farmScene.renderer.domElement,
      zones: zoneSystem.zones,
      hotspotLayer,
      cameraRig,
      onSelectZone: (zone) => {
        playZoneSound(zone.id);
        if (resetCamBtn) resetCamBtn.hidden = false;
        if (zone.id === 'parcelles') {
          studio.leave();
          resStudio.leave();
          depStudio.leave();
          eqpStudio.leave();
          conStudio.leave();
          parStudio.enter(zone);
        } else if (zone.id === 'irrigation') {
          parStudio.leave();
          resStudio.leave();
          depStudio.leave();
          eqpStudio.leave();
          conStudio.leave();
          studio.enter(zone);
        } else if (zone.id === 'residus') {
          studio.leave();
          parStudio.leave();
          depStudio.leave();
          eqpStudio.leave();
          conStudio.leave();
          resStudio.enter(zone);
        } else if (zone.id === 'depenses') {
          studio.leave();
          parStudio.leave();
          resStudio.leave();
          eqpStudio.leave();
          conStudio.leave();
          depStudio.enter(zone);
        } else if (zone.id === 'equipements') {
          studio.leave();
          parStudio.leave();
          resStudio.leave();
          depStudio.leave();
          conStudio.leave();
          eqpStudio.enter(zone);
        } else if (zone.id === 'conseils') {
          studio.leave();
          parStudio.leave();
          resStudio.leave();
          depStudio.leave();
          eqpStudio.leave();
          conStudio.enter(zone);
        } else {
          studio.leave();
          resStudio.leave();
          parStudio.leave();
          depStudio.leave();
          eqpStudio.leave();
          conStudio.leave();
          drawer.open(zone, farmState);
        }
      },
      onEscape: () => {
        const activeStudio = parStudio.isPanelOpen() ? parStudio
          : (studio.isPanelOpen() ? studio
            : (resStudio.isPanelOpen() ? resStudio
              : (depStudio.isPanelOpen() ? depStudio
                : (eqpStudio.isPanelOpen() ? eqpStudio
                  : (conStudio.isPanelOpen() ? conStudio
                  : (parStudio.isActive() ? parStudio
                    : (studio.isActive() ? studio : (resStudio.isActive() ? resStudio : (depStudio.isActive() ? depStudio : (eqpStudio.isActive() ? eqpStudio : (conStudio.isActive() ? conStudio : null)))))))))));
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
        studio.leave();
        resStudio.leave();
        parStudio.leave();
        depStudio.leave();
        eqpStudio.leave();
        conStudio.leave();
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
      studio.updatePositions(farmScene.camera);
      resStudio.updatePositions(farmScene.camera);
      parStudio.updatePositions(farmScene.camera);
      depStudio.updatePositions(farmScene.camera);
      eqpStudio.updatePositions(farmScene.camera);
      conStudio.updatePositions(farmScene.camera);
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

    engine = { resume, dispose: () => {
      if (animFrameId) cancelAnimationFrame(animFrameId);
      layout.disconnect();
      interactions.destroy();
      cameraRig.destroy();
      farmScene.dispose();
    } };

    resume();
  }

  function start() {
    init3D().catch(error=>{
      console.error(error);
      show2DMode('webgl-unavailable');
    });
  }

  if (toggle3dBtn) {
    toggle3dBtn.addEventListener('click', start);
  }

  if (!want3D || !isWebGLAvailable()) {
    show2DMode(want3D ? 'webgl-unavailable' : 'user');
  } else {
    start();
  }
}
