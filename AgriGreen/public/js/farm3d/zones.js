import * as THREE from '../../vendor/three/three.module.js';
import {
  createAwningTexture,
  createCowSpotTexture,
  createFurrowTextures,
  createSignTexture,
  createSolarPanelTexture,
  createStuccoTextures,
  createTireTreadTexture,
  createTunisianDoorTexture,
  createTunisianFlagTexture,
  createWaterTexture,
  createWoodTextures,
  createWoolTexture,
} from './textures.js';
import { createOliveTree } from './world.js';

/**
 * Construit les 9 zones interactives détaillées de la ferme tunisienne 3D :
 * 1. equipements (Tracteur réaliste + remorque + établi)
 * 2. elevage     (Enclos ombragé + 5 moutons Barbarins + vache laitière)
 * 3. parcelles   (Champs labourés : blé doré, tomates tuteurées, jeunes oliviers)
 * 4. irrigation  (Bassin d'eau solaire + rampes goutte-à-goutte + 3 asperseurs rotatifs)
 * 5. boutique    (Étal AgriGreen Store + auvent rayé + caisses d'olives, huile & sacs)
 * 6. residus     (Aire de compostage 3 bacs + ballots de paille + grignons + brouette)
 * 7. conseils    (Agriculteur discutant avec une agronome + carnet sous l'olivier)
 * 8. forum       (Cercle de 3 agriculteurs autour du thé à la menthe + bulles de discussion)
 * 9. depenses    (Maison tunisienne Dar El Fellah + drapeau + panneaux solaires + registre)
 */
