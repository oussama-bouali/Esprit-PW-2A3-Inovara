<header
    class="home-morph-header fixed top-0 left-0 right-0 w-full z-50 bg-surface/90 backdrop-blur-xl border-b border-surface-container-high/60 shadow-[0_1px_8px_rgba(0,0,0,0.03)]"
    id="header">
    <div class="hm-inner h-20 max-w-7xl mx-auto px-gutter flex items-center justify-between">
      <!-- Brand Logo block with official emblem -->
      <a class="hm-brand flex items-center gap-3.5 group" href="#accueil" title="AgriGreen">
        <div class="hm-emblem relative w-11 h-11 flex-shrink-0 transition-transform group-hover:scale-105 duration-200">
          <img alt="AgriGreen Tunisie - Emblème officiel" class="h-11 w-11 object-contain drop-shadow-sm"
            decoding="async" loading="eager" src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" />
        </div>
        <div class="hm-brand-copy flex flex-col">
          <span
            class="font-headline-md text-[24px] sm:text-headline-md text-primary font-bold tracking-tight leading-none">AgriGreen</span>
          <span
            class="font-label-sm text-[11px] text-tertiary tracking-widest uppercase mt-0.5 font-semibold">Agriculture
            durable en Tunisie</span>
        </div>
      </a>
      <!-- Primary Navigation Links -->
      <nav class="hm-nav hidden lg:flex items-center gap-1.5"
        data-active-classes="text-primary font-bold bg-surface-container px-space-md py-space-xs rounded-lg"
        id="nav">
        <a <?= $page === "accueil" ? 'aria-current="page"' : '' ?>
          class="hm-link is-current transition-colors text-primary font-bold bg-surface-container px-3.5 py-1.5 rounded-lg text-label-md"
          data-path="accueil" data-section="accueil" href="#accueil" title="Accueil">
          <span class="hm-link-text">Accueil</span>
        </a>
        <a class="hm-link text-on-surface-variant hover:text-primary hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="modules" data-section="modules" href="#modules" title="Modules">
          <span class="hm-link-text">Modules</span>
        </a>
        <a class="hm-link hm-link-teaser hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="boutique-preview" data-section="boutique-preview" href="#boutique-preview" title="Boutique privée">
          <span class="hm-link-text">Boutique 🔒</span>
        </a>
        <a class="hm-link text-on-surface-variant hover:text-primary hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="annonces-agricoles" data-section="bourse" href="#bourse" title="Annonces agricoles">
          <span class="hm-link-text">Annonces agricoles</span>
        </a>
        <a class="hm-link text-on-surface-variant hover:text-primary hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="conseils-ecologiques" data-section="guides" href="#guides" title="Conseils écologiques">
          <span class="hm-link-text">Conseils écologiques</span>
        </a>
        <a class="hm-link hm-link-teaser hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="forum-preview" data-section="forum-preview" href="#forum-preview" title="Forum privé">
          <span class="hm-link-text">Forum 🔒</span>
        </a>
        <a class="hm-link text-on-surface-variant hover:text-primary hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="a-propos" data-section="apropos" href="#apropos" title="À propos">
          <span class="hm-link-text">À propos</span>
        </a>
      </nav>
      <!-- Navigation Actions (Public Language Switcher + Auth CTA) -->
      <div class="hm-actions flex items-center gap-3">
        <a class="hm-auth-login text-secondary hover:text-primary px-3 py-2 rounded-lg font-label-md text-label-md font-bold transition-colors"
          href="<?= route('accueil') ?>" title="Explorer la ferme interactive 3D">
          <span class="hm-link-text">Ferme 3D</span>
        </a>
        <?= renderLangPill('hm-lang-pill') ?>
        <a class="hm-auth-login text-primary hover:text-secondary px-3.5 py-2 rounded-lg font-label-md text-label-md transition-colors"
          data-path="connexion" href="<?= route('connexion') ?>" title="Se connecter">
          <span class="hm-link-text">Se connecter</span>
        </a>
        <a class="hm-auth-signup inline-flex items-center gap-2 font-label-md text-label-md text-on-primary bg-secondary hover:bg-primary-container px-5 py-2.5 rounded-lg shadow-[0_3px_10px_rgba(0,108,73,0.18)] hover:shadow-[0_5px_16px_rgba(0,108,73,0.25)] transition-all font-semibold"
          data-path="inscription" href="<?= route('inscription') ?>" title="S'inscrire">
          <span class="material-symbols-outlined text-[17px]" aria-hidden="true">eco</span>
          <span class="hm-link-text">S'inscrire</span>
        </a>
        <button aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"
          class="togglebtn" id="toggle" type="button"><svg aria-hidden="true" viewbox="0 0 24 24">
            <path d="M4 7h16M4 12h16M4 17h16"></path>
          </svg></button>
      </div>
    </div>
    <nav aria-label="Navigation mobile" class="mobilenav" hidden="" id="menu">
      <div style="display:flex;justify-content:flex-start;padding:4px 0 8px"><?= renderLangPill() ?></div>
      <a href="#accueil">Accueil</a><a href="#modules">Modules</a><a href="#boutique-preview">Boutique 🔒</a><a href="#bourse">Annonces agricoles</a><a href="#guides">Conseils
        écologiques</a><a href="#forum-preview">Forum 🔒</a><a href="#apropos">À propos</a>
      <a href="<?= route('connexion') ?>">Se connecter</a><a class="mobilesignup" href="<?= route('inscription') ?>">S'inscrire</a>
    </nav>
  </header>

  <!-- Floating Glassmorphic Sidebar Dock (apparaît en douceur au scroll sur desktop) -->
  <?php $nextLang = currentLang() === 'en' ? 'fr' : 'en'; ?>
  <aside class="hm-dock" id="home-sidebar" aria-label="Navigation principale" aria-hidden="true">
    <a class="hm-dock-brand" href="#accueil" title="AgriGreen">
      <span class="hm-dock-emblem">
        <svg class="hm-dock-ring" viewBox="0 0 46 46" aria-hidden="true">
          <circle class="hm-dock-ring-bg" cx="23" cy="23" r="20.5"/>
          <circle class="hm-dock-ring-fg" cx="23" cy="23" r="20.5" data-scroll-ring/>
        </svg>
        <img alt="" src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" width="32" height="32" />
      </span>
      <span class="hm-dock-brand-text">
        <strong>AgriGreen</strong>
        <small>Tunisie</small>
      </span>
    </a>

    <nav class="hm-dock-nav" aria-label="Sections">
      <a class="hm-dock-item is-current" data-section="accueil" href="#accueil" title="Accueil">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">home</span></span>
        <span class="hm-dock-lbl">Accueil</span>
      </a>
      <a class="hm-dock-item" data-section="modules" href="#modules" title="Modules">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">apps</span></span>
        <span class="hm-dock-lbl">Modules</span>
      </a>
      <a class="hm-dock-item" data-section="boutique-preview" href="#boutique-preview" title="Boutique privée">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">storefront</span></span>
        <span class="hm-dock-lbl">Boutique 🔒</span>
      </a>
      <a class="hm-dock-item" data-section="bourse" href="#bourse" title="Annonces agricoles">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">recycling</span></span>
        <span class="hm-dock-lbl">Annonces agricoles</span>
      </a>
      <a class="hm-dock-item" data-section="guides" href="#guides" title="Conseils écologiques">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">eco</span></span>
        <span class="hm-dock-lbl">Conseils écologiques</span>
      </a>
      <a class="hm-dock-item" data-section="forum-preview" href="#forum-preview" title="Forum privé">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">forum</span></span>
        <span class="hm-dock-lbl">Forum 🔒</span>
      </a>
      <a class="hm-dock-item" data-section="apropos" href="#apropos" title="À propos">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">info</span></span>
        <span class="hm-dock-lbl">À propos</span>
      </a>
    </nav>

    <div class="hm-dock-foot">
      <a class="hm-dock-item hm-dock-lang" href="<?= e(langSwitchUrl($nextLang)) ?>" title="<?= $nextLang === 'en' ? 'Switch to English' : 'Passer en français' ?>">
        <span class="hm-dock-ico"><span class="hm-dock-lang-badge"><?= strtoupper(currentLang()) ?></span></span>
        <span class="hm-dock-lbl"><?= $nextLang === 'en' ? 'English (EN)' : 'Français (FR)' ?></span>
      </a>
      <a class="hm-dock-item hm-dock-login" href="<?= route('connexion') ?>" title="Se connecter">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">login</span></span>
        <span class="hm-dock-lbl">Se connecter</span>
      </a>
      <a class="hm-dock-item hm-dock-signup" href="<?= route('inscription') ?>" title="S'inscrire">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">person_add</span></span>
        <span class="hm-dock-lbl">S'inscrire</span>
      </a>
    </div>
  </aside>
