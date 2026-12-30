import * as THREE from '../vendor/three.module.js';

/**
 * Builds the bespoke 3D Livestock Farm Diorama matching the user's Mediterranean
 * farmyard artwork: green-roofed timber & stone barn, lean-to sheep shelter,
 * 2 spotted cows, 3 fluffy sheep, stone water trough, wooden chicken coop with
 * ramp & egg crate, rooster + 2 hens, 3 goats + small shelter, donkey,
 * duck pond with reeds/lily pads/lotus & 3 swimming ducks, cobblestone path,
 * stone gate pillars with glowing lanterns, 2 olive trees with birdhouse,
 * hay bales, wooden fences, and blooming flower bushes.
 */
export function createLivestockDiorama(palette) {
  const root = new THREE.Group();
  const animals = [];
  const ducks = [];
  const lanternMats = [];

  // --- Dedicated warm PBR materials matching the artwork ---
  const m = {
    grassRich: new THREE.MeshStandardMaterial({ color: 0x6ba836, roughness: 0.92 }),
    grassRim: new THREE.MeshStandardMaterial({ color: 0x568d2a, roughness: 0.95 }),
    dirt: new THREE.MeshStandardMaterial({ color: 0xc99c62, roughness: 0.96 }),
    rockWarm: new THREE.MeshStandardMaterial({ color: 0x9b6642, roughness: 0.92 }),
    rockGrey: new THREE.MeshStandardMaterial({ color: 0x8e8d84, roughness: 0.9 }),
    cobble: new THREE.MeshStandardMaterial({ color: 0xd9bfa0, roughness: 0.88 }),
    cobbleAlt: new THREE.MeshStandardMaterial({ color: 0xc4a482, roughness: 0.9 }),
    woodWarm: new THREE.MeshStandardMaterial({ color: 0xc87d36, roughness: 0.78 }),
    woodMid: new THREE.MeshStandardMaterial({ color: 0xa66227, roughness: 0.82 }),
    woodDark: new THREE.MeshStandardMaterial({ color: 0x6e3f19, roughness: 0.85 }),
    stoneWall: new THREE.MeshStandardMaterial({ color: 0xd4c7b4, roughness: 0.88 }),
    roofGreen: new THREE.MeshStandardMaterial({ color: 0x16804b, roughness: 0.52, metalness: 0.14 }),
    roofGreenDark: new THREE.MeshStandardMaterial({ color: 0x0f5f37, roughness: 0.58, metalness: 0.16 }),
    hay: new THREE.MeshStandardMaterial({ color: 0xe7b944, roughness: 0.92 }),
    hayDark: new THREE.MeshStandardMaterial({ color: 0xc69228, roughness: 0.94 }),
    cowBrown: new THREE.MeshStandardMaterial({ color: 0x9e4c24, roughness: 0.82 }),
    cream: new THREE.MeshStandardMaterial({ color: 0xf7f1e3, roughness: 0.85 }),
    wool: new THREE.MeshStandardMaterial({ color: 0xf3ead7, roughness: 0.94 }),
    snoutPink: new THREE.MeshStandardMaterial({ color: 0xe6b59d, roughness: 0.85 }),
    hoof: new THREE.MeshStandardMaterial({ color: 0x3b2c23, roughness: 0.9 }),
    goatBrown: new THREE.MeshStandardMaterial({ color: 0x8b522c, roughness: 0.85 }),
    donkeyGrey: new THREE.MeshStandardMaterial({ color: 0x76645a, roughness: 0.88 }),
    donkeyLight: new THREE.MeshStandardMaterial({ color: 0xd8cbbd, roughness: 0.88 }),
    henBrown: new THREE.MeshStandardMaterial({ color: 0xb85826, roughness: 0.82 }),
    roosterTeal: new THREE.MeshStandardMaterial({ color: 0x134e4a, roughness: 0.6 }),
    roosterRed: new THREE.MeshStandardMaterial({ color: 0xdc2626, roughness: 0.65 }),
    beakOrange: new THREE.MeshStandardMaterial({ color: 0xf59e0b, roughness: 0.6 }),
    pondWater: new THREE.MeshStandardMaterial({
      color: 0x2299c8,
      roughness: 0.16,
      metalness: 0.12,
      transparent: true,
      opacity: 0.92,
    }),
    pondBed: new THREE.MeshStandardMaterial({ color: 0x115e75, roughness: 0.9 }),
    lilyPad: new THREE.MeshStandardMaterial({ color: 0x3ca342, roughness: 0.72 }),
    lotusPink: new THREE.MeshStandardMaterial({ color: 0xf472b6, roughness: 0.6 }),
    reed: new THREE.MeshStandardMaterial({ color: 0x3c7a2a, roughness: 0.86 }),
    leafRich: new THREE.MeshStandardMaterial({ color: 0x457c29, roughness: 0.86 }),
    leafLight: new THREE.MeshStandardMaterial({ color: 0x6ea539, roughness: 0.85 }),
    oliveDark: new THREE.MeshStandardMaterial({ color: 0x273422, roughness: 0.5 }),
    bark: new THREE.MeshStandardMaterial({ color: 0x6b472a, roughness: 0.94 }),
    ironDark: new THREE.MeshStandardMaterial({ color: 0x22292f, roughness: 0.45, metalness: 0.55 }),
    flowerRed: new THREE.MeshStandardMaterial({ color: 0xef4444, roughness: 0.7 }),
    flowerPurple: new THREE.MeshStandardMaterial({ color: 0x9333ea, roughness: 0.7 }),
    flowerWhite: new THREE.MeshStandardMaterial({ color: 0xfefce8, roughness: 0.75 }),
    flowerOrange: new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.7 }),
  };

  // =========================================================================
  // 1. ROUNDED DIORAMA BASE, STONE RIM, CHICKEN DIRT YARD & COBBLESTONE PATH
  // =========================================================================
  const baseSoil = new THREE.Mesh(new THREE.CylinderGeometry(4.65, 4.88, 0.34, 32), m.rockWarm);
  baseSoil.position.y = 0.17;
  baseSoil.receiveShadow = true;
  baseSoil.castShadow = true;
  root.add(baseSoil);

  const grassTop = new THREE.Mesh(new THREE.CylinderGeometry(4.56, 4.65, 0.12, 32), m.grassRich);
  grassTop.position.y = 0.36;
  grassTop.receiveShadow = true;
  root.add(grassTop);

  // Sculpted perimeter boulders around the front & side base edge
  for (let i = 0; i < 28; i++) {
    const a = (i / 28) * Math.PI * 2;
    const r = 4.62 + Math.sin(i * 3.1) * 0.12;
    const rock = new THREE.Mesh(
      new THREE.DodecahedronGeometry(0.32 + (i % 3) * 0.06, 0),
      i % 4 === 0 ? m.rockGrey : m.rockWarm
    );
    rock.scale.set(1.25, 0.68, 0.95);
    rock.position.set(Math.cos(a) * r, 0.22, Math.sin(a) * r);
    rock.rotation.y = -a + 0.3;
    rock.castShadow = true;
    rock.receiveShadow = true;
    root.add(rock);
  }

  // Dirt patch for bottom-left chicken yard
  const dirtPatch = new THREE.Mesh(new THREE.CylinderGeometry(1.45, 1.5, 0.05, 18), m.dirt);
  dirtPatch.scale.set(1.12, 1, 0.85);
  dirtPatch.position.set(-1.95, 0.425, 1.9);
  dirtPatch.receiveShadow = true;
  root.add(dirtPatch);

  // Winding cobblestone path from front gate (z=+4.3) up to the central barn yard (z=-0.5)
  const pathPoints = [
    [-0.15, 4.45], [-0.15, 4.05], [-0.12, 3.62], [-0.02, 3.18],
    [0.18, 2.75], [0.35, 2.3], [0.46, 1.84], [0.42, 1.38],
    [0.32, 0.92], [0.22, 0.46], [0.18, 0.0], [0.15, -0.45],
  ];
  pathPoints.forEach(([px, pz], idx) => {
    for (let s = -1; s <= 1; s++) {
      const stone = new THREE.Mesh(
        new THREE.CylinderGeometry(0.24, 0.27, 0.05, 7),
        (idx + s) % 2 === 0 ? m.cobble : m.cobbleAlt
      );
      stone.scale.set(1.15, 1, 0.88);
      stone.position.set(px + s * 0.32 + Math.sin(idx * 2 + s) * 0.05, 0.428, pz + (s % 2) * 0.08);
      stone.rotation.y = (idx * 0.7 + s) * 0.8;
      stone.receiveShadow = true;
      root.add(stone);
    }
  });

  // =========================================================================
  // HELPER: Wooden 2-Rail Fence Segment
  // =========================================================================
  function addFence(x1, z1, x2, z2) {
    const dx = x2 - x1;
    const dz = z2 - z1;
    const len = Math.hypot(dx, dz);
    const angle = Math.atan2(dx, dz);
    const g = new THREE.Group();
    g.position.set(x1, 0.42, z1);
    g.rotation.y = angle;

    const posts = Math.max(2, Math.round(len / 0.85) + 1);
    for (let i = 0; i < posts; i++) {
      const t = i / (posts - 1);
      const post = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.62, 0.11), m.woodDark);
      post.position.set(0, 0.31, t * len);
      post.castShadow = true;
      g.add(post);
    }
    [0.24, 0.48].forEach((ry) => {
      const rail = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.09, len), m.woodWarm);
      rail.position.set(0, ry, len / 2);
      rail.castShadow = true;
      g.add(rail);
    });
    root.add(g);
  }

  // Helper: Round golden hay bale
  function createHayBale(radius = 0.42, length = 0.62) {
    const g = new THREE.Group();
    const cyl = new THREE.Mesh(new THREE.CylinderGeometry(radius, radius, length, 14), m.hay);
    cyl.rotation.z = Math.PI / 2;
    cyl.castShadow = true;
    cyl.receiveShadow = true;
    g.add(cyl);
    [-0.14, 0.14].forEach((ox) => {
      const band = new THREE.Mesh(new THREE.TorusGeometry(radius + 0.008, 0.014, 6, 16), m.hayDark);
      band.rotation.y = Math.PI / 2;
      band.position.x = ox;
      g.add(band);
    });
    return g;
  }

  // Helper: Corrugated green roof slab
  function createCorrugatedSlope(w, d, ridges = 8) {
    const g = new THREE.Group();
    const base = new THREE.Mesh(new THREE.BoxGeometry(w, 0.1, d), m.roofGreen);
    base.castShadow = true;
    base.receiveShadow = true;
    g.add(base);
    for (let i = 0; i < ridges; i++) {
      const rx = -w / 2 + 0.12 + (i * (w - 0.24)) / Math.max(1, ridges - 1);
      const rib = new THREE.Mesh(new THREE.BoxGeometry(0.07, 0.05, d + 0.04), m.roofGreenDark);
      rib.position.set(rx, 0.065, 0);
      g.add(rib);
    }
    return g;
  }

  // =========================================================================
  // 2. MAIN OPEN BARN (Top-Center: x=0.35, z=-2.45)
  // =========================================================================
  const barn = new THREE.Group();
  barn.position.set(0.35, 0.42, -2.45);

  // Back & side wooden plank walls
  const barnBack = new THREE.Mesh(new THREE.BoxGeometry(3.5, 1.95, 0.18), m.woodMid);
  barnBack.position.set(0, 0.98, -1.05);
  barnBack.castShadow = true;
  barnBack.receiveShadow = true;
  barn.add(barnBack);

  const barnLeftWall = new THREE.Mesh(new THREE.BoxGeometry(0.18, 1.95, 2.1), m.woodMid);
  barnLeftWall.position.set(-1.66, 0.98, 0);
  barnLeftWall.castShadow = true;
  barn.add(barnLeftWall);

  // Stone corner pillars
  [[-1.66, 1.02], [1.66, 1.02], [1.66, -1.02]].forEach(([px, pz]) => {
    const pillar = new THREE.Mesh(new THREE.BoxGeometry(0.36, 1.95, 0.36), m.stoneWall);
    pillar.position.set(px, 0.98, pz);
    pillar.castShadow = true;
    pillar.receiveShadow = true;
    barn.add(pillar);
  });

  // Central wooden support beams + top fascia beam
  const midPost = new THREE.Mesh(new THREE.BoxGeometry(0.16, 1.95, 0.16), m.woodWarm);
  midPost.position.set(-0.1, 0.98, 1.02);
  midPost.castShadow = true;
  barn.add(midPost);

  const frontBeam = new THREE.Mesh(new THREE.BoxGeometry(3.75, 0.18, 0.22), m.woodWarm);
  frontBeam.position.set(0, 1.96, 1.02);
  frontBeam.castShadow = true;
  barn.add(frontBeam);

  // Gable end triangles
  const gableGeo = new THREE.ConeGeometry(1.48, 0.95, 4);
  const gableMat = m.woodMid;
  [-1.62, 1.62].forEach((gx) => {
    const gable = new THREE.Mesh(gableGeo, gableMat);
    gable.scale.set(0.14, 1, 1.02);
    gable.rotation.y = Math.PI / 4;
    gable.position.set(gx, 2.42, 0);
    barn.add(gable);
  });

  // Emerald-green pitched corrugated roof
  const roofL = createCorrugatedSlope(4.15, 1.72, 11);
  roofL.position.set(0, 2.42, -0.68);
  roofL.rotation.x = -0.44;
  barn.add(roofL);

  const roofR = createCorrugatedSlope(4.15, 1.72, 11);
  roofR.position.set(0, 2.42, 0.68);
  roofR.rotation.x = 0.44;
  barn.add(roofR);

  const ridge = new THREE.Mesh(new THREE.BoxGeometry(4.22, 0.14, 0.22), m.roofGreenDark);
  ridge.position.set(0, 2.82, 0);
  barn.add(ridge);

  // Hay bales inside the barn
  const inBale1 = createHayBale(0.45, 0.72);
  inBale1.position.set(-0.75, 0.45, -0.35);
  inBale1.rotation.y = 0.2;
  barn.add(inBale1);

  const inRectBale = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.52, 0.62), m.hay);
  inRectBale.position.set(0.65, 0.26, -0.3);
  inRectBale.castShadow = true;
  barn.add(inRectBale);

  root.add(barn);

  // Stacked round hay bales to the right of the barn
  [
    [2.65, 0.84, -2.05, 0.3],
    [3.15, 0.84, -1.45, -0.2],
    [2.85, 1.48, -1.78, 0.15],
  ].forEach(([hx, hy, hz, rot]) => {
    const b = createHayBale(0.42, 0.66);
    b.position.set(hx, hy, hz);
    b.rotation.y = rot;
    root.add(b);
  });

  // =========================================================================
  // 3. LEFT LEAN-TO SHEEP SHELTER (x=-2.75, z=-1.75) + BARREL + HAY BALE
  // =========================================================================
  const shelter = new THREE.Group();
  shelter.position.set(-2.75, 0.42, -1.75);
  shelter.rotation.y = 0.28;

  [[-1.15, -0.6], [1.15, -0.6], [-1.15, 0.65], [1.15, 0.65]].forEach(([px, pz]) => {
    const post = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.42, 0.14), m.woodMid);
    post.position.set(px, 0.71, pz);
    post.castShadow = true;
    shelter.add(post);
  });
  const shelterRoof = createCorrugatedSlope(2.65, 1.65, 7);
  shelterRoof.position.set(0, 1.52, 0.02);
  shelterRoof.rotation.x = 0.24;
  shelter.add(shelterRoof);

  // Barrel & hay bale under shelter
  const barrel = new THREE.Mesh(new THREE.CylinderGeometry(0.22, 0.2, 0.56, 12), m.woodMid);
  barrel.position.set(0.72, 0.28, -0.15);
  barrel.castShadow = true;
  shelter.add(barrel);
  [-0.14, 0.14].forEach((hy) => {
    const hoop = new THREE.Mesh(new THREE.TorusGeometry(0.22, 0.015, 6, 14), m.ironDark);
    hoop.rotation.x = Math.PI / 2;
    hoop.position.set(0.72, 0.28 + hy, -0.15);
    shelter.add(hoop);
  });

  const shBale = createHayBale(0.36, 0.58);
  shBale.position.set(-0.45, 0.36, -0.08);
  shelter.add(shBale);
  root.add(shelter);

  // =========================================================================
  // 4. STONE WATER TROUGH (Center-Left: x=-1.1, z=0.45)
  // =========================================================================
  const trough = new THREE.Group();
  trough.position.set(-1.12, 0.42, 0.45);
  trough.rotation.y = 0.22;
  const troughBody = new THREE.Mesh(new THREE.BoxGeometry(1.38, 0.42, 0.58), m.stoneWall);
  troughBody.position.y = 0.21;
  troughBody.castShadow = true;
  troughBody.receiveShadow = true;
  trough.add(troughBody);
  const troughWater = new THREE.Mesh(new THREE.BoxGeometry(1.16, 0.06, 0.38), m.pondWater);
  troughWater.position.y = 0.41;
  trough.add(troughWater);
  root.add(trough);

  // =========================================================================
  // 5. WOODEN CHICKEN COOP, RAMP, EGG CRATE & HAY BASKET (Bottom-Left)
  // =========================================================================
  const coop = new THREE.Group();
  coop.position.set(-3.15, 0.42, 1.35);
  coop.rotation.y = 0.52;

  const coopBody = new THREE.Mesh(new THREE.BoxGeometry(1.12, 0.84, 0.96), m.woodWarm);
  coopBody.position.y = 0.48;
  coopBody.castShadow = true;
  coopBody.receiveShadow = true;
  coop.add(coopBody);

  // Door opening & ramp
  const coopDoor = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.44, 0.06), m.woodDark);
  coopDoor.position.set(0.1, 0.3, 0.47);
  coop.add(coopDoor);

  const ramp = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.06, 0.72), m.woodWarm);
  ramp.position.set(0.1, 0.14, 0.78);
  ramp.rotation.x = 0.34;
  ramp.castShadow = true;
  coop.add(ramp);

  // Coop emerald-green pitched roof
  const cRoofL = createCorrugatedSlope(1.32, 0.72, 5);
  cRoofL.position.set(0, 1.06, -0.26);
  cRoofL.rotation.x = -0.5;
  coop.add(cRoofL);
  const cRoofR = createCorrugatedSlope(1.32, 0.72, 5);
  cRoofR.position.set(0, 1.06, 0.26);
  cRoofR.rotation.x = 0.5;
  coop.add(cRoofR);
  root.add(coop);

  // Egg crate with 4 white eggs beside the coop
  const crate = new THREE.Group();
  crate.position.set(-1.95, 0.42, 1.32);
  const crateBox = new THREE.Mesh(new THREE.BoxGeometry(0.54, 0.26, 0.36), m.woodMid);
  crateBox.position.y = 0.18;
  crateBox.castShadow = true;
  crate.add(crateBox);
  [[-0.14, -0.05], [0.0, 0.06], [0.14, -0.04], [-0.04, -0.07]].forEach(([ex, ez]) => {
    const egg = new THREE.Mesh(new THREE.SphereGeometry(0.055, 8, 7), m.cream);
    egg.scale.set(0.85, 1.15, 0.85);
    egg.position.set(ex, 0.33, ez);
    crate.add(egg);
  });
  root.add(crate);

  // =========================================================================
  // 6. SMALL GOAT SHELTER (Middle-Right: x=3.45, z=-0.55)
  // =========================================================================
  const goatHut = new THREE.Group();
  goatHut.position.set(3.45, 0.42, -0.55);
  goatHut.rotation.y = -0.4;
  const ghBack = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.92, 0.1), m.woodMid);
  ghBack.position.set(0, 0.46, -0.42);
  ghBack.castShadow = true;
  goatHut.add(ghBack);
  [-0.44, 0.44].forEach((gx) => {
    const post = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.92, 0.1), m.woodDark);
    post.position.set(gx, 0.46, 0.42);
    post.castShadow = true;
    goatHut.add(post);
  });
  const ghRoof = createCorrugatedSlope(1.18, 1.08, 5);
  ghRoof.position.set(0, 0.98, 0);
  ghRoof.rotation.x = 0.18;
  goatHut.add(ghRoof);
  root.add(goatHut);

  // =========================================================================
  // 7. DUCK POND (Bottom-Right: x=1.95, z=2.65) + REEDS + LILY PADS + LOTUS
  // =========================================================================
  const pond = new THREE.Group();
  pond.position.set(1.95, 0.42, 2.62);

  const pondBed = new THREE.Mesh(new THREE.CylinderGeometry(1.48, 1.38, 0.08, 22), m.pondBed);
  pondBed.scale.set(1.18, 1, 0.86);
  pondBed.position.y = 0.01;
  pond.add(pondBed);

  const pondSurface = new THREE.Mesh(new THREE.CylinderGeometry(1.42, 1.42, 0.04, 22), m.pondWater);
  pondSurface.scale.set(1.16, 1, 0.84);
  pondSurface.position.y = 0.05;
  pondSurface.receiveShadow = true;
  pond.add(pondSurface);

  // River stones around pond rim
  for (let i = 0; i < 16; i++) {
    const a = (i / 16) * Math.PI * 2;
    const st = new THREE.Mesh(new THREE.DodecahedronGeometry(0.18 + (i % 2) * 0.05, 0), m.rockGrey);
    st.scale.set(1.1, 0.55, 0.9);
    st.position.set(Math.cos(a) * 1.66, 0.08, Math.sin(a) * 1.22);
    st.castShadow = true;
    pond.add(st);
  }

  // Lily pads & blooming pink lotus
  [[-0.55, 0.12, 0.3], [-0.22, 0.34, 0.22], [0.25, 0.55, 0.2]].forEach(([lx, lz, lr]) => {
    const pad = new THREE.Mesh(new THREE.CylinderGeometry(lr, lr, 0.02, 12), m.lilyPad);
    pad.position.set(lx, 0.078, lz);
    pond.add(pad);
  });
  const lotus = new THREE.Group();
  lotus.position.set(-0.55, 0.11, 0.12);
  for (let p = 0; p < 6; p++) {
    const a = (p / 6) * Math.PI * 2;
    const petal = new THREE.Mesh(new THREE.SphereGeometry(0.08, 6, 5), m.lotusPink);
    petal.scale.set(0.65, 0.5, 1.35);
    petal.position.set(Math.cos(a) * 0.08, 0.02, Math.sin(a) * 0.08);
    petal.rotation.y = -a;
    lotus.add(petal);
  }
  const lotusCore = new THREE.Mesh(new THREE.SphereGeometry(0.055, 7, 6), m.hay);
  lotusCore.position.y = 0.04;
  lotus.add(lotusCore);
  pond.add(lotus);

  // Pond reeds
  [[-1.35, -0.55], [-1.18, -0.78], [1.35, -0.42], [1.22, -0.68]].forEach(([rx, rz]) => {
    for (let b = 0; b < 4; b++) {
      const blade = new THREE.Mesh(new THREE.ConeGeometry(0.035, 0.62 + b * 0.08, 5), m.reed);
      blade.position.set(rx + (b - 1.5) * 0.06, 0.32, rz + (b % 2) * 0.05);
      blade.rotation.z = (b - 1.5) * 0.12;
      pond.add(blade);
    }
  });
  root.add(pond);

  // =========================================================================
  // 8. WOODEN FENCES, FRONT GATE & GLOWING STONE GATE LANTERNS
  // =========================================================================
  // Cow paddock front fence + hay mound
  addFence(-1.15, -0.35, 1.85, -0.35);
  const cowHay = new THREE.Mesh(new THREE.ConeGeometry(0.48, 0.34, 9), m.hay);
  cowHay.position.set(0.15, 0.58, -0.62);
  root.add(cowHay);

  // Sheep pen fences (left)
  addFence(-4.15, -0.8, -4.15, 0.65);
  addFence(-4.15, 0.65, -1.75, 0.65);

  // Chicken yard fences (bottom-left)
  addFence(-3.85, 2.25, -1.05, 3.65);
  addFence(-1.75, 1.05, -0.25, 1.95);
  addFence(-0.25, 1.95, -0.95, 3.55);

  // Goat & donkey pen fences (right)
  addFence(1.25, -0.05, 3.95, 0.45);
  addFence(1.15, 1.35, 3.65, 1.65);
  addFence(1.15, 0.15, 1.15, 1.35);

  // Pond front fence (bottom-right)
  addFence(0.65, 3.85, 3.35, 3.35);

  // Front wooden gate + 2 stone pillars with glowing lanterns
  addFence(-0.85, 3.85, 0.45, 3.85);
  [[-0.95, 3.85], [0.55, 3.85]].forEach(([px, pz]) => {
    const pillar = new THREE.Mesh(new THREE.BoxGeometry(0.38, 0.86, 0.38), m.stoneWall);
    pillar.position.set(px, 0.85, pz);
    pillar.castShadow = true;
    root.add(pillar);
    const cap = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.08, 0.46), m.rockGrey);
    cap.position.set(px, 1.31, pz);
    root.add(cap);

    // Black lantern frame + warm glowing glass core
    const lanternGlass = new THREE.MeshStandardMaterial({
      color: 0xfef08a,
      emissive: 0xf59e0b,
      emissiveIntensity: 1.15,
      roughness: 0.2,
    });
    lanternMats.push(lanternGlass);
    const glass = new THREE.Mesh(new THREE.BoxGeometry(0.2, 0.24, 0.2), lanternGlass);
    glass.position.set(px, 1.48, pz);
    root.add(glass);
    const roof = new THREE.Mesh(new THREE.ConeGeometry(0.22, 0.16, 4), m.ironDark);
    roof.rotation.y = Math.PI / 4;
    roof.position.set(px, 1.68, pz);
    root.add(roof);
  });

  // =========================================================================
  // 9. SCULPTED 3D ANIMALS (Cows, Sheep, Goats, Donkey, Chickens & Ducks)
  // =========================================================================
  function createSpottedCow() {
    const g = new THREE.Group();
    const body = new THREE.Mesh(new THREE.BoxGeometry(0.62, 0.56, 1.12), m.cream);
    body.position.y = 0.72;
    body.castShadow = true;
    g.add(body);
    // Warm reddish-brown cow spots
    const spot1 = new THREE.Mesh(new THREE.BoxGeometry(0.65, 0.36, 0.48), m.cowBrown);
    spot1.position.set(0, 0.76, -0.18);
    g.add(spot1);
    const spot2 = new THREE.Mesh(new THREE.BoxGeometry(0.64, 0.28, 0.32), m.cowBrown);
    spot2.position.set(0, 0.7, 0.32);
    g.add(spot2);

    const headGroup = new THREE.Group();
    headGroup.position.set(0, 0.86, 0.68);
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.36, 0.42), m.cowBrown);
    head.castShadow = true;
    headGroup.add(head);
    const snout = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.2, 0.2), m.snoutPink);
    snout.position.set(0, -0.08, 0.24);
    headGroup.add(snout);
    [-0.14, 0.14].forEach((hx) => {
      const horn = new THREE.Mesh(new THREE.ConeGeometry(0.04, 0.16, 6), m.cream);
      horn.position.set(hx, 0.24, -0.04);
      horn.rotation.z = hx > 0 ? -0.35 : 0.35;
      headGroup.add(horn);
      const ear = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.08, 0.08), m.cowBrown);
      ear.position.set(hx * 1.45, 0.1, -0.06);
      headGroup.add(ear);
    });
    g.add(headGroup);

    [[-0.2, -0.38], [0.2, -0.38], [-0.2, 0.38], [0.2, 0.38]].forEach(([lx, lz]) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.065, 0.055, 0.48, 7), m.cream);
      leg.position.set(lx, 0.24, lz);
      leg.castShadow = true;
      g.add(leg);
      const hoof = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 0.08, 7), m.hoof);
      hoof.position.set(lx, 0.04, lz);
      g.add(hoof);
    });
    g.userData.head = headGroup;
    return g;
  }

  function createFluffySheep(scale = 1) {
    const g = new THREE.Group();
    const woolMain = new THREE.Mesh(new THREE.DodecahedronGeometry(0.38, 1), m.wool);
    woolMain.scale.set(0.95, 0.85, 1.25);
    woolMain.position.y = 0.52;
    woolMain.castShadow = true;
    g.add(woolMain);
    // Extra wool puffs for fluffy silhouette
    [[-0.14, 0.58, -0.18], [0.14, 0.58, 0.12], [0, 0.66, -0.05]].forEach(([wx, wy, wz]) => {
      const puff = new THREE.Mesh(new THREE.DodecahedronGeometry(0.22, 0), m.wool);
      puff.position.set(wx, wy, wz);
      g.add(puff);
    });

    const headGroup = new THREE.Group();
    headGroup.position.set(0, 0.62, 0.48);
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.24, 0.3), m.cream);
    head.castShadow = true;
    headGroup.add(head);
    [-0.15, 0.15].forEach((ex) => {
      const ear = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.06, 0.08), m.cream);
      ear.position.set(ex, 0.05, -0.04);
      headGroup.add(ear);
    });
    g.add(headGroup);

    [[-0.14, -0.22], [0.14, -0.22], [-0.14, 0.22], [0.14, 0.22]].forEach(([lx, lz]) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.042, 0.036, 0.34, 6), m.hoof);
      leg.position.set(lx, 0.17, lz);
      leg.castShadow = true;
      g.add(leg);
    });
    g.scale.setScalar(scale);
    g.userData.head = headGroup;
    return g;
  }

  function createGoat(bodyMat) {
    const g = new THREE.Group();
    const body = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.38, 0.72), bodyMat);
    body.position.y = 0.56;
    body.castShadow = true;
    g.add(body);

    const headGroup = new THREE.Group();
    headGroup.position.set(0, 0.78, 0.42);
    const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.11, 0.28, 7), bodyMat);
    neck.position.set(0, -0.1, -0.08);
    neck.rotation.x = 0.4;
    headGroup.add(neck);
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.2, 0.22, 0.32), bodyMat);
    head.castShadow = true;
    headGroup.add(head);
    [-0.07, 0.07].forEach((hx) => {
      const horn = new THREE.Mesh(new THREE.ConeGeometry(0.03, 0.18, 5), m.hoof);
      horn.position.set(hx, 0.16, -0.06);
      horn.rotation.x = -0.45;
      headGroup.add(horn);
    });
    g.add(headGroup);

    [[-0.12, -0.24], [0.12, -0.24], [-0.12, 0.24], [0.12, 0.24]].forEach(([lx, lz]) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.032, 0.42, 6), bodyMat);
      leg.position.set(lx, 0.21, lz);
      leg.castShadow = true;
      g.add(leg);
    });
    g.userData.head = headGroup;
    return g;
  }

  function createDonkey() {
    const g = new THREE.Group();
    const body = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.46, 0.94), m.donkeyGrey);
    body.position.y = 0.68;
    body.castShadow = true;
    g.add(body);

    const headGroup = new THREE.Group();
    headGroup.position.set(0, 0.92, 0.56);
    const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.15, 0.36, 7), m.donkeyGrey);
    neck.position.set(0, -0.14, -0.1);
    neck.rotation.x = 0.45;
    headGroup.add(neck);
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.24, 0.38), m.donkeyGrey);
    head.castShadow = true;
    headGroup.add(head);
    const muzzle = new THREE.Mesh(new THREE.BoxGeometry(0.2, 0.16, 0.16), m.donkeyLight);
    muzzle.position.set(0, -0.04, 0.22);
    headGroup.add(muzzle);
    // Signature long donkey ears
    [-0.08, 0.08].forEach((ex) => {
      const ear = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.28, 0.08), m.donkeyGrey);
      ear.position.set(ex, 0.24, -0.08);
      ear.rotation.z = ex > 0 ? -0.18 : 0.18;
      headGroup.add(ear);
    });
    g.add(headGroup);

    [[-0.16, -0.34], [0.16, -0.34], [-0.16, 0.34], [0.16, 0.34]].forEach(([lx, lz]) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.052, 0.044, 0.48, 7), m.donkeyGrey);
      leg.position.set(lx, 0.24, lz);
      leg.castShadow = true;
      g.add(leg);
    });
    g.userData.head = headGroup;
    return g;
  }

  function createPoultry(bodyMat, isRooster = false) {
    const g = new THREE.Group();
    const sc = isRooster ? 1.18 : 0.96;
    const body = new THREE.Mesh(new THREE.SphereGeometry(0.18, 9, 8), bodyMat);
    body.scale.set(0.88, 0.86, 1.24);
    body.position.y = 0.24;
    body.castShadow = true;
    g.add(body);

    const head = new THREE.Mesh(new THREE.SphereGeometry(0.1, 8, 7), isRooster ? m.henBrown : bodyMat);
    head.position.set(0, 0.42, 0.18);
    g.add(head);
    const comb = new THREE.Mesh(new THREE.BoxGeometry(0.04, isRooster ? 0.11 : 0.06, 0.11), m.roosterRed);
    comb.position.set(0, isRooster ? 0.54 : 0.51, 0.18);
    g.add(comb);
    const beak = new THREE.Mesh(new THREE.ConeGeometry(0.036, 0.1, 5), m.beakOrange);
    beak.rotation.x = Math.PI / 2;
    beak.position.set(0, 0.41, 0.3);
    g.add(beak);
    if (isRooster) {
      for (let f = -1; f <= 1; f++) {
        const feather = new THREE.Mesh(new THREE.SphereGeometry(0.12, 7, 6), m.roosterTeal);
        feather.scale.set(0.35, 1.2, 0.95);
        feather.position.set(f * 0.05, 0.38, -0.24);
        feather.rotation.x = -0.45;
        g.add(feather);
      }
    }
    [-0.05, 0.05].forEach((lx) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.016, 0.016, 0.14, 5), m.beakOrange);
      leg.position.set(lx, 0.07, 0);
      g.add(leg);
    });
    g.scale.setScalar(sc);
    return g;
  }

  function createDuck() {
    const g = new THREE.Group();
    const body = new THREE.Mesh(new THREE.SphereGeometry(0.18, 9, 8), m.cream);
    body.scale.set(0.9, 0.72, 1.32);
    body.position.y = 0.12;
    body.castShadow = true;
    g.add(body);
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.1, 8, 7), m.cream);
    head.position.set(0, 0.27, 0.18);
    g.add(head);
    const bill = new THREE.Mesh(new THREE.BoxGeometry(0.07, 0.038, 0.12), m.beakOrange);
    bill.position.set(0, 0.25, 0.29);
    g.add(bill);
    return g;
  }

  // Place 2 spotted cows in front of barn
  [[-0.45, -1.15, 0.35, 0.2], [0.85, -0.95, -0.55, 1.8]].forEach(([x, z, rot, ph]) => {
    const cow = createSpottedCow();
    cow.position.set(x, 0.42, z);
    cow.rotation.y = rot;
    root.add(cow);
    animals.push({ mesh: cow, phase: ph, kind: 'graze' });
  });

  // Place 3 fluffy sheep on top-left pasture
  [[-3.25, -0.1, 0.6, 0.95, 0.5], [-2.55, -0.55, 0.3, 1.05, 1.6], [-2.05, 0.05, 0.85, 0.98, 2.7]].forEach(([x, z, rot, sc, ph]) => {
    const sh = createFluffySheep(sc);
    sh.position.set(x, 0.42, z);
    sh.rotation.y = rot;
    root.add(sh);
    animals.push({ mesh: sh, phase: ph, kind: 'graze' });
  });

  // Place 3 goats (2 cream, 1 brown) on middle-right
  [[1.85, -0.35, 0.45, m.cream, 0.9], [2.55, -0.22, -0.4, m.goatBrown, 2.1], [3.08, -0.05, -0.7, m.cream, 3.3]].forEach(([x, z, rot, mat, ph]) => {
    const goat = createGoat(mat);
    goat.position.set(x, 0.42, z);
    goat.rotation.y = rot;
    root.add(goat);
    animals.push({ mesh: goat, phase: ph, kind: 'graze' });
  });

  // Place donkey in middle-lower-right pen
  const donkey = createDonkey();
  donkey.position.set(2.35, 0.42, 0.95);
  donkey.rotation.y = -1.25;
  root.add(donkey);
  animals.push({ mesh: donkey, phase: 1.4, kind: 'graze' });

  // Place 3 poultry (brown hen, white hen, colorful rooster) in bottom-left yard
  [
    [-2.45, 2.35, 0.75, m.henBrown, false, 0.3],
    [-1.75, 2.48, -0.65, m.cream, false, 1.7],
    [-1.18, 2.15, -1.1, m.henBrown, true, 2.8],
  ].forEach(([x, z, rot, mat, isR, ph]) => {
    const bird = createPoultry(mat, isR);
    bird.position.set(x, 0.45, z);
    bird.rotation.y = rot;
    root.add(bird);
    animals.push({ mesh: bird, phase: ph, kind: 'peck' });
  });

  // Place 3 swimming ducks on the pond
  [
    [0.25, -0.18, 0.8, 0.0],
    [0.95, -0.05, -1.2, 2.1],
    [0.65, 0.42, 2.4, 4.2],
  ].forEach(([dx, dz, rot, ph]) => {
    const duck = createDuck();
    duck.position.set(dx, 0.06, dz);
    duck.rotation.y = rot;
    pond.add(duck);
    ducks.push({ mesh: duck, baseX: dx, baseZ: dz, baseRot: rot, phase: ph });
  });

  // =========================================================================
  // 10. TWO OLIVE TREES (WITH WOODEN BIRDHOUSE) & FLOWER BUSHES
  // =========================================================================
  function createDioramaOlive(withBirdhouse = false) {
    const g = new THREE.Group();
    const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.28, 1.65, 8), m.bark);
    trunk.position.y = 0.82;
    trunk.castShadow = true;
    g.add(trunk);

    [
      [0, 2.05, 0, 0.92],
      [-0.62, 1.82, 0.22, 0.68],
      [0.64, 1.86, -0.18, 0.72],
      [0.12, 2.38, -0.25, 0.64],
      [-0.28, 1.95, -0.48, 0.62],
    ].forEach(([cx, cy, cz, cr], idx) => {
      const puff = new THREE.Mesh(
        new THREE.DodecahedronGeometry(cr, 1),
        idx % 2 === 0 ? m.leafRich : m.leafLight
      );
      puff.position.set(cx, cy, cz);
      puff.castShadow = true;
      puff.receiveShadow = true;
      g.add(puff);
    });

    // Little dark olives tucked in the canopy
    [[-0.45, 2.05, 0.55], [0.35, 2.25, 0.48], [0.68, 1.82, 0.35], [-0.15, 2.48, 0.38]].forEach(([ox, oy, oz]) => {
      const olive = new THREE.Mesh(new THREE.SphereGeometry(0.065, 6, 5), m.oliveDark);
      olive.position.set(ox, oy, oz);
      g.add(olive);
    });

    if (withBirdhouse) {
      const bh = new THREE.Group();
      bh.position.set(0.32, 1.38, 0.36);
      const box = new THREE.Mesh(new THREE.BoxGeometry(0.3, 0.34, 0.26), m.woodWarm);
      box.castShadow = true;
      bh.add(box);
      const roof = new THREE.Mesh(new THREE.ConeGeometry(0.28, 0.18, 4), m.woodMid);
      roof.rotation.y = Math.PI / 4;
      roof.position.y = 0.25;
      bh.add(roof);
      const hole = new THREE.Mesh(new THREE.CircleGeometry(0.055, 8), m.hoof);
      hole.position.set(0, 0.03, 0.135);
      bh.add(hole);
      g.add(bh);
    }
    return g;
  }

  const oliveLeft = createDioramaOlive(false);
  oliveLeft.position.set(-2.95, 0.4, -3.15);
  oliveLeft.scale.setScalar(1.05);
  root.add(oliveLeft);

  const oliveRight = createDioramaOlive(true);
  oliveRight.position.set(2.95, 0.4, -3.05);
  oliveRight.scale.setScalar(1.08);
  root.add(oliveRight);

  // Colorful flower bushes around the fences & cobblestone path
  const bushSpots = [
    [-4.05, -0.55, m.flowerOrange],
    [-3.7, 0.95, m.flowerRed],
    [-3.25, 2.75, m.flowerPurple],
    [-1.45, 3.72, m.flowerPurple],
    [0.85, 1.35, m.flowerRed],
    [3.85, -1.65, m.flowerOrange],
    [3.95, 1.05, m.flowerRed],
    [0.2, 4.05, m.flowerWhite],
  ];
  bushSpots.forEach(([bx, bz, fMat], idx) => {
    const bush = new THREE.Group();
    bush.position.set(bx, 0.42, bz);
    const shrub = new THREE.Mesh(new THREE.DodecahedronGeometry(0.32, 0), idx % 2 === 0 ? m.leafRich : m.leafLight);
    shrub.scale.set(1.2, 0.85, 1.1);
    shrub.position.y = 0.22;
    shrub.castShadow = true;
    bush.add(shrub);
    for (let f = 0; f < 4; f++) {
      const a = (f / 4) * Math.PI * 2 + idx;
      const fl = new THREE.Mesh(new THREE.SphereGeometry(0.065, 6, 5), fMat);
      fl.position.set(Math.cos(a) * 0.22, 0.34 + (f % 2) * 0.06, Math.sin(a) * 0.22);
      bush.add(fl);
    }
    root.add(bush);
  });

  // Living animation loop for all animals, ducks, pond & gate lanterns
  function animate(elapsed) {
    for (const a of animals) {
      if (a.kind === 'peck') {
        const peck = Math.max(0, Math.sin(elapsed * 4.4 + a.phase));
        a.mesh.rotation.x = peck * 0.22;
      } else if (a.mesh.userData.head) {
        a.mesh.userData.head.rotation.x = Math.sin(elapsed * 1.45 + a.phase) * 0.16;
      }
    }
    for (const d of ducks) {
      d.mesh.position.x = d.baseX + Math.cos(elapsed * 0.75 + d.phase) * 0.14;
      d.mesh.position.z = d.baseZ + Math.sin(elapsed * 0.75 + d.phase) * 0.1;
      d.mesh.position.y = 0.065 + Math.sin(elapsed * 2.6 + d.phase) * 0.015;
      d.mesh.rotation.y = d.baseRot + Math.sin(elapsed * 0.75 + d.phase) * 0.32;
    }
    for (const lm of lanternMats) {
      lm.emissiveIntensity = 1.0 + Math.sin(elapsed * 3.0) * 0.22;
    }
  }

  function setAlert(hasAlert) {
    const color = hasAlert ? 0xf97316 : 0xf59e0b;
    for (const lm of lanternMats) {
      lm.emissive.setHex(color);
    }
  }

  return { group: root, animate, setAlert };
}
