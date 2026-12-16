import * as THREE from '../../vendor/three/three.module.js';

/**
 * Générateur de textures PBR procédurales haute résolution pour la ferme tunisienne 3D.
 * Aucun fichier externe requis, compatible CSP strict 'self'.
 */
function makeCanvas(w, h) {
  const c = document.createElement('canvas');
  c.width = w;
  c.height = h;
  return c;
}

function finalizeTexture(canvas, repeatX = 1, repeatY = 1, isColor = true) {
  const tex = new THREE.CanvasTexture(canvas);
  tex.wrapS = THREE.RepeatWrapping;
  tex.wrapT = THREE.RepeatWrapping;
  tex.repeat.set(repeatX, repeatY);
  if (isColor) {
    tex.colorSpace = THREE.SRGBColorSpace;
  }
  tex.anisotropy = 8;
  tex.needsUpdate = true;
  return tex;
}

// Bruit déterministe léger pour des surfaces naturelles riches
function hash2(x, y) {
  const n = Math.sin(x * 127.1 + y * 311.7) * 43758.5453123;
  return n - Math.floor(n);
}

export function createTerrainTextures() {
  const size = 512;
  const col = makeCanvas(size, size);
  const bump = makeCanvas(size, size);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');

  // Base terre méditerranéenne chaude + touches d'herbe sèche et d'oliveraie
  ctx.fillStyle = '#9b8656';
  ctx.fillRect(0, 0, size, size);
  bCtx.fillStyle = '#808080';
  bCtx.fillRect(0, 0, size, size);

  for (let i = 0; i < 6500; i++) {
    const x = hash2(i, 1.3) * size;
    const y = hash2(i, 7.9) * size;
    const r = 2 + hash2(i, 3.1) * 14;
    const pick = hash2(i, 11.7);
    if (pick < 0.42) {
      ctx.fillStyle = `rgba(116, 134, 72, ${0.14 + hash2(i, 2.2) * 0.22})`;
    } else if (pick < 0.76) {
      ctx.fillStyle = `rgba(168, 136, 86, ${0.15 + hash2(i, 4.4) * 0.22})`;
    } else {
      ctx.fillStyle = `rgba(125, 96, 58, ${0.12 + hash2(i, 5.5) * 0.18})`;
    }
    ctx.beginPath();
    ctx.arc(x, y, r, 0, Math.PI * 2);
    ctx.fill();

    const g = Math.floor(105 + hash2(i, 9.1) * 60);
    bCtx.fillStyle = `rgba(${g},${g},${g},0.35)`;
    bCtx.beginPath();
    bCtx.arc(x, y, r * 0.55, 0, Math.PI * 2);
    bCtx.fill();
  }

  // Petits cailloux calcaires tunisiens
  for (let i = 0; i < 1200; i++) {
    const x = hash2(i + 8000, 1.1) * size;
    const y = hash2(i + 8000, 2.7) * size;
    const r = 0.8 + hash2(i + 8000, 3.9) * 2.1;
    ctx.fillStyle = hash2(i, 6.2) > 0.5 ? 'rgba(218, 206, 180, 0.45)' : 'rgba(92, 74, 48, 0.4)';
    ctx.fillRect(x, y, r, r);
  }

  return {
    map: finalizeTexture(col, 14, 14, true),
    bumpMap: finalizeTexture(bump, 14, 14, false),
  };
}

