import * as THREE from '../../vendor/three/three.module.js';
import { Sky } from '../../vendor/three/addons/objects/Sky.js';
import {
  createTerrainTextures,
  createStoneWallTextures,
  createGravelPathTextures,
  createOliveFoliageTexture,
} from './textures.js';

let cachedOliveLeafTex = null;
function getOliveLeafTex() {
  if (!cachedOliveLeafTex) cachedOliveLeafTex = createOliveFoliageTexture();
  return cachedOliveLeafTex;
}

/**
 * Construit le relief méditerranéen tunisien, le ciel physique (Jour / Coucher / Nuit),
 * les oliviers, cyprès, figuiers de Barbarie, murets en pierre sèche, nuages et oiseaux.
 */
export function buildTunisianWorld(scene, renderer) {
  const worldGroup = new THREE.Group();
  scene.add(worldGroup);

  const animatables = {
    clouds: [],
    birds: [],
    swayTrees: [],
    nightLights: [],
    windowMats: [],
    stars: null,
    fireflies: null,
    sky: null,
    sunLight: null,
    hemiLight: null,
    fillLight: null,
    pmremGen: new THREE.PMREMGenerator(renderer),
    envRT: null,
  };

  // --- 1. CIEL PHYSIQUE THREE.JS ---
  const sky = new Sky();
  sky.scale.setScalar(450);
  scene.add(sky);
  animatables.sky = sky;

  // --- 2. ÉCLAIRAGE PRINCIPAL (SOLEIL + HÉMISPHÈRE + REBOND CHAUD) ---
  const sunLight = new THREE.DirectionalLight(0xfff1d6, 2.75);
  sunLight.position.set(36, 42, 28);
  sunLight.castShadow = true;
  sunLight.shadow.mapSize.set(2048, 2048);
  sunLight.shadow.camera.near = 5;
  sunLight.shadow.camera.far = 140;
  const d = 38;
  sunLight.shadow.camera.left = -d;
  sunLight.shadow.camera.right = d;
  sunLight.shadow.camera.top = d;
  sunLight.shadow.camera.bottom = -d;
  sunLight.shadow.bias = -0.0005;
  sunLight.shadow.normalBias = 0.035;
  scene.add(sunLight);
  animatables.sunLight = sunLight;

  const hemiLight = new THREE.HemisphereLight(0xaad9ff, 0x7b633c, 0.95);
  scene.add(hemiLight);
  animatables.hemiLight = hemiLight;

  const fillLight = new THREE.DirectionalLight(0xd2e7ff, 0.45);
  fillLight.position.set(-30, 18, -24);
  scene.add(fillLight);
  animatables.fillLight = fillLight;

  // --- 3. TERRAIN TUNISIEN (PLAT AU CENTRE + COLLINES MÉDITERRANÉENNES AUTOUR) ---
  const terrainTex = createTerrainTextures();
  const terrainGeo = new THREE.PlaneGeometry(240, 240, 110, 110);
  terrainGeo.rotateX(-Math.PI / 2);

  const posAttr = terrainGeo.attributes.position;
  for (let i = 0; i < posAttr.count; i++) {
    const x = posAttr.getX(i);
    const z = posAttr.getZ(i);
    const dist = Math.hypot(x, z);
    let y = 0;
    if (dist > 28) {
      const t = Math.min(1, (dist - 28) / 48);
      const smooth = t * t * (3 - 2 * t);
      const hill =
        Math.sin(x * 0.045) * Math.cos(z * 0.04) * 7.5 +
        Math.sin(x * 0.09 + 1.2) * Math.sin(z * 0.08) * 2.8 +
        3.2;
      // Collines plus hautes au nord (Cap Bon / Dorsale tunisienne)
      const northBoost = z < -20 ? Math.min(9, (-z - 20) * 0.14) : 0;
      y = smooth * (Math.max(0.5, hill) + northBoost);
    } else if (dist > 22) {
      const micro = (dist - 22) / 6;
      y = micro * micro * 0.25 * Math.sin(x * 0.2) * Math.cos(z * 0.2);
    }
    posAttr.setY(i, y);
  }
  terrainGeo.computeVertexNormals();

  const terrainMat = new THREE.MeshStandardMaterial({
    map: terrainTex.map,
    bumpMap: terrainTex.bumpMap,
    bumpScale: 0.28,
    roughness: 0.94,
    metalness: 0.02,
  });
  const terrain = new THREE.Mesh(terrainGeo, terrainMat);
  terrain.receiveShadow = true;
  worldGroup.add(terrain);

  // --- 4. ALLÉES EN TERRE BATTUE & GRAVIER CALCAIRE TUNISIEN ---
  const gravelTex = createGravelPathTextures();
  const pathMat = new THREE.MeshStandardMaterial({
    map: gravelTex.map,
    bumpMap: gravelTex.bumpMap,
    bumpScale: 0.14,
    roughness: 0.94,
    metalness: 0.0,
    polygonOffset: true,
    polygonOffsetFactor: -1,
  });

  // Cour centrale ronde reliant toutes les zones
  const courtGeo = new THREE.CylinderGeometry(8.8, 9.2, 0.05, 40);
  const court = new THREE.Mesh(courtGeo, pathMat);
  court.position.set(1.5, 0.02, 4.5);
  court.receiveShadow = true;
  worldGroup.add(court);

  // Chemins de terre radiaux reliant la cour aux zones clés
  const tracks = [
    { x: -6.2, z: 7.2, len: 13.5, w: 3.1, rot: -0.28 }, // vers Tracteur
    { x: -7.5, z: -1.5, len: 14.0, w: 2.6, rot: 0.65 }, // vers Élevage
    { x: 9.2, z: 6.5, len: 13.0, w: 3.0, rot: -0.22 }, // vers Boutique
    { x: 1.0, z: -6.0, len: 12.5, w: 2.7, rot: 1.52 }, // vers Parcelles
    { x: 7.5, z: -4.2, len: 12.5, w: 2.5, rot: -0.78 }, // vers Irrigation
    { x: 12.0, z: 0.8, len: 13.0, w: 2.3, rot: -0.35 }, // vers Résidus
  ];
  for (const tr of tracks) {
    const m = new THREE.Mesh(new THREE.BoxGeometry(tr.len, 0.04, tr.w), pathMat);
    m.position.set(tr.x, 0.015, tr.z);
    m.rotation.y = tr.rot;
    m.receiveShadow = true;
    worldGroup.add(m);
  }

  // --- 5. MURETS EN PIERRE SÈCHE TUNISIENNE (TABIA) ---
  const stoneTex = createStoneWallTextures();
  const stoneMat = new THREE.MeshStandardMaterial({
    map: stoneTex.map,
    bumpMap: stoneTex.bumpMap,
    bumpScale: 0.14,
    roughness: 0.92,
  });
  const wallSegments = [
    { x: -24, z: 4, len: 24, rot: Math.PI / 2 },
    { x: 25, z: 2, len: 24, rot: Math.PI / 2 },
    { x: -12, z: 20, len: 20, rot: 0.06 },
    { x: 13, z: 19.5, len: 19, rot: -0.05 },
  ];
  for (const w of wallSegments) {
    const wall = new THREE.Mesh(new THREE.BoxGeometry(w.len, 1.05, 0.55), stoneMat);
    wall.position.set(w.x, 0.5, w.z);
    wall.rotation.y = w.rot;
    wall.castShadow = true;
    wall.receiveShadow = true;
    worldGroup.add(wall);
  }

  // --- 6. OLIVIERS MÉDITERRANÉENS, CYPRÈS ET FIGUIERS DE BARBARIE ---
  const olivePositions = [
    [-21, -13, 1.15],
    [-19, 15, 1.05],
    [-8, 17, 0.95],
    [10, 17, 1.1],
    [22, 13, 1.15],
    [23, -13, 1.2],
    [15, -21, 1.1],
    [-14, -22, 1.25],
    [4, -22, 1.05],
    [-25, -2, 1.1],
  ];
  for (const [x, z, sc] of olivePositions) {
    const tree = createOliveTree(sc);
    tree.position.set(x, 0, z);
    tree.rotation.y = (x * 0.7 + z * 0.3) % (Math.PI * 2);
    worldGroup.add(tree);
    animatables.swayTrees.push(tree);
  }

  // Cyprès tunisiens (brise-vent élégants en arrière-plan)
  const cypressPositions = [
    [-23, -19, 1.1], [-20, -21, 1.25], [-17, -22, 1.0],
    [19, -20, 1.2], [22, -18, 1.05], [24, -15, 1.15],
    [-6, -24, 1.15], [9, -24, 1.05],
  ];
  for (const [x, z, sc] of cypressPositions) {
    const cyp = createCypressTree(sc);
    cyp.position.set(x, 0, z);
    worldGroup.add(cyp);
    animatables.swayTrees.push(cyp);
  }

  // Figuiers de Barbarie (Hendi tunisien) près des murets
  const cactusPositions = [
    [-22.8, 12.5], [-22.5, -5.5], [23.6, 10.5], [23.8, -8.5], [-2.5, 19.2], [6.5, 19.0],
  ];
  for (const [x, z] of cactusPositions) {
    const cactus = createPricklyPear();
    cactus.position.set(x, 0, z);
    cactus.rotation.y = x * 0.9;
    worldGroup.add(cactus);
  }

  // --- 7. NUAGES MÉDITERRANÉENS DOUX ---
  const cloudMat = new THREE.MeshStandardMaterial({
    color: 0xffffff,
    roughness: 0.95,
    metalness: 0,
    transparent: true,
    opacity: 0.88,
  });
  for (let i = 0; i < 8; i++) {
    const cloud = new THREE.Group();
    const puffs = 4 + (i % 3);
    for (let p = 0; p < puffs; p++) {
      const r = 2.6 + ((p * 17 + i * 7) % 10) * 0.28;
      const sphere = new THREE.Mesh(new THREE.SphereGeometry(r, 12, 10), cloudMat);
      sphere.position.set((p - puffs / 2) * 2.5, Math.sin(p) * 0.7, ((p % 2) - 0.5) * 1.4);
      sphere.scale.set(1.3, 0.62, 1.0);
      cloud.add(sphere);
    }
    const angle = (i / 8) * Math.PI * 2;
    const rad = 44 + (i % 3) * 16;
    cloud.position.set(Math.cos(angle) * rad, 28 + (i % 4) * 3.5, Math.sin(angle) * rad);
    cloud.userData = { speed: 0.35 + (i % 3) * 0.14, baseZ: cloud.position.z };
    worldGroup.add(cloud);
    animatables.clouds.push(cloud);
  }

  // --- 8. OISEAUX PLANANT AU-DESSUS DE LA FERME ---
  const birdMat = new THREE.MeshStandardMaterial({ color: 0x26292d, roughness: 0.8 });
  for (let i = 0; i < 6; i++) {
    const bird = new THREE.Group();
    const wingGeo = new THREE.BoxGeometry(0.65, 0.04, 0.22);
    const leftWing = new THREE.Mesh(wingGeo, birdMat);
    leftWing.position.x = -0.32;
    const rightWing = new THREE.Mesh(wingGeo, birdMat);
    rightWing.position.x = 0.32;
    bird.add(leftWing, rightWing);
    bird.userData = {
      leftWing,
      rightWing,
      radius: 16 + i * 3.6,
      height: 15 + (i % 3) * 2.8,
      speed: 0.22 + (i % 3) * 0.06,
      phase: i * 1.15,
    };
    worldGroup.add(bird);
    animatables.birds.push(bird);
  }

  // --- 9. ÉTOILES & LUCIOLES (VISIBLES AU COUCHER / NUIT) ---
  const starCount = 420;
  const starPositions = new Float32Array(starCount * 3);
  for (let i = 0; i < starCount; i++) {
    const theta = Math.random() * Math.PI * 2;
    const phi = Math.acos(0.15 + Math.random() * 0.85);
    const r = 175;
    starPositions[i * 3] = r * Math.sin(phi) * Math.cos(theta);
    starPositions[i * 3 + 1] = r * Math.cos(phi);
    starPositions[i * 3 + 2] = r * Math.sin(phi) * Math.sin(theta);
  }
  const starGeo = new THREE.BufferGeometry();
  starGeo.setAttribute('position', new THREE.BufferAttribute(starPositions, 3));
  const starMat = new THREE.PointsMaterial({
    color: 0xfff8e7,
    size: 1.1,
    transparent: true,
    opacity: 0,
    depthWrite: false,
  });
  const stars = new THREE.Points(starGeo, starMat);
  scene.add(stars);
  animatables.stars = stars;

  // Poussières dorées / lucioles ambiantes
  const ffCount = 70;
  const ffPos = new Float32Array(ffCount * 3);
  for (let i = 0; i < ffCount; i++) {
    ffPos[i * 3] = (Math.random() - 0.5) * 44;
    ffPos[i * 3 + 1] = 1.0 + Math.random() * 5.2;
    ffPos[i * 3 + 2] = (Math.random() - 0.5) * 38;
  }
  const ffGeo = new THREE.BufferGeometry();
  ffGeo.setAttribute('position', new THREE.BufferAttribute(ffPos, 3));
  const ffMat = new THREE.PointsMaterial({
    color: 0xffe58f,
    size: 0.24,
    transparent: true,
    opacity: 0.55,
    blending: THREE.AdditiveBlending,
    depthWrite: false,
  });
  const fireflies = new THREE.Points(ffGeo, ffMat);
  scene.add(fireflies);
  animatables.fireflies = fireflies;

  // --- 10. CHANGEMENT D'AMBIANCE (JOUR / COUCHER DE SOLEIL / NUIT) ---
  function setAtmosphere(mode) {
    const uniforms = sky.material.uniforms;
    const sun = new THREE.Vector3();
    let elevation = 34;
    let azimuth = 148;

    if (mode === 'sunset') {
      elevation = 6.5;
      azimuth = 120;
      uniforms['turbidity'].value = 8.5;
      uniforms['rayleigh'].value = 2.8;
      uniforms['mieCoefficient'].value = 0.008;
      uniforms['mieDirectionalG'].value = 0.86;
      sunLight.color.setHex(0xffa45b);
      sunLight.intensity = 2.25;
      hemiLight.color.setHex(0xffb584);
      hemiLight.groundColor.setHex(0x4b3525);
      hemiLight.intensity = 0.85;
      fillLight.color.setHex(0x9f7ec8);
      fillLight.intensity = 0.35;
      scene.fog = new THREE.FogExp2(0xe2a87c, 0.0072);
      renderer.toneMappingExposure = 1.04;
      starMat.opacity = 0.28;
      ffMat.opacity = 0.72;
      ffMat.size = 0.26;
      cloudMat.color.setHex(0xffd7b8);
      cloudMat.opacity = 0.82;
    } else if (mode === 'night') {
      elevation = -4;
      azimuth = 110;
      uniforms['turbidity'].value = 2;
      uniforms['rayleigh'].value = 0.18;
      uniforms['mieCoefficient'].value = 0.002;
      uniforms['mieDirectionalG'].value = 0.7;
      sunLight.color.setHex(0x8bb6ff);
      sunLight.intensity = 0.65;
      hemiLight.color.setHex(0x28406e);
      hemiLight.groundColor.setHex(0x161f18);
      hemiLight.intensity = 0.55;
      fillLight.color.setHex(0x3a588a);
      fillLight.intensity = 0.25;
      scene.fog = new THREE.FogExp2(0x0c1728, 0.0095);
      renderer.toneMappingExposure = 1.05;
      starMat.opacity = 0.92;
      ffMat.opacity = 0.92;
      ffMat.size = 0.32;
      cloudMat.color.setHex(0x263854);
      cloudMat.opacity = 0.35;
    } else {
      // Jour méditerranéen lumineux & doré (ombres sculpturales longues)
      elevation = 23;
      azimuth = 132;
      uniforms['turbidity'].value = 3.6;
      uniforms['rayleigh'].value = 1.65;
      uniforms['mieCoefficient'].value = 0.005;
      uniforms['mieDirectionalG'].value = 0.84;
      sunLight.color.setHex(0xfff0d1);
      sunLight.intensity = 3.0;
      hemiLight.color.setHex(0x9ed6ff);
      hemiLight.groundColor.setHex(0x886d42);
      hemiLight.intensity = 0.95;
      fillLight.color.setHex(0xcbe6ff);
      fillLight.intensity = 0.45;
      scene.fog = new THREE.FogExp2(0xd8e6ea, 0.0042);
      renderer.toneMappingExposure = 1.08;
      starMat.opacity = 0;
      ffMat.opacity = 0.35;
      ffMat.size = 0.2;
      cloudMat.color.setHex(0xffffff);
      cloudMat.opacity = 0.88;
    }

    const phi = THREE.MathUtils.degToRad(90 - elevation);
    const theta = THREE.MathUtils.degToRad(azimuth);
    sun.setFromSphericalCoords(1, phi, theta);
    uniforms['sunPosition'].value.copy(sun);
    if (mode === 'night') {
      sunLight.position.set(-28, 34, -22);
    } else {
      sunLight.position.copy(sun).multiplyScalar(55);
    }

    // Met à jour la carte d'environnement PBR à partir du ciel réel
    if (animatables.envRT) {
      animatables.envRT.dispose();
    }
    const envScene = new THREE.Scene();
    const envSky = new Sky();
    envSky.scale.setScalar(10);
    Object.keys(uniforms).forEach((k) => {
      envSky.material.uniforms[k].value = uniforms[k].value;
    });
    envScene.add(envSky);
    animatables.envRT = animatables.pmremGen.fromScene(envScene, 0.04);
    scene.environment = animatables.envRT.texture;
    scene.environmentIntensity = mode === 'night' ? 0.35 : (mode === 'sunset' ? 0.72 : 0.65);

    const lampOn = mode === 'night' ? 1.0 : (mode === 'sunset' ? 0.55 : 0.0);
    for (const l of animatables.nightLights) {
      l.intensity = (l.userData.maxIntensity || 5.0) * lampOn;
    }
    for (const m of animatables.windowMats) {
      m.emissiveIntensity = mode === 'night' ? 1.7 : (mode === 'sunset' ? 0.8 : 0.05);
    }
  }

  return { worldGroup, animatables, setAtmosphere };
}

