import * as THREE from '../../vendor/three/three.module.js';

/**
 * Monde méditerranéen tunisien photoréaliste :
 * - Ciel & éclairage IBL par vrais HDRIs Poly Haven (.hdr : Jour, Coucher, Nuit)
 * - Terrain PBR photoscanné (Diffuse + NormalGL + AO/Roughness) avec modulation chromatique naturelle
 * - Cour & chemins organiques en gravier calcaire photoscanné + murets en pierre sèche (tabia)
 * - 12 000 brins d'herbe 3D GPU-instancés animés par le vent (1 seul draw call)
 * - Arbres méditerranéens photoscannés (searsia_lucida), arbustes (shrub_01/02), rochers (boulder_01)
 * - Cigognes blanches de Tunisie (Bellarej - stork.glb) animées au vol (AnimationMixer)
 */
export async function buildRealisticWorld(scene, renderer, registry) {
  const worldGroup = new THREE.Group();
  scene.add(worldGroup);

  const mixers = [];
  const windShaders = [];
  const nightLights = [];
  const emissiveWindows = [];
  const flyingStorks = [];

  // --- 1. ÉCLAIRAGE DIRECTIONNEL SOLAIRE HAUTE PRÉCISION + OMBRES DOUCES ---
  const sunLight = new THREE.DirectionalLight(0xfff2dc, 2.8);
  sunLight.position.set(34, 28, 26);
  sunLight.castShadow = true;
  sunLight.shadow.mapSize.set(2048, 2048);
  sunLight.shadow.camera.near = 4;
  sunLight.shadow.camera.far = 130;
  const d = 34;
  sunLight.shadow.camera.left = -d;
  sunLight.shadow.camera.right = d;
  sunLight.shadow.camera.top = d;
  sunLight.shadow.camera.bottom = -d;
  sunLight.shadow.bias = -0.00035;
  sunLight.shadow.normalBias = 0.025;
  scene.add(sunLight);

  const hemiLight = new THREE.HemisphereLight(0xd8ecff, 0x7c6844, 0.55);
  scene.add(hemiLight);

  // --- 2. CHARGEMENT MATÉRIAUX PBR PHOTOSCANNÉS DU MONDE ---
  const [grassMat, gravelMat, stoneMat] = await Promise.all([
    registry.loadPBRMaterial('grass', {
      repeat: [26, 26],
      normalScale: 1.15,
      roughness: 0.92,
      envMapIntensity: 0.75,
    }),
    registry.loadPBRMaterial('gravel', {
      repeat: [7, 7],
      normalScale: 1.1,
      roughness: 0.9,
      envMapIntensity: 0.65,
    }),
    registry.loadPBRMaterial('stone', {
      repeat: [5, 1.2],
      normalScale: 1.25,
      roughness: 0.88,
      envMapIntensity: 0.7,
    }),
  ]);

  // --- 3. TERRAIN MÉDITERRANÉEN (VALLÉE + COLLINES DU CAP BON + VERTEX COLORS) ---
  const terrainGeo = new THREE.PlaneGeometry(240, 240, 150, 150);
  terrainGeo.rotateX(-Math.PI / 2);
  terrainGeo.setAttribute('uv2', terrainGeo.attributes.uv);

  const pos = terrainGeo.attributes.position;
  const colors = new Float32Array(pos.count * 3);
  const cLush = new THREE.Color(0x9bb57d);
  const cWarm = new THREE.Color(0xc8b58b);
  const cHill = new THREE.Color(0x8d9e6f);
  const tmpCol = new THREE.Color();

  function terrainHeightAt(x, z) {
    const dist = Math.hypot(x, z);
    if (dist <= 23.5) return 0;
    const t = Math.min(1, (dist - 23.5) / 52);
    const smooth = t * t * (3 - 2 * t);
    const wave =
      Math.sin(x * 0.042) * Math.cos(z * 0.038) * 6.8 +
      Math.sin(x * 0.085 + 1.4) * Math.sin(z * 0.075) * 2.6 +
      2.4;
    const northRidge = z < -18 ? Math.min(10.5, (-z - 18) * 0.14) : 0;
    return smooth * (Math.max(0.3, wave) + northRidge);
  }

  for (let i = 0; i < pos.count; i++) {
    const x = pos.getX(i);
    const z = pos.getZ(i);
    const y = terrainHeightAt(x, z);
    pos.setY(i, y);

    // Modulation naturelle de teinte pour casser toute répétition de texture
    const n = 0.5 + 0.5 * Math.sin(x * 0.11 + Math.cos(z * 0.09) * 2.2);
    tmpCol.copy(cLush).lerp(cWarm, n * 0.48);
    if (y > 2.0) tmpCol.lerp(cHill, Math.min(1, (y - 2) / 9) * 0.45);
    colors[i * 3] = tmpCol.r;
    colors[i * 3 + 1] = tmpCol.g;
    colors[i * 3 + 2] = tmpCol.b;
  }
  terrainGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));
  terrainGeo.computeVertexNormals();

  grassMat.vertexColors = true;
  const terrain = new THREE.Mesh(terrainGeo, grassMat);
  terrain.receiveShadow = true;
  worldGroup.add(terrain);

  // --- 4. COUR CENTRALE & ALLÉES DE FERME EN GRAVIER CALCAIRE PHOTOSCANNÉ ---
  gravelMat.polygonOffset = true;
  gravelMat.polygonOffsetFactor = -1;

  const courtyardGeo = new THREE.CylinderGeometry(8.2, 8.6, 0.055, 48);
  const courtyard = new THREE.Mesh(courtyardGeo, gravelMat);
  courtyard.position.set(0.8, 0.022, 3.8);
  courtyard.receiveShadow = true;
  worldGroup.add(courtyard);

  // Bordure en pierres calcaires autour de la cour centrale
  for (let i = 0; i < 36; i++) {
    const a = (i / 36) * Math.PI * 2;
    // Laisse des passages ouverts là où partent les chemins
    const deg = ((a * 180) / Math.PI + 360) % 360;
    if ((deg > 15 && deg < 42) || (deg > 145 && deg < 175) || (deg > 205 && deg < 235) || (deg > 315 && deg < 342)) {
      continue;
    }
    const curb = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.14, 0.28), stoneMat);
    curb.position.set(0.8 + Math.cos(a) * 8.35, 0.07, 3.8 + Math.sin(a) * 8.35);
    curb.rotation.y = -a + Math.PI / 2;
    curb.castShadow = true;
    curb.receiveShadow = true;
    worldGroup.add(curb);
  }

  const roadDefs = [
    { x: -6.0, z: 6.4, len: 12.0, w: 2.6, rot: -0.32 }, // vers Tracteur / Atelier
    { x: -7.2, z: -1.6, len: 13.0, w: 2.4, rot: 0.62 }, // vers Élevage
    { x: 8.4, z: 5.8, len: 11.8, w: 2.6, rot: -0.24 },  // vers Boutique
    { x: -1.6, z: -5.5, len: 11.5, w: 2.3, rot: 1.38 }, // vers Parcelles
    { x: 6.8, z: -4.4, len: 11.8, w: 2.3, rot: -0.82 }, // vers Irrigation
    { x: 11.2, z: 0.4, len: 11.8, w: 2.2, rot: -0.35 }, // vers Résidus
  ];
  for (const r of roadDefs) {
    const seg = new THREE.Mesh(new THREE.BoxGeometry(r.len, 0.045, r.w), gravelMat);
    seg.position.set(r.x, 0.018, r.z);
    seg.rotation.y = r.rot;
    seg.receiveShadow = true;
    worldGroup.add(seg);
  }

  // --- 5. MURETS EN PIERRE SÈCHE MÉDITERRANÉENS (TABIA) ---
  const walls = [
    { x: -22.5, z: 2.5, len: 24, rot: Math.PI / 2 },
    { x: 23.5, z: 1.5, len: 23, rot: Math.PI / 2 },
    { x: -11.5, z: 18.8, len: 18, rot: 0.05 },
    { x: 12.5, z: 18.4, len: 18, rot: -0.05 },
  ];
  for (const w of walls) {
    const m = new THREE.Mesh(new THREE.BoxGeometry(w.len, 0.95, 0.52), stoneMat);
    m.position.set(w.x, 0.47, w.z);
    m.rotation.y = w.rot;
    m.castShadow = true;
    m.receiveShadow = true;
    worldGroup.add(m);
  }

  // --- 6. PRAIRIE D'HERBE 3D INSTANCIÉE ANIMÉE AU VENT (11 500 BRINS, 1 DRAW CALL) ---
  const grassBladeGeo = createCurvedGrassBladeGeometry();
  const grassBladeMat = new THREE.MeshStandardMaterial({
    color: 0x6f8f46,
    roughness: 0.78,
    metalness: 0.0,
    side: THREE.DoubleSide,
  });

  const windUniforms = { uTime: { value: 0 } };
  grassBladeMat.onBeforeCompile = (shader) => {
    shader.uniforms.uTime = windUniforms.uTime;
    shader.vertexShader =
      `uniform float uTime;\n` +
      shader.vertexShader.replace(
        '#include <begin_vertex>',
        `
        #include <begin_vertex>
        vec4 worldInst = instanceMatrix * vec4(0.0, 0.0, 0.0, 1.0);
        float sway = sin(uTime * 1.85 + worldInst.x * 0.45 + worldInst.z * 0.38) * 0.14
                   + cos(uTime * 2.9 + worldInst.x * 0.9) * 0.05;
        float bend = pow(max(0.0, position.y / 0.42), 1.6);
        transformed.x += sway * bend;
        transformed.z += sway * 0.5 * bend;
        `
      );
  };
  windShaders.push(windUniforms);

  const BLADE_COUNT = 11500;
  const instGrass = new THREE.InstancedMesh(grassBladeGeo, grassBladeMat, BLADE_COUNT);
  instGrass.receiveShadow = true;

  const dummy = new THREE.Object3D();
  const bladeCol = new THREE.Color();
  let placed = 0;
  let seed = 1337;
  const rand = () => {
    seed = (seed * 16807) % 2147483647;
    return (seed - 1) / 2147483646;
  };

  for (let attempt = 0; attempt < BLADE_COUNT * 3 && placed < BLADE_COUNT; attempt++) {
    const gx = (rand() - 0.5) * 58;
    const gz = (rand() - 0.5) * 52;
    // Évite la cour centrale en gravier, la maison et les lits labourés
    if (Math.hypot(gx - 0.8, gz - 3.8) < 8.7) continue;
    if (gx > -2.8 && gx < 5.2 && gz > -6.0 && gz < 0.8) continue;
    if (gx > -10.5 && gx < 1.2 && gz > -17.5 && gz < -9.5) continue;

    const gy = terrainHeightAt(gx, gz);
    dummy.position.set(gx, gy, gz);
    dummy.rotation.set(0, rand() * Math.PI * 2, (rand() - 0.5) * 0.15);
    const sc = 0.65 + rand() * 0.85;
    dummy.scale.set(sc, sc * (0.8 + rand() * 0.55), sc);
    dummy.updateMatrix();
    instGrass.setMatrixAt(placed, dummy.matrix);

    // Variation réaliste vert sauge / prairie méditerranéenne fondue avec le terrain PBR
    bladeCol.setHSL(0.23 + (rand() - 0.5) * 0.04, 0.26 + rand() * 0.14, 0.28 + rand() * 0.12);
    instGrass.setColorAt(placed, bladeCol);
    placed++;
  }
  instGrass.count = placed;
  instGrass.instanceMatrix.needsUpdate = true;
  if (instGrass.instanceColor) instGrass.instanceColor.needsUpdate = true;
  worldGroup.add(instGrass);

  // --- 7. VÉGÉTATION & ROCHERS PHOTOSCANNÉS (POLY HAVEN) EN PÉRIPHÉRIE ---
  await Promise.all([
    registry.loadModel('ph_tree', 'public/3d/models/ph/searsia_lucida/searsia_lucida_1k.gltf'),
    registry.loadModel('ph_shrub2', 'public/3d/models/ph/shrub_02/shrub_02_1k.gltf'),
    registry.loadModel('ph_boulder', 'public/3d/models/ph/boulder_01/boulder_01_1k.gltf'),
    registry.loadModel('stork', 'public/3d/models/stork.glb'),
  ]);

  // Quelques arbres méditerranéens photoscannés encadrant le domaine
  const perimeterTrees = [
    [-20.5, -13.5, 4.2, 0.4],
    [21.0, -12.5, 4.4, 2.1],
    [-18.5, 15.2, 3.9, 1.3],
    [19.5, 14.8, 4.0, 3.8],
    [3.5, -21.0, 4.5, 5.0],
  ];
  for (const [tx, tz, th, rot] of perimeterTrees) {
    const tr = registry.instantiate('ph_tree', { targetHeight: th });
    if (tr) {
      tr.position.set(tx, terrainHeightAt(tx, tz) - 0.08, tz);
      tr.rotation.y = rot;
      worldGroup.add(tr);
    }
  }

  // Arbustes méditerranéens photoscannés le long des murets et chemins
  const shrubSpots = [
    ['ph_shrub2', -9.2, 7.6, 1.05],
    ['ph_shrub2', 9.2, 7.8, 1.0],
    ['ph_shrub2', -21.2, 8.5, 1.25],
    ['ph_shrub2', -21.0, -2.2, 1.15],
    ['ph_shrub2', 22.0, 5.5, 1.2],
    ['ph_shrub2', 21.8, -7.2, 1.2],
    ['ph_shrub2', -5.5, 17.5, 1.1],
    ['ph_shrub2', 7.2, 17.2, 1.15],
    ['ph_shrub2', -12.0, -18.5, 1.3],
    ['ph_shrub2', 14.5, -18.2, 1.25],
  ];
  for (const [key, sx, sz, sh] of shrubSpots) {
    const sb = registry.instantiate(key, { targetHeight: sh });
    if (sb) {
      sb.position.set(sx, terrainHeightAt(sx, sz) - 0.04, sz);
      sb.rotation.y = sx * 1.3 + sz;
      worldGroup.add(sb);
    }
  }

  // Rochers calcaires photoscannés
  const rockSpots = [
    [-21.5, 12.2, 1.25, 0.5],
    [22.2, 10.5, 1.15, 2.2],
    [-16.5, -17.5, 1.6, 1.1],
    [17.5, -16.5, 1.45, 3.4],
    [8.2, 17.8, 0.95, 0.9],
  ];
  for (const [rx, rz, rh, rot] of rockSpots) {
    const rk = registry.instantiate('ph_boulder', { targetHeight: rh });
    if (rk) {
      rk.position.set(rx, terrainHeightAt(rx, rz) - 0.12, rz);
      rk.rotation.y = rot;
      worldGroup.add(rk);
    }
  }

  // --- 8. CIGOGNES BLANCHES TUNISIENNES ANIMÉES (STORK.GLB + ANIMATIONMIXER) ---
  for (let i = 0; i < 3; i++) {
    const stork = registry.instantiate('stork', {
      targetSpan: 1.55,
      skinned: true,
      castShadow: false,
    });
    if (!stork) continue;
    if (stork.userData.animations?.length) {
      const mixer = new THREE.AnimationMixer(stork.userData.innerRoot);
      const action = mixer.clipAction(stork.userData.animations[0]);
      action.timeScale = 0.85 + i * 0.1;
      action.play();
      mixer.update(i * 0.4);
      mixers.push(mixer);
    }
    stork.userData.flight = {
      radius: 17 + i * 5.5,
      height: 12.5 + i * 2.2,
      speed: 0.22 + i * 0.04,
      phase: i * 2.1,
    };
    worldGroup.add(stork);
    flyingStorks.push(stork);
  }

  // --- 9. POUSSIÈRES DORÉES / POLLEN AU SOLEIL & LUCIOLES LA NUIT ---
  const moteCount = 90;
  const motePos = new Float32Array(moteCount * 3);
  for (let i = 0; i < moteCount; i++) {
    motePos[i * 3] = (Math.random() - 0.5) * 42;
    motePos[i * 3 + 1] = 0.7 + Math.random() * 5.5;
    motePos[i * 3 + 2] = (Math.random() - 0.5) * 36;
  }
  const moteGeo = new THREE.BufferGeometry();
  moteGeo.setAttribute('position', new THREE.BufferAttribute(motePos, 3));
  const moteMat = new THREE.PointsMaterial({
    color: 0xffe9a6,
    size: 0.16,
    transparent: true,
    opacity: 0.45,
    blending: THREE.AdditiveBlending,
    depthWrite: false,
  });
  const motes = new THREE.Points(moteGeo, moteMat);
  scene.add(motes);

  // --- 10. GESTIONNAIRE D'AMBIANCE HDRI (JOUR / COUCHER / NUIT) ---
  const hdriUrls = {
    day: 'public/3d/hdri/day.hdr',
    sunset: 'public/3d/hdri/sunset.hdr',
    night: 'public/3d/hdri/night.hdr',
  };

  async function setAtmosphere(mode) {
    const validMode = hdriUrls[mode] ? mode : 'day';
    const entry = await registry.loadHDRI(validMode, hdriUrls[validMode]);
    if (entry) {
      scene.environment = entry.env;
      scene.background = entry.bg;
      scene.backgroundBlurriness = 0.012;
    }

    if (validMode === 'sunset') {
      scene.environmentIntensity = 0.85;
      scene.backgroundIntensity = 0.95;
      sunLight.color.setHex(0xff9e54);
      sunLight.intensity = 2.4;
      sunLight.position.set(-36, 11, -22);
      hemiLight.color.setHex(0xffb480);
      hemiLight.groundColor.setHex(0x4b3624);
      hemiLight.intensity = 0.5;
      scene.fog = new THREE.FogExp2(0xd89c72, 0.0052);
      renderer.toneMappingExposure = 1.02;
      moteMat.opacity = 0.68;
      moteMat.size = 0.2;
    } else if (validMode === 'night') {
      scene.environmentIntensity = 0.35;
      scene.backgroundIntensity = 0.45;
      sunLight.color.setHex(0x90b8ff);
      sunLight.intensity = 0.65;
      sunLight.position.set(-24, 30, -18);
      hemiLight.color.setHex(0x28406e);
      hemiLight.groundColor.setHex(0x121b15);
      hemiLight.intensity = 0.38;
      scene.fog = new THREE.FogExp2(0x0b1524, 0.0082);
      renderer.toneMappingExposure = 0.98;
      moteMat.opacity = 0.88;
      moteMat.size = 0.24;
    } else {
      scene.environmentIntensity = 0.92;
      scene.backgroundIntensity = 1.02;
      sunLight.color.setHex(0xfff1d6);
      sunLight.intensity = 2.85;
      sunLight.position.set(34, 24, 26);
      hemiLight.color.setHex(0xd6ecff);
      hemiLight.groundColor.setHex(0x826d45);
      hemiLight.intensity = 0.52;
      scene.fog = new THREE.FogExp2(0xd9e5e8, 0.0034);
      renderer.toneMappingExposure = 1.04;
      moteMat.opacity = 0.38;
      moteMat.size = 0.15;
    }

    const lampFactor = validMode === 'night' ? 1.0 : (validMode === 'sunset' ? 0.55 : 0.0);
    for (const l of nightLights) {
      l.intensity = (l.userData.maxIntensity || 6.0) * lampFactor;
    }
    for (const m of emissiveWindows) {
      m.emissiveIntensity = validMode === 'night' ? 1.85 : (validMode === 'sunset' ? 0.85 : 0.06);
    }
  }

  function updateWorld(elapsed, dt) {
    for (const u of windShaders) u.uTime.value = elapsed;
    for (const mx of mixers) mx.update(dt);

    for (const st of flyingStorks) {
      const f = st.userData.flight;
      const a = elapsed * f.speed + f.phase;
      st.position.set(
        Math.cos(a) * f.radius,
        f.height + Math.sin(elapsed * 1.1 + f.phase) * 0.55,
        Math.sin(a) * f.radius
      );
      // Oriente la cigogne dans la direction tangente à sa trajectoire circulaire
      st.rotation.y = -a;
    }

    motes.rotation.y = elapsed * 0.022;
    motes.position.y = Math.sin(elapsed * 0.7) * 0.18;
  }

  return {
    worldGroup,
    sunLight,
    nightLights,
    emissiveWindows,
    mixers,
    setAtmosphere,
    updateWorld,
  };
}

/**
 * Brin d'herbe 3D courbé à 3 segments (léger en triangles, rendu organique réaliste).
 */
function createCurvedGrassBladeGeometry() {
  const w = 0.026;
  const h = 0.23;
  const positions = new Float32Array([
    -w, 0, 0,
     w, 0, 0,
    -w * 0.72, h * 0.45, 0.02,
     w * 0.72, h * 0.45, 0.02,
    -w * 0.35, h * 0.8, 0.06,
     w * 0.35, h * 0.8, 0.06,
     0, h, 0.11,
  ]);
  const indices = [
    0, 1, 2,  1, 3, 2,
    2, 3, 4,  3, 5, 4,
    4, 5, 6,
  ];
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}
