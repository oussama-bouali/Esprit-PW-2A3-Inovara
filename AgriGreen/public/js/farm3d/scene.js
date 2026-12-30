import * as THREE from '../vendor/three.module.js';
import { isEn, t } from './i18n.js';

export function isWebGLAvailable() {
  return Boolean(window.WebGL2RenderingContext || window.WebGLRenderingContext);
}

/**
 * Creates and manages the Three.js scene, renderer, atmospheric sky,
 * smooth Day <-> Dusk lighting, twilight stars, and central lantern light.
 */
export function createFarmScene(container) {
  const width = container.clientWidth || window.innerWidth;
  const height = container.clientHeight || window.innerHeight;

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0xdbeafe);
  scene.fog = new THREE.FogExp2(0xe6eff5, 0.0062);

  const camera = new THREE.PerspectiveCamera(44, width / height, 0.5, 260);
  camera.position.set(0, 42, 62);

  let renderer = null;
  const attempts = [
    () => new THREE.WebGLRenderer({
      antialias: true,
      powerPreference: 'high-performance',
      alpha: false,
      failIfMajorPerformanceCaveat: false,
    }),
    () => new THREE.WebGLRenderer({
      antialias: false,
      powerPreference: 'low-power',
      alpha: false,
      failIfMajorPerformanceCaveat: false,
    }),
    () => {
      const canvas = document.createElement('canvas');
      const opts = { alpha: false, antialias: false, failIfMajorPerformanceCaveat: false };
      const ctx = canvas.getContext('webgl2', opts)
        || canvas.getContext('webgl', opts)
        || canvas.getContext('experimental-webgl', opts);
      if (!ctx) {
        throw new Error('WebGL context unavailable (GPU process / hardware acceleration).');
      }
      return new THREE.WebGLRenderer({ canvas, context: ctx, alpha: false, antialias: false });
    },
  ];
  let lastErr = null;
  for (const make of attempts) {
    try {
      renderer = make();
      break;
    } catch (err) {
      lastErr = err;
    }
  }
  if (!renderer) {
    throw lastErr || new Error('THREE.WebGLRenderer: Error creating WebGL context.');
  }
  renderer.domElement.addEventListener('webglcontextlost', (e) => {
    e.preventDefault();
  });
  const onPageHide = () => {
    try { renderer.dispose(); } catch {}
  };
  window.addEventListener('pagehide', onPageHide);
  let currentPixelRatio = Math.min(window.devicePixelRatio || 1, 2);
  renderer.setPixelRatio(currentPixelRatio);
  renderer.setSize(width, height);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;
  renderer.outputColorSpace = THREE.SRGBColorSpace;

  renderer.domElement.className = 'ag3d-canvas';
  renderer.domElement.setAttribute('aria-label', t('Ferme agricole interactive 3D AgriGreen', 'AgriGreen Interactive 3D Farm'));
  container.appendChild(renderer.domElement);

  const daySunPos = new THREE.Vector3(-32, 36, -26);
  const duskSunPos = new THREE.Vector3(-38, 9.5, -30);
  const sunDir = daySunPos.clone().normalize();

  // Atmospheric gradient sky dome with soft solar halo scattering
  const skyGeo = new THREE.SphereGeometry(175, 32, 20);
  const skyMat = new THREE.ShaderMaterial({
    side: THREE.BackSide,
    depthWrite: false,
    uniforms: {
      topColor: { value: new THREE.Color(0x2f78b3) },
      horizonColor: { value: new THREE.Color(0xf7ebd7) },
      bottomColor: { value: new THREE.Color(0xd4c0a1) },
      sunDir: { value: sunDir.clone() },
      sunGlowColor: { value: new THREE.Color(0xfff1c9) },
    },
    vertexShader: `
      varying vec3 vWorldPos;
      void main() {
        vec4 worldPos = modelMatrix * vec4(position, 1.0);
        vWorldPos = worldPos.xyz;
        gl_Position = projectionMatrix * viewMatrix * worldPos;
      }
    `,
    fragmentShader: `
      uniform vec3 topColor;
      uniform vec3 horizonColor;
      uniform vec3 bottomColor;
      uniform vec3 sunDir;
      uniform vec3 sunGlowColor;
      varying vec3 vWorldPos;
      void main() {
        vec3 dir = normalize(vWorldPos);
        float h = dir.y;
        vec3 col = h >= 0.0
          ? mix(horizonColor, topColor, pow(clamp(h, 0.0, 1.0), 0.55))
          : mix(horizonColor, bottomColor, clamp(-h * 3.0, 0.0, 1.0));
        float sunAmt = max(dot(dir, normalize(sunDir)), 0.0);
        col += sunGlowColor * (pow(sunAmt, 14.0) * 0.28 + pow(sunAmt, 140.0) * 0.65);
        gl_FragColor = vec4(col, 1.0);
        #include <colorspace_fragment>
      }
    `,
  });
  const skyDome = new THREE.Mesh(skyGeo, skyMat);
  scene.add(skyDome);

  // Subtle twilight starfield (fades in smoothly during Dusk)
  const starCount = 140;
  const starPos = new Float32Array(starCount * 3);
  for (let i = 0; i < starCount; i++) {
    const theta = Math.random() * Math.PI * 2;
    const phi = Math.acos(0.22 + Math.random() * 0.78);
    const r = 152;
    starPos[i * 3] = r * Math.sin(phi) * Math.cos(theta);
    starPos[i * 3 + 1] = r * Math.cos(phi);
    starPos[i * 3 + 2] = r * Math.sin(phi) * Math.sin(theta);
  }
  const starGeo = new THREE.BufferGeometry();
  starGeo.setAttribute('position', new THREE.BufferAttribute(starPos, 3));
  const starMat = new THREE.PointsMaterial({
    color: 0xfff8e7,
    size: 1.35,
    transparent: true,
    opacity: 0,
    fog: false,
    depthWrite: false,
  });
  const stars = new THREE.Points(starGeo, starMat);
  scene.add(stars);

  // Warm Mediterranean lighting
  const hemiLight = new THREE.HemisphereLight(0xfff6e5, 0x8b6f47, 1.28);
  hemiLight.position.set(0, 45, 0);
  scene.add(hemiLight);

  const sunLight = new THREE.DirectionalLight(0xfff1d6, 2.2);
  sunLight.position.copy(daySunPos);
  sunLight.castShadow = true;
  sunLight.shadow.mapSize.width = 2048;
  sunLight.shadow.mapSize.height = 2048;
  sunLight.shadow.camera.near = 5;
  sunLight.shadow.camera.far = 140;
  const d = 44;
  sunLight.shadow.camera.left = -d;
  sunLight.shadow.camera.right = d;
  sunLight.shadow.camera.top = d;
  sunLight.shadow.camera.bottom = -d;
  sunLight.shadow.bias = -0.0004;
  sunLight.shadow.normalBias = 0.03;
  scene.add(sunLight);

  const fillLight = new THREE.DirectionalLight(0x9bd0ff, 0.45);
  fillLight.position.set(28, 18, 24);
  scene.add(fillLight);

  // Warm central plaza lantern light (illuminates the well & paths at Dusk)
  const plazaLantern = new THREE.PointLight(0xffb454, 0, 26, 1.6);
  plazaLantern.position.set(0, 2.5, 0);
  scene.add(plazaLantern);

  // Subtle sun disc in the sky
  const sunDiscMat = new THREE.MeshBasicMaterial({ color: 0xfff5d6, fog: false });
  const sunDisc = new THREE.Mesh(new THREE.SphereGeometry(3.2, 16, 16), sunDiscMat);
  sunDisc.position.copy(daySunPos).multiplyScalar(2.1);
  scene.add(sunDisc);

  // Smooth Day <-> Dusk interpolation state (defaults to Dusk when dark mode is active)
  const isDarkTheme = () => {
    try {
      return (typeof document !== 'undefined' && document.documentElement.getAttribute('data-theme') === 'dark')
        || (typeof localStorage !== 'undefined' && localStorage.getItem('agrigreen_theme') === 'dark');
    } catch {
      return false;
    }
  };
  let targetDusk = isDarkTheme() ? 1 : 0;
  let duskFactor = targetDusk;
  let lightButton = null;
  let lightLabels = { daylight: 'Plein jour', evening: 'Crépuscule' };

  const dayColors = {
    sun: new THREE.Color(0xfff1d6),
    sunDisc: new THREE.Color(0xfff5d6),
    sunGlow: new THREE.Color(0xfff1c9),
    hemi: new THREE.Color(0xfff6e5),
    hemiGround: new THREE.Color(0x8b6f47),
    fog: new THREE.Color(0xe6eff5),
    horizon: new THREE.Color(0xf7ebd7),
    top: new THREE.Color(0x2f78b3),
  };
  const duskColors = {
    sun: new THREE.Color(0xff8e42),
    sunDisc: new THREE.Color(0xffa45b),
    sunGlow: new THREE.Color(0xff7e3d),
    hemi: new THREE.Color(0x9ea8ff),
    hemiGround: new THREE.Color(0x3a2b25),
    fog: new THREE.Color(0xd88c7a),
    horizon: new THREE.Color(0xff8c5a),
    top: new THREE.Color(0x1f214d),
  };

  function applyAtmosphere(k) {
    sunLight.position.lerpVectors(daySunPos, duskSunPos, k);
    sunDisc.position.copy(sunLight.position).multiplyScalar(2.1);
    skyMat.uniforms.sunDir.value.copy(sunLight.position).normalize();

    sunLight.color.copy(dayColors.sun).lerp(duskColors.sun, k);
    sunDiscMat.color.copy(dayColors.sunDisc).lerp(duskColors.sunDisc, k);
    skyMat.uniforms.sunGlowColor.value.copy(dayColors.sunGlow).lerp(duskColors.sunGlow, k);
    hemiLight.color.copy(dayColors.hemi).lerp(duskColors.hemi, k);
    hemiLight.groundColor.copy(dayColors.hemiGround).lerp(duskColors.hemiGround, k);
    scene.fog.color.copy(dayColors.fog).lerp(duskColors.fog, k);
    skyMat.uniforms.horizonColor.value.copy(dayColors.horizon).lerp(duskColors.horizon, k);
    skyMat.uniforms.topColor.value.copy(dayColors.top).lerp(duskColors.top, k);

    sunLight.intensity = THREE.MathUtils.lerp(2.2, 1.55, k);
    hemiLight.intensity = THREE.MathUtils.lerp(1.28, 0.58, k);
    fillLight.intensity = THREE.MathUtils.lerp(0.45, 0.25, k);
    renderer.toneMappingExposure = THREE.MathUtils.lerp(1.08, 0.98, k);
    plazaLantern.intensity = k * 3.2;
    starMat.opacity = Math.max(0, (k - 0.35) / 0.65) * 0.85;
  }

  if (duskFactor > 0) {
    applyAtmosphere(duskFactor);
  }

  function updateAtmosphere(dt) {
    if (Math.abs(targetDusk - duskFactor) < 0.0005) return duskFactor;
    const step = 1 - Math.exp(-dt * 2.8);
    duskFactor += (targetDusk - duskFactor) * step;
    applyAtmosphere(duskFactor);
    return duskFactor;
  }

  function syncLightButton() {
    if (lightButton) {
      lightButton.textContent = targetDusk > 0.5 ? lightLabels.daylight : lightLabels.evening;
    }
  }

  function onThemeChange(e) {
    targetDusk = e?.detail?.dark ? 1 : 0;
    syncLightButton();
  }
  if (typeof window !== 'undefined') {
    window.addEventListener('agrigreen:theme-change', onThemeChange);
  }

  function bindLight(button) {
    if (!button) return;
    lightButton = button;
    const en = isEn() || Boolean(button.closest('[data-lang="en"]'));
    lightLabels = {
      daylight: en ? 'Daylight' : 'Plein jour',
      evening: button.textContent,
    };
    syncLightButton();
    button.onclick = () => {
      targetDusk = targetDusk > 0.5 ? 0 : 1;
      syncLightButton();
    };
  }

  // Adaptive performance monitor
  let frameCount = 0;
  let lastFpsCheck = performance.now();
  function checkPerformance(now) {
    frameCount++;
    if (now - lastFpsCheck >= 2500) {
      const fps = (frameCount * 1000) / (now - lastFpsCheck);
      if (fps < 32 && currentPixelRatio > 1) {
        currentPixelRatio = Math.max(1, currentPixelRatio - 0.5);
        renderer.setPixelRatio(currentPixelRatio);
      }
      frameCount = 0;
      lastFpsCheck = now;
    }
  }

  function resize() {
    const w = container.clientWidth || window.innerWidth;
    const h = container.clientHeight || window.innerHeight;
    if (w <= 0 || h <= 0) return;
    camera.aspect = w / h;
    camera.fov = 2 * THREE.MathUtils.radToDeg(Math.atan(Math.tan(THREE.MathUtils.degToRad(22)) *
      Math.min(1.8, Math.max(1, 0.86 / camera.aspect))));
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
  }

  resize();

  function dispose() {
    if (typeof window !== 'undefined') {
      window.removeEventListener('agrigreen:theme-change', onThemeChange);
      window.removeEventListener('pagehide', onPageHide);
    }
    scene.traverse((obj) => {
      if (obj.geometry) obj.geometry.dispose();
      if (obj.material) {
        if (Array.isArray(obj.material)) {
          obj.material.forEach((m) => m.dispose());
        } else {
          obj.material.dispose();
        }
      }
    });
    renderer.dispose();
    if (renderer.domElement.parentNode === container) {
      container.removeChild(renderer.domElement);
    }
  }

  return {
    scene,
    camera,
    renderer,
    sunLight,
    resize,
    bindLight,
    updateAtmosphere,
    getDuskFactor: () => duskFactor,
    checkPerformance,
    dispose,
  };
}