/**
 * Crée un olivier tunisien sculptural (tronc noueux multi-branches + feuillage argenté).
 */
export function createOliveTree(scale = 1.0) {
  const g = new THREE.Group();
  const barkMat = new THREE.MeshStandardMaterial({ color: 0x614b37, roughness: 0.95 });
  const leafTex = getOliveLeafTex();
  const leafMat1 = new THREE.MeshStandardMaterial({ map: leafTex, color: 0x9ab384, roughness: 0.86 });
  const leafMat2 = new THREE.MeshStandardMaterial({ map: leafTex, color: 0xb7cc9f, roughness: 0.84 });

  // Tronc principal noueux
  const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.42, 2.2, 9), barkMat);
  trunk.position.y = 1.05;
  trunk.rotation.z = 0.07;
  trunk.castShadow = true;
  trunk.receiveShadow = true;
  g.add(trunk);

  // Branches charpentières
  const branchConfigs = [
    [0.55, 2.35, 0.2, 0.35, 0.55],
    [-0.55, 2.4, -0.15, -0.35, -0.52],
    [0.1, 2.5, -0.5, 0.52, 0.12],
    [-0.1, 2.3, 0.52, -0.45, -0.1],
  ];
  const crown = new THREE.Group();
  g.add(crown);
  g.userData.crown = crown;

  for (const [bx, by, bz, rx, rz] of branchConfigs) {
    const br = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.18, 1.5, 7), barkMat);
    br.position.set(bx, by, bz);
    br.rotation.set(rx, 0, rz);
    br.castShadow = true;
    g.add(br);
  }

  // Couronne de feuillage méditerranéen irrégulière (aspect naturel, non sphérique rigide)
  const puffs = [
    [0, 3.65, 0, 1.55, 0.95, 1.45, 0],
    [1.15, 3.25, 0.45, 1.15, 0.82, 1.1, 1],
    [-1.15, 3.3, -0.35, 1.2, 0.85, 1.12, 0],
    [0.35, 3.35, -1.05, 1.15, 0.8, 1.05, 1],
    [-0.45, 3.15, 1.05, 1.08, 0.78, 1.08, 1],
    [0.65, 4.1, -0.25, 0.95, 0.68, 0.95, 1],
  ];
  for (const [x, y, z, sx, sy, sz, mIdx] of puffs) {
    const mesh = new THREE.Mesh(new THREE.DodecahedronGeometry(1, 1), mIdx === 0 ? leafMat1 : leafMat2);
    mesh.position.set(x, y, z);
    mesh.scale.set(sx, sy, sz);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    crown.add(mesh);
  }

  g.scale.setScalar(scale);
  return g;
}

