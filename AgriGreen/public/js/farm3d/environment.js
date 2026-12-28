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

  // Hanging brass lantern beneath the well canopy (glows warmly at Dusk)
  const wellLanternMat = new THREE.MeshStandardMaterial({
    color: 0xffd27d,
    emissive: 0xffa63d,
    emissiveIntensity: 0.35,
    roughness: 0.3,
  });
  const wellLantern = new THREE.Mesh(new THREE.OctahedronGeometry(0.16, 0), wellLanternMat);
  wellLantern.position.set(0, 2.25, 0);
  envGroup.add(wellLantern);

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

  // Distant Tunisian mountain silhouette ring along the horizon
  const ridgeMat = new THREE.MeshStandardMaterial({ color: 0x6f8772, roughness: 0.96, flatShading: true });
  for (let i = 0; i < 18; i++) {
    const angle = (i / 18) * Math.PI * 2 + 0.15;
    const dist = 104 + (i % 3) * 8;
    const h = 15 + ((i * 7) % 14);
    const r = 16 + ((i * 5) % 10);
    const peak = new THREE.Mesh(new THREE.ConeGeometry(r, h, 6), ridgeMat);
    peak.position.set(Math.cos(angle) * dist, elevation(Math.cos(angle) * dist, Math.sin(angle) * dist) + h * 0.36 - 2, Math.sin(angle) * dist);
    peak.rotation.y = angle;
    envGroup.add(peak);
  }

  // Scattered Mediterranean wildflowers & decorative field stones (instanced for zero perf hit)
  const flowerCount = 120;
  const flowerGeo = new THREE.DodecahedronGeometry(0.12, 0);
  const flowerMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.7 });
  const flowers = new THREE.InstancedMesh(flowerGeo, flowerMat, flowerCount);
  const flowerPalette = [0xf59e0b, 0xef4444, 0xfef08a, 0xffffff, 0xc084fc];
  const fDummy = new THREE.Object3D();
  for (let i = 0; i < flowerCount; i++) {
    const a = (i * 2.39996) % (Math.PI * 2);
    const r = 4.6 + ((i * 19) % 21);
    const fx = Math.cos(a) * r;
    const fz = Math.sin(a) * r;
    fDummy.position.set(fx, 0.12, fz);
    fDummy.scale.setScalar(0.75 + (i % 4) * 0.22);
    fDummy.rotation.y = a;
    fDummy.updateMatrix();
    flowers.setMatrixAt(i, fDummy.matrix);
    flowers.setColorAt(i, new THREE.Color(flowerPalette[i % flowerPalette.length]));
  }
  envGroup.add(flowers);

  // Soaring birds circling gently above the farm valley
  const birdMat = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.7 });
  const birds = [];
  for (let i = 0; i < 6; i++) {
    const bird = new THREE.Group();
    const wingL = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.04, 0.18), birdMat);
    wingL.position.x = -0.26;
    const wingR = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.04, 0.18), birdMat);
    wingR.position.x = 0.26;
    bird.add(wingL, wingR);
    envGroup.add(bird);
    birds.push({
      group: bird,
      wingL,
      wingR,
      radius: 17 + i * 3.4,
      height: 13.5 + (i % 3) * 2.6,
      speed: 0.14 + (i % 3) * 0.03,
      phase: i * 1.15,
    });
  }

  // Atmospheric sunlit dust motes / twilight fireflies drifting over the valley
  const moteCount = 85;
  const moteBase = new Float32Array(moteCount * 3);
  const motePos = new Float32Array(moteCount * 3);
  for (let i = 0; i < moteCount; i++) {
    const a = Math.random() * Math.PI * 2;
    const r = 3 + Math.random() * 24;
    moteBase[i * 3] = Math.cos(a) * r;
    moteBase[i * 3 + 1] = 0.7 + Math.random() * 5.2;
    moteBase[i * 3 + 2] = Math.sin(a) * r;
    motePos[i * 3] = moteBase[i * 3];
    motePos[i * 3 + 1] = moteBase[i * 3 + 1];
    motePos[i * 3 + 2] = moteBase[i * 3 + 2];
  }
  const moteGeo = new THREE.BufferGeometry();
  moteGeo.setAttribute('position', new THREE.BufferAttribute(motePos, 3));
  const moteMat = new THREE.PointsMaterial({
    color: 0xfff3b0,
    size: 0.22,
    transparent: true,
    opacity: 0.42,
    depthWrite: false,
  });
  const motes = new THREE.Points(moteGeo, moteMat);
  envGroup.add(motes);

  scene.add(envGroup);

  function update(elapsed, duskFactor = 0) {
    // Gentle cloud drift
    for (const c of clouds) {
      c.mesh.position.x = (c.baseX + 65 + elapsed*c.speed)%130 - 65;
    }
    // Subtle Mediterranean breeze on perimeter trees
    for (const t of trees) {
      t.mesh.rotation.z = Math.sin(elapsed * 0.9 + t.phase) * 0.018;
    }
    // Shimmering well water & warm dusk lantern pulse
    wellWater.position.y = 0.81 + Math.sin(elapsed * 2.1) * 0.014;
    wellLanternMat.emissiveIntensity = 0.3 + duskFactor * 2.2 + Math.sin(elapsed * 3.4) * 0.15;

    // Circling valley birds with gentle wing flaps
    for (const b of birds) {
      const angle = elapsed * b.speed + b.phase;
      const nx = Math.cos(angle) * b.radius;
      const nz = Math.sin(angle) * b.radius;
      b.group.position.set(nx, b.height + Math.sin(elapsed * 0.9 + b.phase) * 0.7, nz);
      b.group.rotation.y = -angle;
      const flap = Math.sin(elapsed * 6.5 + b.phase * 2) * 0.48;
      b.wingL.rotation.z = flap;
      b.wingR.rotation.z = -flap;
    }

    // Floating sunlit pollen / glowing twilight fireflies
    const attr = moteGeo.attributes.position;
    for (let i = 0; i < moteCount; i++) {
      const ix = i * 3;
      attr.setXYZ(
        i,
        moteBase[ix] + Math.sin(elapsed * 0.45 + i) * 0.55,
        moteBase[ix + 1] + Math.sin(elapsed * 0.8 + i * 1.7) * 0.35,
        moteBase[ix + 2] + Math.cos(elapsed * 0.4 + i) * 0.55
      );
    }
    attr.needsUpdate = true;
    moteMat.opacity = 0.35 + duskFactor * 0.5;
    moteMat.size = 0.2 + duskFactor * 0.12;
  }

  return { envGroup, update };
}
