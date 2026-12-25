import * as THREE from '../vendor/three.module.js';
import {
  createOliveTree,
  createCypressTree,
  attachTractorModel,
  attachResidusModel,
  createCropPlot,
  createSprinkler,
} from './objects.js';

function tagZone(group, zoneId) {
  group.userData.zoneId = zoneId;
  group.traverse((child) => {
    child.userData.zoneId = zoneId;
  });
}

function createBeaconRing(colorHex = 0x10b981) {
  const geo = new THREE.RingGeometry(1.1, 1.45, 32);
  geo.rotateX(-Math.PI / 2);
  const mat = new THREE.MeshBasicMaterial({
    color: colorHex,
    side: THREE.DoubleSide,
    transparent: true,
    opacity: 0,
  });
  const ring = new THREE.Mesh(geo, mat);
  ring.position.y = 0.08;
  return ring;
}

function inferCropType(cultures, parcelId) {
  const match = cultures.find((c) => Number(c.parcelle_id) === Number(parcelId));
  if (!match) return 'olive';
  const name = (match.nom || '').toLowerCase();
  if (name.includes('blé') || name.includes('ble') || name.includes('orge')) return 'ble';
  if (name.includes('tomate')) return 'tomate';
  if (name.includes('piment') || name.includes('poivron')) return 'piment';
  return 'olive';
}

/**
 * Builds all 6 interactive agricultural zones and returns zone descriptors + update loop.
 */
