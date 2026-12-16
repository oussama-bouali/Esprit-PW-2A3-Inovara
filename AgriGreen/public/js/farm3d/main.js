import * as THREE from '../../vendor/three/three.module.js';
import { RGBELoader } from '../../vendor/three/addons/loaders/RGBELoader.js';
import { FarmAudio } from './audio.js';

/**
 * AgriGreen 3D — Expérience Spatiale Photoréaliste à Hauteur d’Yeux (Three.js + Shader 3D Parallax).
 * - 9 scènes photoréalistes tunisiennes disposées en anneau 3D incurvé à hauteur d’yeux
 * - Shader GLSL de parallaxe de profondeur 3D en temps réel au mouvement de la souris
 * - Reflets au sol, ciel HDRI réel (Jour / Coucher / Nuit), particules 3D dorées / lucioles
 * - Glisser-déposer fluide, molette, flèches, clic direct sur les scènes voisines & zoom 3D cinéma
 * - 100 % compatible CSP strict 'self' et architecture MVC AgriGreen.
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

  const modules = Array.isArray(payload.modules) ? payload.modules : [];
  if (!modules.length) return;

  const isLoggedIn = Boolean(payload.user?.loggedIn);
  const t = payload.i18n || {};
  const audio = new FarmAudio();

  // --- RÉFÉRENCES HUD ---
  const loaderEl = document.getElementById('f3d-loader');
  const loaderBar = document.getElementById('f3d-loader-bar');
  const introEl = document.getElementById('f3d-intro');
  const introBtn = document.getElementById('f3d-intro-start');
  const pinsLayer = document.getElementById('f3d-pins');
  const toastEl = document.getElementById('f3d-opening-toast');
  const toastLabel = document.getElementById('f3d-opening-label');
  const menuBtn = document.getElementById('f3d-menu-btn');
  const menuDrawer = document.getElementById('f3d-menu-drawer');
  const soundBtn = document.getElementById('f3d-sound-btn');
  const resetBtn = document.getElementById('f3d-reset-btn');
  const atmoBtns = [...document.querySelectorAll('[data-atmo]')];
  const prevBtn = document.getElementById('f3d-prev-btn');
  const nextBtn = document.getElementById('f3d-next-btn');
  const dockBtns = [...document.querySelectorAll('[data-f3d-dock]')];

  // Fiche active bas-gauche / info scène
  const stageBadge = document.getElementById('f3d-stage-badge');
  const stageTitle = document.getElementById('f3d-stage-title');
  const stageSub = document.getElementById('f3d-stage-sub');
  const stageEnterBtn = document.getElementById('f3d-stage-enter');

  // Modal Auth (avant connexion)
  const authModal = document.getElementById('f3d-auth-modal');
  const authIcon = document.getElementById('f3d-auth-icon');
  const authTitle = document.getElementById('f3d-auth-title');
  const authDesc = document.getElementById('f3d-auth-desc');
  const authBadge = document.getElementById('f3d-auth-badge');
  const authCloseBtns = [...document.querySelectorAll('[data-f3d-close-auth]')];

  // --- INITIALISATION WEBGL ---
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
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.04;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  canvasHost.appendChild(renderer.domElement);

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x0c2216);
  scene.fog = new THREE.FogExp2(0x0f281a, 0.022);

  // Caméra à HAUTEUR D'YEUX à l'intérieur de l'anneau panoramique 3D
  const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 160);
  const RING_RADIUS = 12.6;
  const PANEL_W = 8.45;
  const PANEL_H = 4.75; // 16:9 cinéma
  const STEP_ANGLE = (Math.PI * 2) / modules.length;

  function computeEyeCamZ() {
    const aspect = window.innerWidth / Math.max(1, window.innerHeight);
    // Recul cinéma pour voir la scène centrale en grand + les scènes voisines incurvées en 3D à gauche et à droite
    const baseDist = aspect < 1.25 ? 11.1 : (aspect < 1.5 ? 10.1 : 9.25);
    return -(RING_RADIUS - baseDist);
  }

  let baseCamZ = computeEyeCamZ();
  const camState = {
    x: 0,
    y: 0.08,
    z: baseCamZ,
    targetZ: baseCamZ,
    lookX: 0,
    lookY: 0.02,
    zoomBoost: 0,
  };
  camera.position.set(0, camState.y, baseCamZ);

  // --- SOL RÉFLÉCHISSANT SPATIAL SUBTIL ---
  const floorGeo = new THREE.CircleGeometry(36, 64);
  floorGeo.rotateX(-Math.PI / 2);
  const floorMat = new THREE.MeshBasicMaterial({
    color: 0x0b1f15,
    transparent: true,
    opacity: 0.72,
  });
  const floor = new THREE.Mesh(floorGeo, floorMat);
  floor.position.y = -PANEL_H / 2 - 0.14;
  scene.add(floor);

  // Anneau lumineux fin au sol guidant l'œil entre les 9 stations
  const guideRingGeo = new THREE.RingGeometry(RING_RADIUS - 0.16, RING_RADIUS + 0.16, 128);
  guideRingGeo.rotateX(-Math.PI / 2);
  const guideRingMat = new THREE.MeshBasicMaterial({
    color: 0xf4d26a,
    transparent: true,
    opacity: 0.24,
    side: THREE.DoubleSide,
  });
  const guideRing = new THREE.Mesh(guideRingGeo, guideRingMat);
  guideRing.position.y = -PANEL_H / 2 - 0.11;
  scene.add(guideRing);

  // --- PARTICULES 3D VOLUMÉTRIQUES (POUSSIÈRES DORÉES / LUCIOLES) ---
  const pCount = 260;
  const pPositions = new Float32Array(pCount * 3);
  for (let i = 0; i < pCount; i++) {
    const a = Math.random() * Math.PI * 2;
    const r = 3.5 + Math.random() * 14.5;
    pPositions[i * 3] = Math.cos(a) * r;
    pPositions[i * 3 + 1] = -2.2 + Math.random() * 6.5;
    pPositions[i * 3 + 2] = Math.sin(a) * r;
  }
  const pGeo = new THREE.BufferGeometry();
  pGeo.setAttribute('position', new THREE.BufferAttribute(pPositions, 3));
  // Texture bokeh ronde douce pour les poussières dorées / lucioles (évite tout pixel carré)
  const orbCanvas = document.createElement('canvas');
  orbCanvas.width = 64;
  orbCanvas.height = 64;
  const oCtx = orbCanvas.getContext('2d');
  const oGrad = oCtx.createRadialGradient(32, 32, 0, 32, 32, 30);
  oGrad.addColorStop(0, 'rgba(255,255,255,1)');
  oGrad.addColorStop(0.35, 'rgba(255,244,200,0.65)');
  oGrad.addColorStop(1, 'rgba(255,244,200,0)');
  oCtx.fillStyle = oGrad;
  oCtx.fillRect(0, 0, 64, 64);
  const orbTex = new THREE.CanvasTexture(orbCanvas);

  const pMat = new THREE.PointsMaterial({
    color: 0xffe9a6,
    map: orbTex,
    size: 0.16,
    transparent: true,
    opacity: 0.62,
    blending: THREE.AdditiveBlending,
    depthWrite: false,
  });
  const particles = new THREE.Points(pGeo, pMat);
  scene.add(particles);

  // --- SHADER GLSL 3D PARALLAXE DE PROFONDEUR + AMBIANCE JOUR / COUCHER / NUIT ---
  const VERTEX_SHADER = `
    varying vec2 vUv;
    varying float vEdge;
    void main() {
      vUv = uv;
      vEdge = abs(uv.x - 0.5) * 2.0;
      gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
    }
  `;

  const FRAGMENT_SHADER = `
    uniform sampler2D uMap;
    uniform vec2 uParallax;
    uniform float uFocus;
    uniform float uHover;
    uniform float uAtmo; // 0 = day, 1 = sunset, 2 = night
    uniform float uTime;
    uniform float uIsReflection;
    uniform vec2 uHotspot;
    varying vec2 vUv;

    // Estimation fluide de profondeur 3D (sol & premier plan plus proches, ciel/collines plus loin)
    float estimateDepth(vec2 uv, vec3 col) {
      float groundRamp = smoothstep(0.08, 0.88, 1.0 - uv.y);
      float lum = dot(col, vec3(0.299, 0.587, 0.114));
      // Les objets denses au premier plan ressortent légèrement en relief 3D
      float relief = clamp((1.0 - lum) * 0.25 + groundRamp * 0.85, 0.0, 1.0);
      return relief;
    }

    // Distance signée pour coins arrondis cinéma propres
    float roundedBoxSDF(vec2 p, vec2 b, float r) {
      vec2 q = abs(p) - b + vec2(r);
      return min(max(q.x, q.y), 0.0) + length(max(q, 0.0)) - r;
    }

    void main() {
      vec2 uv = vUv;
      if (uIsReflection > 0.5) {
        uv.y = 1.0 - uv.y;
      }

      // Coins arrondis doux (cadre spatial sans bords durs)
      float sdf = roundedBoxSDF(vUv - 0.5, vec2(0.5, 0.5), 0.038);
      float alphaMask = 1.0 - smoothstep(-0.004, 0.004, sdf);
      if (alphaMask < 0.01) discard;

      // Échantillonnage initial pour carte de relief 3D
      vec3 baseSample = texture2D(uMap, uv).rgb;
      float depth = estimateDepth(uv, baseSample);

      // Parallaxe 3D stéréo douce : le premier plan glisse davantage que l'horizon
      vec2 offset = uParallax * (depth - 0.35) * (0.022 + 0.014 * uFocus);
      vec2 pUv = clamp(uv + offset, vec2(0.003), vec2(0.997));
      vec3 col = texture2D(uMap, pUv).rgb;

      // Subtile amélioration micro-contraste photographique
      col = mix(col, col * col * (3.0 - 2.0 * col), 0.14);

      // Ambiance Jour (0) -> Coucher de soleil doré (1) -> Nuit étoilée lanterne (2)
      vec3 dayCol = col * vec3(1.02, 1.01, 0.99);

      // Coucher de soleil méditerranéen doré
      float skyGrad = smoothstep(0.32, 0.96, uv.y);
      vec3 sunsetTint = mix(vec3(1.14, 0.88, 0.68), vec3(1.24, 0.78, 0.56), skyGrad);
      vec3 sunsetCol = col * sunsetTint + vec3(0.08, 0.03, 0.01) * skyGrad;

      // Nuit tunisienne avec lueur chaleureuse autour de la zone active
      float distHot = length((uv - vec2(uHotspot.x, 1.0 - uHotspot.y)) * vec2(1.45, 1.0));
      float lanternGlow = exp(-distHot * 2.4);
      vec3 nightCol = col * vec3(0.28, 0.38, 0.62) + col * vec3(0.95, 0.68, 0.34) * lanternGlow * 0.85;

      if (uAtmo < 1.0) {
        col = mix(dayCol, sunsetCol, clamp(uAtmo, 0.0, 1.0));
      } else {
        col = mix(sunsetCol, nightCol, clamp(uAtmo - 1.0, 0.0, 1.0));
      }

      // Légère mise en valeur lumineuse de la scène active vs scènes voisines
      float focusBright = mix(0.62, 1.05, uFocus);
      col *= focusBright;

      // Halo doré discret au survol autour du sujet principal
      float spotDist = length((uv - vec2(uHotspot.x, 1.0 - uHotspot.y)) * vec2(1.6, 1.0));
      float spot = exp(-spotDist * 3.8) * uHover * uFocus;
      col += vec3(0.18, 0.16, 0.08) * spot;

      // Vignette douce sur les bords
      float vig = 1.0 - smoothstep(0.55, 1.12, length((vUv - 0.5) * vec2(1.25, 1.15)));
      col *= mix(0.84, 1.0, vig);

      // Bordure vitrée fine dorée/émeraude
      float border = smoothstep(-0.012, -0.002, sdf) * (1.0 - smoothstep(-0.002, 0.003, sdf));
      vec3 rimCol = mix(vec3(0.45, 0.85, 0.65), vec3(0.96, 0.83, 0.42), uFocus * 0.7 + uHover * 0.3);
      col = mix(col, rimCol, border * (0.28 + 0.48 * uFocus));

      float finalAlpha = alphaMask;
      if (uIsReflection > 0.5) {
        float reflFade = pow(clamp(vUv.y, 0.0, 1.0), 2.1) * 0.28 * mix(0.45, 1.0, uFocus);
        finalAlpha *= reflFade;
      }

      gl_FragColor = vec4(col, finalAlpha);
    }
  `;

  // Crée une géométrie incurvée épousant l'arc du cylindre 3D (immersion IMAX)
  function createCurvedPanelGeometry(width, height, radius, segX = 44, segY = 20) {
    const geo = new THREE.PlaneGeometry(width, height, segX, segY);
    const pos = geo.attributes.position;
    for (let i = 0; i < pos.count; i++) {
      const x = pos.getX(i);
      const arcAngle = x / radius;
      const cx = Math.sin(arcAngle) * radius;
      const cz = radius - Math.cos(arcAngle) * radius; // courbure douce vers le spectateur
      pos.setX(i, cx);
      pos.setZ(i, cz);
    }
    geo.computeVertexNormals();
    return geo;
  }

  const panelGeo = createCurvedPanelGeometry(PANEL_W, PANEL_H, RING_RADIUS);
  const reflGeo = createCurvedPanelGeometry(PANEL_W, PANEL_H * 0.46, RING_RADIUS, 32, 8);

  // --- CONSTRUCTION DE L'ANNEAU 3D DES 9 SCÈNES PHOTORÉALISTES ---
  const ringGroup = new THREE.Group();
  scene.add(ringGroup);

  const texLoader = new THREE.TextureLoader();
  const maxAniso = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  const stageEntries = [];
  const clickableMeshes = [];

  let loadedTextures = 0;
  const totalLoads = modules.length + 1; // 9 photos + 1 HDRI initial

  function tickLoad() {
    loadedTextures++;
    if (loaderBar) {
      loaderBar.style.width = `${Math.min(100, Math.round((loadedTextures / totalLoads) * 100))}%`;
    }
  }

  modules.forEach((mod, index) => {
    const angle = index * STEP_ANGLE;
    const holder = new THREE.Group();
    holder.position.set(
      Math.sin(angle) * RING_RADIUS,
      0,
      -Math.cos(angle) * RING_RADIUS
    );
    holder.rotation.y = -angle;
    ringGroup.add(holder);

    const hotspotUV = Array.isArray(mod.hotspot) ? mod.hotspot : [0.5, 0.55];

    const uniforms = {
      uMap: { value: null },
      uParallax: { value: new THREE.Vector2(0, 0) },
      uFocus: { value: index === 0 ? 1.0 : 0.0 },
      uHover: { value: 0.0 },
      uAtmo: { value: 0.0 },
      uTime: { value: 0.0 },
      uIsReflection: { value: 0.0 },
      uHotspot: { value: new THREE.Vector2(hotspotUV[0], hotspotUV[1]) },
    };

    const mat = new THREE.ShaderMaterial({
      vertexShader: VERTEX_SHADER,
      fragmentShader: FRAGMENT_SHADER,
      uniforms,
      transparent: true,
    });

    const panel = new THREE.Mesh(panelGeo, mat);
    panel.userData.stationIndex = index;
    panel.userData.zoneId = mod.id;
    holder.add(panel);
    clickableMeshes.push(panel);

    // Reflet doux inversé sur le sol spatial
    const reflUniforms = THREE.UniformsUtils.clone(uniforms);
    reflUniforms.uIsReflection.value = 1.0;
    const reflMat = new THREE.ShaderMaterial({
      vertexShader: VERTEX_SHADER,
      fragmentShader: FRAGMENT_SHADER,
      uniforms: reflUniforms,
      transparent: true,
      depthWrite: false,
    });
    const refl = new THREE.Mesh(reflGeo, reflMat);
    refl.position.y = -PANEL_H * 0.74;
    holder.add(refl);

    // Point d'ancrage 3D exact sur l'objet réel dans la photo (tracteur, moutons, asperseurs...)
    const hx = (hotspotUV[0] - 0.5) * PANEL_W;
    const hy = (0.5 - hotspotUV[1]) * PANEL_H;
    const hArc = hx / RING_RADIUS;
    const hotspotAnchor = new THREE.Object3D();
    hotspotAnchor.position.set(
      Math.sin(hArc) * RING_RADIUS,
      hy,
      RING_RADIUS - Math.cos(hArc) * RING_RADIUS + 0.12
    );
    holder.add(hotspotAnchor);

    // Charge la vraie photo HD tunisienne
    const photoUrl = mod.photo || 'public/stitch/assets/images/hero-slide-1-valley.jpg';
    texLoader.load(
      encodeURI(photoUrl),
      (tex) => {
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.anisotropy = maxAniso;
        tex.minFilter = THREE.LinearMipmapLinearFilter;
        tex.magFilter = THREE.LinearFilter;
        uniforms.uMap.value = tex;
        reflUniforms.uMap.value = tex;
        tickLoad();
      },
      undefined,
      () => tickLoad()
    );

    stageEntries.push({
      index,
      mod,
      angle,
      holder,
      panel,
      uniforms,
      reflUniforms,
      hotspotAnchor,
      focusVal: index === 0 ? 1 : 0,
      hoverVal: 0,
    });
  });

  // --- ÉPINGLES HOTSPOTS SUR LES OBJETS RÉELS ---
  const pinElements = new Map();
  if (pinsLayer) {
    stageEntries.forEach(({ mod, index }) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'f3d-pin f3d-pin--cinema' + (mod.alertCount > 0 ? ' has-alert' : '');
      btn.dataset.zone = mod.id;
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
      titleSpan.textContent = mod.hotspotLabel || mod.title;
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

      btn.addEventListener('mouseenter', () => {
        hoveredIndex = index;
        audio.playHover();
      });
      btn.addEventListener('mouseleave', () => {
        if (hoveredIndex === index) hoveredIndex = -1;
      });
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        if (index === activeIndex) {
          enterStation(index);
        } else {
          goToStation(index);
        }
      });

      pinsLayer.appendChild(btn);
      pinElements.set(mod.id, btn);
    });
  }

  // --- AMBIANCE HDRI RÉELLE (JOUR / COUCHER / NUIT) ---
  const rgbeLoader = new RGBELoader();
  const hdriCache = new Map();
  const hdriUrls = {
    day: 'public/3d/hdri/day.hdr',
    sunset: 'public/3d/hdri/sunset.hdr',
    night: 'public/3d/hdri/night.hdr',
  };
  let atmoCurrent = 0;
  let atmoTarget = 0;

  function applyAtmosphere(mode) {
    const valid = hdriUrls[mode] ? mode : 'day';
    atmoTarget = valid === 'sunset' ? 1 : (valid === 'night' ? 2 : 0);

    if (valid === 'sunset') {
      scene.fog.color.setHex(0x281811);
      floorMat.color.setHex(0x1f130d);
      pMat.color.setHex(0xffc978);
      pMat.opacity = 0.72;
      guideRingMat.color.setHex(0xffb454);
    } else if (valid === 'night') {
      scene.fog.color.setHex(0x07101c);
      floorMat.color.setHex(0x060d17);
      pMat.color.setHex(0xffe27a);
      pMat.opacity = 0.92;
      guideRingMat.color.setHex(0x6ee7b7);
    } else {
      scene.fog.color.setHex(0x0d2417);
      floorMat.color.setHex(0x0a1c12);
      pMat.color.setHex(0xfff1be);
      pMat.opacity = 0.48;
      guideRingMat.color.setHex(0xf4d26a);
    }

    if (hdriCache.has(valid)) {
      scene.background = hdriCache.get(valid);
      scene.backgroundBlurriness = 0.08;
      scene.backgroundIntensity = valid === 'night' ? 0.35 : (valid === 'sunset' ? 0.65 : 0.75);
      return;
    }
    rgbeLoader.load(
      hdriUrls[valid],
      (tex) => {
        tex.mapping = THREE.EquirectangularReflectionMapping;
        hdriCache.set(valid, tex);
        scene.background = tex;
        scene.backgroundBlurriness = 0.08;
        scene.backgroundIntensity = valid === 'night' ? 0.35 : (valid === 'sunset' ? 0.65 : 0.75);
        if (loadedTextures < totalLoads) tickLoad();
      },
      undefined,
      () => { if (loadedTextures < totalLoads) tickLoad(); }
    );
  }

  let currentAtmo = localStorage.getItem('agrigreen_3d_atmo') || 'day';
  if (!['day', 'sunset', 'night'].includes(currentAtmo)) currentAtmo = 'day';
  applyAtmosphere(currentAtmo);
  updateAtmoButtons(currentAtmo);

  // --- NAVIGATION FLUIDE SUR L'ANNEAU 3D ---
  let activeIndex = 0;
  let ringAngleCurrent = 0;
  let ringAngleTarget = 0;
  let hoveredIndex = -1;
  let navigating = false;

  const mouseNorm = { x: 0, y: 0 };
  const smoothMouse = { x: 0, y: 0 };

  function shortestAngleDelta(from, to) {
    let diff = ((to - from + Math.PI) % (Math.PI * 2)) - Math.PI;
    if (diff < -Math.PI) diff += Math.PI * 2;
    return diff;
  }

  function goToStation(index, silent = false) {
    const wrapped = ((index % modules.length) + modules.length) % modules.length;
    activeIndex = wrapped;
    // Rotation +Y amène la station située à +angle (droite) droit devant la caméra (-Z)
    const desired = wrapped * STEP_ANGLE;
    ringAngleTarget = ringAngleCurrent + shortestAngleDelta(ringAngleCurrent, desired);
    if (!silent) audio.playHover();
    syncStageUI();
  }

  function syncStageUI() {
    const mod = modules[activeIndex];
    if (!mod) return;
    if (stageBadge) stageBadge.textContent = mod.badge;
    if (stageTitle) stageTitle.textContent = mod.title;
    if (stageSub) stageSub.textContent = mod.subtitle;

    dockBtns.forEach((b) => {
      const active = Number(b.dataset.f3dDock) === activeIndex;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-current', active ? 'true' : 'false');
    });
  }
  syncStageUI();

  // --- ENTRÉE DANS UNE SCÈNE (ZOOM 3D CINÉMA) ---
  function enterStation(index) {
    if (navigating) return;
    const mod = modules[index];
    if (!mod) return;

    closeMenuDrawer();
    if (index !== activeIndex) {
      goToStation(index);
    }
    audio.playSelect();

    if (!isLoggedIn) {
      // Avant connexion : zoom 3D doux vers la scène + modal Connexion / Inscription
      camState.zoomBoost = 2.35;
      setTimeout(() => {
        if (authModal) {
          if (authIcon) authIcon.textContent = mod.icon || 'eco';
          if (authTitle) authTitle.textContent = mod.title;
          if (authDesc) authDesc.textContent = mod.description || mod.subtitle;
          if (authBadge) authBadge.textContent = mod.badge;
          authModal.hidden = false;
        }
      }, 360);
      return;
    }

    // Agriculteur connecté : plongée 3D cinéma dans la scène puis ouverture du module MVC
    navigating = true;
    camState.zoomBoost = 5.4;
    if (toastEl && toastLabel) {
      toastLabel.textContent = `${t.openingModule || 'Ouverture'} : ${mod.title}…`;
      toastEl.hidden = false;
    }
    setTimeout(() => {
      window.location.assign(mod.route);
    }, 620);
  }

  function closeAuthModal() {
    if (!authModal || authModal.hidden) return;
    authModal.hidden = true;
    camState.zoomBoost = 0;
  }
  authCloseBtns.forEach((btn) => btn.addEventListener('click', closeAuthModal));

  // --- INTERACTIONS SOURIS (PARALLAXE 3D + GLISSER-DÉPOSER + MOLETTE + CLIC) ---
  const raycaster = new THREE.Raycaster();
  const pointer = new THREE.Vector2();
  let isDragging = false;
  let dragStartX = 0;
  let dragStartAngle = 0;
  let dragMoved = 0;

  function pickStationAt(clientX, clientY) {
    const rect = renderer.domElement.getBoundingClientRect();
    pointer.x = ((clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(pointer, camera);
    const hits = raycaster.intersectObjects(clickableMeshes, false);
    if (hits.length > 0) {
      return hits[0].object.userData.stationIndex;
    }
    return -1;
  }

  renderer.domElement.addEventListener('pointerdown', (e) => {
    if (e.button !== 0 || navigating) return;
    isDragging = true;
    dragStartX = e.clientX;
    dragStartAngle = ringAngleTarget;
    dragMoved = 0;
    renderer.domElement.style.cursor = 'grabbing';
  });

  window.addEventListener('pointermove', (e) => {
    mouseNorm.x = (e.clientX / Math.max(1, window.innerWidth)) * 2 - 1;
    mouseNorm.y = -((e.clientY / Math.max(1, window.innerHeight)) * 2 - 1);

    if (isDragging) {
      const dx = e.clientX - dragStartX;
      dragMoved = Math.abs(dx);
      ringAngleTarget = dragStartAngle - dx * 0.0026;
      return;
    }

    if (!navigating && e.target === renderer.domElement) {
      const idx = pickStationAt(e.clientX, e.clientY);
      hoveredIndex = idx;
      renderer.domElement.style.cursor = idx >= 0 ? 'pointer' : 'grab';
    } else if (e.target !== renderer.domElement) {
      renderer.domElement.style.cursor = 'default';
    }
  });

  window.addEventListener('pointerup', (e) => {
    if (!isDragging) return;
    isDragging = false;
    renderer.domElement.style.cursor = hoveredIndex >= 0 ? 'pointer' : 'grab';

    if (dragMoved < 8 && e.target === renderer.domElement) {
      const idx = pickStationAt(e.clientX, e.clientY);
      if (idx === activeIndex) {
        enterStation(idx);
      } else if (idx >= 0) {
        goToStation(idx);
      }
      return;
    }

    // Aimante doucement sur la scène la plus proche en face de la caméra
    const snapped = Math.round(ringAngleTarget / STEP_ANGLE);
    goToStation(snapped, true);
  });

  let wheelCooldown = 0;
  renderer.domElement.addEventListener('wheel', (e) => {
    if (navigating) return;
    e.preventDefault();
    const now = performance.now();
    if (now - wheelCooldown < 240) return;
    const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
    if (Math.abs(delta) > 12) {
      wheelCooldown = now;
      goToStation(activeIndex + (delta > 0 ? 1 : -1));
    }
  }, { passive: false });

  // --- BOUTONS HUD & CLAVIER ---
  prevBtn?.addEventListener('click', () => goToStation(activeIndex - 1));
  nextBtn?.addEventListener('click', () => goToStation(activeIndex + 1));
  stageEnterBtn?.addEventListener('click', () => enterStation(activeIndex));

  dockBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number(btn.dataset.f3dDock);
      if (idx === activeIndex) enterStation(idx);
      else goToStation(idx);
    });
  });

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
      const idx = modules.findIndex((m) => m.id === id);
      closeMenuDrawer();
      if (idx >= 0) {
        if (idx === activeIndex) enterStation(idx);
        else goToStation(idx);
      }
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
      updateAtmoButtons(mode);
      audio.playHover();
      applyAtmosphere(mode);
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
    camState.zoomBoost = 0;
    goToStation(0);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') goToStation(activeIndex + 1);
    else if (e.key === 'ArrowLeft') goToStation(activeIndex - 1);
    else if (e.key === 'Enter' && (!authModal || authModal.hidden) && (!introEl || introEl.hidden)) {
      enterStation(activeIndex);
    } else if (e.key === 'Escape') {
      closeAuthModal();
      closeMenuDrawer();
      if (introEl && !introEl.hidden) {
        sessionStorage.setItem('agrigreen_3d_intro_seen', '1');
        introEl.hidden = true;
      }
    }
  });

  const introSeen = sessionStorage.getItem('agrigreen_3d_intro_seen') === '1';
  if (introEl && (!isLoggedIn && !introSeen)) {
    introEl.hidden = false;
  }
  introBtn?.addEventListener('click', () => {
    sessionStorage.setItem('agrigreen_3d_intro_seen', '1');
    if (introEl) introEl.hidden = true;
    // Petit mouvement panoramique d'accueil à hauteur d'yeux
    ringAngleCurrent = -0.35;
    ringAngleTarget = 0;
  });

  // --- BOUCLE D'ANIMATION 60 FPS ---
  const clock = new THREE.Clock();
  const worldAnchor = new THREE.Vector3();
  const projVec = new THREE.Vector3();

  function animate() {
    requestAnimationFrame(animate);
    const dt = Math.min(clock.getDelta(), 0.05);
    const elapsed = clock.elapsedTime;
    const easeRate = Math.min(1, dt * 6.5);

    // 1. Parallaxe souris ultra-fluide + respiration subtile de la caméra à hauteur d'yeux
    smoothMouse.x += (mouseNorm.x - smoothMouse.x) * Math.min(1, dt * 5.2);
    smoothMouse.y += (mouseNorm.y - smoothMouse.y) * Math.min(1, dt * 5.2);

    ringAngleCurrent += (ringAngleTarget - ringAngleCurrent) * easeRate;
    ringGroup.rotation.y = ringAngleCurrent;

    atmoCurrent += (atmoTarget - atmoCurrent) * Math.min(1, dt * 3.5);

    const targetCamZ = baseCamZ - camState.zoomBoost;
    camState.z += (targetCamZ - camState.z) * Math.min(1, dt * 5.8);

    const breathY = Math.sin(elapsed * 0.9) * 0.035;
    camera.position.set(
      smoothMouse.x * 0.48,
      0.08 + smoothMouse.y * 0.24 + breathY,
      camState.z
    );
    camera.lookAt(
      smoothMouse.x * 0.12,
      0.02 + smoothMouse.y * 0.08,
      -RING_RADIUS
    );

    // 2. Particules 3D flottantes autour de l'utilisateur
    particles.rotation.y = elapsed * 0.025 + ringAngleCurrent * 0.4;
    particles.position.y = Math.sin(elapsed * 0.65) * 0.14;

    // 3. Mise à jour des shaders 3D Parallax & projection des hotspots sur l'objet réel
    const width = window.innerWidth;
    const height = window.innerHeight;

    for (const entry of stageEntries) {
      const worldAngle = Math.abs(shortestAngleDelta(0, entry.angle - ringAngleCurrent));
      const targetFocus = Math.max(0, 1 - worldAngle / (STEP_ANGLE * 0.95));
      entry.focusVal += (targetFocus - entry.focusVal) * Math.min(1, dt * 8);

      const targetHover = hoveredIndex === entry.index ? 1 : 0;
      entry.hoverVal += (targetHover - entry.hoverVal) * Math.min(1, dt * 9);

      // Légère avancée 3D de la scène active vers le spectateur
      const forwardPush = entry.focusVal * 0.45 + entry.hoverVal * 0.18;
      const rNow = RING_RADIUS - forwardPush;
      entry.holder.position.set(
        Math.sin(entry.angle) * rNow,
        Math.sin(elapsed * 1.1 + entry.index) * 0.025,
        -Math.cos(entry.angle) * rNow
      );

      entry.uniforms.uParallax.value.set(smoothMouse.x, smoothMouse.y);
      entry.uniforms.uFocus.value = entry.focusVal;
      entry.uniforms.uHover.value = entry.hoverVal;
      entry.uniforms.uAtmo.value = atmoCurrent;
      entry.uniforms.uTime.value = elapsed;

      entry.reflUniforms.uParallax.value.set(smoothMouse.x, smoothMouse.y);
      entry.reflUniforms.uFocus.value = entry.focusVal;
      entry.reflUniforms.uAtmo.value = atmoCurrent;

      // Épingle hotspot exacte sur l'objet réel (visible uniquement sur la scène centrale active)
      const pin = pinElements.get(entry.mod.id);
      if (pin) {
        if (entry.focusVal > 0.72 && !navigating && (!authModal || authModal.hidden)) {
          entry.hotspotAnchor.getWorldPosition(worldAnchor);
          projVec.copy(worldAnchor).project(camera);
          const sx = (projVec.x * 0.5 + 0.5) * width;
          const sy = (-projVec.y * 0.5 + 0.5) * height;
          pin.style.transform = `translate3d(${sx.toFixed(1)}px, ${sy.toFixed(1)}px, 0) translate(-50%, -50%)`;
          pin.style.opacity = String(Math.min(1, (entry.focusVal - 0.72) / 0.22));
          pin.style.pointerEvents = 'auto';
          pin.classList.toggle('is-hovered', hoveredIndex === entry.index);
        } else {
          pin.style.opacity = '0';
          pin.style.pointerEvents = 'none';
        }
      }
    }

    renderer.render(scene, camera);
  }

  animate();

  // Disparition fluide de l'écran de chargement dès que le rendu démarre
  setTimeout(() => {
    if (loaderEl) {
      loaderEl.classList.add('is-done');
      setTimeout(() => { loaderEl.hidden = true; }, 380);
    }
  }, 420);

  window.addEventListener('resize', () => {
    const w = window.innerWidth;
    const h = window.innerHeight;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    baseCamZ = computeEyeCamZ();
    renderer.setSize(w, h);
  });
})();
