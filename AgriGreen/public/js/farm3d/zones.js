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
  attachForumModel,
} from './objects.js';
import { createLivestockDiorama } from './elevageModel.js';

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
  // ZONE 8 — FORUM D'ENTRAIDE (-20, 0, 2) — Custom GLB model (forum.glb = Model.glb)
  // =========================================================================
  const forumGroup = new THREE.Group();
  forumGroup.position.set(-20, 0, 2);
  forumGroup.rotation.y = 0.45;

  // Custom GLB model (Model.glb = forum.glb) replaces the old procedural agora & kiosk
  attachForumModel(forumGroup, 'forum', 8.4, 8.4);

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
  // ZONE 9 — ÉLEVAGE & ANIMAUX (-9, 0, -17.5) — Full 3D Mediterranean Livestock Diorama
  // =========================================================================
  const elevageGroup = new THREE.Group();
  elevageGroup.position.set(-9, 0, -17.5);
  elevageGroup.rotation.y = 0.22;

  const elevageDiorama = createLivestockDiorama(palette);
  elevageDiorama.group.scale.setScalar(1.06);
  elevageGroup.add(elevageDiorama.group);

  const elevageBeacon = createBeaconRing(0x84cc16);
  elevageBeacon.position.set(0, 0.09, 5.1);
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
    beaconWorldPos: new THREE.Vector3(-9, 3.6, -17.5),
    cameraPos: new THREE.Vector3(-3.8, 7.6, -7.8),
    cameraTarget: new THREE.Vector3(-9, 1.2, -17.5),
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
    elevageDiorama.setAlert((elv.attention_heads ?? 0) > 0);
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

    // Gentle market sign sway & lantern pulses for Boutique
    marketSignGroup.rotation.z = Math.sin(elapsed * 1.6) * 0.035;
    boutiqueStatusMat.emissiveIntensity = 0.5 + Math.sin(elapsed * 3.1) * 0.25;

    // Living animations for the 3D Livestock Diorama (grazing, pecking, swimming ducks, lanterns)
    elevageDiorama.animate(elapsed);
  }

  return { zones, updateFromData, animate };
}