export function buildInteractiveZones(scene, worldAnimatables) {
  const zones = new Map();
  const clickables = [];
  const dynamicUpdaters = [];

  const shared = {
    wood: createWoodTextures('#8d5d34', '#583519'),
    woodLight: createWoodTextures('#b68652', '#7a522c'),
    stucco: createStuccoTextures(),
    furrow: createFurrowTextures(),
    tire: createTireTreadTexture(),
    wool: createWoolTexture(),
    cowSpot: createCowSpotTexture(),
    awning: createAwningTexture(),
    solar: createSolarPanelTexture(),
    water: createWaterTexture(),
    flag: createTunisianFlagTexture(),
    door: createTunisianDoorTexture(),
  };

  function registerZone(id, group, anchorPos, camOffset, hitboxSize) {
    group.userData.zoneId = id;
    group.traverse((child) => {
      if (child.isMesh) {
        child.userData.zoneId = id;
      }
    });

    // Hitbox invisible généreuse pour rendre le survol/clic ultra-fluide
    const hitMat = new THREE.MeshBasicMaterial({ visible: false });
    const hitMesh = new THREE.Mesh(
      new THREE.BoxGeometry(hitboxSize[0], hitboxSize[1], hitboxSize[2]),
      hitMat
    );
    hitMesh.position.set(0, hitboxSize[1] / 2, 0);
    hitMesh.userData.zoneId = id;
    hitMesh.userData.isHitbox = true;
    group.add(hitMesh);

    // Anneau lumineux subtil au sol lors du survol
    const ringGeo = new THREE.RingGeometry(
      Math.max(hitboxSize[0], hitboxSize[2]) * 0.48,
      Math.max(hitboxSize[0], hitboxSize[2]) * 0.53,
      44
    );
    ringGeo.rotateX(-Math.PI / 2);
    const ringMat = new THREE.MeshBasicMaterial({
      color: 0xf4d26a,
      transparent: true,
      opacity: 0,
      side: THREE.DoubleSide,
      depthWrite: false,
    });
    const ring = new THREE.Mesh(ringGeo, ringMat);
    ring.position.y = 0.08;
    group.add(ring);

    scene.add(group);
    clickables.push(group);

    zones.set(id, {
      id,
      group,
      ring,
      ringMat,
      anchor: new THREE.Vector3(
        group.position.x + anchorPos[0],
        group.position.y + anchorPos[1],
        group.position.z + anchorPos[2]
      ),
      camTarget: new THREE.Vector3(
        group.position.x,
        group.position.y + 1.5,
        group.position.z
      ),
      camPos: new THREE.Vector3(
        group.position.x + camOffset[0],
        group.position.y + camOffset[1],
        group.position.z + camOffset[2]
      ),
      hovered: false,
      baseScale: 1,
    });
  }

  // =========================================================================
  // 1. ÉQUIPEMENTS AGRICOLES : TRACTEUR RÉALISTE + REMORQUE + RÂTELIER
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-13.0, 0, 8.5);
    g.rotation.y = 0.55;

    const tractor = buildTractor(shared, worldAnimatables);
    g.add(tractor);

    // Remorque agricole en bois attelée derrière
    const trailer = buildFarmTrailer(shared);
    trailer.position.set(0, 0, -4.35);
    g.add(trailer);

    // Fumée douce sortant du pot d'échappement + légère vibration moteur
    const smokePuffs = [];
    const puffMat = new THREE.MeshStandardMaterial({
      color: 0xe6e4de,
      transparent: true,
      opacity: 0.32,
      roughness: 1,
      depthWrite: false,
    });
    for (let i = 0; i < 6; i++) {
      const p = new THREE.Mesh(new THREE.SphereGeometry(0.11, 8, 6), puffMat.clone());
      p.position.set(0.56, 2.75 + i * 0.25, 1.05);
      p.userData.phase = i / 6;
      tractor.add(p);
      smokePuffs.push(p);
    }

    dynamicUpdaters.push((t) => {
      // Micro-vibration moteur au ralenti
      tractor.position.y = Math.sin(t * 24) * 0.006;
      for (const p of smokePuffs) {
        const life = (t * 0.55 + p.userData.phase) % 1;
        p.position.y = 2.68 + life * 1.65;
        p.position.x = 0.56 + Math.sin(life * 5) * 0.14;
        p.scale.setScalar(0.55 + life * 1.9);
        p.material.opacity = (1 - life) * 0.34;
      }
    });

    registerZone('equipements', g, [0, 3.6, 0.2], [5.8, 4.4, 7.2], [5.2, 3.8, 8.4]);
  }

  // =========================================================================
  // 2. ÉLEVAGE & SANTÉ ANIMALE : ENCLOS + 5 MOUTONS BARBARINS + VACHE LAITIÈRE
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-14.5, 0, -6.5);

    const fenceMat = new THREE.MeshStandardMaterial({
      map: shared.wood.map,
      bumpMap: shared.wood.bumpMap,
      bumpScale: 0.06,
      roughness: 0.88,
    });

    // Sol d'enclos en herbe/paille claire
    const pastureFloor = new THREE.Mesh(
      new THREE.BoxGeometry(10.6, 0.05, 9.2),
      new THREE.MeshStandardMaterial({ color: 0x8d9754, roughness: 0.96 })
    );
    pastureFloor.position.y = 0.02;
    pastureFloor.receiveShadow = true;
    g.add(pastureFloor);

    // Clôture en bois (poteaux + 2 lisses horizontales, ouverture côté cour)
    buildWoodenFence(g, 10.6, 9.2, fenceMat);

    // Abri ombragé en bois pour le troupeau
    const shelter = new THREE.Group();
    shelter.position.set(-2.6, 0, -2.6);
    for (const [px, pz] of [[-1.9, -1.3], [1.9, -1.3], [-1.9, 1.3], [1.9, 1.3]]) {
      const post = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.1, 2.35, 8), fenceMat);
      post.position.set(px, 1.18, pz);
      post.castShadow = true;
      shelter.add(post);
    }
    const roof = new THREE.Mesh(
      new THREE.BoxGeometry(4.4, 0.14, 3.3),
      new THREE.MeshStandardMaterial({ map: shared.woodLight.map, roughness: 0.85 })
    );
    roof.position.set(0, 2.42, 0);
    roof.rotation.x = 0.14;
    roof.castShadow = true;
    roof.receiveShadow = true;
    shelter.add(roof);
    g.add(shelter);

    // Abreuvoir en pierre + eau bleue
    const trough = new THREE.Mesh(
      new THREE.BoxGeometry(1.9, 0.55, 0.72),
      new THREE.MeshStandardMaterial({ color: 0xb9ae99, roughness: 0.9 })
    );
    trough.position.set(2.4, 0.27, -2.8);
    trough.castShadow = true;
    g.add(trough);
    const troughWater = new THREE.Mesh(
      new THREE.BoxGeometry(1.65, 0.08, 0.5),
      new THREE.MeshStandardMaterial({ color: 0x3ba6c4, roughness: 0.18, metalness: 0.15 })
    );
    troughWater.position.set(2.4, 0.54, -2.8);
    g.add(troughWater);

    // 5 Moutons Barbarins tunisiens (laine texturée + queue grasse + tête noire/rousse)
    const sheepList = [];
    const sheepLayout = [
      [-1.4, 1.6, 0.6, 1.05],
      [0.6, 2.2, -0.9, 0.95],
      [2.5, 0.9, -2.1, 1.0],
      [-2.8, 0.5, 1.2, 0.9],
      [0.4, -0.3, 2.4, 0.85],
    ];
    for (const [sx, sz, rot, sc] of sheepLayout) {
      const sheep = buildBarbarineSheep(shared.wool);
      sheep.position.set(sx, 0, sz);
      sheep.rotation.y = rot;
      sheep.scale.setScalar(sc);
      sheep.userData.phase = sx * 1.7 + sz;
      sheep.userData.baseRot = rot;
      g.add(sheep);
      sheepList.push(sheep);
    }

    // 1 Vache laitière Holstein
    const cow = buildDairyCow(shared.cowSpot);
    cow.position.set(2.6, 0, -0.8);
    cow.rotation.y = -0.85;
    g.add(cow);

    dynamicUpdaters.push((t) => {
      for (const s of sheepList) {
        const ph = s.userData.phase;
        // Mouvement réaliste de broutage (tête qui s'abaisse doucement)
        if (s.userData.headPivot) {
          const graze = Math.sin(t * 1.15 + ph);
          s.userData.headPivot.rotation.x = graze > 0 ? graze * 0.42 : graze * 0.1;
          s.userData.headPivot.rotation.y = Math.sin(t * 0.65 + ph) * 0.18;
        }
        s.position.y = Math.abs(Math.sin(t * 1.6 + ph)) * 0.025;
      }
      if (cow.userData.headPivot) {
        cow.userData.headPivot.rotation.x = Math.sin(t * 0.85) * 0.22;
      }
      if (cow.userData.tail) {
        cow.userData.tail.rotation.z = Math.sin(t * 3.2) * 0.28;
      }
    });

    registerZone('elevage', g, [0, 3.2, 0], [8.5, 5.2, 7.5], [11.0, 3.2, 9.6]);
  }

  // =========================================================================
  // 3. PARCELLES & CULTURES : SILLONS LABOURÉS, BLÉ DORÉ, TOMATES & OLIVIERS
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-4.8, 0, -13.6);

    const furrowMat = new THREE.MeshStandardMaterial({
      map: shared.furrow.map,
      bumpMap: shared.furrow.bumpMap,
      bumpScale: 0.22,
      roughness: 0.95,
    });

    // Parcelle A : Blé dur tunisien doré
    const wheatBed = new THREE.Mesh(new THREE.BoxGeometry(5.8, 0.16, 7.2), furrowMat);
    wheatBed.position.set(-3.4, 0.08, 0);
    wheatBed.receiveShadow = true;
    g.add(wheatBed);

    const wheatGroup = new THREE.Group();
    const stalkMat = new THREE.MeshStandardMaterial({ color: 0xd9a843, roughness: 0.85 });
    const earMat = new THREE.MeshStandardMaterial({ color: 0xeac25e, roughness: 0.78 });
    for (let r = 0; r < 6; r++) {
      for (let c = 0; c < 11; c++) {
        const stalk = new THREE.Group();
        const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.035, 0.95, 5), stalkMat);
        stem.position.y = 0.48;
        const ear = new THREE.Mesh(new THREE.CapsuleGeometry(0.055, 0.22, 4, 6), earMat);
        ear.position.y = 1.02;
        ear.rotation.z = 0.15;
        stalk.add(stem, ear);
        stalk.position.set(-5.7 + r * 0.92 + ((c % 2) * 0.15), 0.14, -3.0 + c * 0.6);
        wheatGroup.add(stalk);
      }
    }
    g.add(wheatGroup);

    // Parcelle B : Maraîchage (rangées de tomates tuteurées + fruits rouges)
    const tomBed = new THREE.Mesh(new THREE.BoxGeometry(5.6, 0.16, 7.2), furrowMat);
    tomBed.position.set(3.2, 0.08, 0);
    tomBed.receiveShadow = true;
    g.add(tomBed);

    const vineMat = new THREE.MeshStandardMaterial({ color: 0x326e30, roughness: 0.8 });
    const stakeMat = new THREE.MeshStandardMaterial({ color: 0x87633e, roughness: 0.9 });
    const tomatoMat = new THREE.MeshStandardMaterial({ color: 0xd92d20, roughness: 0.35, metalness: 0.05 });
    for (let row = 0; row < 4; row++) {
      const rx = 1.15 + row * 1.35;
      for (let p = 0; p < 5; p++) {
        const rz = -2.6 + p * 1.3;
        const stake = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.035, 1.35, 6), stakeMat);
        stake.position.set(rx, 0.78, rz);
        stake.castShadow = true;
        g.add(stake);

        const bush = new THREE.Mesh(new THREE.DodecahedronGeometry(0.42, 1), vineMat);
        bush.position.set(rx, 0.65, rz);
        bush.scale.set(1.0, 1.25, 0.95);
        bush.castShadow = true;
        g.add(bush);

        // Tomates mûres visibles
        for (let k = 0; k < 3; k++) {
          const ang = k * 2.1 + p;
          const tom = new THREE.Mesh(new THREE.SphereGeometry(0.085, 8, 6), tomatoMat);
          tom.position.set(rx + Math.cos(ang) * 0.34, 0.55 + k * 0.18, rz + Math.sin(ang) * 0.34);
          g.add(tom);
        }
      }
    }

    // Pancarte en bois "Parcelles • Bio"
    const post = new THREE.Mesh(
      new THREE.CylinderGeometry(0.06, 0.07, 1.45, 7),
      new THREE.MeshStandardMaterial({ map: shared.wood.map, roughness: 0.9 })
    );
    post.position.set(0, 0.72, 3.8);
    post.castShadow = true;
    g.add(post);

    const signBoard = new THREE.Mesh(
      new THREE.BoxGeometry(1.85, 0.72, 0.08),
      new THREE.MeshStandardMaterial({
        map: createSignTexture('PARCELLES', 'Blé · Tomates · Olivier', '#195432', '#f0cf73'),
        roughness: 0.65,
      })
    );
    signBoard.position.set(0, 1.35, 3.82);
    signBoard.castShadow = true;
    g.add(signBoard);

    dynamicUpdaters.push((t) => {
      wheatGroup.rotation.z = Math.sin(t * 1.55) * 0.032;
    });

    registerZone('parcelles', g, [0, 3.1, 0], [3.5, 6.2, 11.2], [12.8, 2.4, 8.2]);
  }

  // =========================================================================
  // 4. IRRIGATION : BASSIN SOLAIRE + POMPE + GOUTTE-À-GOUTTE + 3 ASPERSEURS
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(10.5, 0, -11.8);

    // Bassin de stockage d'eau en pierre/béton blanchi
    const wallMat = new THREE.MeshStandardMaterial({
      map: shared.stucco.map,
      bumpMap: shared.stucco.bumpMap,
      bumpScale: 0.08,
      roughness: 0.85,
    });
    const basinOuter = new THREE.Mesh(new THREE.CylinderGeometry(2.55, 2.7, 1.25, 24), wallMat);
    basinOuter.position.set(-2.2, 0.62, -1.2);
    basinOuter.castShadow = true;
    basinOuter.receiveShadow = true;
    g.add(basinOuter);

    const waterMesh = new THREE.Mesh(
      new THREE.CylinderGeometry(2.3, 2.3, 0.14, 24),
      new THREE.MeshPhysicalMaterial({
        map: shared.water,
        color: 0x3ec0db,
        roughness: 0.12,
        metalness: 0.08,
        clearcoat: 0.85,
        clearcoatRoughness: 0.1,
      })
    );
    waterMesh.position.set(-2.2, 1.18, -1.2);
    g.add(waterMesh);

    // Panneau solaire alimentant la pompe d'irrigation
    const solarStand = new THREE.Mesh(
      new THREE.CylinderGeometry(0.08, 0.1, 1.5, 8),
      new THREE.MeshStandardMaterial({ color: 0x454e54, metalness: 0.6, roughness: 0.4 })
    );
    solarStand.position.set(-2.2, 0.75, 2.2);
    solarStand.castShadow = true;
    g.add(solarStand);

    const solarPanel = new THREE.Mesh(
      new THREE.BoxGeometry(1.75, 0.08, 1.2),
      new THREE.MeshStandardMaterial({
        map: shared.solar,
        roughness: 0.22,
        metalness: 0.55,
      })
    );
    solarPanel.position.set(-2.2, 1.55, 2.2);
    solarPanel.rotation.x = 0.42;
    solarPanel.castShadow = true;
    g.add(solarPanel);

    // Tuyaux d'irrigation noirs + parcelle irriguée verte
    const pipeMat = new THREE.MeshStandardMaterial({ color: 0x20272b, roughness: 0.5, metalness: 0.25 });
    const greenPlot = new THREE.Mesh(
      new THREE.BoxGeometry(5.4, 0.12, 6.4),
      new THREE.MeshStandardMaterial({ color: 0x457335, roughness: 0.92 })
    );
    greenPlot.position.set(2.4, 0.06, 0.4);
    greenPlot.receiveShadow = true;
    g.add(greenPlot);

    const mainPipe = new THREE.Mesh(new THREE.CylinderGeometry(0.075, 0.075, 6.8, 10), pipeMat);
    mainPipe.rotation.z = Math.PI / 2;
    mainPipe.position.set(1.2, 0.16, 0.4);
    g.add(mainPipe);

    // 3 Asperseurs rotatifs en laiton + jets de gouttelettes animées
    const brassMat = new THREE.MeshStandardMaterial({ color: 0xd4a44a, metalness: 0.78, roughness: 0.25 });
    const dropMat = new THREE.MeshBasicMaterial({
      color: 0xb8f3ff,
      transparent: true,
      opacity: 0.78,
    });
    const sprinklers = [];
    const sprCoords = [[1.2, -1.6], [2.5, 0.5], [3.6, 2.3]];

    for (const [sx, sz] of sprCoords) {
      const riser = new THREE.Mesh(new THREE.CylinderGeometry(0.045, 0.055, 1.05, 8), pipeMat);
      riser.position.set(sx, 0.56, sz);
      riser.castShadow = true;
      g.add(riser);

      const head = new THREE.Group();
      head.position.set(sx, 1.12, sz);
      const nozzle = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.08, 0.08), brassMat);
      head.add(nozzle);

      // Gouttelettes formant deux arcs d'eau réalistes
      const drops = [];
      for (let d = 0; d < 12; d++) {
        const drop = new THREE.Mesh(new THREE.SphereGeometry(0.048, 6, 5), dropMat);
        drop.userData = { side: d % 2 === 0 ? 1 : -1, phase: (d / 12) };
        head.add(drop);
        drops.push(drop);
      }
      g.add(head);
      sprinklers.push({ head, drops, offset: sx + sz });
    }

    dynamicUpdaters.push((t) => {
      shared.water.offset.x = (t * 0.03) % 1;
      shared.water.offset.y = Math.sin(t * 0.5) * 0.05;
      for (const sp of sprinklers) {
        sp.head.rotation.y = t * 1.9 + sp.offset;
        for (const d of sp.drops) {
          const p = (t * 1.45 + d.userData.phase) % 1;
          const dist = 0.16 + p * 1.55;
          const arcY = Math.sin(p * Math.PI) * 0.68 - p * 0.78;
          d.position.set(d.userData.side * dist, arcY, 0);
          d.scale.setScalar(0.65 + Math.sin(p * Math.PI) * 0.65);
        }
      }
    });

    registerZone('irrigation', g, [0.4, 3.0, 0], [-4.5, 5.4, 9.8], [10.6, 2.8, 7.8]);
  }

  // =========================================================================
  // 5. BOUTIQUE AGRICOLE : STAND EN BOIS + AUVENT RAYÉ + PRODUITS DU TERROIR
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(14.5, 0, 8.5);
    g.rotation.y = -0.58;

    const woodMat = new THREE.MeshStandardMaterial({
      map: shared.wood.map,
      bumpMap: shared.wood.bumpMap,
      bumpScale: 0.06,
      roughness: 0.85,
    });
    const lightWoodMat = new THREE.MeshStandardMaterial({
      map: shared.woodLight.map,
      roughness: 0.82,
    });

    // Comptoir principal en bois
    const counter = new THREE.Mesh(new THREE.BoxGeometry(4.8, 1.08, 1.85), woodMat);
    counter.position.set(0, 0.54, 0);
    counter.castShadow = true;
    counter.receiveShadow = true;
    g.add(counter);

    const counterTop = new THREE.Mesh(new THREE.BoxGeometry(5.1, 0.12, 2.1), lightWoodMat);
    counterTop.position.set(0, 1.12, 0.05);
    counterTop.castShadow = true;
    counterTop.receiveShadow = true;
    g.add(counterTop);

    // 4 poteaux soutenant l'auvent rayé vert & crème
    for (const [px, pz] of [[-2.3, -0.85], [2.3, -0.85], [-2.3, 0.85], [2.3, 0.85]]) {
      const post = new THREE.Mesh(new THREE.BoxGeometry(0.16, 3.05, 0.16), woodMat);
      post.position.set(px, 1.52, pz);
      post.castShadow = true;
      g.add(post);
    }

    const awning = new THREE.Mesh(
      new THREE.BoxGeometry(5.5, 0.12, 2.85),
      new THREE.MeshStandardMaterial({ map: shared.awning, roughness: 0.85 })
    );
    awning.position.set(0, 3.12, 0.15);
    awning.rotation.x = 0.22;
    awning.castShadow = true;
    g.add(awning);

    // Enseigne "AgriGreen Store"
    const storeSign = new THREE.Mesh(
      new THREE.BoxGeometry(3.4, 0.82, 0.1),
      new THREE.MeshStandardMaterial({
        map: createSignTexture('AGRIGREEN STORE', 'Achat · Vente directe', '#114d2e', '#f5d477'),
        roughness: 0.5,
      })
    );
    storeSign.position.set(0, 3.65, 0.55);
    storeSign.castShadow = true;
    g.add(storeSign);

    // Caisses de produits agricoles (olives vertes, tomates, oranges, jarres d'huile, sacs)
    const crateItems = [
      [-1.6, 0x5c8b34], // olives vertes
      [-0.55, 0xd83224], // tomates
      [0.5, 0xe88b1e], // agrumes / oranges du Cap Bon
    ];
    for (const [cx, itemColor] of crateItems) {
      const crate = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.34, 0.72), lightWoodMat);
      crate.position.set(cx, 1.34, 0.18);
      crate.castShadow = true;
      g.add(crate);

      const prodMat = new THREE.MeshStandardMaterial({ color: itemColor, roughness: 0.45 });
      for (let k = 0; k < 7; k++) {
        const fruit = new THREE.Mesh(new THREE.SphereGeometry(0.11, 8, 6), prodMat);
        fruit.position.set(
          cx + ((k % 3) - 1) * 0.22,
          1.54 + (k > 5 ? 0.1 : 0),
          0.18 + (Math.floor(k / 3) - 0.6) * 0.22
        );
        g.add(fruit);
      }
    }

    // Jarres d'huile d'olive tunisienne sur le comptoir
    const jugMat = new THREE.MeshStandardMaterial({ color: 0xb96c3b, roughness: 0.68 });
    for (const jx of [1.45, 1.85]) {
      const jug = new THREE.Mesh(new THREE.LatheGeometry([
        new THREE.Vector2(0.1, 0),
        new THREE.Vector2(0.18, 0.2),
        new THREE.Vector2(0.14, 0.42),
        new THREE.Vector2(0.07, 0.55),
        new THREE.Vector2(0.1, 0.62),
      ], 12), jugMat);
      jug.position.set(jx, 1.18, 0.15);
      jug.castShadow = true;
      g.add(jug);
    }

    // Sacs de céréales en toile de jute devant le comptoir
    const sackMat = new THREE.MeshStandardMaterial({ color: 0xc9b086, roughness: 0.95 });
    for (const [sx, sz] of [[-1.6, 1.35], [-0.9, 1.42], [1.65, 1.32]]) {
      const sack = new THREE.Mesh(new THREE.SphereGeometry(0.36, 10, 8), sackMat);
      sack.scale.set(0.9, 1.25, 0.78);
      sack.position.set(sx, 0.42, sz);
      sack.castShadow = true;
      g.add(sack);
    }

    // Lanterne suspendue chaleureuse (s'allume au coucher & la nuit!)
    const lanternMat = new THREE.MeshStandardMaterial({
      color: 0xffe4a1,
      emissive: 0xffae38,
      emissiveIntensity: 0.2,
    });
    const lantern = new THREE.Mesh(new THREE.SphereGeometry(0.16, 10, 8), lanternMat);
    lantern.position.set(0, 2.7, 0.8);
    g.add(lantern);
    worldAnimatables.windowMats.push(lanternMat);

    const storeLight = new THREE.PointLight(0xffb454, 0, 11, 1.7);
    storeLight.position.set(0, 2.6, 0.95);
    storeLight.userData.maxIntensity = 6.5;
    g.add(storeLight);
    worldAnimatables.nightLights.push(storeLight);

    registerZone('boutique', g, [0, 5.15, 0.2], [-6.2, 4.6, 7.6], [6.2, 4.2, 4.4]);
  }

  // =========================================================================
  // 6. VALORISATION DES RÉSIDUS : COMPOSTEURS + BALLOTS DE PAILLE + GRIGNONS
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(18.5, 0, -2.5);
    g.rotation.y = -0.45;

    const timberMat = new THREE.MeshStandardMaterial({ map: shared.wood.map, roughness: 0.92 });
    const humusMat = new THREE.MeshStandardMaterial({ color: 0x3b2a1d, roughness: 0.98 });
    const strawMat = new THREE.MeshStandardMaterial({ color: 0xd9b35b, roughness: 0.95 });

    // 3 bacs de compostage en bois avec monticules de compost riche
    for (let i = 0; i < 3; i++) {
      const bx = -2.2 + i * 2.2;
      const back = new THREE.Mesh(new THREE.BoxGeometry(2.05, 1.15, 0.14), timberMat);
      back.position.set(bx, 0.58, -1.5);
      back.castShadow = true;
      g.add(back);

      const left = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.15, 1.9), timberMat);
      left.position.set(bx - 0.98, 0.58, -0.58);
      left.castShadow = true;
      g.add(left);

      const right = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.15, 1.9), timberMat);
      right.position.set(bx + 0.98, 0.58, -0.58);
      right.castShadow = true;
      g.add(right);

      const mound = new THREE.Mesh(new THREE.ConeGeometry(0.88, 0.95, 12), humusMat);
      mound.position.set(bx, 0.45, -0.6);
      mound.scale.set(1.05, 0.85, 0.95);
      mound.castShadow = true;
      g.add(mound);
    }

    // Ballots de paille cylindriques dorés empilés
    const baleGeo = new THREE.CylinderGeometry(0.68, 0.68, 1.25, 16);
    baleGeo.rotateZ(Math.PI / 2);
    const baleCoords = [[-2.0, 0.68, 1.85], [-0.55, 0.68, 1.85], [-1.28, 1.85, 1.85]];
    for (const [x, y, z] of baleCoords) {
      const bale = new THREE.Mesh(baleGeo, strawMat);
      bale.position.set(x, y, z);
      bale.castShadow = true;
      bale.receiveShadow = true;
      g.add(bale);
    }

    // Brouette métallique verte chargée de compost
    const wb = new THREE.Group();
    wb.position.set(1.9, 0, 1.55);
    wb.rotation.y = 0.65;
    const tray = new THREE.Mesh(
      new THREE.BoxGeometry(0.95, 0.42, 0.68),
      new THREE.MeshStandardMaterial({ color: 0x1b6d43, metalness: 0.45, roughness: 0.5 })
    );
    tray.position.set(0, 0.58, 0);
    tray.castShadow = true;
    wb.add(tray);
    const wheel = new THREE.Mesh(
      new THREE.TorusGeometry(0.2, 0.06, 8, 14),
      new THREE.MeshStandardMaterial({ color: 0x222528, roughness: 0.85 })
    );
    wheel.position.set(0.62, 0.25, 0);
    wb.add(wheel);
    g.add(wb);

    registerZone('residus', g, [0, 3.0, 0], [-7.5, 4.8, 6.2], [7.6, 2.8, 5.8]);
  }

  // =========================================================================
  // 7. CONSEILS ÉCOLOGIQUES : AGRICULTEUR & AGRONOME EN CONSULTATION TERRAIN
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-4.6, 0, 9.6);

    // Jeune olivier d'observation + bac d'échantillons de sol
    const tree = createOliveTree(0.76);
    tree.position.set(-1.35, 0, -0.7);
    g.add(tree);

    const sampleBox = new THREE.Mesh(
      new THREE.BoxGeometry(1.15, 0.42, 0.72),
      new THREE.MeshStandardMaterial({ map: shared.woodLight.map, roughness: 0.85 })
    );
    sampleBox.position.set(0.1, 0.21, -0.75);
    sampleBox.castShadow = true;
    g.add(sampleBox);

    // Agriculteur tunisien (chapeau de paille + gilet bleu)
    const farmer = buildPerson({
      shirt: 0x2f5e8f,
      pants: 0x423a32,
      hat: 'straw',
      skin: 0xd49c74,
    });
    farmer.position.set(-0.62, 0, 0.45);
    farmer.rotation.y = 1.15;
    g.add(farmer);

    // Agronome / Experte (veste kaki + carnet blanc ouvert)
    const expert = buildPerson({
      shirt: 0x9d8a5e,
      pants: 0x353c34,
      hat: 'none',
      skin: 0xdba57e,
      holdsBook: true,
    });
    expert.position.set(0.75, 0, 0.35);
    expert.rotation.y = -1.25;
    g.add(expert);

    dynamicUpdaters.push((t) => {
      if (expert.userData.rightArm) {
        expert.userData.rightArm.rotation.x = -0.85 + Math.sin(t * 2.4) * 0.16;
      }
      if (farmer.userData.head) {
        farmer.userData.head.rotation.x = Math.sin(t * 1.9) * 0.1;
      }
    });

    registerZone('conseils', g, [0, 3.2, 0], [3.5, 3.6, 6.8], [4.4, 3.4, 3.8]);
  }

  // =========================================================================
  // 8. FORUM D'ENTRAIDE : GRAND OLIVIER + 3 AGRICULTEURS + THÉ + BULLES
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(4.8, 0, 7.2);

    // Grand olivier centenaire ombrageant la discussion
    const grandOlive = createOliveTree(1.22);
    grandOlive.position.set(0, 0, -1.65);
    g.add(grandOlive);

    // Table rustique en bois + plateau de thé à la menthe tunisien
    const tblMat = new THREE.MeshStandardMaterial({ map: shared.wood.map, roughness: 0.86 });
    const tableTop = new THREE.Mesh(new THREE.CylinderGeometry(0.95, 0.95, 0.1, 18), tblMat);
    tableTop.position.set(0, 0.78, 0.25);
    tableTop.castShadow = true;
    tableTop.receiveShadow = true;
    g.add(tableTop);
    const tableLeg = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.22, 0.78, 10), tblMat);
    tableLeg.position.set(0, 0.39, 0.25);
    g.add(tableLeg);

    // Plateau argenté + théière
    const tray = new THREE.Mesh(
      new THREE.CylinderGeometry(0.34, 0.3, 0.04, 16),
      new THREE.MeshStandardMaterial({ color: 0xd9dfe2, metalness: 0.82, roughness: 0.22 })
    );
    tray.position.set(0, 0.85, 0.25);
    g.add(tray);
    const teapot = new THREE.Mesh(
      new THREE.SphereGeometry(0.13, 10, 8),
      new THREE.MeshStandardMaterial({ color: 0xc9d2d8, metalness: 0.85, roughness: 0.2 })
    );
    teapot.position.set(0, 0.96, 0.25);
    g.add(teapot);

    // 3 Agriculteurs échangeant autour de la table (chéchia rouge, chapeau paille, casquette verte)
    const p1 = buildPerson({ shirt: 0x2a6b48, pants: 0x3b352d, hat: 'chechia', skin: 0xcf946c });
    p1.position.set(-1.25, 0, 0.35);
    p1.rotation.y = 1.45;

    const p2 = buildPerson({ shirt: 0x8b5a34, pants: 0x2f3b47, hat: 'straw', skin: 0xd79f77 });
    p2.position.set(1.22, 0, 0.45);
    p2.rotation.y = -1.45;

    const p3 = buildPerson({ shirt: 0x3e6685, pants: 0x453b31, hat: 'cap', skin: 0xc98f68 });
    p3.position.set(0.05, 0, 1.55);
    p3.rotation.y = Math.PI;
    g.add(p1, p2, p3);

    // 3 Bulles de discussion flottantes animées (icône visuelle immédiate du Forum!)
    const bubbles = [];
    const bMat1 = new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xffe49e, emissiveIntensity: 0.25, roughness: 0.3 });
    const bMat2 = new THREE.MeshStandardMaterial({ color: 0xdcfce7, emissive: 0x34d399, emissiveIntensity: 0.28, roughness: 0.3 });
    const bCoords = [[-1.15, 2.55, 0.35, bMat1], [1.15, 2.7, 0.45, bMat2], [0.05, 2.65, 1.45, bMat1]];
    for (const [bx, by, bz, bm] of bCoords) {
      const bub = new THREE.Mesh(new THREE.CapsuleGeometry(0.2, 0.28, 6, 10), bm);
      bub.rotation.z = Math.PI / 2;
      bub.position.set(bx, by, bz);
      bub.userData.baseY = by;
      bub.userData.phase = bx * 2;
      g.add(bub);
      bubbles.push(bub);
    }

    // Guirlande lumineuse chaleureuse sous l'olivier (la nuit)
    const forumLight = new THREE.PointLight(0xffcb6e, 0, 10, 1.8);
    forumLight.position.set(0, 2.9, 0.25);
    forumLight.userData.maxIntensity = 5.8;
    g.add(forumLight);
    worldAnimatables.nightLights.push(forumLight);

    dynamicUpdaters.push((t) => {
      for (const b of bubbles) {
        b.position.y = b.userData.baseY + Math.sin(t * 2.2 + b.userData.phase) * 0.13;
      }
      if (p1.userData.rightArm) p1.userData.rightArm.rotation.x = -0.6 + Math.sin(t * 2.6) * 0.25;
      if (p2.userData.head) p2.userData.head.rotation.y = Math.sin(t * 1.4) * 0.24;
      if (p3.userData.head) p3.userData.head.rotation.x = Math.sin(t * 2.0 + 1) * 0.1;
    });

    registerZone('forum', g, [0, 4.3, 0], [4.2, 4.2, 7.6], [4.8, 4.5, 5.2]);
  }

  // =========================================================================
  // 9. BUDGET & DÉPENSES : MAISON TUNISIENNE DAR EL FELLAH + DRAPEAU + REGISTRE
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(1.2, 0, -2.5);

    const stuccoMat = new THREE.MeshStandardMaterial({
      map: shared.stucco.map,
      bumpMap: shared.stucco.bumpMap,
      bumpScale: 0.08,
      roughness: 0.9,
    });
    const blueDoorMat = new THREE.MeshStandardMaterial({ color: 0x146a7d, roughness: 0.55 });
    const studdedDoorMat = new THREE.MeshStandardMaterial({ map: shared.door, roughness: 0.52 });
    const terracottaMat = new THREE.MeshStandardMaterial({ color: 0xb95f3c, roughness: 0.82 });
    const windowMat = new THREE.MeshStandardMaterial({
      color: 0x263f4d,
      emissive: 0xffc66b,
      emissiveIntensity: 0.08,
      roughness: 0.2,
      metalness: 0.25,
    });
    worldAnimatables.windowMats.push(windowMat);

    // Corps principal Dar tunisienne blanchie à la chaux
    const mainHouse = new THREE.Mesh(new THREE.BoxGeometry(6.8, 3.6, 5.2), stuccoMat);
    mainHouse.position.set(0, 1.8, 0);
    mainHouse.castShadow = true;
    mainHouse.receiveShadow = true;
    g.add(mainHouse);

    // Acrotère / parapet toit-terrasse méditerranéen
    const parapet = new THREE.Mesh(new THREE.BoxGeometry(7.05, 0.42, 5.45), stuccoMat);
    parapet.position.set(0, 3.72, 0);
    parapet.castShadow = true;
    g.add(parapet);

    // Petite coupole blanche traditionnelle tunisienne (Koubba)
    const dome = new THREE.Mesh(new THREE.SphereGeometry(1.35, 20, 14, 0, Math.PI * 2, 0, Math.PI / 2), stuccoMat);
    dome.position.set(-1.6, 3.85, -0.5);
    dome.castShadow = true;
    g.add(dome);

    // Panneaux solaires sur le toit-terrasse
    for (const sx of [0.85, 2.35]) {
      const sp = new THREE.Mesh(
        new THREE.BoxGeometry(1.3, 0.07, 1.7),
        new THREE.MeshStandardMaterial({ map: shared.solar, roughness: 0.24, metalness: 0.55 })
      );
      sp.position.set(sx, 4.15, -0.2);
      sp.rotation.x = 0.34;
      sp.castShadow = true;
      g.add(sp);
    }

    // Porte cintrée bleu-vert tunisienne cloutée + perron
    const doorRect = new THREE.Mesh(new THREE.BoxGeometry(1.25, 1.85, 0.14), studdedDoorMat);
    doorRect.position.set(0, 0.95, 2.6);
    g.add(doorRect);
    const doorArch = new THREE.Mesh(new THREE.CylinderGeometry(0.625, 0.625, 0.14, 16), blueDoorMat);
    doorArch.rotation.x = Math.PI / 2;
    doorArch.position.set(0, 1.85, 2.6);
    g.add(doorArch);

    // Socle en pierre calcaire + bougainvillier tunisien grimpant (fleurs magenta)
    const plinth = new THREE.Mesh(
      new THREE.BoxGeometry(7.05, 0.45, 5.45),
      new THREE.MeshStandardMaterial({ color: 0xc2b39a, roughness: 0.92 })
    );
    plinth.position.set(0, 0.22, 0);
    g.add(plinth);

    const bougLeafMat = new THREE.MeshStandardMaterial({ color: 0x2d6930, roughness: 0.85 });
    const bougFlowerMat = new THREE.MeshStandardMaterial({ color: 0xd6246e, roughness: 0.55 });
    const bougCoords = [[-1.55, 2.85, 3.05], [-1.2, 3.05, 2.85], [-1.65, 2.2, 2.75], [-1.5, 1.5, 2.75]];
    for (const [bx, by, bz] of bougCoords) {
      const bush = new THREE.Mesh(new THREE.DodecahedronGeometry(0.36, 1), bougLeafMat);
      bush.position.set(bx, by, bz);
      g.add(bush);
      const fl = new THREE.Mesh(new THREE.DodecahedronGeometry(0.24, 0), bougFlowerMat);
      fl.position.set(bx + 0.12, by + 0.14, bz + 0.18);
      g.add(fl);
    }

    // Deux jarres traditionnelles tunisiennes en terre cuite encadrant la porte
    for (const jx of [-1.05, 1.05]) {
      const amphora = new THREE.Mesh(new THREE.LatheGeometry([
        new THREE.Vector2(0.14, 0),
        new THREE.Vector2(0.28, 0.32),
        new THREE.Vector2(0.22, 0.64),
        new THREE.Vector2(0.12, 0.82),
        new THREE.Vector2(0.16, 0.92),
      ], 14), terracottaMat);
      amphora.position.set(jx, 0, 2.95);
      amphora.castShadow = true;
      g.add(amphora);
    }

    // Fenêtres avec volets bleu-vert
    for (const wx of [-2.1, 2.1]) {
      const win = new THREE.Mesh(new THREE.BoxGeometry(1.05, 1.15, 0.12), windowMat);
      win.position.set(wx, 2.0, 2.6);
      g.add(win);
      const frame = new THREE.Mesh(new THREE.BoxGeometry(1.22, 0.12, 0.18), blueDoorMat);
      frame.position.set(wx, 1.4, 2.63);
      g.add(frame);
    }

    // Auvent en tuiles terre cuite + jarres en argile devant la maison
    const porchRoof = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.15, 1.55), terracottaMat);
    porchRoof.position.set(0, 2.75, 3.25);
    porchRoof.rotation.x = 0.2;
    porchRoof.castShadow = true;
    g.add(porchRoof);

    // Bureau de comptabilité extérieur sous le porche (registre ouvert)
    const desk = new THREE.Mesh(
      new THREE.BoxGeometry(1.35, 0.78, 0.72),
      new THREE.MeshStandardMaterial({ map: shared.wood.map, roughness: 0.84 })
    );
    desk.position.set(2.05, 0.39, 3.2);
    desk.castShadow = true;
    g.add(desk);
    const ledger = new THREE.Mesh(
      new THREE.BoxGeometry(0.55, 0.06, 0.38),
      new THREE.MeshStandardMaterial({ color: 0xfaf6eb, roughness: 0.7 })
    );
    ledger.position.set(2.05, 0.81, 3.2);
    g.add(ledger);

    // Mât avec drapeau tunisien flottant doucement au vent !
    const pole = new THREE.Mesh(
      new THREE.CylinderGeometry(0.05, 0.06, 3.6, 8),
      new THREE.MeshStandardMaterial({ color: 0xe6e6e6, metalness: 0.55, roughness: 0.35 })
    );
    pole.position.set(-3.0, 5.4, 2.1);
    g.add(pole);

    const flagGeo = new THREE.PlaneGeometry(1.55, 1.0, 12, 4);
    const flagMesh = new THREE.Mesh(
      flagGeo,
      new THREE.MeshStandardMaterial({
        map: shared.flag,
        side: THREE.DoubleSide,
        roughness: 0.75,
      })
    );
    flagMesh.position.set(-2.2, 6.6, 2.1);
    g.add(flagMesh);

    const houseLight = new THREE.PointLight(0xffbe63, 0, 14, 1.6);
    houseLight.position.set(0, 2.4, 3.7);
    houseLight.userData.maxIntensity = 7.5;
    g.add(houseLight);
    worldAnimatables.nightLights.push(houseLight);

    dynamicUpdaters.push((t) => {
      // Ondulation réaliste du drapeau tunisien
      const pos = flagGeo.attributes.position;
      for (let i = 0; i < pos.count; i++) {
        const x = pos.getX(i);
        const factor = (x + 0.775) / 1.55;
        pos.setZ(i, Math.sin(t * 4.2 - x * 3.8) * 0.14 * factor);
      }
      pos.needsUpdate = true;
      flagGeo.computeVertexNormals();
    });

    registerZone('depenses', g, [1.5, 5.5, 0.8], [3.6, 5.2, 10.6], [7.8, 5.4, 6.8]);
  }

  return { zones, clickables, dynamicUpdaters };
}

