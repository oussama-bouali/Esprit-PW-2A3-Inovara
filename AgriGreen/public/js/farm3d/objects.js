import * as THREE from '../vendor/three.module.js';
import { OBJLoader } from '../vendor/OBJLoader.js';
import { GLTFLoader } from '../vendor/GLTFLoader.js';
import { clone as cloneSkeleton } from '../vendor/SkeletonUtils.js';

let cachedTractorPromise = null;
let cachedResidusPromise = null;
let cachedIrrigationPromise = null;
let cachedParcellesPromise = null;
let cachedDepensesPromise = null;
let cachedEquipementsPromise = null;
let cachedConseilsPromise = null;
let cachedForumPromise = null;
let cachedBoutiquePromise = null;

/**
 * Loads and normalizes the custom 3D Tractor OBJ + texture once and caches it.
 */
function loadTractorTemplate() {
  if (cachedTractorPromise) return cachedTractorPromise;
  cachedTractorPromise = new Promise((resolve, reject) => {
    const texLoader = new THREE.TextureLoader();
    const texture = texLoader.load('public/assets/3d/tractor/tractor-texture.jpg');
    texture.colorSpace = THREE.SRGBColorSpace;

    const tractorMat = new THREE.MeshStandardMaterial({
      map: texture,
      roughness: 0.62,
      metalness: 0.18,
    });

    const objLoader = new OBJLoader();
    objLoader.load(
      'public/assets/3d/tractor/tractor.obj',
      (obj) => {
        const box = new THREE.Box3().setFromObject(obj);
        const size = new THREE.Vector3();
        box.getSize(size);
        const maxDim = Math.max(size.x, size.y, size.z) || 1;
        const targetLength = 3.2;
        const normScale = targetLength / maxDim;
        obj.scale.setScalar(normScale);

        const scaledBox = new THREE.Box3().setFromObject(obj);
        const center = new THREE.Vector3();
        scaledBox.getCenter(center);
        obj.position.set(-center.x, -scaledBox.min.y, -center.z);

        obj.traverse((child) => {
          if (child.isMesh) {
            child.material = tractorMat;
            child.castShadow = true;
            child.receiveShadow = true;
          }
        });

        const wrapper = new THREE.Group();
        wrapper.add(obj);
        resolve(wrapper);
      },
      undefined,
      reject
    );
  });
  return cachedTractorPromise;
}

/**
 * Attaches the custom 3D tractor model into an anchor Group and tags meshes for raycasting.
 */
export function attachTractorModel(anchorGroup, zoneId, scale = 1) {
  loadTractorTemplate()
    .then((template) => {
      const clone = template.clone();
      clone.scale.setScalar(scale);
      clone.traverse((c) => {
        c.userData.zoneId = zoneId;
      });
      anchorGroup.add(clone);
    })
    .catch((err) => {
      console.warn('Tractor OBJ load failed:', err);
      const fallback = createTractor(createPalette());
      fallback.scale.setScalar(scale);
      fallback.traverse(child => { child.userData.zoneId = zoneId; });
      anchorGroup.add(fallback);
    });
}

/**
 * Loads the farm recycling GLB model once and caches the parsed template.
 */
function loadResidusTemplate() {
  if (cachedResidusPromise) return cachedResidusPromise;
  cachedResidusPromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/residus.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedResidusPromise = null;
    throw err;
  });
  return cachedResidusPromise;
}

/**
 * Attaches the custom GLB model into the Résidus Agricoles zone and fits its footprint.
 */
export function attachResidusModel(anchorGroup, zoneId, targetWidth = 6.8, targetDepth = 5.2) {
  loadResidusTemplate()
    .then((template) => {
      const box = new THREE.Box3().setFromObject(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Residus GLB load failed:', err);
    });
}

/**
 * Loads the irrigation farm GLB model once and caches the parsed template.
 */
function loadIrrigationTemplate() {
  if (cachedIrrigationPromise) return cachedIrrigationPromise;
  cachedIrrigationPromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/irrigation.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedIrrigationPromise = null;
    throw err;
  });
  return cachedIrrigationPromise;
}