export function createAgriculturalZones(scene, palette) {
  const zones = [];
  const beacons = [];

  // =========================================================================
  // ZONE 1 — PARCELLES & CULTURES (-16, 0, -8)
  // =========================================================================
  const parcellesGroup = new THREE.Group();
  parcellesGroup.position.set(-16, 0, -8);

  const plotsContainer = new THREE.Group();
  parcellesGroup.add(plotsContainer);

  // Custom 3D Tractor working near the fields
  const fieldTractor = new THREE.Group();
  fieldTractor.position.set(5.4, 0.05, 4.2);
  fieldTractor.rotation.y = -Math.PI * 0.65;
  attachTractorModel(fieldTractor, 'parcelles', 0.85);
  parcellesGroup.add(fieldTractor);

  // Wooden boundary fence posts
  for (let i = -2; i <= 2; i++) {
    const post = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.9, 0.18), palette.woodDark);
    post.position.set(i * 2.4, 0.45, -5.6);
    post.castShadow = true;
    parcellesGroup.add(post);
  }
  const rail = new THREE.Mesh(new THREE.BoxGeometry(10.2, 0.1, 0.1), palette.wood);
  rail.position.set(0, 0.72, -5.6);
  parcellesGroup.add(rail);

  const parcellesBeacon = createBeaconRing(0x16a34a);
  parcellesBeacon.position.set(0, 0.09, 5.8);
  parcellesGroup.add(parcellesBeacon);
  beacons.push(parcellesBeacon);

  tagZone(parcellesGroup, 'parcelles');
  scene.add(parcellesGroup);

  function rebuildParcelPlots(parcelles = [], cultures = []) {
    while (plotsContainer.children.length > 0) {
      plotsContainer.remove(plotsContainer.children[0]);
    }
    const count = Math.max(1, Math.min(6, parcelles.length || 3));
    const slots = [
      [-3.2, -2.5], [0.4, -2.5], [3.8, -2.5],
      [-3.2, 1.5],  [0.4, 1.5],  [3.8, 1.5],
    ];
    const defaultTypes = ['ble', 'tomate', 'olive', 'piment', 'olive', 'ble'];
    for (let i = 0; i < count; i++) {
      const p = parcelles[i];
      const cropType = p ? inferCropType(cultures, p.id) : defaultTypes[i % defaultTypes.length];
      const plot = createCropPlot(palette, 2.8, 3.0, cropType);
      const [sx, sz] = slots[i];
      plot.position.set(sx, 0.02, sz);
      tagZone(plot, 'parcelles');
      plotsContainer.add(plot);
    }
  }
  rebuildParcelPlots([], []);

  zones.push({
    id: 'parcelles',
    label: 'Parcelles & Cultures',
    subtitle: 'Champs cultivés & suivi parcellaire',
    route: 'parcelles',
    group: parcellesGroup,
    beaconWorldPos: new THREE.Vector3(-16, 2.6, -8),
    cameraPos: new THREE.Vector3(-8, 9.5, 4),
    cameraTarget: new THREE.Vector3(-16, 0.8, -8),
    badgeMetric: (d) => `${d?.parcelles?.length ?? 0} parcelle(s) · ${d?.cultures?.length ?? 0} culture(s)`,
  });

  // =========================================================================
  // ZONE 2 — IRRIGATION (-14, 0, 12)
  // =========================================================================
  const irrigationGroup = new THREE.Group();
  irrigationGroup.position.set(-14, 0, 12);

  // Stone/concrete reservoir basin
  const basinOuter = new THREE.Mesh(new THREE.CylinderGeometry(3.2, 3.4, 1.15, 32), palette.stone);
  basinOuter.position.set(0, 0.58, 0);
  basinOuter.castShadow = true;
  basinOuter.receiveShadow = true;
  irrigationGroup.add(basinOuter);

  const waterSurface = new THREE.Mesh(new THREE.CylinderGeometry(2.96, 2.96, 0.16, 32), palette.water);
  waterSurface.position.set(0, 1.15, 0);
  irrigationGroup.add(waterSurface);

  const rim = new THREE.Mesh(new THREE.TorusGeometry(3.06,.15,8,40),palette.stone);
  rim.rotation.x = Math.PI/2;
  rim.position.y = 1.19;
  rim.castShadow = true;
  irrigationGroup.add(rim);

  // Pump house
  const pumpBox = new THREE.Mesh(new THREE.BoxGeometry(1.4, 1.2, 1.4), palette.whitewash);
  pumpBox.position.set(3.8, 0.6, -1.2);
  pumpBox.castShadow = true;
  irrigationGroup.add(pumpBox);
  const pumpRoof = new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.18, 1.6), palette.terracotta);
  pumpRoof.position.set(3.8, 1.28, -1.2);
  irrigationGroup.add(pumpRoof);

  // Irrigation pipes running toward the fields
  const mainPipe = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 9.5, 8), palette.pipeBlue);
  mainPipe.rotation.x = Math.PI / 2;
  mainPipe.position.set(-1.5, 0.15, -5.5);
  irrigationGroup.add(mainPipe);

  // Animated sprinklers
  const sprinklers = [];
  [[-2.5, -4.2], [1.8, -4.2], [-0.4, -7.2]].forEach(([sx, sz]) => {
    const sp = createSprinkler(palette);
    sp.position.set(sx, 0.04, sz);
    irrigationGroup.add(sp);
    sprinklers.push(sp);
  });

  // Water droplets particle system
  const dropletCount = 60;
  const dropletGeo = new THREE.BufferGeometry();
  const dropletPos = new Float32Array(dropletCount * 3);
  for (let i = 0; i < dropletCount; i++) {
    const spIdx = i % 3;
    const base = [[-2.5, -4.2], [1.8, -4.2], [-0.4, -7.2]][spIdx];
    const angle = (i / dropletCount) * Math.PI * 2;
    const r = 0.3 + ((i * 17) % 10) * 0.12;
    dropletPos[i * 3] = base[0] + Math.cos(angle) * r;
    dropletPos[i * 3 + 1] = 0.9 + (i % 5) * 0.25;
    dropletPos[i * 3 + 2] = base[1] + Math.sin(angle) * r;
  }
  dropletGeo.setAttribute('position', new THREE.BufferAttribute(dropletPos, 3));
  const dropletMat = new THREE.PointsMaterial({
    color: 0x38bdf8,
    size: 0.18,
    transparent: true,
    opacity: 0.85,
  });
  const droplets = new THREE.Points(dropletGeo, dropletMat);
  irrigationGroup.add(droplets);

  // Status indicator orb above pump house
  const irrigationStatusMat = new THREE.MeshStandardMaterial({
    color: 0x0ea5e9,
    emissive: 0x0ea5e9,
    emissiveIntensity: 0.55,
  });
  const irrigationOrb = new THREE.Mesh(new THREE.SphereGeometry(0.24, 12, 10), irrigationStatusMat);
  irrigationOrb.position.set(3.8, 1.85, -1.2);
  irrigationGroup.add(irrigationOrb);

  const irrigationBeacon = createBeaconRing(0x0284c7);
  irrigationBeacon.position.set(0, 0.09, 4.4);
  irrigationGroup.add(irrigationBeacon);
  beacons.push(irrigationBeacon);

  tagZone(irrigationGroup, 'irrigation');
  scene.add(irrigationGroup);

  let irrigationActive = true;

  zones.push({
    id: 'irrigation',
    label: 'Irrigation & Eau',
    subtitle: 'Réservoir, canalisations & arrosages',
    route: 'irrigation',
    group: irrigationGroup,
    beaconWorldPos: new THREE.Vector3(-14, 2.5, 12),
    cameraPos: new THREE.Vector3(-5.5, 8.2, 21),
    cameraTarget: new THREE.Vector3(-14, 0.9, 11),
    badgeMetric: (d) => `${d?.irrigation?.kpis?.active_plans ?? 0} plan(s) actif(s)`,
  });

  // =========================================================================
  // ZONE 3 — DÉPENSES & GESTION (2, 0, -14) — Mediterranean Farmhouse
  // =========================================================================
  const depensesGroup = new THREE.Group();
  depensesGroup.position.set(2, 0, -14);

  // Main whitewashed building
  const houseBody = new THREE.Mesh(new THREE.BoxGeometry(6.2, 3.0, 4.4), palette.whitewash);
  houseBody.position.set(0, 1.5, 0);
  houseBody.castShadow = true;
  houseBody.receiveShadow = true;
  depensesGroup.add(houseBody);

  // Terracotta pitched roof
  const roofL = new THREE.Mesh(new THREE.BoxGeometry(6.8, 0.22, 2.8), palette.terracotta);
  roofL.position.set(0, 3.45, -1.15);
  roofL.rotation.x = -0.35;
  roofL.castShadow = true;
  depensesGroup.add(roofL);

  const roofR = new THREE.Mesh(new THREE.BoxGeometry(6.8, 0.22, 2.8), palette.terracotta);
  roofR.position.set(0, 3.45, 1.15);
  roofR.rotation.x = 0.35;
  roofR.castShadow = true;
  depensesGroup.add(roofR);

  // Barrel tiles follow the two roof pitches.
  const tiles = new THREE.InstancedMesh(new THREE.CylinderGeometry(.08,.08,2.76,8), palette.terracotta, 68);
  const tile = new THREE.Object3D();
  for (let i=0; i<68; i++) {
    const side = i<34 ? -1 : 1;
    tile.position.set((i%34 - 16.5)*.2,3.55,side*1.15);
    tile.rotation.x = Math.PI/2 + side*.35;
    tile.updateMatrix();
    tiles.setMatrixAt(i,tile.matrix);
  }
  tiles.receiveShadow = true;
  depensesGroup.add(tiles);

  // Solar panels on south roof
  const solarPanel = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.08, 1.4), palette.solar);
  solarPanel.position.set(1.2, 3.72, 1.15);
  solarPanel.rotation.x = 0.35;
  depensesGroup.add(solarPanel);

  // Wooden door & warm windows
  const door = new THREE.Mesh(new THREE.BoxGeometry(1.1, 2.0, 0.12), palette.woodDark);
  door.position.set(0, 1.0, 2.22);
  depensesGroup.add(door);

  const winMat = new THREE.MeshStandardMaterial({
    color: 0xfde68a,
    emissive: 0xf59e0b,
    emissiveIntensity: 0.28,
  });
  [-1.9, 1.9].forEach((wx) => {
    const win = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.95, 0.1), winMat);
    win.position.set(wx, 1.65, 2.22);
    depensesGroup.add(win);
    for (const side of [-1,1]) {
      const shutter = new THREE.Mesh(new THREE.BoxGeometry(.42,1.05,.08),palette.pipeBlue);
      shutter.position.set(wx + side*.72,1.65,2.23);
      shutter.castShadow = true;
      depensesGroup.add(shutter);
    }
  });

  // Financial management sign / ledger board in front
  const boardPost = new THREE.Mesh(new THREE.BoxGeometry(0.16, 1.4, 0.16), palette.woodDark);
  boardPost.position.set(-3.6, 0.7, 2.6);
  depensesGroup.add(boardPost);
  const board = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.95, 0.12), palette.agriDark);
  board.position.set(-3.6, 1.45, 2.6);
  depensesGroup.add(board);

  const depensesBeacon = createBeaconRing(0xd97706);
  depensesBeacon.position.set(0, 0.09, 3.8);
  depensesGroup.add(depensesBeacon);
  beacons.push(depensesBeacon);

  tagZone(depensesGroup, 'depenses');
  scene.add(depensesGroup);

  zones.push({
    id: 'depenses',
    label: 'Dépenses & Budget',
    subtitle: 'Bâtiment de gestion financière',
    route: 'depenses',
    group: depensesGroup,
    beaconWorldPos: new THREE.Vector3(2, 4.2, -14),
    cameraPos: new THREE.Vector3(6, 7.2, -3.5),
    cameraTarget: new THREE.Vector3(2, 1.6, -14),
    badgeMetric: (d) => `${Number(d?.depenses?.total ?? 0).toLocaleString('fr-FR')} DT`,
  });

  // =========================================================================
  // ZONE 4 — ÉQUIPEMENTS (17, 0, -6) — Agricultural Machinery Workshop
  // =========================================================================
  const equipGroup = new THREE.Group();
  equipGroup.position.set(17, 0, -6);

  // Concrete workshop pad
  const pad = new THREE.Mesh(new THREE.BoxGeometry(8.5, 0.14, 7.2), palette.stone);
  pad.position.y = 0.07;
  pad.receiveShadow = true;
  equipGroup.add(pad);

  // Open-air steel/timber hangar
  [[-3.6, -2.8], [3.6, -2.8], [-3.6, 2.8], [3.6, 2.8]].forEach(([px, pz]) => {
    const pillar = new THREE.Mesh(new THREE.BoxGeometry(0.24, 3.2, 0.24), palette.metal);
    pillar.position.set(px, 1.6, pz);
    pillar.castShadow = true;
    equipGroup.add(pillar);
  });
  const hangarRoof = new THREE.Mesh(new THREE.BoxGeometry(8.2, 0.2, 6.4), palette.agriDark);
  hangarRoof.position.set(0, 3.3, 0);
  hangarRoof.rotation.z = -0.06;
  hangarRoof.castShadow = true;
  equipGroup.add(hangarRoof);

  // Main 3D Tractor inside/in front of workshop
  const workshopTractor = new THREE.Group();
  workshopTractor.position.set(-0.6, 0.14, 0.4);
  workshopTractor.rotation.y = -0.35;
  attachTractorModel(workshopTractor, 'equipements', 1.05);
  equipGroup.add(workshopTractor);

  // Workbench & tool rack
  const bench = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.85, 0.8), palette.wood);
  bench.position.set(2.4, 0.56, -2.1);
  bench.castShadow = true;
  equipGroup.add(bench);

  // Workshop status beacon
  const equipStatusMat = new THREE.MeshStandardMaterial({
    color: 0x10b981,
    emissive: 0x10b981,
    emissiveIntensity: 0.7,
  });
  const equipBeaconLight = new THREE.Mesh(new THREE.SphereGeometry(0.26, 12, 10), equipStatusMat);
  equipBeaconLight.position.set(3.6, 3.7, 2.8);
  equipGroup.add(equipBeaconLight);

  const equipBeacon = createBeaconRing(0xeab308);
  equipBeacon.position.set(0, 0.09, 4.6);
  equipGroup.add(equipBeacon);
  beacons.push(equipBeacon);

  tagZone(equipGroup, 'equipements');
  scene.add(equipGroup);

  zones.push({
    id: 'equipements',
    label: 'Équipements',
    subtitle: 'Atelier mécanique & parc matériel',
    route: 'equipements',
    group: equipGroup,
    beaconWorldPos: new THREE.Vector3(17, 3.9, -6),
    cameraPos: new THREE.Vector3(9.5, 6.8, 3.5),
    cameraTarget: new THREE.Vector3(17, 1.3, -6),
    badgeMetric: (d) => `${d?.equipements?.operational ?? 0}/${d?.equipements?.total ?? 0} opérationnel(s)`,
  });

  // =========================================================================
  // ZONE 5 — RÉSIDUS AGRICOLES (16, 0, 11) — Recycling & Composting Zone
  // =========================================================================
  const residusGroup = new THREE.Group();
  residusGroup.position.set(16, 0, 11);

  // Custom GLB model (Model.glb) replaces the old compost bays, bins and bales
  attachResidusModel(residusGroup, 'residus');

  const residusBeacon = createBeaconRing(0x059669);
  residusBeacon.position.set(0, 0.09, 4.2);
  residusGroup.add(residusBeacon);
  beacons.push(residusBeacon);

  tagZone(residusGroup, 'residus');
  scene.add(residusGroup);

  zones.push({
    id: 'residus',
    label: 'Résidus Agricoles',
    subtitle: 'Compostage & valorisation écologique',
    route: 'residus',
    group: residusGroup,
    beaconWorldPos: new THREE.Vector3(16, 2.5, 11),
    cameraPos: new THREE.Vector3(8.5, 6.8, 19.5),
    cameraTarget: new THREE.Vector3(16, 0.9, 11),
    badgeMetric: (d) => `${d?.residus?.count ?? 0} annonce(s)`,
  });

  // =========================================================================
  // ZONE 6 — CONSEILS ÉCOLOGIQUES (-1, 0, 16) — Ecological Learning Garden
  // =========================================================================
  const conseilsGroup = new THREE.Group();
  conseilsGroup.position.set(-1, 0, 16);

  // Glass & timber greenhouse
  const ghBase = new THREE.Mesh(new THREE.BoxGeometry(4.4, 0.4, 3.2), palette.stone);
  ghBase.position.set(-1.6, 0.2, -0.8);
  ghBase.receiveShadow = true;
  conseilsGroup.add(ghBase);

  const ghGlass = new THREE.Mesh(new THREE.BoxGeometry(4.2, 1.9, 3.0), palette.glass);
  ghGlass.position.set(-1.6, 1.35, -0.8);
  conseilsGroup.add(ghGlass);

  const ghRoof = new THREE.Mesh(new THREE.ConeGeometry(2.8, 1.1, 4), palette.glass);
  ghRoof.rotation.y = Math.PI / 4;
  ghRoof.position.set(-1.6, 2.8, -0.8);
  conseilsGroup.add(ghRoof);

  // Educational wooden signpost
  const signPost = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.11, 1.8, 8), palette.woodDark);
  signPost.position.set(2.4, 0.9, 0.8);
  signPost.castShadow = true;
  conseilsGroup.add(signPost);
  const signBoard = new THREE.Mesh(new THREE.BoxGeometry(1.7, 1.0, 0.12), palette.wood);
  signBoard.position.set(2.4, 1.65, 0.8);
  signBoard.rotation.y = -0.35;
  signBoard.castShadow = true;
  conseilsGroup.add(signBoard);

  // Peacefully framed olive & cypress trees
  const gardenOlive = createOliveTree(palette, 1.05);
  gardenOlive.position.set(2.8, 0.02, -1.8);
  conseilsGroup.add(gardenOlive);

  const gardenCypress = createCypressTree(palette, 0.95);
  gardenCypress.position.set(-4.6, 0.02, 1.4);
  conseilsGroup.add(gardenCypress);

  // Stone bench
  const benchSeat = new THREE.Mesh(new THREE.BoxGeometry(1.8, 0.16, 0.6), palette.stone);
  benchSeat.position.set(0.6, 0.48, 1.9);
  benchSeat.castShadow = true;
  conseilsGroup.add(benchSeat);

  const conseilsBeacon = createBeaconRing(0x10b981);
  conseilsBeacon.position.set(0, 0.09, 3.6);
  conseilsGroup.add(conseilsBeacon);
  beacons.push(conseilsBeacon);

  tagZone(conseilsGroup, 'conseils');
  scene.add(conseilsGroup);

  zones.push({
    id: 'conseils',
    label: 'Conseils Écologiques',
    subtitle: 'Jardin pédagogique & serre durable',
    route: 'conseils',
    group: conseilsGroup,
    beaconWorldPos: new THREE.Vector3(-1, 2.9, 16),
    cameraPos: new THREE.Vector3(3.5, 6.8, 25.5),
    cameraTarget: new THREE.Vector3(-1, 1.1, 16),
    badgeMetric: (d) => `${d?.conseils?.count ?? 0} article(s) publiés`,
  });

  // =========================================================================
  // REAL DATABASE SYNC & ANIMATION LOOP
  // =========================================================================
  function updateFromData(farmData) {
    if (!farmData) return;
    rebuildParcelPlots(farmData.parcelles || [], farmData.cultures || []);

    const ik = farmData.irrigation?.kpis || {};
    irrigationActive = (ik.active_plans ?? 0) > 0;
    if ((ik.overdue_plans ?? 0) > 0) {
      irrigationStatusMat.color.setHex(0xf59e0b);
      irrigationStatusMat.emissive.setHex(0xf59e0b);
    } else if (irrigationActive) {
      irrigationStatusMat.color.setHex(0x0ea5e9);
      irrigationStatusMat.emissive.setHex(0x0ea5e9);
    } else {
      irrigationStatusMat.color.setHex(0x94a3b8);
      irrigationStatusMat.emissive.setHex(0x475569);
    }
    droplets.visible = irrigationActive;

    const eq = farmData.equipements || {};
    if ((eq.broken ?? 0) > 0) {
      equipStatusMat.color.setHex(0xef4444);
      equipStatusMat.emissive.setHex(0xef4444);
    } else if ((eq.maintenance ?? 0) > 0) {
      equipStatusMat.color.setHex(0xf59e0b);
      equipStatusMat.emissive.setHex(0xf59e0b);
    } else {
      equipStatusMat.color.setHex(0x10b981);
      equipStatusMat.emissive.setHex(0x10b981);
    }
  }

  function animate(elapsed, hoveredZoneId) {
    // Pulse beacon rings
    beacons.forEach((ring, i) => {
      const z = zones[i];
      const isHovered = z && z.id === hoveredZoneId;
      const pulse = 1 + Math.sin(elapsed * 2.8 + i) * 0.08 + (isHovered ? 0.18 : 0);
      ring.scale.setScalar(pulse);
      ring.material.opacity = isHovered ? 0.75 : 0;
    });

    // Subtle hover lift on hovered zone
    zones.forEach((z) => {
      const targetY = z.id === hoveredZoneId ? 0.14 : 0;
      z.group.position.y += (targetY - z.group.position.y) * 0.12;
    });

    // Rotate sprinklers & animate water droplets when irrigation is active
    if (irrigationActive) {
      sprinklers.forEach((sp, idx) => {
        sp.userData.arm.rotation.y = elapsed * (2.4 + idx * 0.3);
      });
      const posAttr = dropletGeo.attributes.position;
      for (let i = 0; i < dropletCount; i++) {
        const nozzle = sprinklers[i%3];
        const t = (elapsed*1.4 + i*.117)%1;
        const angle = nozzle.userData.arm.rotation.y + (i%2)*Math.PI;
        const distance = .45 + t*1.3;
        posAttr.setXYZ(i,nozzle.position.x+Math.cos(angle)*distance,
          1.1+1.8*t-2.85*t*t,nozzle.position.z-Math.sin(angle)*distance);
      }
      posAttr.needsUpdate = true;
    }

    // Subtle tractor engine idle vibration & workshop status beacon pulse
    fieldTractor.position.y = 0.05 + Math.sin(elapsed * 16) * 0.008;
    equipStatusMat.emissiveIntensity = 0.45 + Math.sin(elapsed * 4) * 0.35;

    // Gentle water shimmer in reservoir
    waterSurface.position.y = 1.15 + Math.sin(elapsed * 1.8) * 0.025;
  }

  return { zones, updateFromData, animate };
}