// ============================================================================
// SCULPTURE DÉTAILLÉE DES MODÈLES 3D (TRACTEUR, REMORQUE, MOUTONS, VACHE, HUMANS)
// ============================================================================

function buildTractor(shared, worldAnimatables) {
  const tr = new THREE.Group();

  const redPaint = new THREE.MeshPhysicalMaterial({
    color: 0xc22723,
    roughness: 0.28,
    metalness: 0.38,
    clearcoat: 0.75,
    clearcoatRoughness: 0.18,
  });
  const darkMetal = new THREE.MeshStandardMaterial({ color: 0x262b2f, metalness: 0.65, roughness: 0.42 });
  const rimYellow = new THREE.MeshStandardMaterial({ color: 0xe3b83b, metalness: 0.35, roughness: 0.38 });
  const rubberMat = new THREE.MeshStandardMaterial({
    map: shared.tire.map,
    bumpMap: shared.tire.bumpMap,
    bumpScale: 0.18,
    roughness: 0.9,
  });
  const glassMat = new THREE.MeshPhysicalMaterial({
    color: 0xb7dbe8,
    transparent: true,
    opacity: 0.42,
    roughness: 0.08,
    metalness: 0.1,
    clearcoat: 1.0,
  });

  // Châssis lourd
  const chassis = new THREE.Mesh(new THREE.BoxGeometry(1.22, 0.42, 3.35), darkMetal);
  chassis.position.set(0, 0.82, 0);
  chassis.castShadow = true;
  tr.add(chassis);

  // Capot moteur sculpté rouge
  const hood = new THREE.Mesh(new THREE.BoxGeometry(1.06, 0.92, 1.95), redPaint);
  hood.position.set(0, 1.44, 0.78);
  hood.castShadow = true;
  tr.add(hood);

  // Nez biseauté + calandre chromée
  const grille = new THREE.Mesh(
    new THREE.BoxGeometry(0.86, 0.72, 0.08),
    new THREE.MeshStandardMaterial({ color: 0x3b4147, metalness: 0.75, roughness: 0.3 })
  );
  grille.position.set(0, 1.42, 1.77);
  tr.add(grille);

  // Phares avant lumineux
  const headMat = new THREE.MeshStandardMaterial({
    color: 0xfff8dc,
    emissive: 0xffe49c,
    emissiveIntensity: 0.25,
  });
  worldAnimatables.windowMats.push(headMat);
  for (const hx of [-0.52, 0.52]) {
    const hl = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 0.12, 12), headMat);
    hl.rotation.x = Math.PI / 2;
    hl.position.set(hx, 1.45, 1.78);
    tr.add(hl);
  }
  const beam = new THREE.PointLight(0xffe7a8, 0, 10, 1.8);
  beam.position.set(0, 1.45, 2.25);
  beam.userData.maxIntensity = 6.0;
  tr.add(beam);
  worldAnimatables.nightLights.push(beam);

  // Contrepoids avant en fonte
  const weight = new THREE.Mesh(new THREE.BoxGeometry(0.96, 0.46, 0.34), darkMetal);
  weight.position.set(0, 0.94, 1.86);
  weight.castShadow = true;
  tr.add(weight);

  // Pot d'échappement vertical noir
  const exhaust = new THREE.Mesh(new THREE.CylinderGeometry(0.055, 0.068, 1.45, 10), darkMetal);
  exhaust.position.set(0.56, 2.02, 1.05);
  exhaust.castShadow = true;
  tr.add(exhaust);

  // Cabine vitrée réaliste avec arceaux + toit rouge
  const cabBase = new THREE.Mesh(new THREE.BoxGeometry(1.48, 0.48, 1.38), redPaint);
  cabBase.position.set(0, 1.38, -0.78);
  cabBase.castShadow = true;
  tr.add(cabBase);

  const cabGlass = new THREE.Mesh(new THREE.BoxGeometry(1.36, 1.15, 1.26), glassMat);
  cabGlass.position.set(0, 2.15, -0.78);
  tr.add(cabGlass);

  // 4 montants de cabine
  for (const [cx, cz] of [[-0.68, -1.42], [0.68, -1.42], [-0.68, -0.14], [0.68, -0.14]]) {
    const pillar = new THREE.Mesh(new THREE.BoxGeometry(0.08, 1.22, 0.08), darkMetal);
    pillar.position.set(cx, 2.15, cz);
    pillar.castShadow = true;
    tr.add(pillar);
  }
  const cabRoof = new THREE.Mesh(new THREE.BoxGeometry(1.62, 0.14, 1.56), redPaint);
  cabRoof.position.set(0, 2.8, -0.78);
  cabRoof.castShadow = true;
  tr.add(cabRoof);

  // Siège conducteur & volant visibles à travers les vitres
  const seat = new THREE.Mesh(new THREE.BoxGeometry(0.52, 0.56, 0.48), darkMetal);
  seat.position.set(0, 1.82, -0.96);
  tr.add(seat);
  const wheelSteer = new THREE.Mesh(new THREE.TorusGeometry(0.18, 0.03, 8, 16), darkMetal);
  wheelSteer.position.set(0, 1.98, -0.45);
  wheelSteer.rotation.x = 0.7;
  tr.add(wheelSteer);

  // Garde-boue arrière
  for (const side of [-1, 1]) {
    const fender = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.12, 1.35), redPaint);
    fender.position.set(side * 0.98, 1.72, -0.82);
    fender.castShadow = true;
    tr.add(fender);
  }

  // Grosses roues arrière à crampons + jantes jaunes
  for (const side of [-1, 1]) {
    const wheel = makeTractorWheel(0.86, 0.46, rubberMat, rimYellow, darkMetal);
    wheel.position.set(side * 1.0, 0.86, -0.85);
    tr.add(wheel);
  }
  // Roues avant directrices
  for (const side of [-1, 1]) {
    const wheel = makeTractorWheel(0.54, 0.32, rubberMat, rimYellow, darkMetal);
    wheel.position.set(side * 0.86, 0.54, 1.22);
    tr.add(wheel);
  }

  return tr;
}

