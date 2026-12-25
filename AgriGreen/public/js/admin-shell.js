/* Interactions & animations dédiées au Back Office Admin (compatible CSP strict). */
(function () {
  'use strict';
  if (typeof document === 'undefined') return;

  var reducedMotion = false;
  try {
    reducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  } catch (_) {
    reducedMotion = false;
  }

  /* 1. Tiroir latéral mobile */
  var toggle = document.querySelector('[data-adm-toggle]');
  var backdrop = document.querySelector('[data-adm-backdrop]');
  var sidebar = document.querySelector('.adm-sidebar');

  if (toggle) {
    var setOpen = function (open) {
      document.body.classList.toggle('adm-sidebar-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', function () {
      setOpen(!document.body.classList.contains('adm-sidebar-open'));
    });

    if (backdrop) {
      backdrop.addEventListener('click', function () {
        setOpen(false);
      });
    }

    if (sidebar) {
      sidebar.addEventListener('click', function (event) {
        if (event.target && event.target.closest && event.target.closest('.adm-nav-link')) {
          setOpen(false);
        }
      });
    }

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && document.body.classList.contains('adm-sidebar-open')) {
        setOpen(false);
        toggle.focus();
      }
    });
  }

  /* 2. Ombre raffinée de la topbar au défilement */
  var updateScrollState = function () {
    document.body.classList.toggle('adm-scrolled', window.scrollY > 8);
  };
  updateScrollState();
  window.addEventListener('scroll', updateScrollState, { passive: true });

  /* 3. Centrage doux du lien actif dans la sidebar si nécessaire */
  var activeLink = document.querySelector('.adm-sidebar .adm-nav-link[aria-current="page"]');
  if (activeLink && typeof activeLink.scrollIntoView === 'function') {
    try {
      activeLink.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    } catch (_) {
      /* Navigateur sans support des options scrollIntoView */
    }
  }

  /* 4. Animation de tracé du Donut SVG + surbrillance croisée légende/segments */
  var donutBlocks = document.querySelectorAll('[data-adm-donut]');
  donutBlocks.forEach(function (container) {
    var segs = Array.prototype.slice.call(container.querySelectorAll('.dk-donut-seg[data-donut-seg]'));
    var legends = Array.prototype.slice.call(container.querySelectorAll('[data-donut-legend]'));

    var setHighlight = function (idx) {
      var hasIdx = idx !== null && idx !== undefined && idx !== '';
      container.classList.toggle('is-hovering', hasIdx);
      segs.forEach(function (seg) {
        seg.classList.toggle('is-active', hasIdx && seg.getAttribute('data-donut-idx') === String(idx));
      });
      legends.forEach(function (item) {
        item.classList.toggle('is-active', hasIdx && item.getAttribute('data-donut-legend') === String(idx));
      });
    };

    legends.forEach(function (item) {
      var idx = item.getAttribute('data-donut-legend');
      item.addEventListener('mouseenter', function () { setHighlight(idx); });
      item.addEventListener('mouseleave', function () { setHighlight(null); });
    });

    segs.forEach(function (seg) {
      var idx = seg.getAttribute('data-donut-idx');
      seg.addEventListener('mouseenter', function () { setHighlight(idx); });
      seg.addEventListener('mouseleave', function () { setHighlight(null); });
    });

    if (reducedMotion || !segs.length) return;

    var animated = false;
    var animateDonut = function () {
      if (animated) return;
      animated = true;
      segs.forEach(function (seg, i) {
        var len = seg.getAttribute('data-donut-seg');
        var circ = seg.getAttribute('data-donut-circ');
        if (!len || !circ) return;
        seg.style.transitionDelay = (i * 85) + 'ms';
        seg.setAttribute('stroke-dasharray', len + ' ' + circ);
        seg.classList.add('is-drawn');
      });
    };

    /* Prépare l'état initial avant le tracé progressif */
    segs.forEach(function (seg) {
      var circ = seg.getAttribute('data-donut-circ');
      if (circ) {
        seg.setAttribute('stroke-dasharray', '0 ' + circ);
      }
    });

    if (typeof window.IntersectionObserver === 'function') {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            window.requestAnimationFrame(function () {
              window.requestAnimationFrame(animateDonut);
            });
            observer.disconnect();
          }
        });
      }, { threshold: 0.15 });
      observer.observe(container);
      /* Filet de sécurité si le bloc est déjà visible ou si l'observateur tarde */
      window.setTimeout(animateDonut, 900);
    } else {
      window.requestAnimationFrame(animateDonut);
    }
  });

  /* 5. Filtre instantané sur la liste des utilisateurs */
  var userSearch = document.querySelector('[data-adm-user-search]');
  if (userSearch) {
    var listScope = userSearch.closest('[data-adm-user-list]') || document;
    var rows = Array.prototype.slice.call(listScope.querySelectorAll('[data-adm-user-row]'));
    var countEl = listScope.querySelector('[data-adm-user-count]');
    var emptyEl = listScope.querySelector('[data-adm-user-empty]');

    var applyFilter = function () {
      var q = (userSearch.value || '').trim().toLowerCase();
      var visible = 0;
      rows.forEach(function (row) {
        var hay = (row.getAttribute('data-search') || '').toLowerCase();
        var match = !q || hay.indexOf(q) !== -1;
        row.hidden = !match;
        if (match) visible += 1;
      });
      if (countEl) countEl.textContent = String(visible);
      if (emptyEl) emptyEl.hidden = visible > 0 || rows.length === 0;
    };

    userSearch.addEventListener('input', applyFilter);
  }
})();

// Leave all reports and links accessible until the controls are ready.
(() => {
  const switcher = document.querySelector('.dk-switch');
  if (switcher) {
    const buttons = switcher.querySelectorAll('button');
    function show(id) {
      buttons.forEach(button => {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        panel.hidden = panel.id !== id;
        button.setAttribute('aria-pressed', String(!panel.hidden));
      });
    }
    buttons.forEach(button => button.addEventListener('click', () => show(button.getAttribute('aria-controls'))));
    show('synthese');
    switcher.hidden = false;
  }

  const search = document.querySelector('.adm-search');
  if (!search) return;
  const normalize = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
  const groups = document.querySelectorAll('.adm-nav-group');
  const expanded = new Set();
  let filtering = false;
  search.addEventListener('input', () => {
    const query = normalize(search.value);
    let count = 0;
    groups.forEach(group => {
      if (query && !filtering && group.open) expanded.add(group);
      group.open = query ? true : expanded.has(group) || !filtering && group.open;
      const links = [...group.querySelectorAll('a')];
      links.forEach(link => {
        link.hidden = !normalize(link.textContent).includes(query);
        if (!link.hidden) count++;
      });
      group.hidden = links.every(link => link.hidden);
    });
    filtering = Boolean(query);
    if (!filtering) expanded.clear();
    document.querySelector('.adm-empty').hidden = count > 0;
  });
  search.addEventListener('keydown', event => {
    if (event.key === 'Enter') document.querySelector('.adm-nav-link:not([hidden])')?.click();
  });
})();
