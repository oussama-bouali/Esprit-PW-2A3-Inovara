/* Graphiques analytiques locaux (Canvas HiDPI) pour le module Conseil Écologique. */
(() => {
  'use strict';

  const container = document.querySelector('[data-ce-charts]');
  if (!container) return;

  const isEn = () => document.documentElement.lang === 'en';
  const t = (fr, en) => (isEn() ? en : fr);
  const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';
  const themeColors = () => isDark()
    ? { ink: '#ecf5ee', muted: '#a9c1af', grid: 'rgba(134, 239, 172, 0.16)', line: '#34d399', dotBg: '#122219' }
    : { ink: '#133320', muted: '#424843', grid: '#e7ece6', line: '#006c49', dotBg: '#ffffff' };

  const parseJsonAttr = (name, fallback) => {
    try {
      const raw = container.getAttribute(name);
      return raw ? JSON.parse(raw) : fallback;
    } catch {
      return fallback;
    }
  };

  const statusData = parseJsonAttr('data-status-stats', { published: 0, draft: 0 });
  const categoryData = parseJsonAttr('data-category-stats', []);
  const timelineData = parseJsonAttr('data-timeline-stats', []);

  const palette = ['#006c49', '#43b712', '#735c00', '#133320', '#2e8b57', '#9b7e1c'];

  const tooltip = document.createElement('div');
  tooltip.className = 'ce-chart-tooltip';
  document.body.appendChild(tooltip);

  const showTip = (x, y, text) => {
    tooltip.textContent = text;
    tooltip.style.left = (x + 12) + 'px';
    tooltip.style.top = (y - 14) + 'px';
    tooltip.classList.add('is-visible');
  };
  const hideTip = () => tooltip.classList.remove('is-visible');

  const setupCanvas = canvas => {
    const rect = canvas.parentElement.getBoundingClientRect();
    const width = Math.max(220, Math.floor(rect.width));
    const height = Math.max(180, Math.floor(rect.height));
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);
    return { ctx, width, height };
  };

  const drawEmpty = (ctx, width, height, message) => {
    ctx.fillStyle = themeColors().muted;
    ctx.font = '600 13px "Plus Jakarta Sans", system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(message, width / 2, height / 2);
  };

  const drawStatusChart = () => {
    const canvas = document.getElementById('ce-chart-status');
    const legend = document.getElementById('ce-legend-status');
    if (!canvas) return;
    const { ctx, width, height } = setupCanvas(canvas);
    const tc = themeColors();
    const published = Number(statusData.published || 0);
    const draft = Number(statusData.draft || 0);
    const total = published + draft;

    const slices = [
      { label: t('Publiés', 'Published'), value: published, color: '#006c49' },
      { label: t('Brouillons', 'Drafts'), value: draft, color: '#c9982c' },
    ];

    if (legend) {
      legend.innerHTML = '';
      slices.forEach(s => {
        const pct = total > 0 ? Math.round((s.value / total) * 100) : 0;
        const item = document.createElement('span');
        item.className = 'ce-legend-item';
        const swatch = document.createElement('span');
        swatch.className = 'ce-legend-swatch';
        swatch.style.background = s.color;
        item.append(swatch, document.createTextNode(`${s.label} : ${s.value} (${pct}%)`));
        legend.appendChild(item);
      });
    }

    if (total === 0) {
      drawEmpty(ctx, width, height, t('Aucun article enregistré', 'No articles recorded'));
      return;
    }

    const cx = width / 2;
    const cy = height / 2;
    const radius = Math.min(width, height) * 0.39;
    const innerRadius = radius * 0.58;
    const arcs = [];
    let angle = -Math.PI / 2;

    slices.forEach(slice => {
      if (slice.value <= 0) return;
      const span = (slice.value / total) * Math.PI * 2;
      ctx.beginPath();
      ctx.arc(cx, cy, radius, angle, angle + span);
      ctx.arc(cx, cy, innerRadius, angle + span, angle, true);
      ctx.closePath();
      ctx.fillStyle = slice.color;
      ctx.fill();
      arcs.push({ start: angle, end: angle + span, slice });
      angle += span;
    });

    ctx.fillStyle = tc.ink;
    ctx.font = '700 24px "Playfair Display", Georgia, serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(String(total), cx, cy - 8);
    ctx.fillStyle = tc.muted;
    ctx.font = '600 11px "Plus Jakarta Sans", system-ui, sans-serif';
    ctx.fillText(total > 1 ? 'articles' : 'article', cx, cy + 13);

    canvas.onmousemove = event => {
      const rect = canvas.getBoundingClientRect();
      const x = event.clientX - rect.left - cx;
      const y = event.clientY - rect.top - cy;
      const dist = Math.hypot(x, y);
      if (dist < innerRadius || dist > radius) {
        hideTip();
        return;
      }
      let a = Math.atan2(y, x);
      if (a < -Math.PI / 2) a += Math.PI * 2;
      const hit = arcs.find(item => a >= item.start && a <= item.end);
      if (!hit) {
        hideTip();
        return;
      }
      const pct = Math.round((hit.slice.value / total) * 100);
      showTip(event.clientX, event.clientY, `${hit.slice.label} : ${hit.slice.value} (${pct}%)`);
    };
    canvas.onmouseleave = hideTip;
  };

  const drawCategoryChart = () => {
    const canvas = document.getElementById('ce-chart-categories');
    if (!canvas) return;
    const { ctx, width, height } = setupCanvas(canvas);
    const tc = themeColors();
    if (!Array.isArray(categoryData) || categoryData.length === 0) {
      drawEmpty(ctx, width, height, t('Aucune catégorie disponible', 'No categories available'));
      return;
    }

    const pad = { top: 24, right: 14, bottom: 42, left: 34 };
    const plotW = width - pad.left - pad.right;
    const plotH = height - pad.top - pad.bottom;
    const maxVal = Math.max(1, ...categoryData.map(d => Number(d.total || 0)));

    ctx.strokeStyle = tc.grid;
    ctx.lineWidth = 1;
    const steps = Math.min(4, maxVal);
    for (let i = 0; i <= steps; i++) {
      const y = pad.top + plotH - (plotH * i) / steps;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(width - pad.right, y);
      ctx.stroke();

      ctx.fillStyle = tc.muted;
      ctx.font = '600 10.5px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.textAlign = 'right';
      ctx.textBaseline = 'middle';
      ctx.fillText(String(Math.round((maxVal * i) / steps)), pad.left - 6, y);
    }

    const slotW = plotW / categoryData.length;
    const barW = Math.min(40, Math.max(14, slotW * 0.58));
    const bars = [];

    categoryData.forEach((item, idx) => {
      const val = Number(item.total || 0);
      const barH = val > 0 ? Math.max(4, (val / maxVal) * plotH) : 0;
      const x = pad.left + slotW * idx + (slotW - barW) / 2;
      const y = pad.top + plotH - barH;
      const color = palette[idx % palette.length];

      if (barH > 0) {
        ctx.fillStyle = color;
        const r = Math.min(6, barW / 2, barH);
        ctx.beginPath();
        ctx.moveTo(x, y + barH);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.lineTo(x + barW - r, y);
        ctx.quadraticCurveTo(x + barW, y, x + barW, y + r);
        ctx.lineTo(x + barW, y + barH);
        ctx.closePath();
        ctx.fill();
      }

      ctx.fillStyle = tc.ink;
      ctx.font = '700 11px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'bottom';
      ctx.fillText(String(val), x + barW / 2, y - 4);

      const label = String(item.nom || '');
      const short = label.length > 11 ? label.slice(0, 10) + '…' : label;
      ctx.fillStyle = tc.muted;
      ctx.font = '600 10.5px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.textBaseline = 'top';
      ctx.fillText(short, x + barW / 2, pad.top + plotH + 8);

      bars.push({ x, y: pad.top, w: barW, h: plotH, label, val });
    });

    canvas.onmousemove = event => {
      const rect = canvas.getBoundingClientRect();
      const mx = event.clientX - rect.left;
      const my = event.clientY - rect.top;
      const hit = bars.find(b => mx >= b.x && mx <= b.x + b.w && my >= b.y && my <= b.y + b.h);
      if (!hit) {
        hideTip();
        return;
      }
      showTip(event.clientX, event.clientY, `${hit.label} : ${hit.val} article${hit.val > 1 ? 's' : ''}`);
    };
    canvas.onmouseleave = hideTip;
  };

  const drawTimelineChart = () => {
    const canvas = document.getElementById('ce-chart-timeline');
    if (!canvas) return;
    const { ctx, width, height } = setupCanvas(canvas);
    const tc = themeColors();
    if (!Array.isArray(timelineData) || timelineData.length === 0) {
      drawEmpty(ctx, width, height, t('Aucune publication datée', 'No dated publications'));
      return;
    }

    const pad = { top: 24, right: 18, bottom: 42, left: 34 };
    const plotW = width - pad.left - pad.right;
    const plotH = height - pad.top - pad.bottom;
    const maxVal = Math.max(1, ...timelineData.map(d => Number(d.total || 0)));

    ctx.strokeStyle = tc.grid;
    ctx.lineWidth = 1;
    const steps = Math.min(4, maxVal);
    for (let i = 0; i <= steps; i++) {
      const y = pad.top + plotH - (plotH * i) / steps;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(width - pad.right, y);
      ctx.stroke();

      ctx.fillStyle = tc.muted;
      ctx.font = '600 10.5px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.textAlign = 'right';
      ctx.textBaseline = 'middle';
      ctx.fillText(String(Math.round((maxVal * i) / steps)), pad.left - 6, y);
    }

    const points = timelineData.map((item, idx) => {
      const ratio = timelineData.length === 1 ? 0.5 : idx / (timelineData.length - 1);
      const x = pad.left + ratio * plotW;
      const val = Number(item.total || 0);
      const y = pad.top + plotH - (val / maxVal) * plotH;
      return { x, y, val, label: String(item.label || item.period || '') };
    });

    if (points.length >= 2) {
      const grad = ctx.createLinearGradient(0, pad.top, 0, pad.top + plotH);
      grad.addColorStop(0, isDark() ? 'rgba(52, 211, 153, 0.28)' : 'rgba(0, 108, 73, 0.25)');
      grad.addColorStop(1, 'rgba(0, 108, 73, 0.01)');

      ctx.beginPath();
      ctx.moveTo(points[0].x, pad.top + plotH);
      points.forEach(p => ctx.lineTo(p.x, p.y));
      ctx.lineTo(points[points.length - 1].x, pad.top + plotH);
      ctx.closePath();
      ctx.fillStyle = grad;
      ctx.fill();

      ctx.beginPath();
      ctx.moveTo(points[0].x, points[0].y);
      points.forEach(p => ctx.lineTo(p.x, p.y));
      ctx.strokeStyle = tc.line;
      ctx.lineWidth = 2.5;
      ctx.stroke();
    }

    const labelStep = points.length > 6 ? Math.ceil(points.length / 5) : 1;
    points.forEach((p, idx) => {
      ctx.beginPath();
      ctx.arc(p.x, p.y, 4.5, 0, Math.PI * 2);
      ctx.fillStyle = tc.dotBg;
      ctx.fill();
      ctx.lineWidth = 2.5;
      ctx.strokeStyle = tc.line;
      ctx.stroke();

      if (idx % labelStep === 0 || idx === points.length - 1) {
        ctx.fillStyle = tc.muted;
        ctx.font = '600 10.5px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        ctx.fillText(p.label, p.x, pad.top + plotH + 10);
      }
    });

    canvas.onmousemove = event => {
      const rect = canvas.getBoundingClientRect();
      const mx = event.clientX - rect.left;
      const my = event.clientY - rect.top;
      const hit = points.find(p => Math.hypot(mx - p.x, my - p.y) <= 14);
      if (!hit) {
        hideTip();
        return;
      }
      showTip(event.clientX, event.clientY, `${hit.label} : ${hit.val} article${hit.val > 1 ? 's' : ''}`);
    };
    canvas.onmouseleave = hideTip;
  };

  const renderAll = () => {
    drawStatusChart();
    drawCategoryChart();
    drawTimelineChart();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderAll);
  } else {
    renderAll();
  }
  window.addEventListener('resize', renderAll);
  window.addEventListener('agrigreen:theme-change', renderAll);
})();