/**
 * Computes true world bounds, including bone transforms of skinned meshes.
 */
function computeSkinnedBounds(root) {
  root.updateMatrixWorld(true);
  const box = new THREE.Box3();
  const point = new THREE.Vector3();
  root.traverse((child) => {
    if (!child.isMesh || !child.geometry?.attributes?.position) return;
    const pos = child.geometry.attributes.position;
    if (child.isSkinnedMesh) {
      for (let i = 0; i < pos.count; i++) {
        point.fromBufferAttribute(pos, i);
        child.applyBoneTransform(i, point);
        point.applyMatrix4(child.matrixWorld);
        box.expandByPoint(point);
      }
    } else {
      if (!child.geometry.boundingBox) child.geometry.computeBoundingBox();
      box.union(child.geometry.boundingBox.clone().applyMatrix4(child.matrixWorld));
    }
  });
  return box;
}

/**
 * Attaches the custom irrigation GLB model into the Irrigation & Eau zone and fits its footprint.
 */
export function attachIrrigationModel(anchorGroup, zoneId, targetWidth = 8.2, targetDepth = 8.2) {
  loadIrrigationTemplate()
    .then((template) => {
      const box = computeSkinnedBounds(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Irrigation GLB load failed:', err);
    });
}

/**
 * Loads the parcels & crops farm GLB model once and caches the parsed template.
 */
function loadParcellesTemplate() {
  if (cachedParcellesPromise) return cachedParcellesPromise;
  cachedParcellesPromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/parcelles.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedParcellesPromise = null;
    throw err;
  });
  return cachedParcellesPromise;
}

/**
 * Attaches the custom parcels & crops GLB model into the Parcelles zone and fits its footprint.
 */
export function attachParcellesModel(anchorGroup, zoneId, targetWidth = 10.5, targetDepth = 10.5) {
  loadParcellesTemplate()
    .then((template) => {
      const box = computeSkinnedBounds(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Parcelles GLB load failed:', err);
    });
}

/**
 * Loads the dépenses & budget GLB model (Model.glb) once and caches the parsed template.
 */
function loadDepensesTemplate() {
  if (cachedDepensesPromise) return cachedDepensesPromise;
  cachedDepensesPromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/depenses.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedDepensesPromise = null;
    throw err;
  });
  return cachedDepensesPromise;
}

/**
 * Attaches the dépenses & budget GLB model into the Dépenses zone and fits its footprint.
 */
export function attachDepensesModel(anchorGroup, zoneId, targetWidth = 9.0, targetDepth = 9.0) {
  loadDepensesTemplate()
    .then((template) => {
      const box = computeSkinnedBounds(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Depenses GLB load failed:', err);
    });
}

/**
 * Loads the équipements GLB model (Model.glb) once and caches the parsed template.
 */
function loadEquipementsTemplate() {
  if (cachedEquipementsPromise) return cachedEquipementsPromise;
  cachedEquipementsPromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/equipements.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedEquipementsPromise = null;
    throw err;
  });
  return cachedEquipementsPromise;
}

/**
 * Attaches the équipements GLB model into the Équipements zone and fits its footprint.
 */
export function attachEquipementsModel(anchorGroup, zoneId, targetWidth = 9.0, targetDepth = 9.0) {
  loadEquipementsTemplate()
    .then((template) => {
      const box = computeSkinnedBounds(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Equipements GLB load failed:', err);
    });
}

/**
 * Loads the conseils écologiques GLB model (Model.glb) once and caches the parsed template.
 */
function loadConseilsTemplate() {
  if (cachedConseilsPromise) return cachedConseilsPromise;
  cachedConseilsPromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/conseils.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedConseilsPromise = null;
    throw err;
  });
  return cachedConseilsPromise;
}

