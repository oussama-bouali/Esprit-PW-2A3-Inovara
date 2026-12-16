import * as THREE from '../../vendor/three/three.module.js';
import { GLTFLoader } from '../../vendor/three/addons/loaders/GLTFLoader.js';
import { RGBELoader } from '../../vendor/three/addons/loaders/RGBELoader.js';
import * as SkeletonUtils from '../../vendor/three/addons/utils/SkeletonUtils.js';

/**
 * Gestionnaire d'assets photoréalistes (Poly Haven PBR 1K, HDRIs .hdr, modèles 3D .glb/.gltf)
 * avec mise à l'échelle métrique automatique (Box3), ancrage au sol (y = 0) et clonage SkinnedMesh.
 */
export class AssetRegistry {
  constructor(renderer, onProgress = null) {
    this.renderer = renderer;
    this.maxAniso = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    this.texLoader = new THREE.TextureLoader();
    this.gltfLoader = new GLTFLoader();
    this.rgbeLoader = new RGBELoader();
    this.pmrem = new THREE.PMREMGenerator(renderer);
    this.pmrem.compileEquirectangularShader();

    this.textures = new Map();
    this.models = new Map();
    this.hdris = new Map();
    this.onProgress = onProgress;
    this.loadedCount = 0;
    this.totalCount = 1;
  }

  _tick() {
    this.loadedCount++;
    if (this.onProgress) {
      this.onProgress(Math.min(1, this.loadedCount / Math.max(1, this.totalCount)));
    }
  }

  loadTexture(url, { repeat = [1, 1], srgb = true } = {}) {
    const key = `${url}|${repeat[0]}x${repeat[1]}|${srgb}`;
    if (this.textures.has(key)) return Promise.resolve(this.textures.get(key));

    return new Promise((resolve) => {
      this.texLoader.load(
        url,
        (tex) => {
          tex.wrapS = THREE.RepeatWrapping;
          tex.wrapT = THREE.RepeatWrapping;
          tex.repeat.set(repeat[0], repeat[1]);
          if (srgb) tex.colorSpace = THREE.SRGBColorSpace;
          tex.anisotropy = this.maxAniso;
          this.textures.set(key, tex);
          this._tick();
          resolve(tex);
        },
        undefined,
        () => {
          this._tick();
          resolve(null);
        }
      );
    });
  }

  /**
   * Charge un matériau PBR photoscanné complet (Diffuse + NormalGL + ARM: AO/Roughness/Metalness).
   */
  async loadPBRMaterial(prefix, {
    repeat = [1, 1],
    normalScale = 1.0,
    roughness = 1.0,
    metalness = 0.0,
    color = 0xffffff,
    envMapIntensity = 0.85,
  } = {}) {
    const base = `public/3d/textures/${prefix}`;
    const [map, normalMap, armMap] = await Promise.all([
      this.loadTexture(`${base}_diff.jpg`, { repeat, srgb: true }),
      this.loadTexture(`${base}_nor.jpg`, { repeat, srgb: false }),
      this.loadTexture(`${base}_arm.jpg`, { repeat, srgb: false }),
    ]);

    const mat = new THREE.MeshStandardMaterial({
      color,
      map: map || null,
      normalMap: normalMap || null,
      normalScale: new THREE.Vector2(normalScale, normalScale),
      aoMap: armMap || null,
      aoMapIntensity: 0.85,
      roughnessMap: armMap || null,
      roughness,
      metalnessMap: armMap ? armMap : null,
      metalness,
      envMapIntensity,
    });
    return mat;
  }

  loadHDRI(mode, url) {
    if (this.hdris.has(mode)) return Promise.resolve(this.hdris.get(mode));
    return new Promise((resolve) => {
      this.rgbeLoader.load(
        url,
        (hdrTex) => {
          hdrTex.mapping = THREE.EquirectangularReflectionMapping;
          const envRT = this.pmrem.fromEquirectangular(hdrTex);
          const entry = { bg: hdrTex, env: envRT.texture, rt: envRT };
          this.hdris.set(mode, entry);
          this._tick();
          resolve(entry);
        },
        undefined,
        () => {
          this._tick();
          resolve(null);
        }
      );
    });
  }

  loadModel(key, url) {
    if (this.models.has(key)) return Promise.resolve(this.models.get(key));
    return new Promise((resolve) => {
      this.gltfLoader.load(
        url,
        (gltf) => {
          this.models.set(key, gltf);
          this._tick();
          resolve(gltf);
        },
        undefined,
        (err) => {
          console.warn(`[Farm3D] Model failed (${key}):`, err);
          this._tick();
          resolve(null);
        }
      );
    });
  }

  /**
   * Instancie un modèle chargé, l'ancre exactement sur y = 0, le centre en X/Z
   * et l'échelle proprement en mètres réels (targetHeight ou targetSpan).
   */
  instantiate(key, {
    targetHeight = null,
    targetSpan = null,
    skinned = false,
    castShadow = true,
    receiveShadow = true,
    envMapIntensity = 0.95,
    tint = null,
  } = {}) {
    const gltf = this.models.get(key);
    if (!gltf || !gltf.scene) return null;

    let hasSkinnedMesh = skinned;
    if (!hasSkinnedMesh) {
      gltf.scene.traverse((n) => {
        if (n.isSkinnedMesh) hasSkinnedMesh = true;
      });
    }
    const cloned = hasSkinnedMesh ? SkeletonUtils.clone(gltf.scene) : gltf.scene.clone(true);

    // Clone matériaux si teinte demandée + configuration ombres & feuillage alpha
    cloned.traverse((node) => {
      if (!node.isMesh) return;
      node.castShadow = castShadow;
      node.receiveShadow = receiveShadow;

      const mats = Array.isArray(node.material) ? node.material : [node.material];
      const nextMats = mats.map((m) => {
        if (!m) return m;
        const mat = tint ? m.clone() : m;
        if (tint && mat.color) mat.color.multiply(new THREE.Color(tint));
        if ('envMapIntensity' in mat) mat.envMapIntensity = envMapIntensity;

        // Feuillage alpha-découpé réaliste (arbres photoscannés Poly Haven)
        if (mat.transparent && mat.map) {
          mat.alphaTest = 0.38;
          mat.side = THREE.DoubleSide;
        }
        return mat;
      });
      node.material = Array.isArray(node.material) ? nextMats : nextMats[0];
    });

    // Calcul boîte englobante en espace monde neutre
    cloned.updateMatrixWorld(true);
    const box = new THREE.Box3().setFromObject(cloned);
    const size = new THREE.Vector3();
    const center = new THREE.Vector3();
    box.getSize(size);
    box.getCenter(center);

    let scale = 1;
    if (targetHeight && size.y > 0.0001) {
      scale = targetHeight / size.y;
    } else if (targetSpan) {
      const span = Math.max(size.x, size.z);
      if (span > 0.0001) scale = targetSpan / span;
    }

    const wrapper = new THREE.Group();
    cloned.scale.setScalar(scale);
    cloned.position.set(
      -center.x * scale,
      -box.min.y * scale,
      -center.z * scale
    );
    wrapper.add(cloned);
    wrapper.userData.animations = gltf.animations || [];
    wrapper.userData.innerRoot = cloned;
    return wrapper;
  }
}