function makeTractorWheel(radius, width, rubberMat, rimMat, hubMat) {
  const w = new THREE.Group();
  const tire = new THREE.Mesh(new THREE.CylinderGeometry(radius, radius, width, 24), rubberMat);
  tire.rotation.z = Math.PI / 2;
  tire.castShadow = true;
  tire.receiveShadow = true;
  w.add(tire);

  const rim = new THREE.Mesh(new THREE.CylinderGeometry(radius * 0.56, radius * 0.56, width + 0.04, 18), rimMat);
  rim.rotation.z = Math.PI / 2;
  w.add(rim);

  const hub = new THREE.Mesh(new THREE.CylinderGeometry(radius * 0.2, radius * 0.2, width + 0.12, 12), hubMat);
  hub.rotation.z = Math.PI / 2;
  w.add(hub);
  return w;
}

function buildFarmTrailer(shared) {
  const tl = new THREE.Group();
  const woodMat = new THREE.MeshStandardMaterial({ map: shared.wood.map, roughness: 0.88 });
  const metalMat = new THREE.MeshStandardMaterial({ color: 0x32393e, metalness: 0.55, roughness: 0.48 });

  // Plateau + ridelles en bois
  const bed = new THREE.Mesh(new THREE.BoxGeometry(1.9, 0.16, 2.9), woodMat);
  bed.position.set(0, 0.72, 0);
  bed.castShadow = true;
  tl.add(bed);

  const sideL = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.72, 2.9), woodMat);
  sideL.position.set(-0.9, 1.12, 0);
  sideL.castShadow = true;
  const sideR = sideL.clone();
  sideR.position.x = 0.9;
  const front = new THREE.Mesh(new THREE.BoxGeometry(1.9, 0.72, 0.1), woodMat);
  front.position.set(0, 1.12, 1.4);
  const back = front.clone();
  back.position.z = -1.4;
  tl.add(sideL, sideR, front, back);

  // Timon d'attelage vers le tracteur
  const hitch = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.12, 1.65), metalMat);
  hitch.position.set(0, 0.68, 2.15);
  tl.add(hitch);

  // 2 roues de remorque
  const tireMat = new THREE.MeshStandardMaterial({ map: shared.tire.map, roughness: 0.9 });
  const rimMat = new THREE.MeshStandardMaterial({ color: 0xc22723, roughness: 0.45 });
  for (const side of [-1, 1]) {
    const w = makeTractorWheel(0.46, 0.26, tireMat, rimMat, metalMat);
    w.position.set(side * 1.02, 0.46, -0.15);
    tl.add(w);
  }
  return tl;
}