export function createFurrowTextures() {
  const w = 512, h = 512;
  const col = makeCanvas(w, h);
  const bump = makeCanvas(w, h);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');

  const bands = 16;
  const bandH = h / bands;
  for (let i = 0; i < bands; i++) {
    const y = i * bandH;
    const grad = ctx.createLinearGradient(0, y, 0, y + bandH);
    grad.addColorStop(0, '#4e3521');
    grad.addColorStop(0.32, '#7c5737');
    grad.addColorStop(0.55, '#8c6440');
    grad.addColorStop(0.85, '#593d26');
    grad.addColorStop(1, '#47301d');
    ctx.fillStyle = grad;
    ctx.fillRect(0, y, w, bandH + 1);

    const bGrad = bCtx.createLinearGradient(0, y, 0, y + bandH);
    bGrad.addColorStop(0, '#222222');
    bGrad.addColorStop(0.45, '#e8e8e8');
    bGrad.addColorStop(0.65, '#dcdcdc');
    bGrad.addColorStop(1, '#222222');
    bCtx.fillStyle = bGrad;
    bCtx.fillRect(0, y, w, bandH + 1);
  }

  for (let i = 0; i < 4000; i++) {
    const x = hash2(i, 4.1) * w;
    const y = hash2(i, 8.2) * h;
    ctx.fillStyle = hash2(i, 2.9) > 0.5 ? 'rgba(42,26,14,0.35)' : 'rgba(155,118,78,0.28)';
    ctx.fillRect(x, y, 2.5, 2.5);
  }

  return {
    map: finalizeTexture(col, 2, 2, true),
    bumpMap: finalizeTexture(bump, 2, 2, false),
  };
}

export function createStuccoTextures() {
  const s = 512;
  const col = makeCanvas(s, s);
  const bump = makeCanvas(s, s);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');

  ctx.fillStyle = '#f4efe2';
  ctx.fillRect(0, 0, s, s);
  bCtx.fillStyle = '#808080';
  bCtx.fillRect(0, 0, s, s);

  for (let i = 0; i < 4200; i++) {
    const x = hash2(i, 1.5) * s;
    const y = hash2(i, 2.6) * s;
    const r = 3 + hash2(i, 3.7) * 16;
    const warm = hash2(i, 4.8) > 0.5 ? 'rgba(232,222,200,0.22)' : 'rgba(255,252,244,0.25)';
    ctx.fillStyle = warm;
    ctx.beginPath();
    ctx.arc(x, y, r, 0, Math.PI * 2);
    ctx.fill();

    const v = Math.floor(110 + hash2(i, 5.9) * 40);
    bCtx.fillStyle = `rgba(${v},${v},${v},0.28)`;
    bCtx.fillRect(x, y, r * 0.5, r * 0.4);
  }

  return {
    map: finalizeTexture(col, 2, 2, true),
    bumpMap: finalizeTexture(bump, 2, 2, false),
  };
}

export function createWoodTextures(baseHex = '#8a5a32', darkHex = '#5d391c') {
  const w = 512, h = 512;
  const col = makeCanvas(w, h);
  const bump = makeCanvas(w, h);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');

  ctx.fillStyle = baseHex;
  ctx.fillRect(0, 0, w, h);
  bCtx.fillStyle = '#888888';
  bCtx.fillRect(0, 0, w, h);

  const planks = 8;
  const pH = h / planks;
  for (let p = 0; p < planks; p++) {
    const y0 = p * pH;
    const shade = (hash2(p, 9.1) - 0.5) * 24;
    ctx.fillStyle = shade > 0 ? `rgba(255,235,205,${shade / 255})` : `rgba(30,15,5,${-shade / 255})`;
    ctx.fillRect(0, y0, w, pH);

    // Fibres du bois
    for (let g = 0; g < 18; g++) {
      const gy = y0 + (g / 18) * pH;
      ctx.strokeStyle = g % 2 === 0 ? 'rgba(48,28,12,0.16)' : 'rgba(215,175,130,0.11)';
      ctx.lineWidth = 1 + hash2(p * 30 + g, 2.2) * 1.5;
      ctx.beginPath();
      ctx.moveTo(0, gy);
      ctx.bezierCurveTo(w * 0.33, gy + Math.sin(g) * 3, w * 0.66, gy - Math.cos(g) * 3, w, gy);
      ctx.stroke();
    }

    // Joint entre planches
    ctx.fillStyle = darkHex;
    ctx.fillRect(0, y0, w, 2.5);
    bCtx.fillStyle = '#202020';
    bCtx.fillRect(0, y0, w, 3);
  }

  return {
    map: finalizeTexture(col, 1, 1, true),
    bumpMap: finalizeTexture(bump, 1, 1, false),
  };
}

