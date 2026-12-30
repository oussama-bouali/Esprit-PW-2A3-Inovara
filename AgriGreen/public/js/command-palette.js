(function () {
  'use strict';
  const triggerBtns = document.querySelectorAll('[data-cmd-open]');
  document.querySelectorAll('[data-print-report]').forEach(btn => {
    btn.addEventListener('click', () => window.print());
  });
  document.querySelectorAll('[data-open-support]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (typeof window.openAgriSupportWidget === 'function') {
        window.openAgriSupportWidget(0);
      }
    });
  });

  // Unified Export dropdown menus (Excel / PDF / Word)
  const closeAllExports = except => {
    document.querySelectorAll('[data-export-menu].is-open').forEach(menu => {
      if (menu === except) return;
      menu.classList.remove('is-open');
      const dd = menu.querySelector('[data-export-dropdown]');
      const tr = menu.querySelector('[data-export-trigger]');
      if (dd) dd.hidden = true;
      if (tr) tr.setAttribute('aria-expanded', 'false');
    });
  };
  document.addEventListener('click', e => {
    const trigger = e.target.closest('[data-export-trigger]');
    if (trigger) {
      e.preventDefault();
      e.stopPropagation();
      const menu = trigger.closest('[data-export-menu]');
      const dd = menu?.querySelector('[data-export-dropdown]');
      if (!menu || !dd) return;
      const willOpen = dd.hidden;
      closeAllExports(menu);
      dd.hidden = !willOpen;
      menu.classList.toggle('is-open', willOpen);
      trigger.setAttribute('aria-expanded', String(willOpen));
      return;
    }
    if (e.target.closest('[data-export-dropdown] a')) {
      closeAllExports(null);
      return;
    }
    if (!e.target.closest('[data-export-menu]')) {
      closeAllExports(null);
    }
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeAllExports(null);
  });

  // Body-mounted fixed green tooltip portal for Export buttons (never covered by cards & zero white duplicate)
  let exportTipEl = null;
  let activeExportTipTrigger = null;
  const ensureExportTip = () => {
    if (exportTipEl) return exportTipEl;
    exportTipEl = document.createElement('div');
    exportTipEl.className = 'ag-export-float-tip';
    exportTipEl.setAttribute('role', 'tooltip');
    exportTipEl.hidden = true;
    document.body.appendChild(exportTipEl);
    return exportTipEl;
  };
  const hideExportTip = () => {
    activeExportTipTrigger = null;
    if (exportTipEl) {
      exportTipEl.hidden = true;
      exportTipEl.classList.remove('is-visible', 'is-above');
    }
  };
  const showExportTip = trigger => {
    const menu = trigger.closest('[data-export-menu]');
    if (menu && menu.classList.contains('is-open')) {
      hideExportTip();
      return;
    }
    const text = trigger.getAttribute('data-export-tip');
    if (!text) return;
    const tip = ensureExportTip();
    activeExportTipTrigger = trigger;
    tip.textContent = text;
    tip.hidden = false;
    tip.classList.remove('is-above');

    const r = trigger.getBoundingClientRect();
    const tw = tip.offsetWidth || 280;
    const th = tip.offsetHeight || 54;
    const vw = window.innerWidth;
    const vh = window.innerHeight;

    let left = r.right - tw;
    if (left < 12) left = Math.max(12, r.left);
    if (left + tw > vw - 12) left = Math.max(12, vw - tw - 12);

    const placeAbove = (r.bottom + 12 + th > vh - 12) && (r.top - 12 - th >= 12);
    const top = placeAbove ? (r.top - th - 10) : (r.bottom + 10);
    const arrowLeft = Math.max(14, Math.min(tw - 22, (r.left + r.width / 2) - left - 5));

    tip.style.left = Math.round(left) + 'px';
    tip.style.top = Math.round(top) + 'px';
    tip.style.setProperty('--tip-arrow-x', Math.round(arrowLeft) + 'px');
    tip.classList.toggle('is-above', placeAbove);
    tip.classList.add('is-visible');
  };

  document.addEventListener('mouseover', e => {
    const trig = e.target.closest('[data-export-tip]');
    if (trig) {
      showExportTip(trig);
      return;
    }
    const opt = e.target.closest('[data-export-desc]');
    if (!opt) return;
    const dd = opt.closest('[data-export-dropdown]');
    const box = dd?.querySelector('[data-export-preview]');
    if (box) box.textContent = opt.dataset.exportDesc || box.dataset.defaultDesc || '';
  });
  document.addEventListener('mouseout', e => {
    const trig = e.target.closest('[data-export-tip]');
    if (trig && !trig.contains(e.relatedTarget)) {
      hideExportTip();
    }
    const dd = e.target.closest('[data-export-dropdown]');
    if (!dd || dd.contains(e.relatedTarget)) return;
    const box = dd.querySelector('[data-export-preview]');
    if (box && box.dataset.defaultDesc) box.textContent = box.dataset.defaultDesc;
  });
  document.addEventListener('focusin', e => {
    const trig = e.target.closest('[data-export-tip]');
    if (trig) showExportTip(trig);
  });
  document.addEventListener('focusout', e => {
    if (activeExportTipTrigger && e.target.closest('[data-export-tip]') === activeExportTipTrigger) {
      hideExportTip();
    }
  });
  document.addEventListener('click', e => {
    if (e.target.closest('[data-export-trigger]')) hideExportTip();
  }, true);
  window.addEventListener('scroll', hideExportTip, { passive: true, capture: true });
  window.addEventListener('resize', hideExportTip, { passive: true });
  if (!triggerBtns.length) return;

  const isAdmin = document.body.classList.contains('admin-shell');
  const isEn = () => document.documentElement.lang === 'en';

  const getCommands = () => {
    const en = isEn();
    const common = [
      {
        title: en ? 'Toggle Dark / Light Mode' : 'Basculer Mode Sombre / Clair',
        hint: en ? 'Appearance' : 'Apparence',
        ico: '🌓',
        run: () => document.querySelector('[data-theme-toggle]')?.click()
      },
      {
        title: en ? 'Switch language (FR ↔ EN)' : 'Changer la langue (FR ↔ EN)',
        hint: en ? 'Language' : 'Langue',
        ico: '🌐',
        run: () => {
          const other = document.querySelector('.lang-pill a:not(.is-active)');
          if (other) window.location.href = other.href;
        }
      },
      {
        title: en ? 'Open Support Chat' : 'Ouvrir le Support',
        hint: en ? 'Help & Messages' : 'Aide & Messages',
        ico: '🎧',
        run: () => { if (typeof window.openAgriSupportWidget === 'function') window.openAgriSupportWidget(); }
      },
      ...(!isAdmin ? [{
        title: en ? 'Ask AI Agronomist' : 'Parler à l’IA Agronome',
        hint: 'AI',
        ico: '🤖',
        run: () => { if (typeof window.openAgriAiAssistant === 'function') window.openAgriAiAssistant(); }
      }] : [])
    ];

    if (isAdmin) {
      return [
        { title: en ? 'Admin Dashboard' : 'Tableau de bord Admin', hint: 'Admin', ico: '📊', href: 'index.php?page=admin' },
        { title: en ? 'AI Intelligence & Vision Lab' : 'Intelligence IA & Vision', hint: 'AI', ico: '🧠', href: 'index.php?page=admin-intelligence' },
        { title: en ? 'Security Audit Trail & SHA-256' : 'Journal d’audit & Sécurité SHA-256', hint: 'Audit', ico: '🔐', href: 'index.php?page=admin-audit' },
        { title: en ? 'Verify Report Certificate' : 'Vérifier un certificat PDF (SHA-256)', hint: 'SHA-256', ico: '✅', href: 'index.php?page=verifier-rapport' },
        { title: en ? 'Users & Accounts' : 'Utilisateurs & Comptes', hint: 'Admin', ico: '👥', href: 'index.php?page=admin-utilisateurs' },
        { title: en ? 'Plots & Crops' : 'Parcelles & Cultures', hint: 'Admin', ico: '🌾', href: 'index.php?page=admin-exploitations' },
        { title: en ? 'Livestock & Animal Health' : 'Élevage & Santé animale', hint: 'Admin', ico: '🐄', href: 'index.php?page=admin-elevage' },
        { title: en ? 'Irrigation & Watering' : 'Irrigation & Arrosages', hint: 'Admin', ico: '💧', href: 'index.php?page=admin-irrigation' },
        { title: en ? 'Equipment Inventory' : 'Parc Équipements', hint: 'Admin', ico: '🚜', href: 'index.php?page=admin-equipements' },
        { title: en ? 'Equipment Maintenance' : 'Maintenances matériel', hint: 'Admin', ico: '🔧', href: 'index.php?page=admin-maintenance' },
        { title: en ? 'Budget & Expenses' : 'Budget & Dépenses', hint: 'Admin', ico: '💰', href: 'index.php?page=admin-budget' },
        { title: en ? 'Expense Categories' : 'Catégories de dépenses', hint: 'Admin', ico: '🏷️', href: 'index.php?page=admin-categories' },
        { title: en ? 'Marketplace Moderation' : 'Modération Boutique', hint: 'Admin', ico: '🏪', href: 'index.php?page=admin-boutique' },
        { title: en ? 'Forum Moderation' : 'Modération Forum', hint: 'Admin', ico: '💬', href: 'index.php?page=admin-forum' },
        { title: en ? 'Tunisia Agri-Services Map' : 'Carte des services agricoles', hint: 'GPS', ico: '🗺️', href: 'index.php?page=admin-carte' },
        { title: en ? 'Residues Moderation' : 'Modération Résidus', hint: 'Admin', ico: '♻️', href: 'index.php?page=admin-annonces' },
        { title: en ? 'Residues Statistics' : 'Statistiques Résidus', hint: 'Admin', ico: '📈', href: 'index.php?page=admin-residus-statistiques' },
        { title: en ? 'Environmental Impact' : 'Impact environnemental', hint: 'Admin', ico: '🌱', href: 'index.php?page=admin-residus-impact' },
        { title: en ? 'Ecological Articles' : 'Articles écologiques', hint: 'Admin', ico: '🌿', href: 'index.php?page=admin-articles' },
        { title: en ? 'Export Global Report (Excel)' : 'Exporter le bilan global (Excel)', hint: 'XLSX', ico: '📥', href: 'index.php?page=admin&export=xlsx' },
        { title: en ? 'Export Global Report (PDF)' : 'Exporter le bilan global (PDF)', hint: 'PDF', ico: '📄', href: 'index.php?page=admin&export=pdf' },
        { title: en ? 'Export Global Report (Word)' : 'Exporter le bilan global (Word)', hint: 'DOC', ico: '📝', href: 'index.php?page=admin&export=word' },
        { title: en ? 'Admin Settings' : 'Paramètres du compte', hint: en ? 'Account' : 'Compte', ico: '⚙️', href: 'index.php?page=admin-parametres' },
        ...common
      ];
    }

    return [
      { title: en ? '2D Farmer Dashboard' : 'Tableau de bord (2D)', hint: en ? 'Home' : 'Accueil', ico: '🏡', href: 'index.php?page=agriculteur&mode=2d' },
      { title: en ? 'Interactive 3D Farm' : 'Ferme interactive 3D', hint: '3D', ico: '🌍', href: 'index.php?page=agriculteur&mode=3d' },
      { title: en ? 'AI Intelligence & Leaf Vision Lab' : 'Labo IA & Diagnostic foliaire', hint: 'AI', ico: '🧠', href: 'index.php?page=intelligence' },
      { title: en ? 'Verify Report Certificate (SHA-256)' : 'Vérifier un certificat PDF (SHA-256)', hint: 'SHA-256', ico: '🔐', href: 'index.php?page=verifier-rapport' },
      { title: en ? 'My Plots' : 'Mes parcelles', hint: 'Module', ico: '🌾', href: 'index.php?page=parcelles' },
      { title: en ? 'My Crops' : 'Mes cultures', hint: 'Module', ico: '🌱', href: 'index.php?page=cultures' },
      { title: en ? 'Irrigation Plans' : 'Plans d’irrigation', hint: 'Module', ico: '💧', href: 'index.php?page=irrigation' },
      { title: en ? 'Livestock & Animal Health' : 'Élevage & Santé animale', hint: 'Module', ico: '🐄', href: 'index.php?page=elevage' },
      { title: en ? 'Agricultural Equipment' : 'Équipements agricoles', hint: 'Module', ico: '🚜', href: 'index.php?page=equipements' },
      { title: en ? 'Farm Expenses' : 'Dépenses agricoles', hint: 'Module', ico: '💰', href: 'index.php?page=depenses' },
      { title: en ? 'Monthly Budget & Limits' : 'Budget mensuel & plafonds', hint: 'Budget', ico: '📊', href: 'index.php?page=budget-depenses' },
      { title: en ? 'Agricultural Residues' : 'Résidus agricoles', hint: 'Module', ico: '♻️', href: 'index.php?page=residus' },
      { title: en ? 'Ecological Guides' : 'Conseils écologiques', hint: 'Module', ico: '🌿', href: 'index.php?page=conseils' },
      { title: en ? 'AgriGreen Marketplace' : 'Boutique agricole', hint: en ? 'Store' : 'Boutique', ico: '🏪', href: 'index.php?page=boutique' },
      { title: en ? 'Community Forum' : 'Forum d’entraide', hint: 'Forum', ico: '💬', href: 'index.php?page=forum' },
      { title: en ? 'Agri-Services Map & GPS' : 'Carte des services agricoles (GPS)', hint: 'GPS', ico: '🗺️', href: 'index.php?page=carte' },
      { title: en ? 'Export Farm Summary (Excel)' : 'Exporter bilan ferme (Excel)', hint: 'XLSX', ico: '📥', href: 'index.php?page=agriculteur&export=xlsx' },
      { title: en ? 'Export Farm Summary (PDF)' : 'Exporter bilan ferme (PDF)', hint: 'PDF', ico: '📄', href: 'index.php?page=agriculteur&export=pdf' },
      { title: en ? 'Export Farm Summary (Word)' : 'Exporter bilan ferme (Word)', hint: 'DOC', ico: '📝', href: 'index.php?page=agriculteur&export=word' },
      { title: en ? 'Account Settings' : 'Paramètres du compte', hint: en ? 'Account' : 'Compte', ico: '⚙️', href: 'index.php?page=parametres' },
      ...common
    ];
  };

  let modal = null;
  let input = null;
  let listEl = null;
  let filtered = [];
  let activeIdx = 0;

  const close = () => {
    if (!modal) return;
    modal.hidden = true;
  };

  const execute = item => {
    if (!item) return;
    close();
    if (typeof item.run === 'function') item.run();
    else if (item.href) window.location.href = item.href;
  };

  const renderList = () => {
    const q = (input.value || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const all = getCommands();
    filtered = q
      ? all.filter(c => (c.title + ' ' + c.hint).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').includes(q))
      : all;
    if (activeIdx >= filtered.length) activeIdx = 0;

    listEl.replaceChildren();
    if (!filtered.length) {
      const empty = document.createElement('p');
      empty.className = 'ag-cmd-empty';
      empty.textContent = isEn() ? 'No matching module or action.' : 'Aucun module ou action trouvé.';
      listEl.append(empty);
      return;
    }

    filtered.forEach((item, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ag-cmd-item' + (idx === activeIdx ? ' is-active' : '');
      btn.innerHTML = '<span class="ag-cmd-ico" aria-hidden="true">' + item.ico + '</span>'
        + '<span class="ag-cmd-title"></span>'
        + '<span class="ag-cmd-hint"></span>';
      btn.querySelector('.ag-cmd-title').textContent = item.title;
      btn.querySelector('.ag-cmd-hint').textContent = item.hint;
      btn.addEventListener('mouseenter', () => {
        activeIdx = idx;
        listEl.querySelectorAll('.ag-cmd-item').forEach((n, i) => n.classList.toggle('is-active', i === activeIdx));
      });
      btn.addEventListener('click', () => execute(item));
      listEl.append(btn);
    });
  };

  const ensureModal = () => {
    if (modal) return;
    modal = document.createElement('div');
    modal.className = 'ag-cmd-backdrop';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="ag-cmd-dialog" role="dialog" aria-modal="true" aria-label="Quick search">'
      + '<div class="ag-cmd-head">'
      + '<span class="ag-cmd-search-ico" aria-hidden="true">⌕</span>'
      + '<input type="search" class="ag-cmd-input" autocomplete="off">'
      + '<kbd class="ag-cmd-esc">ESC</kbd>'
      + '</div>'
      + '<div class="ag-cmd-list"></div>'
      + '</div>';
    document.body.append(modal);

    input = modal.querySelector('.ag-cmd-input');
    listEl = modal.querySelector('.ag-cmd-list');

    modal.addEventListener('click', e => {
      if (e.target === modal) close();
    });
    input.addEventListener('input', () => {
      activeIdx = 0;
      renderList();
    });
    input.addEventListener('keydown', e => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (filtered.length) { activeIdx = (activeIdx + 1) % filtered.length; renderList(); }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (filtered.length) { activeIdx = (activeIdx - 1 + filtered.length) % filtered.length; renderList(); }
      } else if (e.key === 'Enter') {
        e.preventDefault();
        execute(filtered[activeIdx]);
      } else if (e.key === 'Escape') {
        close();
      }
    });
  };

  const open = () => {
    ensureModal();
    input.placeholder = isEn() ? 'Jump to a module, 3D farm, theme, support…' : 'Aller vers un module, ferme 3D, thème, support…';
    input.value = '';
    activeIdx = 0;
    modal.hidden = false;
    renderList();
    requestAnimationFrame(() => input.focus());
  };

  triggerBtns.forEach(btn => btn.addEventListener('click', open));

  document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (modal && !modal.hidden) close();
      else open();
    } else if (e.key === 'Escape' && modal && !modal.hidden) {
      close();
    }
  });
})();
