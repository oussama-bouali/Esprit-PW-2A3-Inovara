import * as THREE from '../../vendor/three/three.module.js';
import { OrbitControls } from '../../vendor/three/addons/controls/OrbitControls.js';
import { EffectComposer } from '../../vendor/three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from '../../vendor/three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from '../../vendor/three/addons/postprocessing/UnrealBloomPass.js';
import { SMAAPass } from '../../vendor/three/addons/postprocessing/SMAAPass.js';
import { OutputPass } from '../../vendor/three/addons/postprocessing/OutputPass.js';

import { AssetRegistry } from './assets.js';
import { buildRealisticWorld } from './world.js';
import { buildRealisticZones } from './zones.js';
import { FarmAudio } from './audio.js';

/**
 * Moteur principal photoréaliste de la ferme tunisienne 3D AgriGreen :
 * - Vrais modèles 3D (.glb + Poly Haven .gltf photoscannés)
 * - Ciel & éclairage HDRI réel (.hdr) + textures PBR 1K (Diffuse, NormalGL, AO/Roughness)
 * - Post-processing cinématique (EffectComposer + UnrealBloomPass + SMAAPass + OutputPass)
 * - 100 % compatible CSP strict 'self' et architecture MVC AgriGreen.
 */
(async () => {
  'use strict';

  const appEl = document.getElementById('farm3d-app');
  const canvasHost = document.getElementById('farm3d-canvas-host');
  if (!appEl || !canvasHost) return;

  let payload = null;
  try {
    payload = JSON.parse(appEl.dataset.farm3d || '{}');
  } catch {
    return;
  }

  const modulesById = new Map((payload.modules || []).map((m) => [m.id, m]));
  const isLoggedIn = Boolean(payload.user?.loggedIn);
  const t = payload.i18n || {};

  // --- RÉFÉRENCES HUD ---
  const loaderEl = document.getElementById('f3d-loader');
  const loaderBar = document.getElementById('f3d-loader-bar');
  const introEl = document.getElementById('f3d-intro');
  const introBtn = document.getElementById('f3d-intro-start');
  const tooltipEl = document.getElementById('f3d-tooltip');
  const tooltipTitle = document.getElementById('f3d-tooltip-title');
  const tooltipBadge = document.getElementById('f3d-tooltip-badge');
  const tooltipSub = document.getElementById('f3d-tooltip-sub');
  const captionEl = document.getElementById('f3d-caption');
  const pinsLayer = document.getElementById('f3d-pins');
  const toastEl = document.getElementById('f3d-opening-toast');
  const toastLabel = document.getElementById('f3d-opening-label');
  const menuBtn = document.getElementById('f3d-menu-btn');
  const menuDrawer = document.getElementById('f3d-menu-drawer');
  const soundBtn = document.getElementById('f3d-sound-btn');
  const resetBtn = document.getElementById('f3d-reset-btn');
  const atmoBtns = [...document.querySelectorAll('[data-atmo]')];

  const authModal = document.getElementById('f3d-auth-modal');
  const authIcon = document.getElementById('f3d-auth-icon');
  const authTitle = document.getElementById('f3d-auth-title');
  const authDesc = document.getElementById('f3d-auth-desc');
  const authBadge = document.getElementById('f3d-auth-badge');
  const authCloseBtns = [...document.querySelectorAll('[data-f3d-close-auth]')];

  const audio = new FarmAudio();

  // --- INITIALISATION RENDERER WEBGL HAUTE FIDÉLITÉ ---
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({
      antialias: true,
      powerPreference: 'high-performance',
    });
  } catch {
    if (loaderEl) loaderEl.hidden = true;
    const fb = document.getElementById('f3d-webgl-fallback');
    if (fb) fb.hidden = false;
    return;
  }

  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  renderer.setPixelRatio(dpr);
  renderer.setSize(window.innerWidth, window.innerHeight);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.04;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  canvasHost.appendChild(renderer.domElement);

  // --- SCÈNE, CAMÉRA CINÉMATIQUE ADAPTATIVE & ORBITCONTROLS ---
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(46, window.innerWidth / window.innerHeight, 0.3, 450);

  function computeHomeCameraPos() {
    const aspect = window.innerWidth / Math.max(1, window.innerHeight);
    // Cadrage adaptatif garantissant que les 9 zones tiennent dès l'ouverture (16:9 comme écrans divisés)
    const pullBack = aspect < 1.55 ? (1.55 - aspect) * 23.0 : 2.2;
    return new THREE.Vector3(0.6, 11.2 + pullBack * 0.34, 28.6 + pullBack);
  }

  const HOME_CAM_POS = computeHomeCameraPos();
  const HOME_CAM_TARGET = new THREE.Vector3(0.4, 1.8, -1.6);
  camera.position.copy(HOME_CAM_POS);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true;
  controls.dampingFactor = 0.065;
  controls.target.copy(HOME_CAM_TARGET);
  controls.minDistance = 8.5;
  controls.maxDistance = 46;
  controls.minPolarAngle = 0.22;
  controls.maxPolarAngle = Math.PI / 2.16;
  controls.panSpeed = 0.65;
  controls.rotateSpeed = 0.7;
  controls.update();

  // --- PIPELINE POST-PROCESSING CINÉMATIQUE (BLOOM + SMAA + OUTPUT) ---
  const composer = new EffectComposer(renderer);
  composer.setPixelRatio(dpr);
  composer.setSize(window.innerWidth, window.innerHeight);

  const renderPass = new RenderPass(scene, camera);
  composer.addPass(renderPass);

  const bloomPass = new UnrealBloomPass(
    new THREE.Vector2(window.innerWidth, window.innerHeight),
    0.15, // strength doux le jour
    0.45, // radius
    0.88  // threshold élevé pour ne sublimer que le soleil, l'eau et les lanternes
  );
  composer.addPass(bloomPass);

  const smaaPass = new SMAAPass(window.innerWidth * dpr, window.innerHeight * dpr);
  composer.addPass(smaaPass);

  const outputPass = new OutputPass();
  composer.addPass(outputPass);

  // --- CHARGEMENT PROGRESSIF DES ASSETS PHOTORÉALISTES ---
  const registry = new AssetRegistry(renderer, (ratio) => {
    if (loaderBar) {
      loaderBar.style.width = `${Math.round(10 + ratio * 90)}%`;
    }
  });
  registry.totalCount = 62;

  const worldCtx = await buildRealisticWorld(scene, renderer, registry);
  const { zones, clickables, dynamicUpdaters } = await buildRealisticZones(scene, registry, worldCtx);

  let currentAtmo = localStorage.getItem('agrigreen_3d_atmo') || 'day';
  if (!['day', 'sunset', 'night'].includes(currentAtmo)) currentAtmo = 'day';

  async function applyAtmosphere(mode) {
    await worldCtx.setAtmosphere(mode);
    bloomPass.strength = mode === 'night' ? 0.36 : (mode === 'sunset' ? 0.24 : 0.14);
    bloomPass.threshold = mode === 'night' ? 0.65 : 0.88;
  }

  await applyAtmosphere(currentAtmo);
  updateAtmoButtons(currentAtmo);
  if (loaderBar) loaderBar.style.width = '100%';

  // --- ÉPINGLES HOTSPOTS PROJETÉES EN TEMPS RÉEL ---
  const pinElements = new Map();
  if (pinsLayer) {
    for (const [id] of zones) {
      const mod = modulesById.get(id);
      if (!mod) continue;

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'f3d-pin' + (mod.alertCount > 0 ? ' has-alert' : '');
      btn.dataset.zone = id;
      btn.setAttribute('aria-label', `${mod.title} — ${mod.badge}`);

      const dot = document.createElement('span');
      dot.className = 'f3d-pin-dot';
      const icon = document.createElement('span');
      icon.className = 'material-symbols-outlined f3d-pin-ico';
      icon.textContent = mod.icon || 'eco';
      dot.appendChild(icon);

      const pill = document.createElement('span');
      pill.className = 'f3d-pin-pill';
      const titleSpan = document.createElement('strong');
      titleSpan.textContent = mod.title;
      const badgeSpan = document.createElement('small');
      badgeSpan.textContent = mod.badge;
      pill.append(titleSpan, badgeSpan);

      btn.append(dot, pill);

      if (mod.alertCount > 0) {
        const alertBadge = document.createElement('span');
        alertBadge.className = 'f3d-pin-alert';
        alertBadge.textContent = String(mod.alertCount);
        btn.appendChild(alertBadge);
      }

      btn.addEventListener('mouseenter', () => setHoveredZone(id));
      btn.addEventListener('mouseleave', () => {
        if (hoveredZoneId === id) setHoveredZone(null);
      });
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        activateZone(id);
      });

      pinsLayer.appendChild(btn);
      pinElements.set(id, btn);
    }
  }

  // --- VOL CAMÉRA CINÉMATIQUE ---
  let camFlight = null;
  let navigating = false;

  function flyCameraTo(targetPos, targetLookAt, durationMs = 760, onDone = null) {
    camFlight = {
      startTime: performance.now(),
      duration: durationMs,
      fromPos: camera.position.clone(),
      toPos: targetPos.clone(),
      fromTarget: controls.target.clone(),
      toTarget: targetLookAt.clone(),
      onDone,
    };
  }

  function resetCamera() {
    flyCameraTo(HOME_CAM_POS, HOME_CAM_TARGET, 850);
  }

  // --- RAYCASTING SOURIS SUR LES VRAIS MODÈLES 3D ---
  const raycaster = new THREE.Raycaster();
  const pointer = new THREE.Vector2(-10, -10);
  let hoveredZoneId = null;
  let pointerDownPos = { x: 0, y: 0 };
  let isDraggingCanvas = false;

  function setHoveredZone(zoneId) {
    if (hoveredZoneId === zoneId) return;
    hoveredZoneId = zoneId;

    for (const [id, z] of zones) {
      z.hovered = id === zoneId;
      const pin = pinElements.get(id);
      if (pin) pin.classList.toggle('is-hovered', z.hovered);
    }

    renderer.domElement.style.cursor = zoneId ? 'pointer' : 'grab';

    if (zoneId) {
      const mod = modulesById.get(zoneId);
      audio.playHover();
      if (mod && tooltipEl) {
        if (tooltipTitle) tooltipTitle.textContent = mod.title;
        if (tooltipBadge) tooltipBadge.textContent = mod.badge;
        if (tooltipSub) tooltipSub.textContent = mod.subtitle;
        tooltipEl.hidden = false;
      }
      if (mod && captionEl) {
        captionEl.textContent = `${mod.title} · ${mod.badge}`;
      }
    } else {
      if (tooltipEl) tooltipEl.hidden = true;
      if (captionEl) captionEl.textContent = t.hintIdle || '';
    }
  }

  function pickZoneAt(clientX, clientY) {
    const rect = renderer.domElement.getBoundingClientRect();
    pointer.x = ((clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(pointer, camera);
    const hits = raycaster.intersectObjects(clickables, true);
    for (const h of hits) {
      let cur = h.object;
      while (cur) {
        if (cur.userData && cur.userData.zoneId) return cur.userData.zoneId;
        cur = cur.parent;
      }
    }
    return null;
  }

  renderer.domElement.addEventListener('pointermove', (e) => {
    if (navigating) return;
    if (tooltipEl) {
      const tx = Math.min(window.innerWidth - 260, e.clientX + 18);
      const ty = Math.max(70, e.clientY - 22);
      tooltipEl.style.transform = `translate3d(${tx}px, ${ty}px, 0)`;
    }
    if (isDraggingCanvas) {
      setHoveredZone(null);
      return;
    }
    setHoveredZone(pickZoneAt(e.clientX, e.clientY));
  });

  renderer.domElement.addEventListener('pointerdown', (e) => {
    if (e.button !== 0) return;
    pointerDownPos = { x: e.clientX, y: e.clientY };
    isDraggingCanvas = true;
    camFlight = null;
    renderer.domElement.style.cursor = 'grabbing';
  });

  window.addEventListener('pointerup', (e) => {
    if (!isDraggingCanvas) return;
    isDraggingCanvas = false;
    renderer.domElement.style.cursor = hoveredZoneId ? 'pointer' : 'grab';

    const dist = Math.hypot(e.clientX - pointerDownPos.x, e.clientY - pointerDownPos.y);
    if (dist < 6 && !navigating && e.target === renderer.domElement) {
      const id = pickZoneAt(e.clientX, e.clientY);
      if (id) activateZone(id);
    }
  });

  // --- ACTIVATION D'UNE ZONE 3D ---
  function activateZone(zoneId) {
    if (navigating) return;
    const z = zones.get(zoneId);
    const mod = modulesById.get(zoneId);
    if (!z || !mod) return;

    closeMenuDrawer();
    setHoveredZone(null);
    audio.playSelect();

    if (!isLoggedIn) {
      const midPos = z.camPos.clone().lerp(HOME_CAM_POS, 0.24);
      flyCameraTo(midPos, z.camTarget, 680, () => {
        if (authModal) {
          if (authIcon) authIcon.textContent = mod.icon || 'eco';
          if (authTitle) authTitle.textContent = mod.title;
          if (authDesc) authDesc.textContent = mod.description || mod.subtitle;
          if (authBadge) authBadge.textContent = mod.badge;
          authModal.hidden = false;
        }
      });
      return;
    }

    navigating = true;
    if (toastEl && toastLabel) {
      toastLabel.textContent = `${t.openingModule || 'Ouverture'} : ${mod.title}…`;
      toastEl.hidden = false;
    }
    flyCameraTo(z.camPos, z.camTarget, 780, () => {
      window.location.assign(mod.route);
    });
  }

  function closeAuthModal() {
    if (!authModal || authModal.hidden) return;
    authModal.hidden = true;
    resetCamera();
  }
  authCloseBtns.forEach((btn) => btn.addEventListener('click', closeAuthModal));

  // --- CONTRÔLES HUD ---
  function closeMenuDrawer() {
    if (!menuDrawer) return;
    menuDrawer.hidden = true;
    menuBtn?.setAttribute('aria-expanded', 'false');
  }

  menuBtn?.addEventListener('click', (e) => {
    e.stopPropagation();
    if (!menuDrawer) return;
    const willOpen = menuDrawer.hidden;
    menuDrawer.hidden = !willOpen;
    menuBtn.setAttribute('aria-expanded', String(willOpen));
  });

  document.addEventListener('click', (e) => {
    if (menuDrawer && !menuDrawer.hidden && !menuDrawer.contains(e.target) && e.target !== menuBtn) {
      closeMenuDrawer();
    }
  });

  document.querySelectorAll('[data-f3d-jump]').forEach((item) => {
    item.addEventListener('click', () => {
      const id = item.getAttribute('data-f3d-jump');
      if (id) activateZone(id);
    });
  });

  function updateAtmoButtons(mode) {
    atmoBtns.forEach((b) => {
      const active = b.dataset.atmo === mode;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-pressed', String(active));
    });
  }

  atmoBtns.forEach((btn) => {
    btn.addEventListener('click', async () => {
      const mode = btn.dataset.atmo;
      if (!mode) return;
      currentAtmo = mode;
      localStorage.setItem('agrigreen_3d_atmo', mode);
      updateAtmoButtons(mode);
      audio.playHover();
      await applyAtmosphere(mode);
    });
  });

  soundBtn?.addEventListener('click', () => {
    const on = audio.toggle();
    soundBtn.classList.toggle('is-active', on);
    soundBtn.setAttribute('aria-pressed', String(on));
    const ico = soundBtn.querySelector('.material-symbols-outlined');
    if (ico) ico.textContent = on ? 'volume_up' : 'volume_off';
    soundBtn.title = on ? (t.soundOn || 'Son actif') : (t.soundOff || 'Son coupé');
  });

  resetBtn?.addEventListener('click', () => {
    audio.playHover();
    resetCamera();
  });

  const introSeen = sessionStorage.getItem('agrigreen_3d_intro_seen') === '1';
  if (introEl && (!isLoggedIn && !introSeen)) {
    introEl.hidden = false;
  }
  introBtn?.addEventListener('click', () => {
    sessionStorage.setItem('agrigreen_3d_intro_seen', '1');
    if (introEl) introEl.hidden = true;
    camera.position.set(14, 15, 34);
    flyCameraTo(HOME_CAM_POS, HOME_CAM_TARGET, 1150);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAuthModal();
      closeMenuDrawer();
      if (introEl && !introEl.hidden) {
        sessionStorage.setItem('agrigreen_3d_intro_seen', '1');
        introEl.hidden = true;
      }
    }
  });

  // --- BOUCLE DE RENDU PHOTORÉALISTE ---
  const clock = new THREE.Clock();
  const projVec = new THREE.Vector3();

  function animate() {
    requestAnimationFrame(animate);
    const dt = Math.min(clock.getDelta(), 0.05);
    const elapsed = clock.elapsedTime;

    if (camFlight) {
      const progress = Math.min(1, (performance.now() - camFlight.startTime) / camFlight.duration);
      const ease = 1 - Math.pow(1 - progress, 3);
      camera.position.lerpVectors(camFlight.fromPos, camFlight.toPos, ease);
      controls.target.lerpVectors(camFlight.fromTarget, camFlight.toTarget, ease);
      if (progress >= 1) {
        const done = camFlight.onDone;
        camFlight = null;
        if (done) done();
      }
    }

    controls.update();
    worldCtx.updateWorld(elapsed, dt);

    for (const fn of dynamicUpdaters) {
      fn(elapsed, dt);
    }

    const width = window.innerWidth;
    const height = window.innerHeight;
    for (const [id, z] of zones) {
      const targetOpacity = z.hovered ? 0.85 : 0.0;
      z.ringMat.opacity += (targetOpacity - z.ringMat.opacity) * Math.min(1, dt * 10);
      if (z.ringMat.opacity > 0.01) z.ring.rotation.z = elapsed * 0.65;

      const pin = pinElements.get(id);
      if (pin) {
        projVec.copy(z.anchor);
        projVec.y += Math.sin(elapsed * 2.0 + z.anchor.x) * 0.06;
        projVec.project(camera);
        const visible =
          projVec.z < 1 &&
          projVec.x > -1.05 &&
          projVec.x < 1.05 &&
          projVec.y > -1.05 &&
          projVec.y < 1.05;
        if (visible && !navigating) {
          const sx = Math.max(64, Math.min(width - 64, (projVec.x * 0.5 + 0.5) * width));
          const sy = Math.max(76, Math.min(height - 64, (-projVec.y * 0.5 + 0.5) * height));
          pin.style.transform = `translate3d(${sx.toFixed(1)}px, ${sy.toFixed(1)}px, 0) translate(-50%, -50%)`;
          pin.style.opacity = '1';
          pin.style.pointerEvents = 'auto';
        } else {
          pin.style.opacity = '0';
          pin.style.pointerEvents = 'none';
        }
      }
    }

    composer.render();
  }

  animate();
  if (loaderEl) {
    setTimeout(() => {
      loaderEl.classList.add('is-done');
      setTimeout(() => {
        loaderEl.hidden = true;
      }, 420);
    }, 180);
  }

  window.addEventListener('resize', () => {
    const w = window.innerWidth;
    const h = window.innerHeight;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    HOME_CAM_POS.copy(computeHomeCameraPos());
    renderer.setSize(w, h);
    composer.setSize(w, h);
    bloomPass.setSize(w, h);
  });
})();