export function createTireTreadTexture() {
  const w = 256, h = 512;
  const col = makeCanvas(w, h);
  const bump = makeCanvas(w, h);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');

  ctx.fillStyle = '#1f2224';
  ctx.fillRect(0, 0, w, h);
  bCtx.fillStyle = '#282828';
  bCtx.fillRect(0, 0, w, h);

  // Crampons en chevrons agricoles réalistes
  const rows = 14;
  const step = h / rows;
  ctx.strokeStyle = '#33383b';
  bCtx.strokeStyle = '#ececec';
  ctx.lineWidth = 14;
  bCtx.lineWidth = 15;
  ctx.lineCap = 'round';
  bCtx.lineCap = 'round';

  for (let i = -1; i <= rows + 1; i++) {
    const y = i * step;
    // Chevron gauche
    ctx.beginPath();
    ctx.moveTo(14, y);
    ctx.lineTo(w * 0.46, y + step * 0.55);
    ctx.stroke();
    bCtx.beginPath();
    bCtx.moveTo(14, y);
    bCtx.lineTo(w * 0.46, y + step * 0.55);
    bCtx.stroke();

    // Chevron droit décalé
    ctx.beginPath();
    ctx.moveTo(w - 14, y + step * 0.45);
    ctx.lineTo(w * 0.54, y + step);
    ctx.stroke();
    bCtx.beginPath();
    bCtx.moveTo(w - 14, y + step * 0.45);
    bCtx.lineTo(w * 0.54, y + step);
    bCtx.stroke();
  }

  // Poussière ocre dans les rainures (effet terrain tunisien!)
  for (let i = 0; i < 900; i++) {
    ctx.fillStyle = 'rgba(155, 128, 88, 0.25)';
    ctx.fillRect(hash2(i, 1.2) * w, hash2(i, 3.4) * h, 3, 3);
  }

  return {
    map: finalizeTexture(col, 1, 2, true),
    bumpMap: finalizeTexture(bump, 1, 2, false),
  };
}

export function createWoolTexture() {
  const s = 256;
  const col = makeCanvas(s, s);
  const bump = makeCanvas(s, s);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');

  ctx.fillStyle = '#ebe3d3';
  ctx.fillRect(0, 0, s, s);
  bCtx.fillStyle = '#707070';
  bCtx.fillRect(0, 0, s, s);

  for (let i = 0; i < 1600; i++) {
    const x = hash2(i, 2.1) * s;
    const y = hash2(i, 6.7) * s;
    const r = 3 + hash2(i, 4.3) * 6;
    const tone = hash2(i, 8.9) > 0.5 ? '#f7f2e8' : '#d6cab4';
    ctx.fillStyle = tone;
    ctx.beginPath();
    ctx.arc(x, y, r, 0, Math.PI * 2);
    ctx.fill();

    const g = Math.floor(130 + hash2(i, 5.1) * 110);
    bCtx.fillStyle = `rgb(${g},${g},${g})`;
    bCtx.beginPath();
    bCtx.arc(x, y, r * 0.85, 0, Math.PI * 2);
    bCtx.fill();
  }

  return {
    map: finalizeTexture(col, 2, 2, true),
    bumpMap: finalizeTexture(bump, 2, 2, false),
  };
}

export function createCowSpotTexture() {
  const w = 512, h = 256;
  const c = makeCanvas(w, h);
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#f5f2eb';
  ctx.fillRect(0, 0, w, h);

  ctx.fillStyle = '#1e2022';
  const spots = [
    [90, 90, 58, 42],
    [220, 145, 72, 46],
    [350, 75, 64, 48],
    [455, 160, 48, 36],
    [150, 40, 36, 28],
    [300, 190, 42, 30],
  ];
  for (const [x, y, rx, ry] of spots) {
    ctx.beginPath();
    ctx.ellipse(x, y, rx, ry, hash2(x, y) * 1.4, 0, Math.PI * 2);
    ctx.fill();
  }
  return finalizeTexture(c, 1, 1, true);
}

export function createAwningTexture() {
  const w = 512, h = 256;
  const c = makeCanvas(w, h);
  const ctx = c.getContext('2d');
  const stripes = 12;
  const sw = w / stripes;
  for (let i = 0; i < stripes; i++) {
    ctx.fillStyle = i % 2 === 0 ? '#116241' : '#f7f1e1';
    ctx.fillRect(i * sw, 0, sw + 1, h);
  }
  // Légère texture toile tissée
  ctx.fillStyle = 'rgba(0,0,0,0.05)';
  for (let y = 0; y < h; y += 4) ctx.fillRect(0, y, w, 1);
  return finalizeTexture(c, 1, 1, true);
}