function buildWoodenFence(parent, w, d, mat) {
  const hw = w / 2, hd = d / 2;
  const posts = [];
  for (let x = -hw; x <= hw; x += 2.65) {
    posts.push([x, -hd]);
    if (Math.abs(x - 1.2) > 1.4) posts.push([x, hd]); // porte ouverte vers la cour
  }
  for (let z = -hd + 2.3; z < hd; z += 2.3) {
    posts.push([-hw, z]);
    posts.push([hw, z]);
  }
  for (const [px, pz] of posts) {
    const p = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.075, 1.18, 7), mat);
    p.position.set(px, 0.59, pz);
    p.castShadow = true;
    parent.add(p);
  }
  const railHeights = [0.46, 0.88];
  for (const y of railHeights) {
    // Arrière
    const backRail = new THREE.Mesh(new THREE.BoxGeometry(w, 0.08, 0.06), mat);
    backRail.position.set(0, y, -hd);
    parent.add(backRail);
    // Côtés
    for (const sx of [-hw, hw]) {
      const sideRail = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.08, d), mat);
      sideRail.position.set(sx, y, 0);
      parent.add(sideRail);
    }
    // Avant (deux segments autour de la porte)
    const fl = new THREE.Mesh(new THREE.BoxGeometry(4.8, 0.08, 0.06), mat);
    fl.position.set(-hw + 2.4, y, hd);
    const fr = new THREE.Mesh(new THREE.BoxGeometry(2.8, 0.08, 0.06), mat);
    fr.position.set(hw - 1.4, y, hd);
    parent.add(fl, fr);
  }
}