/**
 * Attaches the conseils GLB model into the Conseils zone and fits its footprint.
 */
export function attachConseilsModel(anchorGroup, zoneId, targetWidth = 9.0, targetDepth = 9.0) {
  loadConseilsTemplate()
    .then((template) => {
      const box = computeSkinnedBounds(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Conseils GLB load failed:', err);
    });
}

/**
 * Loads the forum d'entraide GLB model (Model.glb) once and caches the parsed template.
 */
function loadForumTemplate() {
  if (cachedForumPromise) return cachedForumPromise;
  cachedForumPromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/forum.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedForumPromise = null;
    throw err;
  });
  return cachedForumPromise;
}

/**
 * Attaches the forum GLB model into the Forum d'Entraide zone and fits its footprint.
 */
export function attachForumModel(anchorGroup, zoneId, targetWidth = 8.4, targetDepth = 8.4) {
  loadForumTemplate()
    .then((template) => {
      const box = computeSkinnedBounds(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Forum GLB load failed:', err);
    });
}

/**
 * Loads the boutique agricole GLB model (Model.glb) once and caches the parsed template.
 */
function loadBoutiqueTemplate() {
  if (cachedBoutiquePromise) return cachedBoutiquePromise;
  cachedBoutiquePromise = new Promise((resolve, reject) => {
    const loader = new GLTFLoader();
    loader.load(
      'public/assets/3d/boutique.glb',
      (gltf) => resolve(gltf.scene),
      undefined,
      reject
    );
  }).catch((err) => {
    cachedBoutiquePromise = null;
    throw err;
  });
  return cachedBoutiquePromise;
}

/**
 * Attaches the boutique GLB model into the Boutique Agricole zone and fits its footprint.
 */
export function attachBoutiqueModel(anchorGroup, zoneId, targetWidth = 8.6, targetDepth = 8.6) {
  loadBoutiqueTemplate()
    .then((template) => {
      const box = computeSkinnedBounds(template);
      const size = new THREE.Vector3();
      const center = new THREE.Vector3();
      box.getSize(size);
      box.getCenter(center);

      const model = cloneSkeleton(template);
      const scale = Math.min(targetWidth / (size.x || 1), targetDepth / (size.z || 1));
      model.scale.setScalar(scale);
      model.position.set(-center.x * scale, -box.min.y * scale + 0.04, -center.z * scale);
      model.traverse((child) => {
        if (child.isMesh) {
          child.castShadow = true;
          child.receiveShadow = true;
          child.userData.zoneId = zoneId;
        }
      });
      anchorGroup.add(model);
    })
    .catch((err) => {
      console.warn('Boutique GLB load failed:', err);
    });
}

/**
 * Shared material palette inspired by Tunisian Mediterranean agriculture.
 */
export function createPalette() {
  return {
    soil: new THREE.MeshStandardMaterial({ color: 0x7c5338, roughness: 0.92 }),
    soilDark: new THREE.MeshStandardMaterial({ color: 0x5c3a24, roughness: 0.95 }),
    grass: new THREE.MeshStandardMaterial({ color: 0x6f9a4b, roughness: 0.88 }),
    oliveLeaf: new THREE.MeshStandardMaterial({ color: 0x5b7f47, roughness: 0.8 }),
    oliveLeafLight: new THREE.MeshStandardMaterial({ color: 0x73995a, roughness: 0.78 }),
    cypress: new THREE.MeshStandardMaterial({ color: 0x264e36, roughness: 0.82 }),
    bark: new THREE.MeshStandardMaterial({ color: 0x6b4c35, roughness: 0.92 }),
    wood: new THREE.MeshStandardMaterial({ color: 0x9c6e44, roughness: 0.82 }),
    woodDark: new THREE.MeshStandardMaterial({ color: 0x5f4128, roughness: 0.85 }),
    whitewash: new THREE.MeshStandardMaterial({ color: 0xf7f2e7, roughness: 0.85 }),
    stone: new THREE.MeshStandardMaterial({ color: 0xc9bfa8, roughness: 0.9 }),
    terracotta: new THREE.MeshStandardMaterial({ color: 0xc45d3b, roughness: 0.72 }),
    agriGreen: new THREE.MeshStandardMaterial({ color: 0x0f7648, roughness: 0.45, metalness: 0.15 }),
    agriDark: new THREE.MeshStandardMaterial({ color: 0x133320, roughness: 0.5, metalness: 0.2 }),
    gold: new THREE.MeshStandardMaterial({ color: 0xd9a441, roughness: 0.5, metalness: 0.2 }),
    wheat: new THREE.MeshStandardMaterial({ color: 0xd9b14a, roughness: 0.82 }),
    tomatoRed: new THREE.MeshStandardMaterial({ color: 0xd94436, roughness: 0.55 }),
    pepperGreen: new THREE.MeshStandardMaterial({ color: 0x2e8b57, roughness: 0.6 }),
    water: new THREE.MeshStandardMaterial({
      color: 0x1ea3c4,
      roughness: 0.14,
      metalness: 0.25,
      transparent: true,
      opacity: 0.86,
    }),
    pipeBlue: new THREE.MeshStandardMaterial({ color: 0x1b7fa6, roughness: 0.4, metalness: 0.3 }),
    metal: new THREE.MeshStandardMaterial({ color: 0x5b6770, roughness: 0.38, metalness: 0.7 }),
    metalLight: new THREE.MeshStandardMaterial({ color: 0xb0bac2, roughness: 0.32, metalness: 0.78 }),
    tire: new THREE.MeshStandardMaterial({ color: 0x222629, roughness: 0.88 }),
    glass: new THREE.MeshStandardMaterial({
      color: 0xaadcf0,
      roughness: 0.12,
      metalness: 0.1,
      transparent: true,
      opacity: 0.55,
    }),
    solar: new THREE.MeshStandardMaterial({ color: 0x1b365d, roughness: 0.2, metalness: 0.65 }),
    compost: new THREE.MeshStandardMaterial({ color: 0x4f3b26, roughness: 0.96 }),
    straw: new THREE.MeshStandardMaterial({ color: 0xd9ba6a, roughness: 0.9 }),
  };
}

const sharedGeos = {
  trunk: new THREE.CylinderGeometry(0.18, 0.28, 1.4, 7),
  canopy: new THREE.DodecahedronGeometry(0.95, 1),
  cypressCone: new THREE.ConeGeometry(0.65, 3.6, 8),
  box: new THREE.BoxGeometry(1, 1, 1),
  cyl: new THREE.CylinderGeometry(0.5, 0.5, 1, 12),
  sphere: new THREE.SphereGeometry(0.5, 10, 8),
};

export function createOliveTree(palette, scale = 1) {
  const g = new THREE.Group();
  const trunk = new THREE.Mesh(sharedGeos.trunk, palette.bark);
  trunk.position.y = 0.7;
  trunk.castShadow = true;
  trunk.receiveShadow = true;
  g.add(trunk);

  const offsets = [
    [0, 1.8, 0, 1.0],
    [-0.55, 1.55, 0.25, 0.72],
    [0.52, 1.6, -0.22, 0.75],
    [0.1, 1.65, 0.5, 0.65],
  ];
  offsets.forEach(([x, y, z, s], idx) => {
    const leaf = new THREE.Mesh(
      sharedGeos.canopy,
      idx % 2 === 0 ? palette.oliveLeaf : palette.oliveLeafLight
    );
    leaf.position.set(x, y, z);
    leaf.scale.set(s * 1.15, s * 0.78, s * 1.1);
    leaf.castShadow = true;
    leaf.receiveShadow = true;
    g.add(leaf);
  });

  g.scale.setScalar(scale);
  return g;
}

export function createCypressTree(palette, scale = 1) {
  const g = new THREE.Group();
  const trunk = new THREE.Mesh(sharedGeos.trunk, palette.bark);
  trunk.scale.set(0.65, 0.6, 0.65);
  trunk.position.y = 0.4;
  trunk.castShadow = true;
  g.add(trunk);

  const cone = new THREE.Mesh(sharedGeos.cypressCone, palette.cypress);
  cone.position.y = 2.3;
  cone.castShadow = true;
  cone.receiveShadow = true;
  g.add(cone);

  g.scale.setScalar(scale);
  return g;
}

/**
 * Stylized Mediterranean Tractor with cab, exhaust, grooved tires, and status beacon.
 */
export function createTractor(palette, { accentMaterial = null } = {}) {
  const tractor = new THREE.Group();
  const bodyMat = accentMaterial || palette.agriGreen;

  // Chassis
  const chassis = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.45, 2.7), palette.agriDark);
  chassis.position.set(0, 0.75, 0);
  chassis.castShadow = true;
  tractor.add(chassis);

  // Engine hood
  const hood = new THREE.Mesh(new THREE.BoxGeometry(1.25, 0.75, 1.55), bodyMat);
  hood.position.set(0, 1.25, 0.55);
  hood.castShadow = true;
  tractor.add(hood);

  // Front grille
  const grille = new THREE.Mesh(new THREE.BoxGeometry(1.05, 0.55, 0.08), palette.metal);
  grille.position.set(0, 1.23, 1.34);
  tractor.add(grille);

  // Headlights
  const lightMat = new THREE.MeshBasicMaterial({ color: 0xfff3c4 });
  [-0.42, 0.42].forEach((x) => {
    const hl = new THREE.Mesh(new THREE.SphereGeometry(0.1, 8, 8), lightMat);
    hl.position.set(x, 1.18, 1.36);
    tractor.add(hl);
  });

  // Exhaust pipe
  const exhaust = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.07, 0.9, 8), palette.metal);
  exhaust.position.set(0.45, 1.9, 0.72);
  exhaust.castShadow = true;
  tractor.add(exhaust);

  // Cab frame & glass
  const cabBase = new THREE.Mesh(new THREE.BoxGeometry(1.42, 0.35, 1.25), bodyMat);
  cabBase.position.set(0, 1.15, -0.7);
  cabBase.castShadow = true;
  tractor.add(cabBase);

  const cabGlass = new THREE.Mesh(new THREE.BoxGeometry(1.32, 0.95, 1.12), palette.glass);
  cabGlass.position.set(0, 1.78, -0.7);
  tractor.add(cabGlass);

  const cabRoof = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.14, 1.35), palette.whitewash);
  cabRoof.position.set(0, 2.3, -0.7);
  cabRoof.castShadow = true;
  tractor.add(cabRoof);

  // Status beacon on cab roof
  const beaconMat = new THREE.MeshStandardMaterial({
    color: 0xf59e0b,
    emissive: 0xf59e0b,
    emissiveIntensity: 0.6,
    roughness: 0.3,
  });
  const beacon = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.13, 0.18, 10), beaconMat);
  beacon.position.set(0, 2.45, -0.7);
  tractor.add(beacon);

  // Wheels (2 large rear, 2 smaller front)
  const makeWheel = (radius, width) => {
    const wg = new THREE.Group();
    const tire = new THREE.Mesh(new THREE.CylinderGeometry(radius, radius, width, 16), palette.tire);
    tire.rotation.z = Math.PI / 2;
    tire.castShadow = true;
    wg.add(tire);
    const rim = new THREE.Mesh(new THREE.CylinderGeometry(radius * 0.56, radius * 0.56, width + 0.04, 12), palette.gold);
    rim.rotation.z = Math.PI / 2;
    wg.add(rim);
    return wg;
  };

  const rearL = makeWheel(0.72, 0.42);
  rearL.position.set(-0.92, 0.72, -0.78);
  const rearR = makeWheel(0.72, 0.42);
  rearR.position.set(0.92, 0.72, -0.78);
  const frontL = makeWheel(0.46, 0.3);
  frontL.position.set(-0.84, 0.46, 0.96);
  const frontR = makeWheel(0.46, 0.3);
  frontR.position.set(0.84, 0.46, 0.96);

  tractor.add(rearL, rearR, frontL, frontR);
  tractor.userData.wheels = [rearL, rearR, frontL, frontR];
  tractor.userData.beacon = beacon;
  return tractor;
}

