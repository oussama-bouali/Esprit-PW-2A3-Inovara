/**
 * AgriGreen — Animations & micro-interactions partagées
 * Fonctionne sur le Front Office, Parcelles/Cultures et Back Office sous CSP stricte.
 */
(function () {
  'use strict';

  var prefersReducedMotion =
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initHeaderScroll() {
    var body = document.body;
    if (!body) return;
    var ticking = false;
    function update() {
      body.classList.toggle('ag-scrolled', window.scrollY > 12);
      ticking = false;
    }
    window.addEventListener(
      'scroll',
      function () {
        if (!ticking) {
          ticking = true;
          window.requestAnimationFrame(update);
        }
      },
      { passive: true }
    );
    update();
  }

  function initSpaceMenuClose() {
    var menus = document.querySelectorAll('details.space-menu');
    if (!menus.length) return;
    document.addEventListener('click', function (event) {
      menus.forEach(function (menu) {
        if (menu.open && !menu.contains(event.target)) {
          menu.open = false;
        }
      });
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      menus.forEach(function (menu) {
        if (menu.open) {
          menu.open = false;
          var summary = menu.querySelector('summary');
          if (summary) summary.focus();
        }
      });
    });
  }

  /**
   * Parse une valeur KPI purement numérique (ex: "1 245,5 m³", "350 DT", "84 %", "12").
   * Ignore les chaînes composées ("2 / 3"), dates, ou noms textuels.
   */
  function parsePureMetric(rawText) {
    if (!rawText) return null;
    var trimmed = rawText.trim();
    if (!trimmed || trimmed.indexOf('/') !== -1 || trimmed.indexOf(':') !== -1) {
      return null;
    }
    var match = trimmed.match(
      /^([+-]?)(\d{1,3}(?:[\s\u00A0\u202F]\d{3})*|\d+)(?:([.,])(\d{1,3}))?(\s*(?:%|m³|m²|DT|TND|ha|kg|t|L|h|j|CO₂|kg\s*CO₂|t\s*CO₂))?$/i
    );
    if (!match) return null;

    var sign = match[1] || '';
    var intPart = match[2];
    var decSep = match[3] || '';
    var decPart = match[4] || '';
    var suffix = match[5] || '';

    var sepMatch = intPart.match(/[\s\u00A0\u202F]/);
    var groupSep = sepMatch ? sepMatch[0] : (intPart.length > 3 ? ' ' : '');
    var normalized = (sign === '-' ? '-' : '') + intPart.replace(/[\s\u00A0\u202F]/g, '') + (decPart ? '.' + decPart : '');
    var target = Number(normalized);

    if (!Number.isFinite(target) || target === 0) {
      return null;
    }

    return {
      raw: trimmed,
      sign: sign,
      target: target,
      decimals: decPart.length,
      decSep: decSep || ',',
      groupSep: groupSep,
      useGrouping: Boolean(sepMatch),
      suffix: suffix
    };
  }

  function formatMetricValue(value, meta) {
    var abs = Math.abs(value);
    var fixed = meta.decimals > 0 ? abs.toFixed(meta.decimals) : String(Math.round(abs));
    var parts = fixed.split('.');
    var intStr = parts[0];
    if (meta.useGrouping && intStr.length > 3) {
      intStr = intStr.replace(/\B(?=(\d{3})+(?!\d))/g, meta.groupSep);
    }
    var signPrefix = value < 0 ? '-' : (meta.sign === '+' && value > 0 ? '+' : '');
    var decimalPart = parts.length > 1 ? meta.decSep + parts[1] : '';
    return signPrefix + intStr + decimalPart + meta.suffix;
  }

  function animateMetric(el, meta) {
    if (el.dataset.agCountDone === '1') return;
    el.dataset.agCountDone = '1';

    var duration = Math.min(920, Math.max(520, 480 + Math.log10(Math.abs(meta.target) + 1) * 140));
    var startTime = null;

    function tick(now) {
      if (startTime === null) startTime = now;
      var progress = Math.min(1, (now - startTime) / duration);
      // easeOutCubic
      var eased = 1 - Math.pow(1 - progress, 3);
      var current = meta.target * eased;
      if (progress < 1) {
        el.textContent = formatMetricValue(current, meta);
        window.requestAnimationFrame(tick);
      } else {
        el.textContent = meta.raw;
      }
    }

    window.requestAnimationFrame(tick);
  }

  function initCountUps() {
    var selector = [
      '.space-metrics dd',
      '.kpi strong',
      '.irr-kpi-value',
      '.irr-perf-tile strong',
      '.bd-kpi strong',
      '.ce-kpi-value',
      '.cat-kpis strong',
      '.residu-kpi strong',
      '.ma-metric strong',
      '.dk-stat-cell strong',
      '.dk-mini-big',
      '.dk-mini-band strong',
      '.dk-mini-metrics strong',
      '.dk-report-kpis strong',
      '.dk-hi-card strong',
      '[data-countup]'
    ].join(',');

    var candidates = Array.prototype.slice.call(document.querySelectorAll(selector));
    var items = [];

    candidates.forEach(function (el) {
      if (el.children.length > 0) return;
      if (el.closest('[hidden]') || el.closest('.modal-backdrop')) return;
      var meta = parsePureMetric(el.textContent);
      if (meta) {
        items.push({ el: el, meta: meta });
      }
    });

    if (!items.length) return;

    if (!('IntersectionObserver' in window)) {
      items.forEach(function (item) {
        animateMetric(item.el, item.meta);
      });
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var targetEl = entry.target;
          observer.unobserve(targetEl);
          for (var i = 0; i < items.length; i++) {
            if (items[i].el === targetEl) {
              animateMetric(items[i].el, items[i].meta);
              break;
            }
          }
        });
      },
      { threshold: 0.15 }
    );

    items.forEach(function (item) {
      observer.observe(item.el);
    });
  }

  function isExcludedFromReveal(el) {
    if (!el || el.nodeType !== 1) return true;
    if (el.hasAttribute('data-no-reveal')) return true;
    if (el.classList.contains('residu-reveal-pending')) return true;
    if (el.closest('[hidden]') || el.closest('details:not([open])') || el.closest('.modal-backdrop')) {
      return true;
    }
    if (typeof window.getComputedStyle === 'function') {
      var animName = window.getComputedStyle(el).animationName;
      if (animName && animName !== 'none') {
        return true;
      }
    }
    return false;
  }

  function initScrollReveal() {
    var selector = [
      '.ag-reveal',
      '[data-animate]',
      '.sheet',
      '.kpi',
      '.irr-kpi',
      '.irr-perf-tile',
      '.irr-chart-card',
      '.irr-plan-card',
      '.bd-kpi',
      '.ce-kpi-card',
      '.ce-article-card',
      '.cat-kpis article',
      '.residu-panel',
      '.residu-card',
      '.residu-kpi',
      '.tool-tile',
      '.mini-item',
      '.space-metrics > div',
      '.surface-card',
      '.ma-metric',
      '.ma-card',
      '.ma-panel',
      '.dk-card',
      '.dk-mini-card',
      '.dk-hi-card',
      '.dk-quick-link'
    ].join(',');

    var found = Array.prototype.slice.call(document.querySelectorAll(selector));
    var targets = [];
    var seen = new Set();

    found.forEach(function (el) {
      if (seen.has(el) || isExcludedFromReveal(el)) return;
      // Éviter d'animer un enfant directement imbriqué dans un conteneur déjà masqué
      // sauf pour les grilles de cartes/tuiles explicites dans un sheet ou dk-card
      seen.add(el);
      targets.push(el);
    });

    if (!targets.length) return;

    // Calcul du délai en cascade (stagger) par conteneur parent
    var parentCounters = new Map();
    targets.forEach(function (el) {
      var parent = el.parentElement || document.body;
      var index = parentCounters.get(parent) || 0;
      parentCounters.set(parent, index + 1);
      var delayMs = Math.min(index, 7) * 55;
      el.classList.add('ag-reveal');
      if (!el.style.getPropertyValue('--ag-delay')) {
        el.style.setProperty('--ag-delay', delayMs + 'ms');
      }
    });

    document.documentElement.classList.add('ag-anim-ready');

    function revealEl(el) {
      el.classList.add('is-visible');
    }

    if (!('IntersectionObserver' in window)) {
      targets.forEach(revealEl);
      return;
    }

    var viewportH = window.innerHeight || document.documentElement.clientHeight || 800;
    var toObserve = [];
    var immediate = [];

    targets.forEach(function (el) {
      var rect = el.getBoundingClientRect();
      if (rect.top < viewportH * 0.96) {
        immediate.push(el);
      } else {
        toObserve.push(el);
      }
    });

    // Révélation douce des éléments déjà visibles au chargement
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(function () {
        immediate.forEach(revealEl);
      });
    });

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            revealEl(entry.target);
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.04, rootMargin: '0px 0px -20px 0px' }
    );

    toObserve.forEach(function (el) {
      observer.observe(el);
    });

    // Filet de sécurité : garantit qu'aucun bloc ne reste jamais invisible lors d'un défilement rapide
    function revealVisibleFallback() {
      var vh = window.innerHeight || document.documentElement.clientHeight || 900;
      targets.forEach(function (el) {
        if (el.classList.contains('is-visible')) return;
        var rect = el.getBoundingClientRect();
        if (rect.top < vh + 140) {
          revealEl(el);
          observer.unobserve(el);
        }
      });
    }

    var scrollTimer = null;
    window.addEventListener(
      'scroll',
      function () {
        if (scrollTimer) window.clearTimeout(scrollTimer);
        scrollTimer = window.setTimeout(revealVisibleFallback, 140);
      },
      { passive: true }
    );

    window.setTimeout(revealVisibleFallback, 1200);
    window.setTimeout(function () {
      targets.forEach(function (el) {
        if (!el.classList.contains('is-visible')) {
          var rect = el.getBoundingClientRect();
          if (rect.top < (window.innerHeight || 900) * 1.4) {
            revealEl(el);
          }
        }
      });
    }, 2400);
  }

  function initBarAnimations() {
    var containers = Array.prototype.slice.call(
      document.querySelectorAll(
        '.irr-bars-monthly, .irr-parcel-bars, .bd-progress, .chartbars, .dk-bars-chart, .dk-spark-row'
      )
    ).filter(function (c) {
      if (c.hasAttribute('data-no-bar-anim')) return false;
      var firstBar = c.querySelector('.irr-bar-fill, .irr-progress-fill, .bd-progress-fill, span, .dk-bar-pill, .dk-spark-bar');
      if (firstBar && typeof window.getComputedStyle === 'function') {
        var animName = window.getComputedStyle(firstBar).animationName;
        if (animName && animName !== 'none') return false;
      }
      return true;
    });
    if (!containers.length) return;

    containers.forEach(function (c) {
      c.classList.add('ag-bars-pending');
    });

    function showBars(c) {
      c.classList.remove('ag-bars-pending');
      c.classList.add('ag-bars-visible');
    }

    if (!('IntersectionObserver' in window)) {
      containers.forEach(showBars);
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            showBars(entry.target);
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1 }
    );

    containers.forEach(function (c) {
      observer.observe(c);
    });

    // Filet de sécurité pour les barres
    window.setTimeout(function () {
      containers.forEach(function (c) {
        if (c.classList.contains('ag-bars-pending')) {
          var rect = c.getBoundingClientRect();
          if (rect.top < (window.innerHeight || 900) + 120) {
            showBars(c);
          }
        }
      });
    }, 1400);
  }

  function init() {
    initHeaderScroll();
    initSpaceMenuClose();

    if (prefersReducedMotion) {
      return;
    }

    initScrollReveal();
    initBarAnimations();
    initCountUps();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