export function createSignTexture(line1, line2, bg = '#12462b', accent = '#f3d078') {
  const w = 512, h = 192;
  const c = makeCanvas(w, h);
  const ctx = c.getContext('2d');

  ctx.fillStyle = bg;
  ctx.fillRect(0, 0, w, h);
  ctx.strokeStyle = accent;
  ctx.lineWidth = 8;
  ctx.strokeRect(10, 10, w - 20, h - 20);

  ctx.fillStyle = '#ffffff';
  ctx.font = '700 50px "Plus Jakarta Sans", system-ui, sans-serif';
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  ctx.fillText(line1, w / 2, h * 0.42);

  ctx.fillStyle = accent;
  ctx.font = '600 26px "Plus Jakarta Sans", system-ui, sans-serif';
  ctx.fillText(line2, w / 2, h * 0.75);

  return finalizeTexture(c, 1, 1, true);
}

export function createTunisianFlagTexture() {
  const w = 256, h = 170;
  const c = makeCanvas(w, h);
  const ctx = c.getContext('2d');

  ctx.fillStyle = '#e70013';
  ctx.fillRect(0, 0, w, h);

  // Disque blanc central
  ctx.fillStyle = '#ffffff';
  ctx.beginPath();
  ctx.arc(w / 2, h / 2, 42, 0, Math.PI * 2);
  ctx.fill();

  // Croissant rouge
  ctx.fillStyle = '#e70013';
  ctx.beginPath();
  ctx.arc(w / 2 - 2, h / 2, 27, 0, Math.PI * 2);
  ctx.fill();
  ctx.fillStyle = '#ffffff';
  ctx.beginPath();
  ctx.arc(w / 2 + 6, h / 2, 21, 0, Math.PI * 2);
  ctx.fill();

  // Étoile rouge 5 branches
  ctx.fillStyle = '#e70013';
  const cx = w / 2 + 11, cy = h / 2, outerR = 12, innerR = 4.8;
  ctx.beginPath();
  for (let i = 0; i < 10; i++) {
    const a = (i * Math.PI) / 5 - Math.PI / 2;
    const r = i % 2 === 0 ? outerR : innerR;
    const px = cx + Math.cos(a) * r;
    const py = cy + Math.sin(a) * r;
    if (i === 0) ctx.moveTo(px, py);
    else ctx.lineTo(px, py);
  }
  ctx.closePath();
  ctx.fill();

  return finalizeTexture(c, 1, 1, true);
}

export function createSolarPanelTexture() {
  const w = 256, h = 256;
  const c = makeCanvas(w, h);
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#122645';
  ctx.fillRect(0, 0, w, h);
  ctx.strokeStyle = 'rgba(180, 212, 255, 0.45)';
  ctx.lineWidth = 2;
  for (let x = 0; x <= w; x += 32) {
    ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, h); ctx.stroke();
  }
  for (let y = 0; y <= h; y += 64) {
    ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(w, y); ctx.stroke();
  }
  return finalizeTexture(c, 1, 1, true);
}

export function createWaterTexture() {
  const s = 256;
  const c = makeCanvas(s, s);
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#248ea3';
  ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 90; i++) {
    const x = hash2(i, 1.9) * s;
    const y = hash2(i, 5.4) * s;
    const rw = 16 + hash2(i, 3.3) * 34;
    ctx.fillStyle = 'rgba(170, 240, 255, 0.22)';
    ctx.beginPath();
    ctx.ellipse(x, y, rw, 3.5, 0, 0, Math.PI * 2);
    ctx.fill();
  }
  return finalizeTexture(c, 2, 2, true);
}

