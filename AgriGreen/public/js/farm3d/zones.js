import * as THREE from '../../vendor/three/three.module.js';
import { Water } from '../../vendor/three/addons/objects/Water.js';
import {
  createAwningTexture,
  createCowSpotTexture,
  createSignTexture,
  createTunisianDoorTexture,
  createTunisianFlagTexture,
  createWoolTexture,
} from './textures.js';

/**
 * Construit les 9 zones interactives de la ferme tunisienne avec de VRAIS modèles 3D (.glb & Poly Haven .gltf),
 * matériaux PBR photoscannés (plâtre à la chaux, pierre sèche, tuiles en terre cuite, bois vieilli, terre labourée)
 * et eau réfléchissante animée (Three.js Water shader).
 */
export async function buildRealisticZones(scene, registry, worldCtx) {
  const zones = new Map();
  const clickables = [];
  const dynamicUpdaters = [];

  // 1. Chargement parallèle de tous les matériaux PBR et modèles 3D réels
  const [
    soilMat,
    plasterMat,
    stoneMat,
    roofMat,
    woodMat,
    waterNormals,
  ] = await Promise.all([
    registry.loadPBRMaterial('soil', { repeat: [4, 4], normalScale: 1.3, roughness: 0.94 }),
    registry.loadPBRMaterial('plaster', { repeat: [3, 2], normalScale: 0.75, roughness: 0.84, color: 0xfffdf8 }),
    registry.loadPBRMaterial('stone', { repeat: [3, 1.5], normalScale: 1.2, roughness: 0.9 }),
    registry.loadPBRMaterial('roof', { repeat: [3, 2], normalScale: 1.15, roughness: 0.78 }),
    registry.loadPBRMaterial('wood', { repeat: [2, 2], normalScale: 1.1, roughness: 0.86 }),
    registry.loadTexture('public/3d/textures/waternormals.jpg', { repeat: [2, 2], srgb: false }),
  ]);

  const modelManifest = [
    ['tractor_harrow', 'public/3d/models/tractor_harrow.glb'],
    ['tractor_cart', 'public/3d/models/tractor_cart.glb'],
    ['machinery_shed', 'public/3d/models/machinery_shed.glb'],
    ['cattle_corral', 'public/3d/models/cattle_corral.glb'],
    ['cattle_herd', 'public/3d/models/cattle_herd.glb'],
    ['cow_mesh', 'public/3d/models/cow_mesh.glb'],
    ['hay_bales', 'public/3d/models/hay_bales.glb'],
    ['irrigator', 'public/3d/models/irrigator.glb'],
    ['water_tower', 'public/3d/models/water_tower.glb'],
    ['solar_plant', 'public/3d/models/solar_plant.glb'],
    ['orchard', 'public/3d/models/orchard.glb'],
    ['greenhouse', 'public/3d/models/greenhouse.glb'],
    ['corn_plot', 'public/3d/models/corn_plot.glb'],
    ['beehives', 'public/3d/models/beehives.glb'],
    ['roadside_shop', 'public/3d/models/roadside_shop.glb'],
    ['olives_dish', 'public/3d/models/olives_dish.glb'],
    ['farmer_rpm', 'public/3d/models/farmer_rpm.glb'],
    ['ph_crate', 'public/3d/models/ph/wooden_crate_01/wooden_crate_01_1k.gltf'],
    ['ph_barrels', 'public/3d/models/ph/wooden_barrels_01/wooden_barrels_01_1k.gltf'],
    ['ph_basket', 'public/3d/models/ph/wicker_basket_01/wicker_basket_01_1k.gltf'],
    ['ph_table', 'public/3d/models/ph/WoodenTable_01/WoodenTable_01_1k.gltf'],
    ['ph_chair', 'public/3d/models/ph/WoodenChair_01/WoodenChair_01_1k.gltf'],
    ['ph_lantern', 'public/3d/models/ph/wooden_lantern_01/wooden_lantern_01_1k.gltf'],
    ['ph_ceramic', 'public/3d/models/ph/ceramic_pot/ceramic_pot_1k.gltf'],
    ['ph_claypot', 'public/3d/models/ph/planter_pot_clay/planter_pot_clay_1k.gltf'],
    ['ph_plant', 'public/3d/models/ph/potted_plant_01/potted_plant_01_1k.gltf'],
    ['ph_can', 'public/3d/models/ph/watering_can_metal_01/watering_can_metal_01_1k.gltf'],
    ['ph_compost', 'public/3d/models/ph/compost_bag_02/compost_bag_02_1k.gltf'],
    ['ph_spade', 'public/3d/models/ph/rusted_spade_01/rusted_spade_01_1k.gltf'],
  ];
  await Promise.all(modelManifest.map(([k, u]) => registry.loadModel(k, u)));

  const woolTex = createWoolTexture();
  const cowSpotTex = createCowSpotTexture();
  const awningTex = createAwningTexture();
  const flagTex = createTunisianFlagTexture();
  const doorTex = createTunisianDoorTexture();

  function registerZone(id, group, anchorPos, camOffset, hitboxSize) {
    group.userData.zoneId = id;
    group.traverse((child) => {
      if (child.isMesh) child.userData.zoneId = id;
    });

    const hitMesh = new THREE.Mesh(
      new THREE.BoxGeometry(hitboxSize[0], hitboxSize[1], hitboxSize[2]),
      new THREE.MeshBasicMaterial({ visible: false })
    );
    hitMesh.position.set(0, hitboxSize[1] / 2, 0);
    hitMesh.userData.zoneId = id;
    hitMesh.userData.isHitbox = true;
    group.add(hitMesh);

    const rOuter = Math.max(hitboxSize[0], hitboxSize[2]) * 0.52;
    const ringGeo = new THREE.RingGeometry(rOuter * 0.92, rOuter, 48);
    ringGeo.rotateX(-Math.PI / 2);
    const ringMat = new THREE.MeshBasicMaterial({
      color: 0xf4d26a,
      transparent: true,
      opacity: 0,
      side: THREE.DoubleSide,
      depthWrite: false,
    });
    const ring = new THREE.Mesh(ringGeo, ringMat);
    ring.position.y = 0.07;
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
        group.position.y + 1.35,
        group.position.z
      ),
      camPos: new THREE.Vector3(
        group.position.x + camOffset[0],
        group.position.y + camOffset[1],
        group.position.z + camOffset[2]
      ),
      hovered: false,
    });
  }

  // =========================================================================
  // 1. ÉQUIPEMENTS AGRICOLES : VRAI TRACTEUR + HERSE + REMORQUE + HANGAR
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-11.6, 0, 6.8);

    // Hangar / atelier agricole en arrière-plan
    const shed = registry.instantiate('machinery_shed', { targetSpan: 6.4 });
    if (shed) {
      shed.position.set(-2.6, 0, -2.2);
      shed.rotation.y = 0.45;
      g.add(shed);
    }

    // Tracteur principal avec herse à disques au premier plan
    const tractor1 = registry.instantiate('tractor_harrow', { targetSpan: 4.8 });
    if (tractor1) {
      tractor1.position.set(1.2, 0, 1.3);
      tractor1.rotation.y = 0.72;
      g.add(tractor1);

      // Légère fumée d'échappement réaliste & micro-vibration ralenti moteur
      const puffs = [];
      const puffMat = new THREE.MeshStandardMaterial({
        color: 0xe8e6e0,
        transparent: true,
        opacity: 0.28,
        roughness: 1,
        depthWrite: false,
      });
      for (let i = 0; i < 5; i++) {
        const p = new THREE.Mesh(new THREE.SphereGeometry(0.09, 8, 6), puffMat.clone());
        p.userData.phase = i / 5;
        tractor1.add(p);
        puffs.push(p);
      }
      dynamicUpdaters.push((t) => {
        tractor1.position.y = Math.sin(t * 26) * 0.004;
        for (const p of puffs) {
          const life = (t * 0.5 + p.userData.phase) % 1;
          p.position.set(0.35 + Math.sin(life * 4) * 0.12, 2.05 + life * 1.3, 0.75);
          p.scale.setScalar(0.5 + life * 1.7);
          p.material.opacity = (1 - life) * 0.26;
        }
      });
    }

    // Second tracteur avec remorque à grain près du hangar
    const tractor2 = registry.instantiate('tractor_cart', { targetSpan: 4.5 });
    if (tractor2) {
      tractor2.position.set(-1.6, 0, 2.4);
      tractor2.rotation.y = 0.52;
      g.add(tractor2);
    }

    // Props photoscannés d'atelier (tonneaux, caisses, bêche)
    const barrels = registry.instantiate('ph_barrels', { targetHeight: 1.05 });
    if (barrels) {
      barrels.position.set(0.2, 0, -1.6);
      g.add(barrels);
    }
    const spade = registry.instantiate('ph_spade', { targetHeight: 1.15 });
    if (spade) {
      spade.position.set(1.0, 0, -1.5);
      spade.rotation.z = 0.22;
      g.add(spade);
    }

    const shedLight = new THREE.PointLight(0xffcb78, 0, 11, 1.7);
    shedLight.position.set(-0.5, 2.6, 0.8);
    shedLight.userData.maxIntensity = 6.5;
    g.add(shedLight);
    worldCtx.nightLights.push(shedLight);

    registerZone('equipements', g, [0.4, 3.3, 0.8], [5.4, 3.6, 6.8], [8.5, 3.6, 7.8]);
  }

  // =========================================================================
  // 2. ÉLEVAGE & SANTÉ ANIMALE : CORRAL + TROUPEAU BOVIN + MOUTONS BARBARINS
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-13.2, 0, -5.6);

    const corral = registry.instantiate('cattle_corral', { targetSpan: 8.6 });
    if (corral) {
      corral.rotation.y = 0.32;
      g.add(corral);
    }

    const herd = registry.instantiate('cattle_herd', { targetSpan: 4.6 });
    if (herd) {
      herd.position.set(-1.2, 0, -0.8);
      herd.rotation.y = 0.6;
      g.add(herd);
    }

    // Vache laitière sculptée haute définition (2 525 sommets + robe Holstein PBR)
    const dairyCow = registry.instantiate('cow_mesh', { targetHeight: 1.48 });
    if (dairyCow) {
      const holsteinMat = new THREE.MeshStandardMaterial({
        map: cowSpotTex,
        roughness: 0.78,
        metalness: 0.02,
      });
      dairyCow.traverse((n) => {
        if (n.isMesh) {
          // Génère des UVs planaires latéraux propres si le maillage brut n'en a pas
          if (!n.geometry.attributes.uv) {
            generatePlanarUVs(n.geometry);
          }
          n.material = holsteinMat;
        }
      });
      dairyCow.position.set(2.2, 0, 1.4);
      dairyCow.rotation.y = -0.85;
      g.add(dairyCow);
    }

    // Ballots de foin réels pour l'alimentation du troupeau
    const hay = registry.instantiate('hay_bales', { targetSpan: 2.6 });
    if (hay) {
      hay.position.set(-3.2, 0, 2.2);
      g.add(hay);
    }

    // 5 Moutons Barbarins tunisiens organiques (toison 3D déplacée par bruit multi-octave)
    const sheepList = [];
    const sheepSpots = [
      [0.4, 2.3, 0.5, 1.0],
      [1.7, 2.7, -0.7, 0.94],
      [-0.9, 2.6, 1.1, 0.96],
      [2.9, 0.2, -1.8, 0.9],
      [-1.8, 1.2, 0.2, 0.86],
    ];
    for (const [sx, sz, rot, sc] of sheepSpots) {
      const sh = buildOrganicBarbarineSheep(woolTex);
      sh.position.set(sx, 0, sz);
      sh.rotation.y = rot;
      sh.scale.setScalar(sc);
      sh.userData.phase = sx * 1.9 + sz;
      g.add(sh);
      sheepList.push(sh);
    }

    dynamicUpdaters.push((t) => {
      for (const s of sheepList) {
        const ph = s.userData.phase;
        if (s.userData.headPivot) {
          const gr = Math.sin(t * 1.2 + ph);
          s.userData.headPivot.rotation.x = gr > 0 ? gr * 0.44 : gr * 0.08;
          s.userData.headPivot.rotation.y = Math.sin(t * 0.7 + ph) * 0.2;
        }
      }
    });

    registerZone('elevage', g, [0, 3.1, 0.6], [6.8, 4.0, 6.8], [9.6, 3.2, 8.6]);
  }

  // =========================================================================
  // 3. PARCELLES & CULTURES : TERRE LABOURÉE PBR + VERGER + SERRE + CULTURES
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-4.8, 0, -12.6);

    // Lit de terre agricole labourée photoscannée (Poly Haven brown_mud_leaves_01)
    const soilBed = new THREE.Mesh(new THREE.BoxGeometry(11.6, 0.14, 7.6), soilMat);
    soilBed.geometry.setAttribute('uv2', soilBed.geometry.attributes.uv);
    soilBed.position.set(0, 0.07, 0);
    soilBed.receiveShadow = true;
    g.add(soilBed);

    // Verger méditerranéen en récolte
    const orchard = registry.instantiate('orchard', { targetSpan: 5.2 });
    if (orchard) {
      orchard.position.set(-3.0, 0.12, -0.3);
      g.add(orchard);
    }

    // Parcelle de cultures denses en rangs
    const cropPlot = registry.instantiate('corn_plot', { targetSpan: 4.4 });
    if (cropPlot) {
      cropPlot.position.set(1.5, 0.12, 1.1);
      g.add(cropPlot);
    }

    // Serre agricole tunnel
    const greenhouse = registry.instantiate('greenhouse', { targetSpan: 4.6 });
    if (greenhouse) {
      greenhouse.position.set(2.9, 0.12, -1.8);
      greenhouse.rotation.y = 0.05;
      g.add(greenhouse);
    }

    // Ruches de pollinisation (biodiversité des parcelles) + caisses de récolte photoscannées
    const hives = registry.instantiate('beehives', { targetSpan: 2.2 });
    if (hives) {
      hives.position.set(-5.0, 0.12, 2.6);
      g.add(hives);
    }
    const crate = registry.instantiate('ph_crate', { targetSpan: 0.85 });
    if (crate) {
      crate.position.set(-0.4, 0.14, 3.1);
      g.add(crate);
    }

    registerZone('parcelles', g, [0, 3.2, 0.2], [3.0, 4.6, 8.8], [12.0, 3.2, 8.0]);
  }

  // =========================================================================
  // 4. IRRIGATION : BASSIN D'EAU RÉFLÉCHISSANT (WATER SHADER) + ENROULEUR + TOUR
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(9.4, 0, -10.4);

    // Bassin d'irrigation tunisien en maçonnerie de pierre avec VRAIE eau réfléchissante animée
    const basinFrame = new THREE.Group();
    basinFrame.position.set(-1.9, 0, 0.6);
    const bw = 4.6, bd = 3.8, bh = 0.72, thick = 0.36;
    const walls = [
      [0, bh / 2, -bd / 2, bw + thick, bh, thick],
      [0, bh / 2, bd / 2, bw + thick, bh, thick],
      [-bw / 2, bh / 2, 0, thick, bh, bd],
      [bw / 2, bh / 2, 0, thick, bh, bd],
    ];
    for (const [wx, wy, wz, sw, sh, sd] of walls) {
      const wm = new THREE.Mesh(new THREE.BoxGeometry(sw, sh, sd), stoneMat);
      wm.position.set(wx, wy, wz);
      wm.castShadow = true;
      wm.receiveShadow = true;
      basinFrame.add(wm);
    }

    const waterGeo = new THREE.PlaneGeometry(bw - 0.2, bd - 0.2);
    const water = new Water(waterGeo, {
      textureWidth: 512,
      textureHeight: 512,
      waterNormals: waterNormals,
      sunDirection: worldCtx.sunLight.position.clone().normalize(),
      sunColor: 0xfff3d6,
      waterColor: 0x16687a,
      distortionScale: 1.6,
      fog: scene.fog !== undefined,
    });
    water.rotation.x = -Math.PI / 2;
    water.position.y = bh - 0.08;
    basinFrame.add(water);
    g.add(basinFrame);

    // Château d'eau rural + panneaux solaires de pompage + enrouleur d'irrigation réel
    const tower = registry.instantiate('water_tower', { targetHeight: 4.8 });
    if (tower) {
      tower.position.set(-3.4, 0, -2.4);
      g.add(tower);
    }

    const solar = registry.instantiate('solar_plant', { targetSpan: 3.4 });
    if (solar) {
      solar.position.set(1.8, 0, -2.5);
      solar.rotation.y = -0.35;
      g.add(solar);
    }

    const irrigator = registry.instantiate('irrigator', { targetSpan: 3.8 });
    if (irrigator) {
      irrigator.position.set(2.5, 0, 1.3);
      irrigator.rotation.y = -0.65;
      g.add(irrigator);
    }

    // 3 Asperseurs rotatifs projetant de fines gouttelettes scintillantes
    const dropMat = new THREE.MeshBasicMaterial({ color: 0xd9f7ff, transparent: true, opacity: 0.8 });
    const brassMat = new THREE.MeshStandardMaterial({ color: 0xd4a44a, metalness: 0.82, roughness: 0.22 });
    const sprinklers = [];
    for (const [sx, sz] of [[1.4, 0.2], [2.9, 2.2], [3.8, 0.4]]) {
      const stem = new THREE.Mesh(
        new THREE.CylinderGeometry(0.035, 0.045, 0.85, 8),
        new THREE.MeshStandardMaterial({ color: 0x232a2e, metalness: 0.5, roughness: 0.4 })
      );
      stem.position.set(sx, 0.42, sz);
      g.add(stem);

      const head = new THREE.Group();
      head.position.set(sx, 0.86, sz);
      head.add(new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.06, 0.06), brassMat));
      const drops = [];
      for (let d = 0; d < 10; d++) {
        const dr = new THREE.Mesh(new THREE.SphereGeometry(0.038, 6, 5), dropMat);
        dr.userData = { side: d % 2 === 0 ? 1 : -1, phase: d / 10 };
        head.add(dr);
        drops.push(dr);
      }
      g.add(head);
      sprinklers.push({ head, drops, offset: sx + sz });
    }

    dynamicUpdaters.push((t, dt) => {
      water.material.uniforms['time'].value += dt * 0.55;
      water.material.uniforms['sunDirection'].value.copy(worldCtx.sunLight.position).normalize();
      for (const sp of sprinklers) {
        sp.head.rotation.y = t * 2.1 + sp.offset;
        for (const dr of sp.drops) {
          const p = (t * 1.5 + dr.userData.phase) % 1;
          const dist = 0.14 + p * 1.35;
          const arcY = Math.sin(p * Math.PI) * 0.52 - p * 0.62;
          dr.position.set(dr.userData.side * dist, arcY, 0);
          dr.scale.setScalar(0.6 + Math.sin(p * Math.PI) * 0.6);
        }
      }
    });

    registerZone('irrigation', g, [0, 3.4, 0], [-4.8, 4.2, 7.8], [9.6, 4.5, 7.2]);
  }

  // =========================================================================
  // 5. BOUTIQUE AGRICOLE : BOUTIQUE DE TERROIR + PERGOLA + PRODUITS PHOTOSCANNÉS
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(12.8, 0, 6.8);
    g.rotation.y = -0.58;

    const shop = registry.instantiate('roadside_shop', { targetSpan: 5.2 });
    if (shop) {
      g.add(shop);
    }

    // Auvent AgriGreen Store & étal avant garni d'objets photoscannés Poly Haven
    const signBoard = new THREE.Mesh(
      new THREE.BoxGeometry(2.9, 0.68, 0.09),
      new THREE.MeshStandardMaterial({
        map: createSignTexture('AGRIGREEN STORE', 'Terroir & Vente directe', '#114d2e', '#f5d477'),
        roughness: 0.48,
      })
    );
    signBoard.position.set(0, 3.25, 1.05);
    signBoard.castShadow = true;
    g.add(signBoard);

    const awning = new THREE.Mesh(
      new THREE.BoxGeometry(4.4, 0.08, 1.5),
      new THREE.MeshStandardMaterial({ map: awningTex, roughness: 0.82 })
    );
    awning.position.set(0, 2.72, 1.45);
    awning.rotation.x = 0.24;
    awning.castShadow = true;
    g.add(awning);

    // Table d'étalage avant en vrai bois photoscanné + paniers d'osier, caisses, olives, pots en terre cuite, tonneaux
    const stallTable = registry.instantiate('ph_table', { targetSpan: 1.75 });
    if (stallTable) {
      stallTable.position.set(-0.6, 0, 1.75);
      g.add(stallTable);
    }
    const olives = registry.instantiate('olives_dish', { targetSpan: 0.48 });
    if (olives) {
      olives.position.set(-0.6, 0.82, 1.75);
      g.add(olives);
    }
    const basket1 = registry.instantiate('ph_basket', { targetSpan: 0.62 });
    if (basket1) {
      basket1.position.set(0.85, 0, 1.85);
      g.add(basket1);
    }
    const crate1 = registry.instantiate('ph_crate', { targetSpan: 0.78 });
    if (crate1) {
      crate1.position.set(1.65, 0, 1.65);
      crate1.rotation.y = 0.3;
      g.add(crate1);
    }
    const barrels = registry.instantiate('ph_barrels', { targetHeight: 1.0 });
    if (barrels) {
      barrels.position.set(-2.35, 0, 1.25);
      g.add(barrels);
    }
    const pot = registry.instantiate('ph_ceramic', { targetHeight: 0.52 });
    if (pot) {
      pot.position.set(-1.1, 0.82, 1.72);
      g.add(pot);
    }
    const lantern = registry.instantiate('ph_lantern', { targetHeight: 0.55 });
    if (lantern) {
      lantern.position.set(1.75, 2.15, 1.45);
      g.add(lantern);
    }

    const storeLight = new THREE.PointLight(0xffb85c, 0, 12, 1.6);
    storeLight.position.set(0, 2.5, 1.9);
    storeLight.userData.maxIntensity = 7.0;
    g.add(storeLight);
    worldCtx.nightLights.push(storeLight);

    registerZone('boutique', g, [0, 4.15, 0.4], [-5.6, 3.5, 6.8], [6.4, 4.0, 5.2]);
  }

  // =========================================================================
  // 6. VALORISATION DES RÉSIDUS : BALLOTS + SACS DE COMPOST + BACS BOIS PBR
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(16.2, 0, -2.0);
    g.rotation.y = -0.42;

    const bales = registry.instantiate('hay_bales', { targetSpan: 3.8 });
    if (bales) {
      bales.position.set(-1.6, 0, 0.9);
      g.add(bales);
    }

    // 2 bacs de compostage en bois vieilli PBR photoscanné + terreau fertile PBR
    for (let i = 0; i < 2; i++) {
      const bx = 1.2 + i * 2.1;
      const back = new THREE.Mesh(new THREE.BoxGeometry(1.95, 1.05, 0.14), woodMat);
      back.position.set(bx, 0.52, -1.2);
      back.castShadow = true;
      const sideL = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.05, 1.75), woodMat);
      sideL.position.set(bx - 0.92, 0.52, -0.35);
      sideL.castShadow = true;
      const sideR = sideL.clone();
      sideR.position.x = bx + 0.92;
      g.add(back, sideL, sideR);

      const mound = new THREE.Mesh(new THREE.DodecahedronGeometry(0.82, 2), soilMat);
      mound.position.set(bx, 0.36, -0.35);
      mound.scale.set(1.05, 0.72, 0.95);
      mound.castShadow = true;
      mound.receiveShadow = true;
      g.add(mound);
    }

    // Sacs de compost, paniers, tonneaux et bêche photoscannés Poly Haven
    for (const [cx, cz, rot] of [[0.8, 1.25, 0.2], [1.55, 1.32, -0.35], [2.25, 1.15, 0.5]]) {
      const bag = registry.instantiate('ph_compost', { targetSpan: 0.72 });
      if (bag) {
        bag.position.set(cx, 0, cz);
        bag.rotation.y = rot;
        g.add(bag);
      }
    }
    const spade = registry.instantiate('ph_spade', { targetHeight: 1.18 });
    if (spade) {
      spade.position.set(0.35, 0, 0.4);
      spade.rotation.z = -0.25;
      g.add(spade);
    }
    const basket = registry.instantiate('ph_basket', { targetSpan: 0.65 });
    if (basket) {
      basket.position.set(3.1, 0, 1.1);
      g.add(basket);
    }

    registerZone('residus', g, [0.4, 2.8, 0], [-6.2, 3.6, 5.8], [7.8, 2.8, 5.2]);
  }

  // =========================================================================
  // 7. CONSEILS ÉCOLOGIQUES : AGRICULTEUR & AGRONOME SOUS VRAI OLIVIER PHOTOSCANNÉ
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(-4.8, 0, 6.8);

    // Vrai arbre méditerranéen photoscanné Poly Haven placé légèrement en retrait
    const tree = registry.instantiate('ph_tree', { targetHeight: 2.95 });
    if (tree) {
      tree.position.set(-1.55, -0.05, -1.15);
      tree.rotation.y = 0.8;
      g.add(tree);
    }

    // Table d'analyse terrain + plante en pot + arrosoir métallique photoscannés
    const table = registry.instantiate('ph_table', { targetSpan: 1.25 });
    if (table) {
      table.position.set(0.05, 0, -0.35);
      g.add(table);
    }
    const potted = registry.instantiate('ph_plant', { targetHeight: 0.62 });
    if (potted) {
      potted.position.set(0.05, 0.62, -0.35);
      g.add(potted);
    }
    const can = registry.instantiate('ph_can', { targetHeight: 0.45 });
    if (can) {
      can.position.set(-0.68, 0, 0.25);
      g.add(can);
    }

    // Agriculteur tunisien 3D réaliste (farmer_rpm.glb + chapeau de paille)
    const farmer = registry.instantiate('farmer_rpm', { targetHeight: 1.78, skinned: true });
    if (farmer) {
      addTunisianHat(farmer, 'straw', 1.78);
      farmer.position.set(-0.72, 0, 0.65);
      farmer.rotation.y = 1.25;
      g.add(farmer);
    }

    // Agronome / Expert 3D réaliste (tenue claire + tablette d'expertise agronomique)
    const expert = registry.instantiate('farmer_rpm', { targetHeight: 1.75, skinned: true, tint: 0xd1fae5 });
    if (expert) {
      const clipboard = new THREE.Mesh(
        new THREE.BoxGeometry(0.24, 0.32, 0.025),
        new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.4 })
      );
      clipboard.position.set(0.18, 1.12, 0.22);
      clipboard.rotation.set(-0.55, 0.2, 0);
      expert.add(clipboard);
      expert.position.set(0.82, 0, 0.58);
      expert.rotation.y = -1.28;
      g.add(expert);
    }

    dynamicUpdaters.push((t) => {
      if (farmer) farmer.rotation.y = 1.25 + Math.sin(t * 1.1) * 0.06;
      if (expert) expert.rotation.y = -1.28 + Math.cos(t * 1.3) * 0.07;
    });

    registerZone('conseils', g, [0, 2.75, 0.2], [3.2, 2.8, 5.8], [4.2, 3.2, 3.6]);
  }

  // =========================================================================
  // 8. FORUM D'ENTRAIDE : GRAND OLIVIER PHOTOSCANNÉ + 3 AGRICULTEURS + TABLE
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(4.8, 0, 6.2);

    // Olivier photoscanné décalé vers l'extérieur pour laisser la façade de Dar El Fellah 100 % dégagée
    const grandTree = registry.instantiate('ph_tree', { targetHeight: 3.35 });
    if (grandTree) {
      grandTree.position.set(1.35, -0.06, -1.35);
      grandTree.rotation.y = 2.4;
      g.add(grandTree);
    }

    // Table & 3 chaises en bois photoscannées + plat d'olives + lanterne
    const table = registry.instantiate('ph_table', { targetSpan: 1.45 });
    if (table) {
      table.position.set(0, 0, 0.45);
      g.add(table);
    }
    const olives = registry.instantiate('olives_dish', { targetSpan: 0.44 });
    if (olives) {
      olives.position.set(0, 0.68, 0.45);
      g.add(olives);
    }
    const lantern = registry.instantiate('ph_lantern', { targetHeight: 0.45 });
    if (lantern) {
      lantern.position.set(0.32, 0.68, 0.35);
      g.add(lantern);
    }

    for (const [cx, cz, rot] of [[-1.05, 0.25, 1.35], [1.05, 0.25, -1.35], [0, 1.45, Math.PI]]) {
      const ch = registry.instantiate('ph_chair', { targetHeight: 0.92 });
      if (ch) {
        ch.position.set(cx, 0, cz);
        ch.rotation.y = rot;
        g.add(ch);
      }
    }

    // 3 Agriculteurs 3D réalistes en discussion conviviale (chéchia tunisienne + chapeau de paille)
    const f1 = registry.instantiate('farmer_rpm', { targetHeight: 1.78, skinned: true, tint: 0xf5efe6 });
    if (f1) {
      addTunisianHat(f1, 'chechia', 1.78);
      f1.position.set(-1.32, 0, 0.68);
      f1.rotation.y = 1.32;
      g.add(f1);
    }
    const f2 = registry.instantiate('farmer_rpm', { targetHeight: 1.75, skinned: true, tint: 0xdbeafe });
    if (f2) {
      addTunisianHat(f2, 'straw', 1.75);
      f2.position.set(1.3, 0, 0.72);
      f2.rotation.y = -1.38;
      g.add(f2);
    }
    const f3 = registry.instantiate('farmer_rpm', { targetHeight: 1.73, skinned: true, tint: 0xfef3c7 });
    if (f3) {
      f3.position.set(0.15, 0, 1.82);
      f3.rotation.y = Math.PI;
      g.add(f3);
    }

    const forumLight = new THREE.PointLight(0xffc970, 0, 11, 1.6);
    forumLight.position.set(0, 2.4, 0.45);
    forumLight.userData.maxIntensity = 6.5;
    g.add(forumLight);
    worldCtx.nightLights.push(forumLight);

    dynamicUpdaters.push((t) => {
      if (f1) f1.rotation.y = 1.32 + Math.sin(t * 1.35) * 0.08;
      if (f2) f2.rotation.y = -1.38 + Math.sin(t * 1.1 + 1.4) * 0.08;
      if (f3) f3.rotation.y = Math.PI + Math.cos(t * 1.25) * 0.07;
    });

    registerZone('forum', g, [0, 2.85, 0.4], [3.6, 3.2, 6.4], [4.6, 3.8, 4.6]);
  }

  // =========================================================================
  // 9. BUDGET & DÉPENSES : DEMEURE TUNISIENNE DAR EL FELLAH (PBR PHOTOSCANNÉ)
  // =========================================================================
  {
    const g = new THREE.Group();
    g.position.set(0.8, 0, -2.6);

    // Socle en pierre sèche photoscannée + Murs blanchis à la chaux photoscannés (white_plaster_02)
    const plinth = new THREE.Mesh(new THREE.BoxGeometry(7.4, 0.48, 5.6), stoneMat);
    plinth.geometry.setAttribute('uv2', plinth.geometry.attributes.uv);
    plinth.position.set(0, 0.24, 0);
    plinth.castShadow = true;
    plinth.receiveShadow = true;
    g.add(plinth);

    const body = new THREE.Mesh(new THREE.BoxGeometry(7.1, 3.55, 5.3), plasterMat);
    body.geometry.setAttribute('uv2', body.geometry.attributes.uv);
    body.position.set(0, 2.0, 0);
    body.castShadow = true;
    body.receiveShadow = true;
    g.add(body);

    // Corniche en tuiles de terre cuite photoscannées + coupole blanche tunisienne (Koubba)
    const roofTrim = new THREE.Mesh(new THREE.BoxGeometry(7.45, 0.28, 5.65), roofMat);
    roofTrim.geometry.setAttribute('uv2', roofTrim.geometry.attributes.uv);
    roofTrim.position.set(0, 3.88, 0);
    roofTrim.castShadow = true;
    g.add(roofTrim);

    const dome = new THREE.Mesh(
      new THREE.SphereGeometry(1.38, 28, 18, 0, Math.PI * 2, 0, Math.PI / 2),
      plasterMat
    );
    dome.position.set(-1.5, 3.98, -0.4);
    dome.castShadow = true;
    g.add(dome);

    // Auvent de véranda en vraies tuiles de terre cuite PBR + piliers en bois vieilli PBR
    const porchRoof = new THREE.Mesh(new THREE.BoxGeometry(4.2, 0.2, 1.75), roofMat);
    porchRoof.position.set(0, 2.85, 3.35);
    porchRoof.rotation.x = 0.22;
    porchRoof.castShadow = true;
    g.add(porchRoof);

    for (const px of [-1.85, 1.85]) {
      const col = new THREE.Mesh(new THREE.BoxGeometry(0.18, 2.65, 0.18), woodMat);
      col.position.set(px, 1.35, 4.05);
      col.castShadow = true;
      g.add(col);
    }

    // Porte tunisienne bleue cloutée + fenêtres chaleureuses
    const doorMat = new THREE.MeshStandardMaterial({ map: doorTex, roughness: 0.48 });
    const blueTrim = new THREE.MeshStandardMaterial({ color: 0x146a7d, roughness: 0.5 });
    const door = new THREE.Mesh(new THREE.BoxGeometry(1.28, 2.05, 0.14), doorMat);
    door.position.set(0, 1.26, 2.66);
    g.add(door);
    const arch = new THREE.Mesh(new THREE.CylinderGeometry(0.64, 0.64, 0.14, 20), blueTrim);
    arch.rotation.x = Math.PI / 2;
    arch.position.set(0, 2.28, 2.66);
    g.add(arch);

    const winMat = new THREE.MeshStandardMaterial({
      color: 0x243a47,
      emissive: 0xffc46b,
      emissiveIntensity: 0.08,
      roughness: 0.16,
      metalness: 0.3,
    });
    worldCtx.emissiveWindows.push(winMat);
    for (const wx of [-2.25, 2.25]) {
      const wMesh = new THREE.Mesh(new THREE.BoxGeometry(1.08, 1.18, 0.12), winMat);
      wMesh.position.set(wx, 2.1, 2.66);
      const sill = new THREE.Mesh(new THREE.BoxGeometry(1.26, 0.12, 0.2), blueTrim);
      sill.position.set(wx, 1.48, 2.7);
      g.add(wMesh, sill);
    }

    // Plantes en pot en terre cuite, bureau comptable & lanterne photoscannés devant la véranda
    for (const px of [-1.35, 1.35]) {
      const pl = registry.instantiate('ph_plant', { targetHeight: 0.92 });
      if (pl) {
        pl.position.set(px, 0.05, 3.25);
        g.add(pl);
      }
    }
    const desk = registry.instantiate('ph_table', { targetSpan: 1.25 });
    if (desk) {
      desk.position.set(2.35, 0, 3.35);
      g.add(desk);
    }
    const clay = registry.instantiate('ph_claypot', { targetHeight: 0.45 });
    if (clay) {
      clay.position.set(-2.35, 0, 3.25);
      g.add(clay);
    }
    const houseLantern = registry.instantiate('ph_lantern', { targetHeight: 0.5 });
    if (houseLantern) {
      houseLantern.position.set(0, 2.38, 3.9);
      g.add(houseLantern);
    }

    // Drapeau de la Tunisie flottant au vent sur le toit
    const pole = new THREE.Mesh(
      new THREE.CylinderGeometry(0.045, 0.055, 3.2, 10),
      new THREE.MeshStandardMaterial({ color: 0xe5e7eb, metalness: 0.7, roughness: 0.28 })
    );
    pole.position.set(-3.1, 5.4, 2.1);
    g.add(pole);

    const flagGeo = new THREE.PlaneGeometry(1.5, 0.98, 14, 5);
    const flagMesh = new THREE.Mesh(
      flagGeo,
      new THREE.MeshStandardMaterial({ map: flagTex, side: THREE.DoubleSide, roughness: 0.72 })
    );
    flagMesh.position.set(-2.32, 6.45, 2.1);
    flagMesh.castShadow = true;
    g.add(flagMesh);

    const porchLight = new THREE.PointLight(0xffbe63, 0, 14, 1.5);
    porchLight.position.set(0, 2.45, 3.85);
    porchLight.userData.maxIntensity = 8.0;
    g.add(porchLight);
    worldCtx.nightLights.push(porchLight);

    dynamicUpdaters.push((t) => {
      const pAttr = flagGeo.attributes.position;
      for (let i = 0; i < pAttr.count; i++) {
        const x = pAttr.getX(i);
        const f = (x + 0.75) / 1.5;
        pAttr.setZ(i, Math.sin(t * 4.4 - x * 3.9) * 0.13 * f);
      }
      pAttr.needsUpdate = true;
      flagGeo.computeVertexNormals();
    });

    registerZone('depenses', g, [1.2, 5.1, 0.6], [3.2, 3.8, 9.2], [7.8, 5.2, 6.8]);
  }

  return { zones, clickables, dynamicUpdaters };
}

