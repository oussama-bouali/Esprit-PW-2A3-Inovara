import * as THREE from '../vendor/three.module.js';
import { t, fmtNumber } from './i18n.js';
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
 * Builds all 9 interactive agricultural zones and returns zone descriptors + update loop.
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
    label: t('Parcelles & Cultures', 'Plots & Crops'),
    subtitle: t('Champs cultivés & suivi parcellaire', 'Cultivated fields & plot tracking'),
    route: 'parcelles',
    group: parcellesGroup,
    beaconWorldPos: new THREE.Vector3(-16, 2.6, -8),
    cameraPos: new THREE.Vector3(-8, 9.5, 4),
    cameraTarget: new THREE.Vector3(-16, 0.8, -8),
    badgeMetric: (d) => t(
      `${d?.parcelles?.length ?? 0} parcelle(s) · ${d?.cultures?.length ?? 0} culture(s)`,
      `${d?.parcelles?.length ?? 0} plot(s) · ${d?.cultures?.length ?? 0} crop(s)`
    ),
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
    label: t('Irrigation & Eau', 'Irrigation & Water'),
    subtitle: t('Réservoir, canalisations & arrosages', 'Reservoir, pipelines & watering'),
    route: 'irrigation',
    group: irrigationGroup,
    beaconWorldPos: new THREE.Vector3(-14, 2.5, 12),
    cameraPos: new THREE.Vector3(-5.5, 8.2, 21),
    cameraTarget: new THREE.Vector3(-14, 0.9, 11),
    badgeMetric: (d) => t(
      `${d?.irrigation?.kpis?.active_plans ?? 0} plan(s) actif(s)`,
      `${d?.irrigation?.kpis?.active_plans ?? 0} active plan(s)`
    ),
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
    label: t('Dépenses & Budget', 'Expenses & Budget'),
    subtitle: t('Bâtiment de gestion financière', 'Financial management house'),
    route: 'depenses',
    group: depensesGroup,
    beaconWorldPos: new THREE.Vector3(2, 4.2, -14),
    cameraPos: new THREE.Vector3(6, 7.2, -3.5),
    cameraTarget: new THREE.Vector3(2, 1.6, -14),
    badgeMetric: (d) => `${fmtNumber(d?.depenses?.total ?? 0)} DT`,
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
    label: t('Équipements', 'Equipment'),
    subtitle: t('Atelier mécanique & parc matériel', 'Mechanical workshop & machinery fleet'),
    route: 'equipements',
    group: equipGroup,
    beaconWorldPos: new THREE.Vector3(17, 3.9, -6),
    cameraPos: new THREE.Vector3(9.5, 6.8, 3.5),
    cameraTarget: new THREE.Vector3(17, 1.3, -6),
    badgeMetric: (d) => t(
      `${d?.equipements?.operational ?? 0}/${d?.equipements?.total ?? 0} opérationnel(s)`,
      `${d?.equipements?.operational ?? 0}/${d?.equipements?.total ?? 0} operational`
    ),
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
    label: t('Résidus Agricoles', 'Agricultural Residues'),
    subtitle: t('Compostage & valorisation écologique', 'Composting & ecological valorization'),
    route: 'residus',
    group: residusGroup,
    beaconWorldPos: new THREE.Vector3(16, 2.5, 11),
    cameraPos: new THREE.Vector3(8.5, 6.8, 19.5),
    cameraTarget: new THREE.Vector3(16, 0.9, 11),
    badgeMetric: (d) => t(
      `${d?.residus?.count ?? 0} annonce(s)`,
      `${d?.residus?.count ?? 0} listing(s)`
    ),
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
    label: t('Conseils Écologiques', 'Ecological Guides'),
    subtitle: t('Jardin pédagogique & serre durable', 'Learning garden & sustainable greenhouse'),
    route: 'conseils',
    group: conseilsGroup,
    beaconWorldPos: new THREE.Vector3(-1, 2.9, 16),
    cameraPos: new THREE.Vector3(3.5, 6.8, 25.5),
    cameraTarget: new THREE.Vector3(-1, 1.1, 16),
    badgeMetric: (d) => t(
      `${d?.conseils?.count ?? 0} article(s) publiés`,
      `${d?.conseils?.count ?? 0} published article(s)`
    ),
  });

  // =========================================================================
  // ZONE 7 — BOUTIQUE AGRICOLE (9.5, 0, 17.5) — Mediterranean Market Stand
  // =========================================================================
  const boutiqueGroup = new THREE.Group();
  boutiqueGroup.position.set(9.5, 0, 17.5);
  boutiqueGroup.rotation.y = -0.35;

  // Stone cobble pad
  const marketPad = new THREE.Mesh(new THREE.BoxGeometry(7.0, 0.14, 5.2), palette.stone);
  marketPad.position.y = 0.07;
  marketPad.receiveShadow = true;
  boutiqueGroup.add(marketPad);

  // Timber stall posts
  [[-2.7, -1.6], [2.7, -1.6], [-2.7, 1.4], [2.7, 1.4]].forEach(([px, pz]) => {
    const post = new THREE.Mesh(new THREE.BoxGeometry(0.2, 2.9, 0.2), palette.woodDark);
    post.position.set(px, 1.52, pz);
    post.castShadow = true;
    boutiqueGroup.add(post);
  });

  // Striped terracotta & whitewash sloped market awning
  for (let i = 0; i < 7; i++) {
    const slat = new THREE.Mesh(
      new THREE.BoxGeometry(0.86, 0.12, 3.8),
      i % 2 === 0 ? palette.terracotta : palette.whitewash
    );
    slat.position.set(-2.58 + i * 0.86, 3.05, -0.05);
    slat.rotation.x = 0.24;
    slat.castShadow = true;
    slat.receiveShadow = true;
    boutiqueGroup.add(slat);
  }

  // Main wooden sales counter
  const counterBase = new THREE.Mesh(new THREE.BoxGeometry(5.0, 0.95, 1.15), palette.wood);
  counterBase.position.set(0, 0.62, 0.55);
  counterBase.castShadow = true;
  counterBase.receiveShadow = true;
  boutiqueGroup.add(counterBase);

  const counterTop = new THREE.Mesh(new THREE.BoxGeometry(5.25, 0.12, 1.35), palette.woodDark);
  counterTop.position.set(0, 1.14, 0.55);
  counterTop.castShadow = true;
  boutiqueGroup.add(counterTop);

  // Produce display crates in front of the counter (tomatoes, peppers, wheat)
  [
    [-1.65, palette.tomatoRed],
    [-0.45, palette.pepperGreen],
    [0.75, palette.wheat],
  ].forEach(([cx, cropMat]) => {
    const crate = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.32, 0.72), palette.woodDark);
    crate.position.set(cx, 0.44, 1.55);
    crate.rotation.x = 0.22;
    crate.castShadow = true;
    boutiqueGroup.add(crate);

    for (let k = 0; k < 4; k++) {
      const item = new THREE.Mesh(new THREE.SphereGeometry(0.14, 8, 7), cropMat);
      item.position.set(cx - 0.22 + (k % 2) * 0.44, 0.63, 1.44 + Math.floor(k / 2) * 0.24);
      item.castShadow = true;
      boutiqueGroup.add(item);
    }
  });

  // Olive oil amphora jars & brass scale on the counter
  [[-1.7, palette.terracotta], [-1.25, palette.agriGreen]].forEach(([jx, mat]) => {
    const jar = new THREE.Mesh(new THREE.CylinderGeometry(0.13, 0.18, 0.46, 10), mat);
    jar.position.set(jx, 1.43, 0.55);
    jar.castShadow = true;
    boutiqueGroup.add(jar);
  });
  const scalePedestal = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.14, 0.35, 8), palette.gold);
  scalePedestal.position.set(1.85, 1.37, 0.55);
  boutiqueGroup.add(scalePedestal);
  const scalePan = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.2, 0.06, 10), palette.gold);
  scalePan.position.set(1.85, 1.56, 0.55);
  boutiqueGroup.add(scalePan);

  // Grain sack & straw bale beside the stall
  const grainSack = new THREE.Mesh(new THREE.CylinderGeometry(0.32, 0.38, 0.82, 10), palette.straw);
  grainSack.position.set(2.35, 0.55, 1.55);
  grainSack.castShadow = true;
  boutiqueGroup.add(grainSack);

  const marketBale = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.72, 0.85), palette.straw);
  marketBale.position.set(-2.45, 0.5, -0.75);
  marketBale.castShadow = true;
  boutiqueGroup.add(marketBale);

  // Hanging market signboard & warm lantern orb
  const marketSignGroup = new THREE.Group();
  marketSignGroup.position.set(0, 2.48, 1.42);
  const marketSign = new THREE.Mesh(new THREE.BoxGeometry(2.1, 0.56, 0.1), palette.agriDark);
  marketSign.castShadow = true;
  marketSignGroup.add(marketSign);
  const marketSignTrim = new THREE.Mesh(new THREE.BoxGeometry(1.85, 0.14, 0.12), palette.gold);
  marketSignTrim.position.y = 0.12;
  marketSignGroup.add(marketSignTrim);
  boutiqueGroup.add(marketSignGroup);

  const boutiqueStatusMat = new THREE.MeshStandardMaterial({
    color: 0xf59e0b,
    emissive: 0xf59e0b,
    emissiveIntensity: 0.65,
  });
  const boutiqueOrb = new THREE.Mesh(new THREE.SphereGeometry(0.22, 12, 10), boutiqueStatusMat);
  boutiqueOrb.position.set(2.7, 3.25, 1.4);
  boutiqueGroup.add(boutiqueOrb);

  const boutiqueBeacon = createBeaconRing(0xea580c);
  boutiqueBeacon.position.set(0, 0.09, 3.5);
  boutiqueGroup.add(boutiqueBeacon);
  beacons.push(boutiqueBeacon);

  tagZone(boutiqueGroup, 'boutique');
  scene.add(boutiqueGroup);

  zones.push({
    id: 'boutique',
    label: t('Boutique Agricole', 'Agricultural Marketplace'),
    subtitle: t('Marché local, produits & commandes', 'Local market, products & orders'),
    route: 'boutique',
    group: boutiqueGroup,
    beaconWorldPos: new THREE.Vector3(9.5, 3.6, 17.5),
    cameraPos: new THREE.Vector3(14.5, 7.2, 26.5),
    cameraTarget: new THREE.Vector3(9.5, 1.2, 17.5),
    badgeMetric: (d) => t(
      `${d?.boutique?.available ?? 0} offre(s) · ${d?.boutique?.orders ?? 0} cmd`,
      `${d?.boutique?.available ?? 0} offer(s) · ${d?.boutique?.orders ?? 0} order(s)`
    ),
  });

  // =========================================================================
  // ZONE 8 — FORUM D'ENTRAIDE (-20, 0, 2) — Community Agora & Notice Kiosk
  // =========================================================================
  const forumGroup = new THREE.Group();
  forumGroup.position.set(-20, 0, 2);
  forumGroup.rotation.y = 0.45;

  // Circular stone agora plaza
  const agoraPlaza = new THREE.Mesh(new THREE.CylinderGeometry(3.6, 3.85, 0.14, 24), palette.stone);
  agoraPlaza.position.y = 0.07;
  agoraPlaza.receiveShadow = true;
  forumGroup.add(agoraPlaza);

  const agoraRing = new THREE.Mesh(new THREE.CylinderGeometry(1.5, 1.55, 0.16, 20), palette.terracotta);
  agoraRing.position.y = 0.08;
  agoraRing.receiveShadow = true;
  forumGroup.add(agoraRing);

  // Mediterranean whitewashed colonnade backdrop
  [-1.9, 1.9].forEach((ax) => {
    const col = new THREE.Mesh(new THREE.BoxGeometry(0.48, 2.5, 0.48), palette.whitewash);
    col.position.set(ax, 1.38, -2.0);
    col.castShadow = true;
    col.receiveShadow = true;
    forumGroup.add(col);
  });
  const archLintel = new THREE.Mesh(new THREE.BoxGeometry(4.6, 0.42, 0.62), palette.whitewash);
  archLintel.position.set(0, 2.75, -2.0);
  archLintel.castShadow = true;
  forumGroup.add(archLintel);
  const archCap = new THREE.Mesh(new THREE.BoxGeometry(4.9, 0.16, 0.8), palette.terracotta);
  archCap.position.set(0, 3.04, -2.0);
  archCap.castShadow = true;
  forumGroup.add(archCap);

  // Community notice board kiosk ("Tableau d'entraide")
  [-1.25, 1.25].forEach((kx) => {
    const kPost = new THREE.Mesh(new THREE.BoxGeometry(0.16, 2.1, 0.16), palette.woodDark);
    kPost.position.set(kx, 1.18, -1.05);
    kPost.castShadow = true;
    forumGroup.add(kPost);
  });
  const noticeBoard = new THREE.Mesh(new THREE.BoxGeometry(2.4, 1.25, 0.12), palette.agriDark);
  noticeBoard.position.set(0, 1.48, -1.05);
  noticeBoard.castShadow = true;
  forumGroup.add(noticeBoard);
  const kioskRoof = new THREE.Mesh(new THREE.BoxGeometry(2.85, 0.14, 0.85), palette.terracotta);
  kioskRoof.position.set(0, 2.28, -1.05);
  kioskRoof.rotation.x = 0.2;
  kioskRoof.castShadow = true;
  forumGroup.add(kioskRoof);

  // Pinned farmer Q&A notes on the board
  [
    [-0.68, 1.72, palette.whitewash],
    [0.02, 1.66, palette.gold],
    [0.68, 1.74, palette.oliveLeafLight],
    [-0.45, 1.22, palette.gold],
    [0.38, 1.24, palette.whitewash],
  ].forEach(([nx, ny, noteMat]) => {
    const note = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.32, 0.04), noteMat);
    note.position.set(nx, ny, -0.97);
    forumGroup.add(note);
  });

  // Semicircle of wooden meeting benches around a central table
  [
    [-1.75, 0.55, 0.85],
    [1.75, 0.55, -0.85],
    [0, 1.85, 0],
  ].forEach(([bx, bz, rotY]) => {
    const bGroup = new THREE.Group();
    bGroup.position.set(bx, 0.14, bz);
    bGroup.rotation.y = rotY;
    const seat = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.12, 0.5), palette.wood);
    seat.position.y = 0.42;
    seat.castShadow = true;
    bGroup.add(seat);
    [-0.55, 0.55].forEach((lx) => {
      const leg = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.42, 0.42), palette.woodDark);
      leg.position.set(lx, 0.21, 0);
      leg.castShadow = true;
      bGroup.add(leg);
    });
    forumGroup.add(bGroup);
  });

  // Central stone table & glowing community lantern orb
  const forumTable = new THREE.Mesh(new THREE.CylinderGeometry(0.55, 0.45, 0.65, 12), palette.stone);
  forumTable.position.set(0, 0.46, 0.45);
  forumTable.castShadow = true;
  forumGroup.add(forumTable);

  const forumStatusMat = new THREE.MeshStandardMaterial({
    color: 0x0ea5e9,
    emissive: 0x0ea5e9,
    emissiveIntensity: 0.65,
  });
  const forumOrb = new THREE.Mesh(new THREE.SphereGeometry(0.24, 12, 10), forumStatusMat);
  forumOrb.position.set(0, 1.08, 0.45);
  forumGroup.add(forumOrb);

  // Shade olive sapling on the edge of the agora
  const forumOlive = createOliveTree(palette, 0.72);
  forumOlive.position.set(-2.9, 0.04, -1.6);
  forumGroup.add(forumOlive);

  const forumBeacon = createBeaconRing(0x0ea5e9);
  forumBeacon.position.set(0, 0.09, 4.1);
  forumGroup.add(forumBeacon);
  beacons.push(forumBeacon);

  tagZone(forumGroup, 'forum');
  scene.add(forumGroup);

  zones.push({
    id: 'forum',
    label: t('Forum d’Entraide', 'Community Forum'),
    subtitle: t('Questions, conseils & communauté', 'Questions, advice & community'),
    route: 'forum',
    group: forumGroup,
    beaconWorldPos: new THREE.Vector3(-20, 3.4, 2),
    cameraPos: new THREE.Vector3(-10.5, 7.2, 9.5),
    cameraTarget: new THREE.Vector3(-20, 1.2, 2),
    badgeMetric: (d) => t(
      `${d?.forum?.total_topics ?? 0} sujet(s) · ${d?.forum?.total_replies ?? 0} rép.`,
      `${d?.forum?.total_topics ?? 0} topic(s) · ${d?.forum?.total_replies ?? 0} repl.`
    ),
  });

  // =========================================================================
  // ZONE 9 — ÉLEVAGE & ANIMAUX (-9, 0, -17.5) — Livestock Pasture & Barn
  // =========================================================================
  const elevageGroup = new THREE.Group();
  elevageGroup.position.set(-9, 0, -17.5);
  elevageGroup.rotation.y = 0.25;

  // Lush meadow paddock & dirt barn apron
  const pasturePad = new THREE.Mesh(new THREE.BoxGeometry(8.6, 0.12, 6.8), palette.grass);
  pasturePad.position.y = 0.06;
  pasturePad.receiveShadow = true;
  elevageGroup.add(pasturePad);

  // Wooden pasture perimeter fence (open in front for road entry)
  const postCoords = [
    [-4.1, -3.2], [-2.0, -3.2], [0.1, -3.2], [2.1, -3.2], [4.1, -3.2],
    [-4.1, -1.1], [-4.1, 1.0], [-4.1, 3.1],
    [4.1, -1.1], [4.1, 1.0], [4.1, 3.1],
    [-2.2, 3.1], [2.2, 3.1],
  ];
  postCoords.forEach(([fx, fz]) => {
    const fPost = new THREE.Mesh(new THREE.BoxGeometry(0.16, 0.92, 0.16), palette.woodDark);
    fPost.position.set(fx, 0.52, fz);
    fPost.castShadow = true;
    elevageGroup.add(fPost);
  });
  // Horizontal fence rails
  [0.44, 0.78].forEach((ry) => {
    const backRail = new THREE.Mesh(new THREE.BoxGeometry(8.3, 0.08, 0.08), palette.wood);
    backRail.position.set(0, ry, -3.2);
    elevageGroup.add(backRail);

    [-4.1, 4.1].forEach((rx) => {
      const sideRail = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.08, 6.4), palette.wood);
      sideRail.position.set(rx, ry, -0.05);
      elevageGroup.add(sideRail);
    });

    [-3.15, 3.15].forEach((fx) => {
      const frontRail = new THREE.Mesh(new THREE.BoxGeometry(1.9, 0.08, 0.08), palette.wood);
      frontRail.position.set(fx, ry, 3.1);
      elevageGroup.add(frontRail);
    });
  });

  // Mediterranean open-front timber & whitewash livestock shelter
  const barnBack = new THREE.Mesh(new THREE.BoxGeometry(3.8, 2.2, 0.24), palette.whitewash);
  barnBack.position.set(-1.6, 1.22, -2.55);
  barnBack.castShadow = true;
  barnBack.receiveShadow = true;
  elevageGroup.add(barnBack);

  [-3.4, 0.2].forEach((bx) => {
    const bSide = new THREE.Mesh(new THREE.BoxGeometry(0.22, 2.2, 2.1), palette.whitewash);
    bSide.position.set(bx, 1.22, -1.6);
    bSide.castShadow = true;
    elevageGroup.add(bSide);
  });
  const barnRoof = new THREE.Mesh(new THREE.BoxGeometry(4.3, 0.2, 2.7), palette.terracotta);
  barnRoof.position.set(-1.6, 2.48, -1.55);
  barnRoof.rotation.x = 0.16;
  barnRoof.castShadow = true;
  elevageGroup.add(barnRoof);

  // Stacked hay bales & stone water trough
  [
    [-2.5, 0.42, -1.6, 0],
    [-1.4, 0.42, -1.6, 0.1],
    [-1.95, 0.96, -1.6, -0.08],
  ].forEach(([hx, hy, hz, rot]) => {
    const bale = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.56, 0.72), palette.straw);
    bale.position.set(hx, hy, hz);
    bale.rotation.y = rot;
    bale.castShadow = true;
    elevageGroup.add(bale);
  });

  const troughOuter = new THREE.Mesh(new THREE.BoxGeometry(1.65, 0.42, 0.68), palette.stone);
  troughOuter.position.set(1.9, 0.32, -2.2);
  troughOuter.castShadow = true;
  elevageGroup.add(troughOuter);
  const troughWater = new THREE.Mesh(new THREE.BoxGeometry(1.42, 0.08, 0.48), palette.water);
  troughWater.position.set(1.9, 0.5, -2.2);
  elevageGroup.add(troughWater);

  // Two wooden beehives (Apiculture) in the back-right corner
  [2.95, 3.55].forEach((hx) => {
    const hiveBody = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.52, 0.42), palette.wood);
    hiveBody.position.set(hx, 0.38, -2.35);
    hiveBody.castShadow = true;
    elevageGroup.add(hiveBody);
    const hiveCap = new THREE.Mesh(new THREE.BoxGeometry(0.48, 0.1, 0.48), palette.terracotta);
    hiveCap.position.set(hx, 0.68, -2.35);
    hiveCap.castShadow = true;
    elevageGroup.add(hiveCap);
  });

  // Low-poly Dairy Cow
  function createCow() {
    const cow = new THREE.Group();
    const torso = new THREE.Mesh(new THREE.BoxGeometry(0.76, 0.62, 1.32), palette.whitewash);
    torso.position.y = 0.82;
    torso.castShadow = true;
    cow.add(torso);
    const patch = new THREE.Mesh(new THREE.BoxGeometry(0.79, 0.36, 0.52), palette.soilDark);
    patch.position.set(0, 0.86, -0.18);
    cow.add(patch);
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.44, 0.54), palette.whitewash);
    head.position.set(0, 0.98, 0.82);
    head.castShadow = true;
    cow.add(head);
    const snout = new THREE.Mesh(new THREE.BoxGeometry(0.38, 0.22, 0.22), palette.terracotta);
    snout.position.set(0, 0.86, 1.12);
    cow.add(snout);
    [-0.18, 0.18].forEach((hx) => {
      const horn = new THREE.Mesh(new THREE.ConeGeometry(0.05, 0.18, 6), palette.straw);
      horn.position.set(hx, 1.24, 0.72);
      cow.add(horn);
    });
    [[-0.24, -0.46], [0.24, -0.46], [-0.24, 0.46], [0.24, 0.46]].forEach(([lx, lz]) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.075, 0.065, 0.54, 7), palette.soilDark);
      leg.position.set(lx, 0.27, lz);
      leg.castShadow = true;
      cow.add(leg);
    });
    cow.userData.head = head;
    return cow;
  }

  // Low-poly Fluffy Tunisian Sheep
  function createSheep(scale = 1) {
    const sheep = new THREE.Group();
    const wool = new THREE.Mesh(new THREE.DodecahedronGeometry(0.42, 1), palette.whitewash);
    wool.scale.set(0.95, 0.85, 1.25);
    wool.position.y = 0.56;
    wool.castShadow = true;
    sheep.add(wool);
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.28, 0.36), palette.soilDark);
    head.position.set(0, 0.66, 0.54);
    head.castShadow = true;
    sheep.add(head);
    [-0.18, 0.18].forEach((ex) => {
      const ear = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.07, 0.09), palette.soilDark);
      ear.position.set(ex, 0.72, 0.46);
      sheep.add(ear);
    });
    [[-0.16, -0.26], [0.16, -0.26], [-0.16, 0.26], [0.16, 0.26]].forEach(([lx, lz]) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.045, 0.04, 0.36, 6), palette.soilDark);
      leg.position.set(lx, 0.18, lz);
      leg.castShadow = true;
      sheep.add(leg);
    });
    sheep.scale.setScalar(scale);
    sheep.userData.head = head;
    return sheep;
  }

  // Low-poly Chicken / Hen
  function createChicken(bodyMat) {
    const hen = new THREE.Group();
    const body = new THREE.Mesh(new THREE.SphereGeometry(0.19, 8, 7), bodyMat);
    body.scale.set(0.9, 0.85, 1.25);
    body.position.y = 0.24;
    body.castShadow = true;
    hen.add(body);
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.11, 7, 6), bodyMat);
    head.position.set(0, 0.4, 0.2);
    hen.add(head);
    const comb = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.08, 0.1), palette.tomatoRed);
    comb.position.set(0, 0.5, 0.2);
    hen.add(comb);
    const beak = new THREE.Mesh(new THREE.ConeGeometry(0.04, 0.1, 5), palette.gold);
    beak.rotation.x = Math.PI / 2;
    beak.position.set(0, 0.39, 0.32);
    hen.add(beak);
    [-0.06, 0.06].forEach((lx) => {
      const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.018, 0.018, 0.14, 5), palette.gold);
      leg.position.set(lx, 0.07, 0);
      hen.add(leg);
    });
    return hen;
  }

  const livestockAnimals = [];
  const cow = createCow();
  cow.position.set(1.9, 0.12, 0.2);
  cow.rotation.y = -0.55;
  elevageGroup.add(cow);
  livestockAnimals.push({ mesh: cow, baseY: 0.12, phase: 0, kind: 'graze' });

  [
    [-2.0, 0.9, 0.45, 1.0, 0.7],
    [-0.5, 1.65, -0.35, 0.92, 1.9],
    [-1.2, 0.3, 0.95, 0.68, 2.8],
  ].forEach(([sx, sz, rot, sc, ph]) => {
    const sheep = createSheep(sc);
    sheep.position.set(sx, 0.12, sz);
    sheep.rotation.y = rot;
    elevageGroup.add(sheep);
    livestockAnimals.push({ mesh: sheep, baseY: 0.12, phase: ph, kind: 'graze' });
  });

  [
    [0.9, 1.95, 0.4, palette.whitewash, 0.4],
    [1.65, 2.15, -1.1, palette.terracotta, 1.5],
    [2.45, 1.75, -2.2, palette.straw, 2.6],
  ].forEach(([cx, cz, rot, mat, ph]) => {
    const hen = createChicken(mat);
    hen.position.set(cx, 0.12, cz);
    hen.rotation.y = rot;
    elevageGroup.add(hen);
    livestockAnimals.push({ mesh: hen, baseY: 0.12, phase: ph, kind: 'peck' });
  });

  // Livestock health status orb above barn
  const elevageStatusMat = new THREE.MeshStandardMaterial({
    color: 0x10b981,
    emissive: 0x10b981,
    emissiveIntensity: 0.65,
  });
  const elevageOrb = new THREE.Mesh(new THREE.SphereGeometry(0.24, 12, 10), elevageStatusMat);
  elevageOrb.position.set(-1.6, 2.95, -1.55);
  elevageGroup.add(elevageOrb);

  const elevageBeacon = createBeaconRing(0x84cc16);
  elevageBeacon.position.set(0, 0.09, 4.1);
  elevageGroup.add(elevageBeacon);
  beacons.push(elevageBeacon);

  tagZone(elevageGroup, 'elevage');
  scene.add(elevageGroup);

  zones.push({
    id: 'elevage',
    label: t('Élevage & Animaux', 'Livestock & Animals'),
    subtitle: t('Cheptel, santé animale & productions', 'Herds, animal health & production'),
    route: 'elevage',
    group: elevageGroup,
    beaconWorldPos: new THREE.Vector3(-9, 3.2, -17.5),
    cameraPos: new THREE.Vector3(-4.5, 7.0, -8.5),
    cameraTarget: new THREE.Vector3(-9, 1.1, -17.5),
    badgeMetric: (d) => t(
      `${d?.elevage?.total_heads ?? 0} tête(s) · ${d?.elevage?.total_lots ?? 0} lot(s)`,
      `${d?.elevage?.total_heads ?? 0} head(s) · ${d?.elevage?.total_lots ?? 0} herd(s)`
    ),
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

    const elv = farmData.elevage || {};
    if ((elv.attention_heads ?? 0) > 0) {
      elevageStatusMat.color.setHex(0xf59e0b);
      elevageStatusMat.emissive.setHex(0xf59e0b);
    } else {
      elevageStatusMat.color.setHex(0x10b981);
      elevageStatusMat.emissive.setHex(0x10b981);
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

    // Gentle market sign sway & lantern pulses for Boutique, Forum & Livestock
    marketSignGroup.rotation.z = Math.sin(elapsed * 1.6) * 0.035;
    boutiqueStatusMat.emissiveIntensity = 0.5 + Math.sin(elapsed * 3.1) * 0.25;
    forumStatusMat.emissiveIntensity = 0.5 + Math.sin(elapsed * 2.5 + 1.0) * 0.25;
    forumOrb.position.y = 1.08 + Math.sin(elapsed * 2.0) * 0.04;
    elevageStatusMat.emissiveIntensity = 0.5 + Math.sin(elapsed * 2.7 + 0.5) * 0.25;

    // Gentle animal grazing & chicken pecking animations
    for (const animal of livestockAnimals) {
      if (animal.kind === 'peck') {
        const peck = Math.max(0, Math.sin(elapsed * 4.5 + animal.phase));
        animal.mesh.rotation.x = peck * 0.24;
      } else if (animal.mesh.userData.head) {
        animal.mesh.userData.head.rotation.x = Math.sin(elapsed * 1.5 + animal.phase) * 0.14;
      }
    }
  }

  return { zones, updateFromData, animate };
}