function createCypressTree(scale = 1.0) {
  const g = new THREE.Group();
  const trunk = new THREE.Mesh(
    new THREE.CylinderGeometry(0.14, 0.22, 1.6, 7),
    new THREE.MeshStandardMaterial({ color: 0x5c4632, roughness: 0.95 })
  );
  trunk.position.y = 0.8;
  trunk.castShadow = true;
  g.add(trunk);

  const foliageMat = new THREE.MeshStandardMaterial({ color: 0x26482b, roughness: 0.86 });
  const crown = new THREE.Group();
  g.add(crown);
  g.userData.crown = crown;

  const layers = [
    [2.6, 0.95, 2.2],
    [4.2, 0.82, 2.3],
    [5.7, 0.62, 2.2],
    [7.0, 0.36, 1.7],
  ];
  for (const [y, r, h] of layers) {
    const cone = new THREE.Mesh(new THREE.ConeGeometry(r, h, 9), foliageMat);
    cone.position.y = y;
    cone.castShadow = true;
    crown.add(cone);
  }
  g.scale.setScalar(scale);
  return g;
}

function createPricklyPear() {
  const g = new THREE.Group();
  const padMat = new THREE.MeshStandardMaterial({ color: 0x578042, roughness: 0.78 });
  const fruitMat = new THREE.MeshStandardMaterial({ color: 0xe68b2c, roughness: 0.55 });
  const pads = [
    [0, 0.45, 0, 0, 0, 0.08, 0.45],
    [0.35, 1.0, 0.05, 0.1, 0.3, -0.35, 0.38],
    [-0.35, 0.95, -0.08, -0.1, -0.4, 0.32, 0.38],
    [0.05, 1.15, 0.28, 0.25, 0.6, 0.05, 0.34],
    [0.55, 1.5, 0.12, 0, 0.2, -0.18, 0.3],
  ];
  for (const [x, y, z, rx, ry, rz, s] of pads) {
    const pad = new THREE.Mesh(new THREE.SphereGeometry(s, 10, 8), padMat);
    pad.scale.set(0.95, 1.35, 0.26);
    pad.position.set(x, y, z);
    pad.rotation.set(rx, ry, rz);
    pad.castShadow = true;
    g.add(pad);
  }
  // Figues de Barbarie orangées sur les raquettes
  const fruits = [[0.55, 1.88, 0.12], [-0.42, 1.38, -0.08], [0.08, 1.56, 0.3]];
  for (const [x, y, z] of fruits) {
    const f = new THREE.Mesh(new THREE.SphereGeometry(0.085, 8, 6), fruitMat);
    f.scale.set(0.85, 1.25, 0.85);
    f.position.set(x, y, z);
    g.add(f);
  }
  return g;
}