function buildBarbarineSheep(woolTex) {
  const s = new THREE.Group();
  const woolMat = new THREE.MeshStandardMaterial({
    map: woolTex.map,
    bumpMap: woolTex.bumpMap,
    bumpScale: 0.14,
    roughness: 0.96,
  });
  const faceMat = new THREE.MeshStandardMaterial({ color: 0x3b2c22, roughness: 0.86 });

  // Corps laineux rebondi
  const body = new THREE.Mesh(new THREE.SphereGeometry(0.52, 14, 12), woolMat);
  body.scale.set(0.86, 0.82, 1.28);
  body.position.set(0, 0.72, 0);
  body.castShadow = true;
  s.add(body);

  // Queue grasse emblématique de la race Barbarine tunisienne
  const tail = new THREE.Mesh(new THREE.SphereGeometry(0.24, 10, 8), woolMat);
  tail.scale.set(0.95, 1.1, 0.72);
  tail.position.set(0, 0.64, -0.66);
  s.add(tail);

  // Pivot de tête pour l'animation de broutage
  const headPivot = new THREE.Group();
  headPivot.position.set(0, 0.86, 0.56);
  const head = new THREE.Mesh(new THREE.CapsuleGeometry(0.16, 0.24, 6, 10), faceMat);
  head.rotation.x = Math.PI / 2.6;
  head.position.set(0, 0.06, 0.16);
  head.castShadow = true;
  headPivot.add(head);

  // Touffe de laine sur le front + oreilles tombantes
  const cap = new THREE.Mesh(new THREE.SphereGeometry(0.15, 8, 6), woolMat);
  cap.position.set(0, 0.2, 0.05);
  headPivot.add(cap);
  for (const side of [-1, 1]) {
    const ear = new THREE.Mesh(new THREE.CapsuleGeometry(0.045, 0.14, 4, 6), faceMat);
    ear.position.set(side * 0.18, 0.08, 0.08);
    ear.rotation.z = side * 0.75;
    headPivot.add(ear);
  }
  s.add(headPivot);
  s.userData.headPivot = headPivot;

  // 4 pattes fines
  for (const [lx, lz] of [[-0.22, 0.36], [0.22, 0.36], [-0.22, -0.36], [0.22, -0.36]]) {
    const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.052, 0.042, 0.54, 7), faceMat);
    leg.position.set(lx, 0.27, lz);
    leg.castShadow = true;
    s.add(leg);
  }
  return s;
}

