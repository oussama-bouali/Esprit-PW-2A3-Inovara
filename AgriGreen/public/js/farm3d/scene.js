import * as THREE from '../vendor/three.module.js';
import { isEn, t } from './i18n.js';

export function isWebGLAvailable() {
  return Boolean(window.WebGL2RenderingContext);
}

/**
 * Creates and manages the Three.js scene, renderer, and Mediterranean lighting.
 */
export function createFarmScene(container) {
  const width = container.clientWidth || window.innerWidth;
  const height = container.clientHeight || window.innerHeight;

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0xdbeafe);
  scene.fog = new THREE.FogExp2(0xe6eff5, 0.007);

  const camera = new THREE.PerspectiveCamera(44, width / height, 0.5, 240);
  camera.position.set(0, 42, 62);

  const renderer = new THREE.WebGLRenderer({
    antialias: true,
    powerPreference: 'high-performance',
    alpha: false,
  });
  let currentPixelRatio = Math.min(window.devicePixelRatio || 1, 2);
  renderer.setPixelRatio(currentPixelRatio);
  renderer.setSize(width, height);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFShadowMap;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;
  renderer.outputColorSpace = THREE.SRGBColorSpace;

  renderer.domElement.className = 'ag3d-canvas';
  renderer.domElement.setAttribute('aria-label', t('Ferme agricole interactive 3D AgriGreen', 'AgriGreen Interactive 3D Farm'));
  container.appendChild(renderer.domElement);

  // Sky gradient dome
  const skyGeo = new THREE.SphereGeometry(165, 24, 16);
  const skyMat = new THREE.ShaderMaterial({
    side: THREE.BackSide,
    depthWrite: false,
    uniforms: {
      topColor: { value: new THREE.Color(0x3a82b5) },
      horizonColor: { value: new THREE.Color(0xf6ead6) },
      bottomColor: { value: new THREE.Color(0xd6c3a5) },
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
      varying vec3 vWorldPos;
      void main() {
        float h = normalize(vWorldPos).y;
        vec3 col = h >= 0.0
          ? mix(horizonColor, topColor, pow(clamp(h, 0.0, 1.0), 0.55))
          : mix(horizonColor, bottomColor, clamp(-h * 3.0, 0.0, 1.0));
        gl_FragColor = vec4(col, 1.0);
        #include <colorspace_fragment>
      }
    `,
  });
  const skyDome = new THREE.Mesh(skyGeo, skyMat);
  scene.add(skyDome);

  // Warm Mediterranean lighting
  const hemiLight = new THREE.HemisphereLight(0xfff6e5, 0x8b6f47, 1.25);
  hemiLight.position.set(0, 45, 0);
  scene.add(hemiLight);

  const sunLight = new THREE.DirectionalLight(0xfff1d6, 2.15);
  sunLight.position.set(-32, 36, -26);
  sunLight.castShadow = true;
  sunLight.shadow.mapSize.width = 2048;
  sunLight.shadow.mapSize.height = 2048;
  sunLight.shadow.camera.near = 5;
  sunLight.shadow.camera.far = 135;
  const d = 42;
  sunLight.shadow.camera.left = -d;
  sunLight.shadow.camera.right = d;
  sunLight.shadow.camera.top = d;
  sunLight.shadow.camera.bottom = -d;
  sunLight.shadow.bias = -0.0005;
  scene.add(sunLight);

  const fillLight = new THREE.DirectionalLight(0x9bd0ff, 0.45);
  fillLight.position.set(-28, 18, -24);
  scene.add(fillLight);

  // Subtle sun disc in the sky
  const sunDisc = new THREE.Mesh(
    new THREE.SphereGeometry(3.2, 16, 16),
    new THREE.MeshBasicMaterial({ color: 0xfff5d6, fog: false })
  );
  sunDisc.position.set(-64, 72, -52);
  scene.add(sunDisc);

  function bindLight(button) {
    const en = isEn() || Boolean(button.closest('[data-lang="en"]'));
    const daylight = en ? 'Daylight' : 'Plein jour';
    const evening = button.textContent;
    let dusk = false;
    button.onclick = () => {
      dusk = !dusk;
      sunLight.position.y = dusk ? 10 : 36;
      sunDisc.position.y = sunLight.position.y * 2;
      sunLight.color.setHex(dusk ? 0xff9446 : 0xfff1d6);
      sunLight.intensity = dusk ? 1.65 : 2.15;
      hemiLight.intensity = dusk ? 0.62 : 1.25;
      hemiLight.color.setHex(dusk ? 0xadaaff : 0xfff6e5);
      scene.fog.color.setHex(dusk ? 0xee987e : 0xe6eff5);
      skyMat.uniforms.horizonColor.value.setHex(dusk ? 0xff9864 : 0xf6ead6);
      skyMat.uniforms.topColor.value.setHex(dusk ? 0x322c62 : 0x3a82b5);
      button.textContent = dusk ? daylight : evening;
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
      Math.min(1.8,Math.max(1,.86/camera.aspect))));
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
  }

  resize();

  function dispose() {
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
    checkPerformance,
    dispose,
  };
}
