import * as THREE from '../vendor/three.module.js';

/**
 * Smooth cinematic camera rig with:
 * - Entrance flyover animation
 * - Bounded orbit + scroll zoom
 * - Subtle mouse parallax
 * - Smooth zone focus transitions
 */
export function createCameraRig(camera, domElement) {
  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const overviewSpherical = {
    azimuth: 0.22,
    polar: 0.87,
    radius: 49,
  };
  const targetSpherical = { ...overviewSpherical };

  const currentPos = new THREE.Vector3(0, 42, 62);
  const currentLookAt = new THREE.Vector3(0, 1.2, 0);
  const desiredPos = new THREE.Vector3();
  const desiredLookAt = new THREE.Vector3(0, 1.2, 0);

  let mode = reducedMotion ? 'overview' : 'intro';
  let introProgress = 0;
  let focusedZone = null;
  let parallaxX = 0;
  let parallaxY = 0;

  let isDragging = false;
  let dragStartX = 0;
  let dragStartY = 0;
  let dragDistance = 0;

  function sphericalToVector(s, out) {
    // Keep the whole valley in frame on narrow screens.
    const fit = Math.min(1.55, Math.max(1, 1.36 / camera.aspect));
    const sinP = Math.sin(s.polar);
    out.set(
      fit * s.radius * sinP * Math.sin(s.azimuth),
      fit * s.radius * Math.cos(s.polar),
      fit * s.radius * sinP * Math.cos(s.azimuth)
    );
    return out;
  }

  function onPointerDown(e) {
    if (!domElement.offsetWidth || e.button !== 0) return;
    isDragging = true;
    dragStartX = e.clientX;
    dragStartY = e.clientY;
    dragDistance = 0;
  }

  function onPointerMove(e) {
    if (!domElement.offsetWidth) return;
    const rect = domElement.getBoundingClientRect();
    if (rect.width > 0 && rect.height > 0) {
      parallaxX = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
      parallaxY = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
    }
    if (!isDragging || mode === 'zone') return;
    const dx = e.clientX - dragStartX;
    const dy = e.clientY - dragStartY;
    dragDistance += Math.hypot(dx, dy);
    dragStartX = e.clientX;
    dragStartY = e.clientY;

    targetSpherical.azimuth -= dx * 0.0055;
    targetSpherical.polar = Math.max(0.48, Math.min(1.22, targetSpherical.polar - dy * 0.0045));
    if (mode === 'intro') mode = 'overview';
  }

  function onPointerUp() {
    isDragging = false;
  }

  function onWheel(e) {
    if (mode === 'zone') return;
    e.preventDefault();
    targetSpherical.radius = Math.max(22, Math.min(68, targetSpherical.radius + e.deltaY * 0.025));
    if (mode === 'intro') mode = 'overview';
  }

  domElement.addEventListener('pointerdown', onPointerDown);
  window.addEventListener('pointermove', onPointerMove);
  window.addEventListener('pointerup', onPointerUp);
  window.addEventListener('pointercancel', onPointerUp);
  domElement.addEventListener('wheel', onWheel, { passive: false });

  function focusZone(zone) {
    focusedZone = zone;
    mode = 'zone';
    desiredPos.copy(zone.cameraPos);
    desiredLookAt.copy(zone.cameraTarget);
    if (reducedMotion) {
      currentPos.copy(desiredPos);
      currentLookAt.copy(desiredLookAt);
      camera.position.copy(currentPos);
      camera.lookAt(currentLookAt);
    }
  }

  function resetOverview() {
    focusedZone = null;
    mode = 'overview';
    targetSpherical.azimuth = 0.22;
    targetSpherical.polar = 0.87;
    targetSpherical.radius = 49;
  }

  function wasDragGesture() {
    return dragDistance > 6;
  }

  function update(dt) {
    const smooth = reducedMotion ? 1 : 1 - Math.exp(-dt * 5.2);

    if (mode === 'intro') {
      introProgress = Math.min(1, introProgress + dt * 0.48);
      const ease = 1 - Math.pow(1 - introProgress, 3);
      sphericalToVector(overviewSpherical, desiredPos);
      currentPos.lerpVectors(new THREE.Vector3(-24, 34, 52), desiredPos, ease);
      currentLookAt.set(0, 1.2, 0);
      if (introProgress >= 1) mode = 'overview';
    } else if (mode === 'overview') {
      overviewSpherical.azimuth += (targetSpherical.azimuth - overviewSpherical.azimuth) * smooth;
      overviewSpherical.polar += (targetSpherical.polar - overviewSpherical.polar) * smooth;
      overviewSpherical.radius += (targetSpherical.radius - overviewSpherical.radius) * smooth;
      sphericalToVector(overviewSpherical, desiredPos);
      if (!reducedMotion) {
        desiredPos.x += parallaxX * 1.1;
        desiredPos.y += -parallaxY * 0.55;
      }
      desiredLookAt.set(0, 1.2, 0);
      currentPos.lerp(desiredPos, smooth);
      currentLookAt.lerp(desiredLookAt, smooth);
    } else if (mode === 'zone' && focusedZone) {
      desiredPos.copy(focusedZone.cameraPos).sub(focusedZone.cameraTarget)
        .multiplyScalar(Math.min(2, Math.max(1, 1 / camera.aspect))).add(focusedZone.cameraTarget);
      if (!reducedMotion) {
        desiredPos.x += parallaxX * 0.45;
        desiredPos.y += -parallaxY * 0.25;
      }
      desiredLookAt.copy(focusedZone.cameraTarget);
      currentPos.lerp(desiredPos, smooth);
      currentLookAt.lerp(desiredLookAt, smooth);
    }

    camera.position.copy(currentPos);
    camera.lookAt(currentLookAt);
  }

  function destroy() {
    domElement.removeEventListener('pointerdown', onPointerDown);
    window.removeEventListener('pointermove', onPointerMove);
    window.removeEventListener('pointerup', onPointerUp);
    window.removeEventListener('pointercancel', onPointerUp);
    domElement.removeEventListener('wheel', onWheel);
  }

  return {
    focusZone,
    resetOverview,
    wasDragGesture,
    update,
    destroy,
    getMode: () => mode,
  };
}