/**
 * Coiffe un personnage 3D réaliste d'une chéchia tunisienne ou d'un chapeau de paille.
 */
function addTunisianHat(personWrapper, kind, height) {
  if (kind === 'chechia') {
    const chechia = new THREE.Mesh(
      new THREE.CylinderGeometry(0.105, 0.115, 0.085, 18),
      new THREE.MeshStandardMaterial({ color: 0xa81c22, roughness: 0.88 })
    );
    chechia.position.set(0, height - 0.045, 0.01);
    chechia.castShadow = true;
    personWrapper.add(chechia);
  } else if (kind === 'straw') {
    const strawMat = new THREE.MeshStandardMaterial({ color: 0xd9b368, roughness: 0.86 });
    const hat = new THREE.Group();
    const brim = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.25, 0.02, 20), strawMat);
    const crown = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.125, 0.095, 16), strawMat);
    crown.position.y = 0.05;
    hat.add(brim, crown);
    hat.position.set(0, height - 0.055, 0.01);
    hat.traverse((n) => { if (n.isMesh) n.castShadow = true; });
    personWrapper.add(hat);
  }
}

/**
 * Mouton Barbarin tunisien haute résolution avec toison déplacée par bruit 3D organique.
 */
function buildOrganicBarbarineSheep(woolTex) {
  const s = new THREE.Group();
  const woolMat = new THREE.MeshStandardMaterial({
    map: woolTex.map,
    bumpMap: woolTex.bumpMap,
    bumpScale: 0.16,
    roughness: 0.95,
  });
  const skinMat = new THREE.MeshStandardMaterial({ color: 0x2f2219, roughness: 0.82 });

  // Toison haute subdivision déplacée organiquement (non sphérique !)
  const fleeceGeo = new THREE.SphereGeometry(0.46, 32, 24);
  const p = fleeceGeo.attributes.position;
  for (let i = 0; i < p.count; i++) {
    let x = p.getX(i);
    let y = p.getY(i) * 0.84;
    let z = p.getZ(i) * 1.34;
    const lump =
      Math.sin(x * 13.0) * Math.cos(y * 13.0) * Math.sin(z * 11.0) * 0.035 +
      Math.sin(x * 23.0 + z * 19.0) * 0.015;
    const len = Math.hypot(x, y, z) || 1;
    x += (x / len) * lump;
    y += (y / len) * lump;
    z += (z / len) * lump;
    p.setXYZ(i, x, y, z);
  }
  fleeceGeo.computeVertexNormals();
  const body = new THREE.Mesh(fleeceGeo, woolMat);
  body.position.set(0, 0.66, 0);
  body.castShadow = true;
  body.receiveShadow = true;
  s.add(body);

  // Queue grasse typique de la race Barbarine tunisienne
  const tailGeo = new THREE.SphereGeometry(0.2, 16, 12);
  tailGeo.scale(0.92, 1.12, 0.75);
  const tail = new THREE.Mesh(tailGeo, woolMat);
  tail.position.set(0, 0.6, -0.62);
  tail.castShadow = true;
  s.add(tail);

  const headPivot = new THREE.Group();
  headPivot.position.set(0, 0.8, 0.52);
  const skull = new THREE.Mesh(new THREE.CapsuleGeometry(0.135, 0.22, 8, 14), skinMat);
  skull.rotation.x = Math.PI / 2.5;
  skull.position.set(0, 0.04, 0.15);
  skull.castShadow = true;
  headPivot.add(skull);

  const woolCrown = new THREE.Mesh(new THREE.SphereGeometry(0.13, 12, 10), woolMat);
  woolCrown.position.set(0, 0.16, 0.04);
  headPivot.add(woolCrown);

  for (const side of [-1, 1]) {
    const ear = new THREE.Mesh(new THREE.CapsuleGeometry(0.038, 0.13, 5, 8), skinMat);
    ear.position.set(side * 0.16, 0.06, 0.06);
    ear.rotation.z = side * 0.82;
    headPivot.add(ear);
  }
  s.add(headPivot);
  s.userData.headPivot = headPivot;

  for (const [lx, lz] of [[-0.19, 0.34], [0.19, 0.34], [-0.19, -0.34], [0.19, -0.34]]) {
    const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.046, 0.036, 0.52, 9), skinMat);
    leg.position.set(lx, 0.26, lz);
    leg.castShadow = true;
    s.add(leg);
  }
  return s;
}

function generatePlanarUVs(geometry) {
  geometry.computeBoundingBox();
  const box = geometry.boundingBox;
  const size = new THREE.Vector3();
  box.getSize(size);
  const pos = geometry.attributes.position;
  const uvs = new Float32Array(pos.count * 2);
  for (let i = 0; i < pos.count; i++) {
    const u = (pos.getZ(i) - box.min.z) / Math.max(0.001, size.z);
    const v = (pos.getY(i) - box.min.y) / Math.max(0.001, size.y);
    uvs[i * 2] = u;
    uvs[i * 2 + 1] = v;
  }
  geometry.setAttribute('uv', new THREE.BufferAttribute(uvs, 2));
}