function buildDairyCow(spotTex) {
  const c = new THREE.Group();
  const coatMat = new THREE.MeshStandardMaterial({ map: spotTex, roughness: 0.82 });
  const darkMat = new THREE.MeshStandardMaterial({ color: 0x202224, roughness: 0.85 });
  const pinkMat = new THREE.MeshStandardMaterial({ color: 0xe6a8a8, roughness: 0.7 });
  const hornMat = new THREE.MeshStandardMaterial({ color: 0xdcccb0, roughness: 0.65 });

  const body = new THREE.Mesh(new THREE.CapsuleGeometry(0.56, 1.15, 10, 14), coatMat);
  body.rotation.x = Math.PI / 2;
  body.position.set(0, 1.24, 0);
  body.castShadow = true;
  c.add(body);

  // Pis laitier rose
  const udder = new THREE.Mesh(new THREE.SphereGeometry(0.24, 10, 8), pinkMat);
  udder.position.set(0, 0.74, -0.22);
  c.add(udder);

  const headPivot = new THREE.Group();
  headPivot.position.set(0, 1.38, 0.92);
  const head = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.48, 0.68), coatMat);
  head.position.set(0, 0.06, 0.28);
  head.castShadow = true;
  headPivot.add(head);
  const muzzle = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.28, 0.22), pinkMat);
  muzzle.position.set(0, -0.02, 0.62);
  headPivot.add(muzzle);
  for (const side of [-1, 1]) {
    const horn = new THREE.Mesh(new THREE.ConeGeometry(0.045, 0.22, 7), hornMat);
    horn.position.set(side * 0.22, 0.34, 0.16);
    horn.rotation.z = -side * 0.5;
    headPivot.add(horn);
  }
  c.add(headPivot);
  c.userData.headPivot = headPivot;

  // Queue
  const tail = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.03, 0.72, 6), darkMat);
  tail.position.set(0, 1.05, -0.98);
  tail.rotation.x = 0.22;
  c.add(tail);
  c.userData.tail = tail;

  for (const [lx, lz] of [[-0.3, 0.62], [0.3, 0.62], [-0.3, -0.62], [0.3, -0.62]]) {
    const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.085, 0.065, 0.95, 8), darkMat);
    leg.position.set(lx, 0.47, lz);
    leg.castShadow = true;
    c.add(leg);
  }
  return c;
}