export function createStoneWallTextures() {
  const s = 256;
  const col = makeCanvas(s, s);
  const bump = makeCanvas(s, s);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');
  ctx.fillStyle = '#8b7b63';
  ctx.fillRect(0, 0, s, s);
  bCtx.fillStyle = '#303030';
  bCtx.fillRect(0, 0, s, s);

  const rows = 6;
  const rh = s / rows;
  for (let r = 0; r < rows; r++) {
    let x = (r % 2) * -18;
    while (x < s) {
      const bw = 34 + hash2(r * 20 + x, 2.2) * 28;
      const shade = 165 + Math.floor(hash2(r, x) * 45);
      ctx.fillStyle = `rgb(${shade}, ${shade - 12}, ${shade - 32})`;
      ctx.fillRect(x + 2, r * rh + 2, bw - 4, rh - 4);
      bCtx.fillStyle = '#d5d5d5';
      bCtx.fillRect(x + 3, r * rh + 3, bw - 6, rh - 6);
      x += bw;
    }
  }
  return {
    map: finalizeTexture(col, 4, 1, true),
    bumpMap: finalizeTexture(bump, 4, 1, false),
  };
}

export function createGravelPathTextures() {
  const s = 512;
  const col = makeCanvas(s, s);
  const bump = makeCanvas(s, s);
  const ctx = col.getContext('2d');
  const bCtx = bump.getContext('2d');

  ctx.fillStyle = '#c5ae82';
  ctx.fillRect(0, 0, s, s);
  bCtx.fillStyle = '#808080';
  bCtx.fillRect(0, 0, s, s);

  for (let i = 0; i < 5500; i++) {
    const x = hash2(i, 2.3) * s;
    const y = hash2(i, 8.7) * s;
    const r = 1.2 + hash2(i, 4.9) * 4.5;
    const pick = hash2(i, 6.1);
    ctx.fillStyle = pick < 0.4
      ? 'rgba(215, 198, 165, 0.45)'
      : (pick < 0.78 ? 'rgba(155, 130, 90, 0.35)' : 'rgba(110, 90, 62, 0.32)');
    ctx.beginPath();
    ctx.arc(x, y, r, 0, Math.PI * 2);
    ctx.fill();

    const g = Math.floor(90 + hash2(i, 3.7) * 90);
    bCtx.fillStyle = `rgba(${g},${g},${g},0.45)`;
    bCtx.fillRect(x, y, r, r);
  }
  return {
    map: finalizeTexture(col, 5, 5, true),
    bumpMap: finalizeTexture(bump, 5, 5, false),
  };
}

export function createOliveFoliageTexture() {
  const s = 256;
  const c = makeCanvas(s, s);
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#4e6b3b';
  ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 1400; i++) {
    const x = hash2(i, 1.4) * s;
    const y = hash2(i, 5.2) * s;
    const ang = hash2(i, 3.8) * Math.PI;
    const pick = hash2(i, 7.6);
    ctx.fillStyle = pick < 0.35 ? '#3b562c' : (pick < 0.72 ? '#68834f' : '#8da375');
    ctx.save();
    ctx.translate(x, y);
    ctx.rotate(ang);
    ctx.beginPath();
    ctx.ellipse(0, 0, 5.5, 2.1, 0, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
  }
  return finalizeTexture(c, 2, 2, true);
}

export function createTunisianDoorTexture() {
  const w = 256, h = 384;
  const c = makeCanvas(w, h);
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#146a7d';
  ctx.fillRect(0, 0, w, h);

  // Moulures traditionnelles de porte tunisienne + clous noirs en arc
  ctx.strokeStyle = '#0e4c5a';
  ctx.lineWidth = 6;
  ctx.strokeRect(16, 16, w - 32, h - 32);
  ctx.strokeRect(36, 42, w - 72, 130);
  ctx.strokeRect(36, 198, w - 72, 145);

  ctx.fillStyle = '#1b2024';
  for (let i = 0; i < 9; i++) {
    const a = Math.PI + (i / 8) * Math.PI;
    const nx = w / 2 + Math.cos(a) * 68;
    const ny = 108 + Math.sin(a) * 52;
    ctx.beginPath();
    ctx.arc(nx, ny, 4.5, 0, Math.PI * 2);
    ctx.fill();
  }
  // Heurtoir en laiton doré
  ctx.strokeStyle = '#e5be5c';
  ctx.lineWidth = 5;
  ctx.beginPath();
  ctx.arc(w / 2, 168, 12, 0, Math.PI * 2);
  ctx.stroke();
  return finalizeTexture(c, 1, 1, true);
}
