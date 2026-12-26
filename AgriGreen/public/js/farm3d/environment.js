import * as THREE from '../vendor/three.module.js';
import { createOliveTree, createCypressTree } from './objects.js';

/**
 * Builds the Mediterranean Tunisian landscape:
 * - Rolling valley terrain
 * - Farm roads connecting the 9 zones and central farmhouse
 * - Distant mountain silhouettes
 * - Soft drifting clouds
 * - Perimeter olive & cypress grove
 */
export function createFarmEnvironment(scene, palette) {
  const envGroup = new THREE.Group();

  // Main valley ground with subtle perimeter hills
  const groundGeo = new THREE.PlaneGeometry(210, 210, 180, 180);
  groundGeo.rotateX(-Math.PI / 2);
  const pos = groundGeo.attributes.position;
  function elevation(x,z) {
    const edge = Math.max(0, Math.hypot(x,z)-28);
    const wave = Math.sin(x*.15)*Math.cos(z*.13) + .6*Math.sin(z*.32+x*.07);
    return edge * (.21 + .11*wave);
  }
  for (let i=0; i<pos.count; i++) {
    pos.setY(i,elevation(pos.getX(i),pos.getZ(i)));
  }
  groundGeo.computeVertexNormals();

  // Continuous soil flecks and strips of cultivated land, mapped in world units.
  const size = 1024;
  const pixels = new Uint8Array(size*size*4);
  for (let i=0; i<size*size; i++) {
    const x = (i%size/size-.5)*210, z = (Math.floor(i/size)/size-.5)*210;
    const field = Math.sin(x*.28+Math.sin(z*.19)) + Math.cos(z*.34);
    const rows = Math.hypot(x,z)>26 ? .13*Math.cos(x*5+z*2+field) : 0;
    const shade = .91 + rows + .12*field + Math.random()*.21;
    const gold = Math.hypot(x,z)>30 && field>.55;
    pixels[4*i] = (gold?178:121)*shade;
    pixels[4*i+1] = (gold?144:147)*shade;
    pixels[4*i+2] = 68*shade;
    pixels[4*i+3] = 255;
  }
  const map = new THREE.DataTexture(pixels,size,size);
  map.colorSpace = THREE.SRGBColorSpace;
  map.generateMipmaps = true;
  map.minFilter = THREE.LinearMipmapLinearFilter;
  map.magFilter = THREE.LinearFilter;
  map.needsUpdate = true;
  const groundMat = new THREE.MeshStandardMaterial({
    map,
    roughness: 0.92,
    metalness: 0.02,
  });
  const ground = new THREE.Mesh(groundGeo, groundMat);
  ground.receiveShadow = true;
  envGroup.add(ground);

  // Central farmyard stone plaza
  const plaza = new THREE.Mesh(
    new THREE.CylinderGeometry(3.8, 4.0, 0.08, 24),
    palette.stone
  );
  plaza.position.set(0, 0.04, 0);
  plaza.receiveShadow = true;
  envGroup.add(plaza);

  // Connecting dirt/gravel roads from central plaza to each of the 9 zones
  const roadMat = new THREE.MeshStandardMaterial({ color: 0xc2a882, roughness: 0.94 });
  const roadTargets = [
    [-16, -8],   // Parcelles
    [-14, 12],   // Irrigation
    [2, -14],    // Dépenses (Farmhouse)
    [17, -6],    // Équipements
    [16, 11],    // Résidus
    [-1, 16],    // Conseils
    [9.5, 17.5], // Boutique
    [-20, 2],    // Forum
    [-9, -17.5], // Élevage (Pasture & Barn)
  ];
  roadTargets.forEach(([tx, tz]) => {
    const len = Math.hypot(tx, tz);
    const road = new THREE.Mesh(new THREE.BoxGeometry(1.65, 0.06, len), roadMat);
    road.position.set(tx / 2, 0.03, tz / 2);
    road.rotation.y = Math.atan2(tx, tz);
    road.receiveShadow = true;
    envGroup.add(road);
  });

  // Central Mediterranean stone well / landmark in the plaza
  const wellBase = new THREE.Mesh(new THREE.CylinderGeometry(1.1, 1.25, 0.8, 12), palette.stone);
  wellBase.position.set(0, 0.4, 0);
  wellBase.castShadow = true;
  wellBase.receiveShadow = true;
  envGroup.add(wellBase);
  const wellWater = new THREE.Mesh(new THREE.CylinderGeometry(0.85, 0.85, 0.1, 12), palette.water);
  wellWater.position.set(0, 0.81, 0);
  envGroup.add(wellWater);

  // Timber canopy and spindle above the well.
  function beam(w,h,d,x,y,z,material,tilt=0) {
    const part = new THREE.Mesh(new THREE.BoxGeometry(w,h,d),material);
    part.position.set(x,y,z);
    part.rotation.x = tilt;
    part.castShadow = part.receiveShadow = true;
    envGroup.add(part);
  }
  for (const side of [-1,1]) {
    beam(.18,2.7,.18,side*1.04,1.35,0,palette.woodDark);
    beam(3.2,.13,1.45,0,2.55,side*.66,palette.terracotta,side*.38);
  }
  beam(2.6,.14,.14,0,1.7,0,palette.wood);
  beam(.036,1,.036,0,1.26,0,palette.woodDark);

  // Parallel vegetable beds flank the lanes.
  const beds = [[11,-16,8,6], [-8,16,4,8], [20,2,8,4]];
  const leaves = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(1,0),palette.oliveLeafLight,3000);
  const plant = new THREE.Object3D();
  let count = 0;
  beds.forEach(([x,z,w,d],index)=>{
    beam(w,.09,d,x,.045,z,palette.soil);
    for (let row=.38; row<d; row+=.75) {
      for (let col=.27; col<w; col+=.45) {
        plant.position.set(x-w/2+col,.19,z-d/2+row);
        plant.rotation.y = Math.random()*Math.PI;
        plant.scale.set(.28,.18+Math.random()*.18,.26);
        plant.updateMatrix();
        leaves.setMatrixAt(count,plant.matrix);
        leaves.setColorAt(count++, new THREE.Color(index%2 ? 0xeaff83 : 0x92cc91));
      }
    }
  });
  leaves.count = count;
  leaves.castShadow = leaves.receiveShadow = true;
  envGroup.add(leaves);

  // Perimeter olive & cypress grove (placed outside the 9 zones)
  const treeCoords = [
    [-26, -20, 'olive', 1.15], [-29, -4, 'cypress', 1.2], [-27, 15, 'olive', 1.0],
    [-22, 24, 'cypress', 1.1], [10, 24, 'olive', 1.2], [24, 21, 'cypress', 1.15],
    [28, 3, 'olive', 1.1], [27, -18, 'cypress', 1.25], [14, -25, 'olive', 1.05],
    [-12, -25, 'cypress', 1.15], [-27, 4, 'olive', 0.95], [22, -23, 'olive', 1.0],
  ];
  const trees = [];
  treeCoords.forEach(([x, z, kind, scale], idx) => {
    const tree = kind === 'cypress'
      ? createCypressTree(palette, scale)
      : createOliveTree(palette, scale);
    tree.position.set(x, elevation(x,z), z);
    tree.rotation.y = (idx * 1.1) % (Math.PI * 2);
    envGroup.add(tree);
    trees.push({ mesh: tree, phase: idx * 0.7 });
  });

  // Reuse the same tree meshes across the hillside orchards.
  const orchard = [];
  for (let x=-60; x<=60; x+=5) {
    for (let z=-60; z<=60; z+=5) {
      if (Math.hypot(x,z)<31 || Math.sin(x*.12)+Math.cos(z*.15)>.7) continue;
      const tree = new THREE.Object3D();
      tree.position.set(x,elevation(x,z)-.16,z);
      tree.rotation.y = Math.random()*Math.PI*2;
      tree.scale.setScalar(.7+.6*Math.random());
      tree.updateMatrix();
      orchard.push(tree.matrix);
    }
  }
  const olive = createOliveTree(palette);
  olive.updateMatrixWorld();
  olive.traverse(part=>{
    if (!part.isMesh) return;
    const batch = new THREE.InstancedMesh(part.geometry,part.material,orchard.length);
    orchard.forEach((matrix,i)=>batch.setMatrixAt(i,matrix.clone().multiply(part.matrixWorld)));
    batch.castShadow = batch.receiveShadow = true;
    envGroup.add(batch);
  });

  // Soft low-poly clouds
  const cloudMat = new THREE.MeshStandardMaterial({
    color: 0xffffff,
    roughness: 0.95,
    transparent: true,
    opacity: 0.9,
  });
  const clouds = [];
  const cloudPositions = [
    [-35, 28, -32, 1.2],
    [18, 31, -40, 1.4],
    [42, 27, 15, 1.0],
    [-28, 29, 28, 1.15],
  ];
  cloudPositions.forEach(([x, y, z, s], idx) => {
    const cg = new THREE.Group();
    const puffs = [
      [0, 0, 0, 2.6, 1.2, 1.8],
      [-1.8, -0.2, 0.3, 1.8, 0.95, 1.4],
      [1.9, -0.15, -0.2, 1.9, 1.0, 1.5],
    ];
    puffs.forEach(([px, py, pz, sx, sy, sz]) => {
      const puff = new THREE.Mesh(new THREE.SphereGeometry(1, 10, 8), cloudMat);
      puff.position.set(px, py, pz);
      puff.scale.set(sx, sy, sz);
      cg.add(puff);
    });
    cg.position.set(x, y, z);
    cg.scale.setScalar(s);
    envGroup.add(cg);
    clouds.push({ mesh: cg, speed: 0.35 + idx * 0.08, baseX: x });
  });

  scene.add(envGroup);

  function update(elapsed) {
    // Gentle cloud drift
    for (const c of clouds) {
      c.mesh.position.x = (c.baseX + 65 + elapsed*c.speed)%130 - 65;
    }
    // Subtle Mediterranean breeze on perimeter trees
    for (const t of trees) {
      t.mesh.rotation.z = Math.sin(elapsed * 0.9 + t.phase) * 0.018;
    }
  }

  return { envGroup, update };
}
