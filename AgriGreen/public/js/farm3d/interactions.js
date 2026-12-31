import * as THREE from '../vendor/three.module.js';
import { t } from './i18n.js';

/**
 * Manages 3D raycasting, hover feedback, 2D-projected hotspot pins, and keyboard navigation.
 */
export function createFarmInteractions({
  camera,
  domElement,
  zones,
  hotspotLayer,
  cameraRig,
  onSelectZone,
  onEscape,
}) {
  const raycaster = new THREE.Raycaster();
  const pointer = new THREE.Vector2(-99, -99);
  const projVec = new THREE.Vector3();

  let hoveredZoneId = null;
  let activeZoneId = null;

  // Create accessible 2D-projected hotspot buttons
  const hotspotButtons = new Map();
  zones.forEach((zone, idx) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'ag3d-hotspot';
    btn.dataset.zoneId = zone.id;
    btn.setAttribute('aria-label', t(`Ouvrir le module ${zone.label}`, `Open ${zone.label} module`));
    btn.innerHTML = `
      <span class="ag3d-hotspot-dot" aria-hidden="true"></span>
      <span class="ag3d-hotspot-text">
        <strong>${zone.label}</strong>
        <small data-hotspot-metric>${t('Chargement…', 'Loading…')}</small>
      </span>
      <kbd class="ag3d-hotspot-key" aria-hidden="true">${idx + 1}</kbd>
    `;
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      selectZone(zone.id);
    });
    btn.addEventListener('mouseenter', () => {
      hoveredZoneId = zone.id;
    });
    btn.addEventListener('mouseleave', () => {
      if (hoveredZoneId === zone.id) hoveredZoneId = null;
    });
    hotspotLayer.appendChild(btn);
    hotspotButtons.set(zone.id, btn);
  });

  function selectZone(zoneId) {
    const zone = zones.find((z) => z.id === zoneId);
    if (!zone) return;
    activeZoneId = zoneId;
    cameraRig.focusZone(zone);
    onSelectZone(zone);
  }

  function clearSelection() {
    activeZoneId = null;
    cameraRig.resetOverview();
  }

  function updateHotspotMetrics(farmData) {
    zones.forEach((zone) => {
      const btn = hotspotButtons.get(zone.id);
      if (!btn) return;
      const metricEl = btn.querySelector('[data-hotspot-metric]');
      if (metricEl) {
        metricEl.textContent = zone.badgeMetric(farmData);
      }
    });
  }

  function onPointerMove(e) {
    const rect = domElement.getBoundingClientRect();
    if (rect.width <= 0 || rect.height <= 0) return;
    pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;

    raycaster.setFromCamera(pointer, camera);
    const hits = raycaster.intersectObjects(
      zones.map((z) => z.group),
      true
    );
    const hitZone = hits.length > 0 ? hits[0].object.userData.zoneId : null;
    hoveredZoneId = hitZone || null;
    domElement.classList.toggle('is-hover-zone', Boolean(hoveredZoneId));
  }

  function onPointerDown() {
    domElement.classList.add('is-dragging');
  }
  function onPointerUp() {
    domElement.classList.remove('is-dragging');
  }

  function onClick() {
    if (activeZoneId) return;
    if (cameraRig.wasDragGesture()) return;
    if (hoveredZoneId) {
      selectZone(hoveredZoneId);
    }
  }

  function onKeyDown(e) {
    if (!domElement.offsetWidth) return;
    const tag = (e.target && e.target.tagName) || '';
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
      if (e.key === 'Escape') onEscape();
      return;
    }
    if (e.key === 'Escape') {
      onEscape();
      return;
    }
    if (activeZoneId || e.ctrlKey || e.metaKey || e.altKey) return;
    const num = Number(e.key);
    if (num >= 1 && num <= zones.length) {
      selectZone(zones[num - 1].id);
    }
  }

  domElement.addEventListener('pointermove', onPointerMove);
  domElement.addEventListener('pointerdown', onPointerDown);
  window.addEventListener('pointerup', onPointerUp);
  window.addEventListener('pointercancel', onPointerUp);
  domElement.addEventListener('click', onClick);
  window.addEventListener('keydown', onKeyDown);

  function updateHotspotPositions() {
    const width = domElement.clientWidth || window.innerWidth;
    const height = domElement.clientHeight || window.innerHeight;
    const hideAll = activeZoneId !== null;

    zones.forEach((zone) => {
      const btn = hotspotButtons.get(zone.id);
      if (!btn) return;
      if (hideAll) {
        btn.classList.add('is-hidden');
        return;
      }
      projVec.copy(zone.beaconWorldPos).project(camera);
      if (projVec.z > 1) {
        btn.classList.add('is-hidden');
        return;
      }
      const x = (projVec.x * 0.5 + 0.5) * width;
      const y = (-projVec.y * 0.5 + 0.5) * height;
      const margin = btn.offsetWidth/2 + 8;
      const clampedX = Math.max(margin, Math.min(width - margin, x));
      const clampedY = Math.max(76, Math.min(height - 76, y));
      btn.classList.remove('is-hidden');
      btn.classList.toggle('is-hovered', hoveredZoneId === zone.id);
      btn.style.transform = `translate3d(${clampedX.toFixed(1)}px, ${clampedY.toFixed(1)}px, 0) translate(-50%, -100%)`;
    });
  }

  function destroy() {
    domElement.removeEventListener('pointermove', onPointerMove);
    domElement.removeEventListener('pointerdown', onPointerDown);
    window.removeEventListener('pointerup', onPointerUp);
    window.removeEventListener('pointercancel', onPointerUp);
    domElement.removeEventListener('click', onClick);
    window.removeEventListener('keydown', onKeyDown);
  }

  return {
    selectZone,
    clearSelection,
    updateHotspotMetrics,
    updateHotspotPositions,
    getHoveredZoneId: () => hoveredZoneId,
    destroy,
  };
}
