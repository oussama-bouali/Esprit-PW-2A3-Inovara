import * as THREE from '../vendor/three.module.js';
import { t, fmtNumber } from './i18n.js';
import {
  createOliveTree,
  createCypressTree,
  attachTractorModel,
  attachResidusModel,
  attachIrrigationModel,
  attachParcellesModel,
  attachDepensesModel,
  attachEquipementsModel,
  attachConseilsModel,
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

/**
 * Builds all 9 interactive agricultural zones and returns zone descriptors + update loop.
 */
export function createAgriculturalZones(scene, palette) {
  const zones = [];
  const beacons = [];

  // =========================================================================
  // ZONE 1 — PARCELLES & CULTURES (-16, 0, -8) — Custom GLB model (parcelles.glb)
  // =========================================================================
  const parcellesGroup = new THREE.Group();
  parcellesGroup.position.set(-16, 0, -8);

  // Custom GLB model replaces the old crop plots and fences
  attachParcellesModel(parcellesGroup, 'parcelles', 10.5, 10.5);

  // Custom 3D Tractor working beside the fields
  const fieldTractor = new THREE.Group();
  fieldTractor.position.set(-7.4, 0.05, -5.0);
  fieldTractor.rotation.y = Math.PI * 0.35;
  attachTractorModel(fieldTractor, 'parcelles', 0.85);
  parcellesGroup.add(fieldTractor);

  const parcellesBeacon = createBeaconRing(0x16a34a);
  parcellesBeacon.position.set(0, 0.09, 5.9);
  parcellesGroup.add(parcellesBeacon);
  beacons.push(parcellesBeacon);

  tagZone(parcellesGroup, 'parcelles');
  scene.add(parcellesGroup);

  zones.push({
    id: 'parcelles',
    label: t('Parcelles & Cultures', 'Plots & Crops'),
    subtitle: t('Champs cultivés & suivi parcellaire', 'Cultivated fields & plot tracking'),
    route: 'parcelles',
    group: parcellesGroup,
    beaconWorldPos: new THREE.Vector3(-16, 2.6, -8),
    cameraPos: new THREE.Vector3(-12.84, 5.28, 6.15),
    cameraTarget: new THREE.Vector3(-16, 1.4, -8),
    badgeMetric: (d) => t(
      `${d?.parcelles?.length ?? 0} parcelle(s) · ${d?.cultures?.length ?? 0} culture(s)`,
      `${d?.parcelles?.length ?? 0} plot(s) · ${d?.cultures?.length ?? 0} crop(s)`
    ),
    actions: [
      { id: 'parcelle-create', position: new THREE.Vector3(-17.14, 0.7, -0.55) },
      { id: 'culture-create', position: new THREE.Vector3(-11.8, 0.7, -1.74) },
      { id: 'parcelles', position: new THREE.Vector3(-18.3, 2.2, -2.56) },
      { id: 'cultures', position: new THREE.Vector3(-11.6, 2.2, -4.06) },
      { id: 'stats', position: new THREE.Vector3(-15.06, 3.4, -3.77) },
    ],
  });

  // =========================================================================
  // ZONE 2 — IRRIGATION (-14, 0, 12) — Custom GLB model (irrigation.glb)
  // =========================================================================
  const irrigationGroup = new THREE.Group();
  irrigationGroup.position.set(-14, 0, 12);

  // Custom GLB model replaces the old basin, pump house, pipes and sprinklers
  attachIrrigationModel(irrigationGroup, 'irrigation', 8.2, 8.2);

  const irrigationBeacon = createBeaconRing(0x0284c7);
  irrigationBeacon.position.set(0, 0.09, 5.0);
  irrigationGroup.add(irrigationBeacon);
  beacons.push(irrigationBeacon);

  tagZone(irrigationGroup, 'irrigation');
  scene.add(irrigationGroup);

  zones.push({
    id: 'irrigation',
    label: t('Irrigation & Eau', 'Irrigation & Water'),
    subtitle: t('Réservoir, canalisations & arrosages', 'Reservoir, pipelines & watering'),
    route: 'irrigation',
    group: irrigationGroup,
    beaconWorldPos: new THREE.Vector3(-14, 5.0, 12),
    cameraPos: new THREE.Vector3(-19.9, 5.0, 17.9),
    cameraTarget: new THREE.Vector3(-14, 1.5, 12),
    badgeMetric: (d) => t(
      `${d?.irrigation?.kpis?.active_plans ?? 0} plan(s) actif(s)`,
      `${d?.irrigation?.kpis?.active_plans ?? 0} active plan(s)`
    ),
    actions: [
      { id: 'plan-create', position: new THREE.Vector3(-14.0, 2.2, 13.4) },
      { id: 'arrosage-create', position: new THREE.Vector3(-16.4, 3.4, 13.2) },
      { id: 'plans', position: new THREE.Vector3(-11.6, 3.4, 13.2) },
      { id: 'history', position: new THREE.Vector3(-17.0, 1.4, 14.2) },
      { id: 'stats', position: new THREE.Vector3(-10.9, 1.4, 14.2) },
    ],
  });

  // =========================================================================
  // ZONE 3 — DÉPENSES & BUDGET (2, 0, -14) — Custom GLB model (depenses.glb = Model.glb)
  // =========================================================================
  const depensesGroup = new THREE.Group();
  depensesGroup.position.set(2, 0, -14);

  // Custom GLB model (Model.glb) replaces the old farmhouse building
  attachDepensesModel(depensesGroup, 'depenses', 9.0, 9.0);

  const depensesBeacon = createBeaconRing(0xd97706);
  depensesBeacon.position.set(0, 0.09, 4.2);
  depensesGroup.add(depensesBeacon);
  beacons.push(depensesBeacon);

  tagZone(depensesGroup, 'depenses');
  scene.add(depensesGroup);

  zones.push({
    id: 'depenses',
    label: t('Dépenses & Budget', 'Expenses & Budget'),
    subtitle: t('Suivi financier & budget', 'Financial tracking & budget'),
    route: 'depenses',
    group: depensesGroup,
    beaconWorldPos: new THREE.Vector3(2, 4.2, -14),
    cameraPos: new THREE.Vector3(6, 7.2, -3.5),
    cameraTarget: new THREE.Vector3(2, 1.6, -14),
    badgeMetric: (d) => `${fmtNumber(d?.depenses?.total ?? 0)} DT`,
    actions: [
      { id: 'create', position: new THREE.Vector3(0.5, 1.2, -11.5) },
      { id: 'list', position: new THREE.Vector3(3.8, 1.2, -11.5) },
      { id: 'budget', position: new THREE.Vector3(-1.6, 2.4, -13.0) },
      { id: 'stats', position: new THREE.Vector3(5.6, 2.4, -13.0) },
      { id: 'analyse', position: new THREE.Vector3(2.0, 3.8, -14.0) },
    ],
  });

  // =========================================================================
  // ZONE 4 — ÉQUIPEMENTS (17, 0, -6) — Custom GLB model (equipements.glb = Model.glb)
  // =========================================================================
  const equipGroup = new THREE.Group();
  equipGroup.position.set(17, 0, -6);

  // Custom GLB model (Model.glb) replaces the old workshop hangar and tractor
  attachEquipementsModel(equipGroup, 'equipements', 9.0, 9.0);

  const equipBeacon = createBeaconRing(0xeab308);
  equipBeacon.position.set(0, 0.09, 4.2);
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
    beaconWorldPos: new THREE.Vector3(17, 4.2, -6),
    cameraPos: new THREE.Vector3(21, 7.2, 4.5),
    cameraTarget: new THREE.Vector3(17, 1.6, -6),
    badgeMetric: (d) => t(
      `${d?.equipements?.operational ?? 0}/${d?.equipements?.total ?? 0} opérationnel(s)`,
      `${d?.equipements?.operational ?? 0}/${d?.equipements?.total ?? 0} operational`
    ),
    actions: [
      { id: 'create', position: new THREE.Vector3(15.0, 1.4, -3.4) },
      { id: 'list', position: new THREE.Vector3(19.0, 1.4, -3.4) },
      { id: 'maintenance', position: new THREE.Vector3(15.5, 2.6, -5.2) },
      { id: 'history', position: new THREE.Vector3(20.5, 2.6, -5.2) },
      { id: 'stats', position: new THREE.Vector3(17.0, 4.0, -6.0) },
    ],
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
    cameraPos: new THREE.Vector3(16, 4.6, 19.6),
    cameraTarget: new THREE.Vector3(16, 1.3, 11),
    badgeMetric: (d) => t(
      `${d?.residus?.count ?? 0} annonce(s)`,
      `${d?.residus?.count ?? 0} listing(s)`
    ),
    actions: [
      { id: 'publish', position: new THREE.Vector3(18.2, 1.0, 13.6) },
      { id: 'market', position: new THREE.Vector3(13.7, 1.4, 13.4) },
      { id: 'mine', position: new THREE.Vector3(16.2, 2.6, 12.2) },
      { id: 'demands', position: new THREE.Vector3(13.2, 2.6, 11.4) },
      { id: 'impact', position: new THREE.Vector3(18.8, 2.8, 11.2) },
    ],
  });

  // =========================================================================
  // ZONE 6 — CONSEILS ÉCOLOGIQUES (-1, 0, 16) — Ecological Learning Garden
  // =========================================================================
  const conseilsGroup = new THREE.Group();
  conseilsGroup.position.set(-1, 0, 16);

  // Custom GLB model (Model.glb = conseils.glb) replaces the old greenhouse garden
  attachConseilsModel(conseilsGroup, 'conseils', 9.0, 9.0);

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
    cameraPos: new THREE.Vector3(3.5, 7.2, 26.5),
    cameraTarget: new THREE.Vector3(-1, 1.6, 16),
    badgeMetric: (d) => t(
      `${d?.conseils?.count ?? 0} article(s) publiés`,
      `${d?.conseils?.count ?? 0} published article(s)`
    ),
    actions: [
      { id: 'browse', position: new THREE.Vector3(-2.5, 1.2, 18.5) },
      { id: 'search', position: new THREE.Vector3(0.8, 1.2, 18.5) },
      { id: 'categories', position: new THREE.Vector3(-1.9, 2.4, 17.6) },
      { id: 'export', position: new THREE.Vector3(2.6, 2.4, 17.0) },
      { id: 'stats', position: new THREE.Vector3(-1.0, 3.8, 16.0) },
    ],
  });

  // =========================================================================
  // ZONE 7 — BOUTIQUE AGRICOLE (9.5, 0, 17.5) — Mediterranean Market Stand
  // =========================================================================
  const boutiqueGroup = new THREE.Group();
  boutiqueGroup.position.set(9.5, 0, 17.5);
  boutiqueGroup.rotation.y = -0.35;

  const marketPad = new THREE.Mesh(new THREE.BoxGeometry(7.0, 0.14, 5.2), palette.stone);
  marketPad.position.y = 0.07;
  marketPad.receiveShadow = true;
  boutiqueGroup.add(marketPad);

  [[-2.7, -1.6], [2.7, -1.6], [-2.7, 1.4], [2.7, 1.4]].forEach(([px, pz]) => {
    const post = new THREE.Mesh(new THREE.BoxGeometry(0.2, 2.9, 0.2), palette.woodDark);
    post.position.set(px, 1.52, pz);
    post.castShadow = true;
    boutiqueGroup.add(post);
  });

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

  const counterBase = new THREE.Mesh(new THREE.BoxGeometry(5.0, 0.95, 1.15), palette.wood);
  counterBase.position.set(0, 0.62, 0.55);
  counterBase.castShadow = true;
  counterBase.receiveShadow = true;
  boutiqueGroup.add(counterBase);

  const counterTop = new THREE.Mesh(new THREE.BoxGeometry(5.25, 0.12, 1.35), palette.woodDark);
  counterTop.position.set(0, 1.14, 0.55);
  counterTop.castShadow = true;
  boutiqueGroup.add(counterTop);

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

  const grainSack = new THREE.Mesh(new THREE.CylinderGeometry(0.32, 0.38, 0.82, 10), palette.straw);
  grainSack.position.set(2.35, 0.55, 1.55);
  grainSack.castShadow = true;
  boutiqueGroup.add(grainSack);

  const marketBale = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.72, 0.85), palette.straw);
  marketBale.position.set(-2.45, 0.5, -0.75);
  marketBale.castShadow = true;
  boutiqueGroup.add(marketBale);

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
    actions: [
      { id: 'publish', position: new THREE.Vector3(7.3, 1.3, 19.6) },
      { id: 'browse', position: new THREE.Vector3(11.6, 1.3, 19.6) },
      { id: 'mine', position: new THREE.Vector3(7.6, 2.5, 17.8) },
      { id: 'orders', position: new THREE.Vector3(11.7, 2.5, 17.8) },
      { id: 'stats', position: new THREE.Vector3(9.5, 3.8, 17.5) },
    ],
  });

  // =========================================================================
  // ZONE 8 — FORUM D'ENTRAIDE (-20, 0, 2) — Community Agora & Notice Kiosk
  // =========================================================================
  const forumGroup = new THREE.Group();
  forumGroup.position.set(-20, 0, 2);
  forumGroup.rotation.y = 0.45;

  const agoraPlaza = new THREE.Mesh(new THREE.CylinderGeometry(3.6, 3.85, 0.14, 24), palette.stone);
  agoraPlaza.position.y = 0.07;
  agoraPlaza.receiveShadow = true;
  forumGroup.add(agoraPlaza);

  const agoraRing = new THREE.Mesh(new THREE.CylinderGeometry(1.5, 1.55, 0.16, 20), palette.terracotta);
  agoraRing.position.y = 0.08;
  agoraRing.receiveShadow = true;
  forumGroup.add(agoraRing);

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
    actions: [
      { id: 'ask', position: new THREE.Vector3(-21.8, 1.3, 4.2) },
      { id: 'discussions', position: new THREE.Vector3(-18.2, 1.3, 4.2) },
      { id: 'search', position: new THREE.Vector3(-21.8, 2.6, 1.8) },
      { id: 'stats', position: new THREE.Vector3(-19.5, 3.7, 1.2) },
    ],
  });

  // =========================================================================
  // ZONE 9 — ÉLEVAGE & ANIMAUX (-9, 0, -17.5) — Livestock Pasture & Barn
  // =========================================================================
  const elevageGroup = new THREE.Group();
  elevageGroup.position.set(-9, 0, -17.5);
  elevageGroup.rotation.y = 0.25;

  const pasturePad = new THREE.Mesh(new THREE.BoxGeometry(8.6, 0.12, 6.8), palette.grass);
  pasturePad.position.y = 0.06;
  pasturePad.receiveShadow = true;
  elevageGroup.add(pasturePad);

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

    // Subtle tractor engine idle vibration
    fieldTractor.position.y = 0.05 + Math.sin(elapsed * 16) * 0.008;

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
