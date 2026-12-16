import * as THREE from '../../vendor/three/three.module.js';
import { OrbitControls } from '../../vendor/three/addons/controls/OrbitControls.js';
import { buildTunisianWorld } from './world.js';
import { buildInteractiveZones } from './zones.js';
import { FarmAudio } from './audio.js';

/**
 * Moteur principal de la ferme tunisienne interactive 3D AgriGreen.
 * Strictement compatible CSP 'self' (zéro JS inline, zéro CDN externe).
 */
(() => {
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

  // Modal Auth (avant connexion)
  const authModal = document.getElementById('f3d-auth-modal');
  const authIcon = document.getElementById('f3d-auth-icon');
  const authTitle = document.getElementById('f3d-auth-title');
  const authDesc = document.getElementById('f3d-auth-desc');
  const authBadge = document.getElementById('f3d-auth-badge');
  const authCloseBtns = [...document.querySelectorAll('[data-f3d-close-auth]')];

  const audio = new FarmAudio();

  // --- VÉRIFICATION WEBGL + INITIALISATION RENDERER ---
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({
      antialias: true,
      powerPreference: 'high-performance',
    });
  } catch {
    showWebGLFallback();
    return;
  }

  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setSize(window.innerWidth, window.innerHeight);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.06;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  canvasHost.appendChild(renderer.domElement);

  if (loaderBar) loaderBar.style.width = '35%';

  // --- SCÈNE & CAMÉRA CINÉMATIQUE ---
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(42, window.innerWidth / window.innerHeight, 0.3, 420);

  const HOME_CAM_POS = new THREE.Vector3(1.0, 12.6, 32.5);
  const HOME_CAM_TARGET = new THREE.Vector3(0.5, 2.2, -1.8);
  camera.position.copy(HOME_CAM_POS);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true;
  controls.dampingFactor = 0.065;
  controls.target.copy(HOME_CAM_TARGET);
  controls.minDistance = 12;
  controls.maxDistance = 54;
  controls.minPolarAngle = 0.24;
  controls.maxPolarAngle = Math.PI / 2.22; // Empêche de passer sous le sol
  controls.panSpeed = 0.65;
  controls.rotateSpeed = 0.72;
  controls.update();

  // --- CONSTRUCTION DU MONDE TUNISIEN & DES 9 ZONES INTERACTIVES ---
  const { animatables, setAtmosphere } = buildTunisianWorld(scene, renderer);
  if (loaderBar) loaderBar.style.width = '72%';

  const { zones, clickables, dynamicUpdaters } = buildInteractiveZones(scene, animatables);

  // Ambiance initiale sauvegardée ou Jour méditerranéen
  let currentAtmo = localStorage.getItem('agrigreen_3d_atmo') || 'day';
  if (!['day', 'sunset', 'night'].includes(currentAtmo)) currentAtmo = 'day';
  setAtmosphere(currentAtmo);
  updateAtmoButtons(currentAtmo);

  if (loaderBar) loaderBar.style.width = '100%';

  // --- CRÉATION DES ÉPINGLES HOTSPOTS HTML PROJETÉES EN TEMPS RÉEL ---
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

  // --- GESTION CAMÉRA VOL CINÉMATIQUE ---
  let camFlight = null;
  let navigating = false;

  function flyCameraTo(targetPos, targetLookAt, durationMs = 750, onDone = null) {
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
    flyCameraTo(HOME_CAM_POS, HOME_CAM_TARGET, 820);
  }

  // --- RAYCASTING SOURIS (SURVOL & CLIC DIRECT SUR LES OBJETS 3D) ---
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
    const id = pickZoneAt(e.clientX, e.clientY);
    setHoveredZone(id);
  });

  renderer.domElement.addEventListener('pointerdown', (e) => {
    if (e.button !== 0) return;
    pointerDownPos = { x: e.clientX, y: e.clientY };
    isDraggingCanvas = true;
    camFlight = null; // L'utilisateur reprend la main librement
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

  // --- ACTIVATION D'UNE ZONE 3D (INVITÉ → MODAL CONNEXION / AGRICULTEUR → ZOOM + ROUTE) ---
  function activateZone(zoneId) {
    if (navigating) return;
    const z = zones.get(zoneId);
    const mod = modulesById.get(zoneId);
    if (!z || !mod) return;

    closeMenuDrawer();
    setHoveredZone(null);
    audio.playSelect();

    if (!isLoggedIn) {
      // Avant connexion : vol doux vers l'objet + fenêtre Connexion / Inscription
      const midPos = z.camPos.clone().lerp(HOME_CAM_POS, 0.25);
      flyCameraTo(midPos, z.camTarget, 650, () => {
        openAuthModal(mod);
      });
      return;
    }

    // Agriculteur connecté : zoom cinéma vers l'objet 3D puis ouverture du module MVC
    navigating = true;
    if (toastEl && toastLabel) {
      toastLabel.textContent = `${t.openingModule || 'Ouverture'} : ${mod.title}…`;
      toastEl.hidden = false;
    }
    flyCameraTo(z.camPos, z.camTarget, 760, () => {
      window.location.assign(mod.route);
    });
  }

  function openAuthModal(mod) {
    if (!authModal) return;
    if (authIcon) authIcon.textContent = mod.icon || 'eco';
    if (authTitle) authTitle.textContent = mod.title;
    if (authDesc) authDesc.textContent = mod.description || mod.subtitle;
    if (authBadge) authBadge.textContent = mod.badge;
    authModal.hidden = false;
  }

  function closeAuthModal() {
    if (!authModal || authModal.hidden) return;
    authModal.hidden = true;
    resetCamera();
  }

  authCloseBtns.forEach((btn) => btn.addEventListener('click', closeAuthModal));

  // --- CONTRÔLES HUD (MENU MODULES, AMBIANCE, AUDIO, RESET, INTRO) ---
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
    btn.addEventListener('click', () => {
      const mode = btn.dataset.atmo;
      if (!mode) return;
      currentAtmo = mode;
      localStorage.setItem('agrigreen_3d_atmo', mode);
      setAtmosphere(mode);
      updateAtmoButtons(mode);
      audio.playHover();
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

  // Écran d'accueil rapide (uniquement pour les visiteurs avant connexion, une fois par session)
  const introSeen = sessionStorage.getItem('agrigreen_3d_intro_seen') === '1';
  if (introEl && (!isLoggedIn && !introSeen)) {
    introEl.hidden = false;
  }
  introBtn?.addEventListener('click', () => {
    sessionStorage.setItem('agrigreen_3d_intro_seen', '1');
    if (introEl) introEl.hidden = true;
    // Petit panoramique d'entrée cinématique
    camera.position.set(16, 28, 44);
    flyCameraTo(HOME_CAM_POS, HOME_CAM_TARGET, 1100);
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

  // --- BOUCLE D'ANIMATION 60 FPS + PROJECTION DES HOTSPOTS ---
  const clock = new THREE.Clock();
  const projVec = new THREE.Vector3();

  function animate() {
    requestAnimationFrame(animate);
    const dt = Math.min(clock.getDelta(), 0.05);
    const elapsed = clock.elapsedTime;

    // 1. Vol caméra fluide (ease-out cubique)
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

    // 2. Animation du monde (nuages, oiseaux, oliviers au vent, lucioles)
    for (const cloud of animatables.clouds) {
      cloud.position.x += cloud.userData.speed * dt;
      if (cloud.position.x > 82) cloud.position.x = -82;
    }
    for (const bird of animatables.birds) {
      const ud = bird.userData;
      const ang = elapsed * ud.speed + ud.phase;
      const nx = Math.cos(ang) * ud.radius;
      const nz = Math.sin(ang) * ud.radius;
      bird.position.set(nx, ud.height + Math.sin(elapsed * 1.4 + ud.phase) * 0.7, nz);
      bird.rotation.y = -ang;
      const flap = Math.sin(elapsed * 7.5 + ud.phase) * 0.42;
      ud.leftWing.rotation.z = flap;
      ud.rightWing.rotation.z = -flap;
    }
    for (let i = 0; i < animatables.swayTrees.length; i++) {
      const crown = animatables.swayTrees[i].userData.crown;
      if (crown) {
        crown.rotation.z = Math.sin(elapsed * 1.15 + i * 0.9) * 0.025;
      }
    }
    if (animatables.fireflies) {
      animatables.fireflies.rotation.y = elapsed * 0.03;
      animatables.fireflies.position.y = Math.sin(elapsed * 0.8) * 0.25;
    }

    // 3. Animations des 9 zones (tracteur, moutons, vache, blé, asperseurs, drapeau, forum, agronome)
    for (const fn of dynamicUpdaters) {
      fn(elapsed, dt);
    }

    // 4. Anneaux de survol + projection des hotspots HTML sur la scène 3D
    const width = window.innerWidth;
    const height = window.innerHeight;
    for (const [id, z] of zones) {
      const targetOpacity = z.hovered ? 0.82 : 0.0;
      z.ringMat.opacity += (targetOpacity - z.ringMat.opacity) * Math.min(1, dt * 10);
      if (z.ringMat.opacity > 0.01) {
        z.ring.rotation.z = elapsed * 0.65;
      }

      const pin = pinElements.get(id);
      if (pin) {
        projVec.copy(z.anchor);
        projVec.y += Math.sin(elapsed * 2.2 + z.anchor.x) * 0.08;
        projVec.project(camera);
        const visible = projVec.z < 1 && projVec.x > -1.05 && projVec.x < 1.05 && projVec.y > -1.05 && projVec.y < 1.05;
        if (visible && !navigating) {
          const sx = (projVec.x * 0.5 + 0.5) * width;
          const sy = (-projVec.y * 0.5 + 0.5) * height;
          pin.style.transform = `translate3d(${sx.toFixed(1)}px, ${sy.toFixed(1)}px, 0) translate(-50%, -50%)`;
          pin.style.opacity = '1';
          pin.style.pointerEvents = 'auto';
        } else {
          pin.style.opacity = '0';
          pin.style.pointerEvents = 'none';
        }
      }
    }

    renderer.render(scene, camera);
  }

  // Disparition douce de l'écran de chargement après le premier rendu
  requestAnimationFrame(() => {
    animate();
    if (loaderEl) {
      setTimeout(() => {
        loaderEl.classList.add('is-done');
        setTimeout(() => {
          loaderEl.hidden = true;
        }, 420);
      }, 240);
    }
  });

  // Redimensionnement responsive fluide
  window.addEventListener('resize', () => {
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(window.innerWidth, window.innerHeight);
  });

  function showWebGLFallback() {
    if (loaderEl) loaderEl.hidden = true;
    const fb = document.getElementById('f3d-webgl-fallback');
    if (fb) fb.hidden = false;
  }
})();