function buildPerson({ shirt, pants, hat = 'straw', skin = 0xd49c74, holdsBook = false }) {
  const p = new THREE.Group();
  const skinMat = new THREE.MeshStandardMaterial({ color: skin, roughness: 0.72 });
  const shirtMat = new THREE.MeshStandardMaterial({ color: shirt, roughness: 0.85 });
  const pantsMat = new THREE.MeshStandardMaterial({ color: pants, roughness: 0.9 });

  // Jambes
  for (const lx of [-0.13, 0.13]) {
    const leg = new THREE.Mesh(new THREE.CapsuleGeometry(0.095, 0.56, 5, 8), pantsMat);
    leg.position.set(lx, 0.38, 0);
    leg.castShadow = true;
    p.add(leg);
  }

  // Torse
  const torso = new THREE.Mesh(new THREE.CapsuleGeometry(0.22, 0.42, 6, 10), shirtMat);
  torso.position.set(0, 1.04, 0);
  torso.castShadow = true;
  p.add(torso);

  // Bras gauche & droit
  const leftArm = new THREE.Mesh(new THREE.CapsuleGeometry(0.075, 0.44, 5, 8), shirtMat);
  leftArm.position.set(-0.3, 1.02, 0);
  leftArm.rotation.z = 0.14;
  leftArm.castShadow = true;
  p.add(leftArm);

  const rightArm = new THREE.Group();
  rightArm.position.set(0.3, 1.24, 0);
  const rMesh = new THREE.Mesh(new THREE.CapsuleGeometry(0.075, 0.44, 5, 8), shirtMat);
  rMesh.position.set(0, -0.22, 0);
  rMesh.castShadow = true;
  rightArm.add(rMesh);

  if (holdsBook) {
    const book = new THREE.Mesh(
      new THREE.BoxGeometry(0.32, 0.05, 0.24),
      new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.6 })
    );
    book.position.set(-0.08, -0.44, 0.18);
    book.rotation.x = 0.35;
    rightArm.add(book);
  }
  p.add(rightArm);
  p.userData.rightArm = rightArm;

  // Tête + coiffe tunisienne
  const head = new THREE.Group();
  head.position.set(0, 1.56, 0);
  const skull = new THREE.Mesh(new THREE.SphereGeometry(0.185, 12, 10), skinMat);
  skull.castShadow = true;
  head.add(skull);

  if (hat === 'straw') {
    const strawMat = new THREE.MeshStandardMaterial({ color: 0xdfb96a, roughness: 0.9 });
    const brim = new THREE.Mesh(new THREE.CylinderGeometry(0.36, 0.38, 0.04, 14), strawMat);
    brim.position.y = 0.12;
    brim.castShadow = true;
    const crown = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.21, 0.16, 12), strawMat);
    crown.position.y = 0.2;
    head.add(brim, crown);
  } else if (hat === 'chechia') {
    // Chéchia rouge traditionnelle tunisienne !
    const chechia = new THREE.Mesh(
      new THREE.CylinderGeometry(0.18, 0.195, 0.14, 14),
      new THREE.MeshStandardMaterial({ color: 0xb51f24, roughness: 0.88 })
    );
    chechia.position.y = 0.14;
    head.add(chechia);
  } else if (hat === 'cap') {
    const capMat = new THREE.MeshStandardMaterial({ color: 0x1b633c, roughness: 0.85 });
    const dome = new THREE.Mesh(new THREE.SphereGeometry(0.195, 10, 8, 0, Math.PI * 2, 0, Math.PI / 2), capMat);
    dome.position.y = 0.05;
    const visor = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.03, 0.18), capMat);
    visor.position.set(0, 0.06, 0.2);
    head.add(dome, visor);
  } else {
    const hair = new THREE.Mesh(
      new THREE.SphereGeometry(0.192, 10, 8, 0, Math.PI * 2, 0, Math.PI * 0.62),
      new THREE.MeshStandardMaterial({ color: 0x261d17, roughness: 0.9 })
    );
    hair.position.y = 0.03;
    head.add(hair);
  }
  p.add(head);
  p.userData.head = head;

  return p;
}