/**
 * Stylized crop plot bed with configurable crop type.
 */
export function createCropPlot(palette, width, depth, cropType = 'olive') {
  const plot = new THREE.Group();

  // Raised soil bed
  const bed = new THREE.Mesh(new THREE.BoxGeometry(width, 0.24, depth), palette.soil);
  bed.position.y = 0.12;
  bed.receiveShadow = true;
  bed.castShadow = true;
  plot.add(bed);

  // Stone/wood border
  const border = new THREE.Mesh(new THREE.BoxGeometry(width + 0.22, 0.14, depth + 0.22), palette.stone);
  border.position.y = 0.07;
  border.receiveShadow = true;
  plot.add(border);

  if (cropType === 'ble') {
    const grain = new THREE.InstancedMesh(new THREE.CylinderGeometry(.026,.014,1,5),palette.wheat,360);
    const stem = new THREE.Object3D();
    for (let i=0; i<grain.count; i++) {
      stem.scale.y = .58 + .28*Math.random();
      stem.position.set((i%15-7)*width/16,.24+stem.scale.y/2,(Math.floor(i/15)-11.5)*depth/25);
      stem.rotation.z = .16*Math.sin(i*2.7);
      stem.updateMatrix();
      grain.setMatrixAt(i,stem.matrix);
      grain.setColorAt(i,new THREE.Color().setHSL(.11+Math.random()*.03,.58,.36+Math.random()*.18));
    }
    grain.castShadow = true;
    plot.add(grain);
    return plot;
  }

  // Crop rows
  const rows = Math.max(2, Math.floor(depth / 1.1));
  const cols = Math.max(2, Math.floor(width / 1.15));
  for (let r = 0; r < rows; r++) {
    const z = -depth / 2 + 0.65 + (r * (depth - 1.3)) / Math.max(1, rows - 1);
    for (let c = 0; c < cols; c++) {
      const x = -width / 2 + 0.65 + (c * (width - 1.3)) / Math.max(1, cols - 1);
      if (cropType === 'tomate' || cropType === 'piment') {
        const bush = new THREE.Mesh(sharedGeos.sphere, palette.oliveLeaf);
        bush.scale.set(0.55, 0.62, 0.55);
        bush.position.set(x, 0.46, z);
        bush.castShadow = true;
        plot.add(bush);
        const fruit = new THREE.Mesh(
          sharedGeos.sphere,
          cropType === 'tomate' ? palette.tomatoRed : palette.pepperGreen
        );
        fruit.scale.setScalar(0.16);
        fruit.position.set(x + 0.14, 0.56, z + 0.14);
        plot.add(fruit);
      } else {
        const rosette = new THREE.Mesh(sharedGeos.canopy, palette.oliveLeafLight);
        rosette.scale.set(0.36, 0.26, 0.36);
        rosette.position.set(x, 0.36, z);
        rosette.castShadow = true;
        plot.add(rosette);
      }
    }
  }

  return plot;
}

/**
 * Rotating agricultural sprinkler head.
 */
export function createSprinkler(palette) {
  const g = new THREE.Group();
  const stand = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.08, 0.9, 8), palette.pipeBlue);
  stand.position.y = 0.45;
  stand.castShadow = true;
  g.add(stand);

  const arm = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.08, 0.08), palette.metalLight);
  arm.position.y = 0.92;
  g.add(arm);

  g.userData.arm = arm;
  return g;
}
