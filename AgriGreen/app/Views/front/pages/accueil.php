<?php
$annoncesPubliees = $context['data']['annonces_publiees'] ?? [];
$articlesPublies = $context['data']['articles_publies'] ?? [];
$boutiqueCount = (int) ($context['data']['boutique_count'] ?? 0);
$boutiqueTeasers = $context['data']['boutique_teasers'] ?? [];
$defaultTeasers = [
    ['type' => 'Animal / Élevage', 'localisation' => 'Kairouan', 'quantite' => null, 'unite' => 'tête(s)'],
    ['type' => 'Véhicule & Matériel', 'localisation' => 'Béja', 'quantite' => null, 'unite' => 'unité(s)'],
    ['type' => 'Culture & Récolte', 'localisation' => 'Sfax', 'quantite' => null, 'unite' => 'kg'],
];
foreach ($defaultTeasers as $fallbackT) {
    if (count($boutiqueTeasers) >= 3) break;
    $boutiqueTeasers[] = $fallbackT;
}
$btqTeaserImg = static fn(string $t): string => match ($t) {
    'Véhicule & Matériel' => 'public/stitch/assets/images/Atelier agricole sous l’olivier.png',
    'Irrigation & Eau' => 'public/stitch/assets/images/irrigation-agrigreen.jpg',
    'Engrais & Compost' => 'public/stitch/assets/images/residus-agricoles-agrigreen.jpg',
    'Culture & Récolte', 'Semences & Plants' => 'public/stitch/assets/images/Paysage agricole tunisien ensoleillé.png',
    default => 'public/stitch/assets/images/boutique-agrigreen.jpg',
};
$btqTeaserHook = static fn(string $t): string => match ($t) {
    'Animal / Élevage' => 'Lot d’élevage disponible en direct ferme',
    'Véhicule & Matériel' => 'Équipement agricole prêt pour le terrain',
    'Culture & Récolte' => 'Récolte fraîche de saison — vente directe',
    'Semences & Plants' => 'Semences & plants sélectionnés',
    'Engrais & Compost' => 'Amendement naturel & compost local',
    'Irrigation & Eau' => 'Matériel d’irrigation économe en eau',
    default => 'Opportunité agricole réservée aux membres',
};
$residuImages = [
    'public/stitch/assets/images/residus-olivier.webp',
    'public/stitch/assets/images/residus-vegetaux.webp',
    'public/stitch/assets/images/paille-ble.webp',
];
$conseilImages = [
    'public/stitch/assets/images/Branche d’olivier aux olives fraîches.png',
    'public/stitch/assets/images/Irrigation goutte-à-goutte dans un verger tunisien.png',
    'public/stitch/assets/images/conseil-couvert.webp',
];
$nbAnnonces = count($annoncesPubliees);
$nbArticles = count($articlesPublies);
?>
<main class="w-full pt-20 bg-surface min-h-screen" id="accueil">
    <div class="flex flex-col w-full">
      <!-- HERO SECTION -->
      <section
        class="relative w-full overflow-hidden bg-gradient-to-b from-surface via-surface-container-lowest to-surface pt-6 pb-14 lg:pt-8 lg:pb-16 stitchhero"
        id="hero">
        <div class="max-w-7xl mx-auto px-gutter flex flex-col items-center text-center">
          <!-- Tagline Pill -->
          <div
            class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-surface-container text-secondary font-label-md text-label-md tracking-wide shadow-sm mb-5 border border-outline-variant/30">
            <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
            Plateforme tunisienne de gestion agricole durable
          </div>
          <!-- Main Headline -->
          <h1
            class="font-headline-lg text-[34px] sm:text-[44px] lg:text-[58px] lg:leading-[1.12] text-primary tracking-tight max-w-4xl mb-5 herotitle">
            L’agriculture durable, <span class="italic font-normal text-tertiary">simplement.</span>
          </h1>
          <!-- Subtitle -->
          <p
            class="font-body-lg text-[16px] sm:text-[18px] text-on-surface-variant max-w-3xl mb-8 text-balance leading-relaxed">
            Gérez vos parcelles et vos cultures, planifiez vos irrigations, valorisez vos résidus agricoles, consultez
            des conseils écologiques, suivez vos équipements et contrôlez vos dépenses. AgriGreen réunit six outils
            essentiels pour simplifier la gestion de votre exploitation agricole en Tunisie.
          </p>
          <!-- CTA Action Group -->
          <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 w-full max-w-md mb-10">
            <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg shadow-[0_8px_20px_rgba(19,51,32,0.16)] hover:bg-primary transition-all group font-semibold"
              data-path="inscription" href="<?= route('inscription') ?>">
              <span>Commencer gratuitement</span>
              <span
                class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </a>
            <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-surface-container text-primary font-label-lg text-label-lg hover:bg-surface-container-high transition-colors font-medium border border-outline-variant/30"
              href="#modules">
              <span>Découvrir la plateforme</span>
              <span class="material-symbols-outlined text-[18px]">expand_more</span>
            </a>
          </div>
          <!-- Value Badges Strip -->
          <div
            class="flex flex-wrap items-center justify-center gap-y-2.5 gap-x-6 text-on-surface-variant font-label-md text-label-md mb-12">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]"
                style="font-variation-settings: 'FILL' 1;">eco</span>
              <span>Pensé pour les exploitations agricoles tunisiennes</span>
            </div>
            <span class="hidden sm:inline text-outline-variant">•</span>
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]"
                style="font-variation-settings: 'FILL' 1;">water_drop</span>
              <span>Gestion raisonnée de l’eau</span>
            </div>
            <span class="hidden sm:inline text-outline-variant">•</span>
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]"
                style="font-variation-settings: 'FILL' 1;">recycling</span>
              <span>Économie circulaire &amp; Valorisation</span>
            </div>
          </div>
          <!-- Visual Showcase Card with Aerial Olive Terroir View (IMAGE_7) -->
          <div
            class="relative w-full rounded-2xl overflow-hidden shadow-[0_20px_45px_rgba(19,51,32,0.1)] bg-surface-container-low p-2 sm:p-3 border border-outline-variant/40">
            <div class="relative w-full h-[360px] sm:h-[440px] lg:h-[500px] rounded-xl overflow-hidden herovisual">
              <div class="hero-track" data-hero-track>
                <img alt="Vallée agricole et oliveraie ensoleillée en Tunisie"
                  class="hero-slide-img"
                  data-alt="Vallée agricole et oliveraie ensoleillée en Tunisie" decoding="async" fetchpriority="high"
                  id="photo" loading="eager" src="public/stitch/assets/images/hero-slide-1-valley.jpg" />
                <img alt="Irrigation raisonnée au lever du soleil en Tunisie"
                  class="hero-slide-img" decoding="async" loading="eager"
                  src="public/stitch/assets/images/hero-slide-2-irrigation.jpg" />
                <img alt="Économie circulaire, oliveraie et élevage en Tunisie"
                  class="hero-slide-img" decoding="async" loading="eager"
                  src="public/stitch/assets/images/hero-slide-3-circular.jpg" />
              </div>
              <!-- Subtle Mediterranean amber and forest gradient overlays -->
              <div class="absolute inset-0 bg-gradient-to-t from-primary/85 via-primary/25 to-transparent pointer-events-none"></div>
              <div
                class="absolute inset-0 bg-gradient-to-r from-primary/30 via-transparent to-primary/20 pointer-events-none">
              </div>
              <!-- Floating Agroecological Module Indicators -->
              <div
                class="absolute bottom-4 left-4 right-4 sm:bottom-6 sm:left-6 sm:right-6 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div
                  class="p-4 rounded-xl bg-surface/92 backdrop-blur-md shadow-md border border-white/60 flex items-center gap-3.5 text-left lift">
                  <div
                    class="w-11 h-11 rounded-lg bg-primary/10 flex items-center justify-center text-primary flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">landscape</span>
                  </div>
                  <div class="min-w-0">
                    <span class="block font-headline-sm text-[16px] text-primary leading-tight font-bold">Parcelles et
                      cultures</span>
                    <span class="block font-body-sm text-[12px] text-on-surface-variant truncate">Gestion des parcelles
                      &amp; cultures</span>
                  </div>
                </div>
                <div
                  class="p-4 rounded-xl bg-surface/92 backdrop-blur-md shadow-md border border-white/60 flex items-center gap-3.5 text-left lift">
                  <div
                    class="w-11 h-11 rounded-lg bg-secondary/10 flex items-center justify-center text-secondary flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]"
                      style="font-variation-settings: 'FILL' 1;">water_drop</span>
                  </div>
                  <div class="min-w-0">
                    <span class="block font-headline-sm text-[16px] text-secondary leading-tight font-bold">Gestion de
                      l'irrigation</span>
                    <span class="block font-body-sm text-[12px] text-on-surface-variant truncate">Plans, arrosages &amp;
                      eau</span>
                  </div>
                </div>
                <div
                  class="p-4 rounded-xl bg-surface/92 backdrop-blur-md shadow-md border border-white/60 flex items-center gap-3.5 text-left lift">
                  <div
                    class="w-11 h-11 rounded-lg bg-tertiary/15 flex items-center justify-center text-tertiary flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">compost</span>
                  </div>
                  <div class="min-w-0">
                    <span class="block font-headline-sm text-[16px] text-primary leading-tight font-bold">Valorisation
                      des résidus</span>
                    <span class="block font-body-sm text-[12px] text-on-surface-variant truncate">Annonces &amp;
                      échanges directs</span>
                  </div>
                </div>
              </div>
              <div aria-label="Changer le visuel de la présentation" class="switcher">
                <button aria-label="Vallée agricole et oliveraie ensoleillée" aria-pressed="true"
                  class="slidebtn is-active" data-slide="0" title="Vallée agricole et oliveraie ensoleillée"
                  type="button"></button>
                <button aria-label="Ferme méditerranéenne irriguée sous le soleil" aria-pressed="false"
                  class="slidebtn" data-slide="1" title="Ferme méditerranéenne irriguée sous le soleil"
                  type="button"></button>
                <button aria-label="Gestion des résidus agricoles à l’oliveraie" aria-pressed="false" class="slidebtn"
                  data-slide="2" title="Gestion des résidus agricoles à l’oliveraie" type="button"></button>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION 1: LES SIX MODULES AGRICOLES DE LA PLATEFORME (STRICT 6 MODULES, NO TECH/AI JARGON) -->
      <section class="w-full bg-surface-container-low py-14 lg:py-16 relative overflow-hidden" id="modules">
        <!-- Subtle background texture overlay from Tunisian farmland image -->
        <div class="absolute inset-0 opacity-[0.035] pointer-events-none mix-blend-multiply bg-cover bg-center"
          style="background-image: url(public/stitch/assets/images/parcelles.webp);"></div>
        <div class="max-w-7xl mx-auto px-gutter relative z-10">
          <!-- Section Header -->
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div class="max-w-2xl">
              <div
                class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-surface text-tertiary font-label-sm text-label-sm tracking-widest uppercase font-semibold mb-2.5 border border-outline-variant/30">
                Outils Exploitation
              </div>
              <h2 class="font-headline-lg text-[28px] sm:text-headline-lg text-primary tracking-tight mb-2">
                Une suite complète pour vos exploitations agricoles
              </h2>
              <p class="font-body-md text-body-md text-on-surface-variant">
                Chaque aspect de votre domaine réuni dans un cahier d’exploitation rigoureux et respectueux de nos sols
                méditerranéens.
              </p>
            </div>
            <div class="flex-shrink-0">
              <span
                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-surface text-on-surface-variant font-label-sm text-label-sm shadow-sm border border-outline-variant/30">
                <span class="material-symbols-outlined text-secondary text-[16px]">lock_clock</span>
                Accessible après connexion exploitant
              </span>
            </div>
          </div>
          <!-- 6 Core Modules Grid (Exact and Practical) -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Module 1: Parcelles et cultures -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Parcelles et cultures" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img alt="" loading="lazy"
                  src="public/stitch/assets/images/Panorama agricole sous les oliviers.png" /><span class="glow"></span>
              </div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-primary group-hover:bg-primary-container group-hover:text-on-primary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">map</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-primary font-medium">
                    Gestion des parcelles &amp; cultures
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Parcelles et cultures</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Gérez vos parcelles et vos cultures, consultez leurs informations, modifiez vos données, archivez vos
                  parcelles et cultures et visualisez vos statistiques agricoles.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Module parcellaire</span>
                <span
                  class="material-symbols-outlined text-primary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 2: Irrigation -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Irrigation" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Irrigation goutte-à-goutte dans un verger tunisien - Irrigation" loading="lazy"
                  src="public/stitch/assets/images/irrigation-agrigreen.jpg" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-secondary group-hover:bg-secondary group-hover:text-on-secondary transition-colors">
                    <span class="material-symbols-outlined text-[24px]"
                      style="font-variation-settings: 'FILL' 1;">water</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-secondary font-medium">
                    Gestion hydrique
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Irrigation</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Créez et gérez vos plans d'irrigation, enregistrez vos arrosages, consultez l'historique et analysez
                  votre consommation d'eau.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Plans, arrosages et
                  statistiques</span>
                <span
                  class="material-symbols-outlined text-secondary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 3: Valorisation des résidus agricoles -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Valorisation des résidus agricoles" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Marché agricole méditerranéen ensoleillé - Valorisation des résidus agricoles" loading="lazy"
                  src="public/stitch/assets/images/Marché agricole méditerranéen ensoleillé.png" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-tertiary group-hover:bg-tertiary group-hover:text-on-tertiary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">recycling</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-tertiary font-medium">
                    Économie circulaire
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Valorisation des résidus agricoles
                </h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">Publiez des annonces de
                  résidus agricoles, découvrez les annonces disponibles et gérez les demandes envoyées et reçues entre
                  agriculteurs.</p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Circuits de
                  valorisation</span>
                <span
                  class="material-symbols-outlined text-tertiary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 4: Conseils écologiques -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Conseils écologiques" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Conseils agricoles au cœur de l’oliveraie - Conseils écologiques" loading="lazy"
                  src="public/stitch/assets/images/conseils-ecologiques-agrigreen.jpg" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-secondary group-hover:bg-secondary group-hover:text-on-secondary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">menu_book</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-secondary font-medium">
                    Savoirs agronomiques
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Conseils écologiques</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Découvrez des articles et des conseils pratiques sur l'agriculture durable, la préservation des sols,
                  l'économie d'eau et la valorisation des ressources.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Articles et bonnes
                  pratiques</span>
                <span
                  class="material-symbols-outlined text-secondary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 5: Équipements agricoles -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Équipements agricoles" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Atelier agricole sous l’olivier - Équipements agricoles" loading="lazy"
                  src="public/stitch/assets/images/Atelier agricole sous l’olivier.png" /><span class="glow"></span>
              </div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-primary group-hover:bg-primary-container group-hover:text-on-primary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">precision_manufacturing</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-primary font-medium">
                    Maintenance &amp; Matériel
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Équipements agricoles</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Gérez vos équipements agricoles, suivez leur état, enregistrez les opérations de maintenance et
                  consultez leur historique d'entretien.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Gestion du parc
                  technique</span>
                <span
                  class="material-symbols-outlined text-primary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 6: Dépenses agricoles -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Dépenses agricoles" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Gestion des dépenses agricoles au champ - Dépenses agricoles" loading="lazy"
                  src="public/stitch/assets/images/Gestion des dépenses agricoles au champ.png" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-tertiary group-hover:bg-tertiary group-hover:text-on-tertiary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">payments</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-tertiary font-medium">
                    Gestion financière
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Dépenses agricoles</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">Enregistrez et
                  organisez vos dépenses agricoles, consultez les totaux mensuels, filtrez vos dépenses et visualisez
                  les statistiques par catégorie.</p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Dépenses et
                  statistiques</span>
                <span
                  class="material-symbols-outlined text-tertiary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION AUTONOME : PÔLE ÉLEVAGE & SANTÉ ANIMALE (SÉPARÉ DES 6 MODULES CULTURES) -->
      <section class="elv-home-section" id="elevage-preview" aria-label="Pôle Élevage et santé animale">
        <div class="max-w-7xl mx-auto px-gutter">
          <div class="elv-home-card reveal">
            <figure class="elv-home-media">
              <img src="public/stitch/assets/images/elevage-agrigreen.jpg" alt="Élevage et santé animale en Tunisie" loading="lazy" />
              <span class="elv-home-chip"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">pets</span> Pôle Élevage</span>
            </figure>
            <div class="elv-home-copy">
              <span class="elv-home-badge">Pôle Élevage · Espace Dédié</span>
              <h2 class="elv-home-title">Un espace complet dédié à votre élevage… <em>en parallèle de vos cultures.</em></h2>
              <p class="elv-home-lead">Suivez vos troupeaux et animaux, recevez vos rappels vétérinaires sur la cloche et enregistrez vos productions de lait, œufs, miel et naissances dans un espace clair et séparé.</p>
              <div class="elv-home-pills">
                <span>🐑 Cheptel &amp; troupeaux</span>
                <span>🩺 Carnet vétérinaire &amp; rappels</span>
                <span>🥛 Lait, œufs, miel &amp; naissances</span>
              </div>
              <div class="elv-home-actions">
                <a class="res-vault-btn-primary" href="<?= route('inscription') ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">pets</span>
                  <span>Découvrir l’espace élevage</span>
                  <span class="material-symbols-outlined text-[17px]" aria-hidden="true">arrow_forward</span>
                </a>
                <a class="res-vault-btn-ghost" href="<?= route('connexion') ?>">
                  <span>Déjà membre ? Entrer</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION SUSPENSE : AGRIGREEN STORE (ACCÈS MEMBRES UNIQUEMENT) -->
      <section class="btq-teaser-section" id="boutique-preview" aria-label="Aperçu de la Boutique agricole AgriGreen">
        <div class="max-w-7xl mx-auto px-gutter">
          <div class="btq-teaser-shell reveal">
            <div class="btq-teaser-top">
              <div class="btq-teaser-copy">
                <div class="btq-teaser-badges">
                  <span class="btq-teaser-eyebrow">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">lock</span>
                    <span>AgriGreen Store · Accès Membres</span>
                  </span>
                  <span class="btq-teaser-live">
                    <span class="btq-live-dot" aria-hidden="true"></span>
                    <span><?= $boutiqueCount > 0
                      ? ($boutiqueCount === 1 ? '1 offre active derrière le rideau' : $boutiqueCount . ' offres actives derrière le rideau')
                      : 'Offres directes publiées chaque semaine' ?></span>
                  </span>
                </div>
                <h2 class="btq-teaser-title">
                  Un marché agricole privé… <em>réservé à la communauté.</em>
                </h2>
                <p class="btq-teaser-lead">
                  Animaux d’élevage, tracteurs, récoltes locales, semences et équipements s’échangent en direct entre agriculteurs tunisiens — sans intermédiaires. Les photos complètes, prix membres et numéros directs se dévoilent dès que vous entrez.
                </p>
              </div>
              <div class="btq-teaser-cta-group">
                <a class="btq-teaser-unlock-btn" href="<?= route('inscription') ?>">
                  <span class="material-symbols-outlined text-[19px]" aria-hidden="true">lock_open</span>
                  <span>Déverrouiller la Boutique</span>
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </a>
                <a class="btq-teaser-login-btn" href="<?= route('connexion') ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                  <span>Déjà membre ? Entrer</span>
                </a>
              </div>
            </div>

            <div class="btq-teaser-grid">
              <?php foreach ($boutiqueTeasers as $t):
                $tType = (string) ($t['type'] ?? 'Autre agricole');
                $tLoc = (string) ($t['localisation'] ?? 'Tunisie');
                $tQty = isset($t['quantite']) && $t['quantite'] !== null ? (int) $t['quantite'] : null;
                $tUnit = (string) ($t['unite'] ?? 'unité(s)');
              ?>
                <a class="btq-mystery-card" href="<?= route('connexion') ?>">
                  <div class="btq-mystery-media">
                    <img src="<?= e($btqTeaserImg($tType)) ?>" alt="" loading="lazy" />
                    <span class="btq-mystery-cat"><?= e($tType) ?></span>
                    <div class="btq-mystery-veil">
                      <span class="btq-mystery-lock" aria-hidden="true">
                        <span class="material-symbols-outlined text-[20px]">lock</span>
                      </span>
                      <span class="btq-mystery-price-blur">••• DT · Prix caché</span>
                    </div>
                  </div>
                  <div class="btq-mystery-body">
                    <span class="btq-mystery-loc">📍 <?= e($tLoc) ?><?= $tQty !== null && $tQty > 0 ? ' · Stock limité' : '' ?></span>
                    <h3 class="btq-mystery-title"><?= e($btqTeaserHook($tType)) ?></h3>
                    <p class="btq-mystery-hint">Photos détaillées, quantité exacte<?= $tQty !== null && $tQty > 0 ? ' (' . e($tUnit) . ')' : '' ?> et contact direct du vendeur visibles après connexion.</p>
                    <div class="btq-mystery-foot">
                      <span>Découvrir l’offre</span>
                      <span class="material-symbols-outlined text-[17px]" aria-hidden="true">arrow_forward</span>
                    </div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>

            <div class="btq-teaser-perks">
              <span class="btq-teaser-perk"><span class="material-symbols-outlined" aria-hidden="true">verified_user</span> 100 % agricole &amp; modéré</span>
              <span class="btq-teaser-perk"><span class="material-symbols-outlined" aria-hidden="true">handshake</span> Achat &amp; vente directs sans commission</span>
              <span class="btq-teaser-perk"><span class="material-symbols-outlined" aria-hidden="true">notifications_active</span> Alertes instantanées dès qu’une commande arrive</span>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION 2: BOURSE DES RÉSIDUS — SPLIT ÉDITORIAL SAUGE & PILE DE LOTS SCELLÉS -->
      <?php
        $residuTeasers = array_slice($annoncesPubliees, 0, 3);
        $defaultResiduTeasers = [
          ['type' => 'Grignons d’olive', 'localisation' => 'Sfax', 'unite' => 'kg'],
          ['type' => 'Taille d’olivier', 'localisation' => 'Kairouan', 'unite' => 'kg'],
          ['type' => 'Paille & fourrage', 'localisation' => 'Béja', 'unite' => 'kg'],
        ];
        foreach ($defaultResiduTeasers as $defR) {
          if (count($residuTeasers) >= 3) break;
          $residuTeasers[] = $defR;
        }
        $residuHook = static function (string $t): string {
          $low = mb_strtolower($t, 'UTF-8');
          if (str_contains($low, 'grignon')) return 'Lot de grignons d’olive prêt pour compost ou énergie';
          if (str_contains($low, 'paille') || str_contains($low, 'fourrage')) return 'Stock de paille & biomasse en circuit court';
          if (str_contains($low, 'olivier') || str_contains($low, 'taille')) return 'Branches & tailles d’olivier à valoriser localement';
          return 'Gisement de résidus agricoles disponible entre fermes';
        };
      ?>
      <section class="res-vault-section" id="bourse" aria-label="Aperçu des résidus agricoles disponibles">
        <div class="max-w-7xl mx-auto px-gutter">
          <div class="res-vault-grid reveal">
            <!-- Colonne gauche : éditorial & indicateurs -->
            <div class="res-vault-copy">
              <div class="res-vault-kicker">
                <span class="res-vault-pill">
                  <span class="material-symbols-outlined text-[15px]" aria-hidden="true">recycling</span>
                  <span>Bourse des Résidus · Accès Membres</span>
                </span>
                <span class="res-vault-live">
                  <span class="btq-live-dot" aria-hidden="true"></span>
                  <span><?= $nbAnnonces > 0
                    ? ($nbAnnonces === 1 ? '1 gisement actif' : $nbAnnonces . ' gisements actifs')
                    : 'Mises à jour chaque semaine' ?></span>
                </span>
              </div>
              <h2 class="res-vault-title">
                Découvrez les résidus agricoles disponibles… <em>en circuit direct.</em>
              </h2>
              <p class="res-vault-lead">
                Grignons d’olive, tailles d’olivier, pailles et matières organiques circulent directement entre exploitations tunisiennes. Les tonnages exacts, lieux de collecte et coordonnées des producteurs restent scellés jusqu’à votre connexion.
              </p>
              <div class="res-vault-metrics">
                <div class="res-metric-tile">
                  <strong><?= $nbAnnonces > 0 ? $nbAnnonces : '3+' ?></strong>
                  <span>Lots agricoles scellés</span>
                </div>
                <div class="res-metric-tile">
                  <strong>0 %</strong>
                  <span>Commission d’échange</span>
                </div>
              </div>
              <div class="res-vault-actions">
                <a class="res-vault-btn-primary" href="<?= route('inscription') ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock_open</span>
                  <span>Déverrouiller les résidus</span>
                  <span class="material-symbols-outlined text-[17px]" aria-hidden="true">arrow_forward</span>
                </a>
                <a class="res-vault-btn-ghost" href="<?= route('connexion') ?>">
                  <span class="material-symbols-outlined text-[17px]" aria-hidden="true">login</span>
                  <span>Déjà membre ? Entrer</span>
                </a>
              </div>
            </div>

            <!-- Colonne droite : pile verticale de 3 lots scellés horizontaux -->
            <div class="res-sealed-stack">
              <div class="res-stack-header">
                <span>Flux en direct · Gisements récents</span>
                <span><span class="material-symbols-outlined text-[15px]" aria-hidden="true">lock</span> Tonnages &amp; contacts masqués</span>
              </div>
              <?php foreach ($residuTeasers as $rIdx => $res):
                $rType = (string) ($res['type'] ?? 'Résidu agricole');
                $rLoc = (string) ($res['localisation'] ?? 'Tunisie');
                $rUnit = (string) ($res['unite'] ?? 'kg');
                $rImg = $residuImages[$rIdx % count($residuImages)];
              ?>
                <a class="res-sealed-row" href="<?= route('connexion') ?>">
                  <div class="res-sealed-thumb">
                    <img src="<?= e($rImg) ?>" alt="" loading="lazy" />
                    <div class="res-sealed-seal" aria-hidden="true">
                      <span class="material-symbols-outlined">lock</span>
                    </div>
                  </div>
                  <div class="res-sealed-info">
                    <div class="res-sealed-meta">
                      <span class="res-sealed-type"><?= e($rType) ?></span>
                      <span class="res-sealed-loc">📍 <?= e($rLoc) ?></span>
                    </div>
                    <h3><?= e($residuHook($rType)) ?></h3>
                    <span class="res-sealed-redacted">
                      <span class="material-symbols-outlined text-[14px]" aria-hidden="true">visibility_off</span>
                      <span>••• <?= e($rUnit) ?> · Débloquer après connexion</span>
                    </span>
                  </div>
                  <span class="res-sealed-arrow" aria-hidden="true">
                    <span class="material-symbols-outlined text-[19px]">arrow_forward</span>
                  </span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION 3: CONSEILS ÉCOLOGIQUES — BIBLIOTHÈQUE & MAGAZINE AGROÉCOLOGIQUE -->
      <?php
        $guideTeasers = array_slice($articlesPublies, 0, 3);
        $defaultGuideTeasers = [
          [
            'categorie_nom' => 'Irrigation',
            'titre' => 'Optimiser l’irrigation goutte-à-goutte pour l’olivier en climat semi-aride',
            'contenu' => 'Réduisez jusqu’à 40 % votre consommation d’eau tout en stabilisant le rendement de vos oliviers grâce au pilotage par tranches horaires et à la couverture organique du pied…',
          ],
          [
            'categorie_nom' => 'Compostage',
            'titre' => 'Transformer les grignons d’olive et tailles en compost agricole fertile',
            'contenu' => 'Méthode complète de broyage, équilibre carbone/azote et maturation thermique pour enrichir durablement vos sols.',
          ],
          [
            'categorie_nom' => 'Sol',
            'titre' => 'Couvert végétal et non-labour : protéger la fertilité des sols méditerranéens',
            'contenu' => 'Préservez l’humidité estivale et la vie microbienne grâce aux couverts légumineux adaptés aux parcelles tunisiennes.',
          ],
        ];
        foreach ($defaultGuideTeasers as $defG) {
          if (count($guideTeasers) >= 3) break;
          $guideTeasers[] = $defG;
        }
        $leadGuide = $guideTeasers[0];
        $leadCat = (string) ($leadGuide['categorie_nom'] ?? $leadGuide['categorie'] ?? 'Agroécologie');
        $leadTitle = (string) ($leadGuide['titre'] ?? 'Guide agroécologique');
        $leadRaw = trim(preg_replace('/\s+/', ' ', (string) ($leadGuide['contenu'] ?? '')) ?? '');
        $leadExcerpt = $leadRaw !== ''
          ? (mb_strlen($leadRaw, 'UTF-8') > 175 ? mb_substr($leadRaw, 0, 172, 'UTF-8') . '…' : $leadRaw)
          : 'Étapes détaillées, dosages terrain et recommandations pratiques conçues pour les exploitations tunisiennes…';
        $leadImg = (isset($leadGuide['image_path']) ? ArticleImage::resolveExistingWebPath($leadGuide['image_path']) : null) ?? $conseilImages[0];
        $sideGuides = array_slice($guideTeasers, 1, 2);
      ?>
      <section class="guide-mag-section" id="guides" aria-label="Aperçu des conseils et bonnes pratiques agricoles">
        <div class="max-w-7xl mx-auto px-gutter">
          <div class="guide-mag-masthead reveal">
            <div class="guide-mag-ribbon">
              <span class="guide-mag-tag">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">auto_stories</span>
                <span>Bibliothèque Agroécologique · Membres</span>
              </span>
              <span class="guide-mag-count">
                <span class="btq-live-dot" aria-hidden="true"></span>
                <span><?= $nbArticles > 0
                  ? ($nbArticles === 1 ? '1 fiche vérifiée à débloquer' : $nbArticles . ' fiches vérifiées à débloquer')
                  : 'Nouveaux guides publiés régulièrement' ?></span>
              </span>
            </div>
            <h2 class="guide-mag-title">
              Conseils et bonnes pratiques agricoles… <em>adaptés à nos terroirs.</em>
            </h2>
            <p class="guide-mag-lead">
              Des cahiers techniques concrets sur l’eau, les sols vivants et le compostage — réservés aux membres AgriGreen. Entrez pour lire les guides complets.
            </p>
          </div>

          <div class="guide-mag-layout reveal">
            <!-- Grande fiche "À la Une" verrouillée -->
            <a class="guide-mag-feature" href="<?= route('connexion') ?>">
              <div class="guide-mag-cover">
                <img src="<?= e($leadImg) ?>" alt="" loading="lazy" />
                <span class="guide-mag-bookmark">
                  <span class="material-symbols-outlined text-[15px]" aria-hidden="true">lock</span>
                  <span>Guide complet · Membres</span>
                </span>
                <div class="guide-mag-issue">
                  <span class="guide-mag-issue-num">N° 01 · À LA UNE</span>
                  <span class="guide-mag-issue-cat"><?= e($leadCat) ?></span>
                </div>
              </div>
              <div class="guide-mag-feature-body">
                <h3><?= e($leadTitle) ?></h3>
                <p class="guide-mag-fade-excerpt"><?= e($leadExcerpt) ?></p>
                <div class="guide-mag-feature-foot">
                  <span>Connectez-vous pour lire la suite du guide</span>
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_forward</span>
                </div>
              </div>
            </a>

            <!-- Colonne droite : 2 chapitres indexés + Pass Bibliothèque -->
            <div class="guide-mag-side">
              <?php foreach ($sideGuides as $sIdx => $art):
                $gCat = (string) ($art['categorie_nom'] ?? $art['categorie'] ?? 'Agroécologie');
                $gTitle = (string) ($art['titre'] ?? 'Guide agroécologique');
                $gImg = (isset($art['image_path']) ? ArticleImage::resolveExistingWebPath($art['image_path']) : null) ?? $conseilImages[($sIdx + 1) % count($conseilImages)];
                $numStr = sprintf('%02d', $sIdx + 2);
              ?>
                <a class="guide-mag-chapter" href="<?= route('connexion') ?>">
                  <div class="guide-mag-ch-thumb">
                    <img src="<?= e($gImg) ?>" alt="" loading="lazy" />
                    <span class="guide-mag-ch-num" aria-hidden="true"><?= $numStr ?></span>
                  </div>
                  <div class="guide-mag-ch-body">
                    <span class="guide-mag-ch-cat"><?= e($gCat) ?></span>
                    <h3><?= e($gTitle) ?></h3>
                    <span class="guide-mag-ch-lock">
                      <span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span>
                      <span>Dévoiler le guide complet →</span>
                    </span>
                  </div>
                </a>
              <?php endforeach; ?>

              <div class="guide-mag-pass">
                <div class="guide-mag-pass-head">
                  <span class="material-symbols-outlined text-[28px]" style="color:#fde68a" aria-hidden="true">menu_book</span>
                  <div>
                    <strong>Ouvrir toute la bibliothèque</strong>
                    <small>Accès gratuit dès la création de votre compte</small>
                  </div>
                </div>
                <div class="guide-mag-pass-perks">
                  <span>💧 Économie d’eau</span>
                  <span>🌱 Sols vivants</span>
                  <span>♻️ Compostage</span>
                </div>
                <div class="guide-mag-pass-btns">
                  <a class="btq-teaser-unlock-btn" style="padding:10px 16px;font-size:13.5px" href="<?= route('inscription') ?>">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">lock_open</span>
                    <span>Déverrouiller les conseils</span>
                  </a>
                  <a class="btq-teaser-login-btn" style="padding:10px 14px;font-size:13px" href="<?= route('connexion') ?>">
                    <span>Entrer</span>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION SUSPENSE : FORUM D'ENTRAIDE AGRICOLE (BULLES Q&A VERROUILLÉES) -->
      <?php
        $forumCount = (int) ($context['data']['forum_count'] ?? 0);
        $forumTeasers = $context['data']['forum_teasers'] ?? [];
        $defaultForumTeasers = [
          [
            'categorie' => 'Élevage & Santé animale',
            'titre' => 'Symptômes de langue bleue (Bluetongue) sur mes brebis : quelles mesures d’urgence ?',
            'nb_reponses' => 4,
          ],
          [
            'categorie' => 'Maladies & Traitements',
            'titre' => 'Meilleur moment et dosage de bouillie bordelaise contre l’œil de paon sur olivier ?',
            'nb_reponses' => 6,
          ],
          [
            'categorie' => 'Irrigation & Eau',
            'titre' => 'Comment éviter le colmatage calcaire des goutteurs sur eau de forage salée ?',
            'nb_reponses' => 3,
          ],
        ];
        foreach ($defaultForumTeasers as $df) {
          if (count($forumTeasers) >= 3) break;
          $forumTeasers[] = $df;
        }
      ?>
      <section class="frm-home-section" id="forum-preview" aria-label="Aperçu du Forum d'entraide agricole">
        <div class="max-w-7xl mx-auto px-gutter">
          <div class="frm-home-head reveal">
            <div class="frm-home-copy">
              <div class="frm-home-kicker">
                <span class="frm-home-pill">
                  <span class="material-symbols-outlined text-[15px]" aria-hidden="true">forum</span>
                  <span>Forum d’Entraide · Accès Membres</span>
                </span>
                <span class="frm-home-live">
                  <span class="btq-live-dot" aria-hidden="true"></span>
                  <span><?= $forumCount > 0
                    ? ($forumCount === 1 ? '1 discussion agricole en cours' : $forumCount . ' discussions agricoles en cours')
                    : 'Questions & réponses d’agriculteurs modérées 100 % agriculture' ?></span>
                </span>
              </div>
              <h2 class="frm-home-title">
                Un problème au champ ou à l’étable ? <em>La communauté vous répond.</em>
              </h2>
              <p class="frm-home-lead">
                Posez vos questions sur les maladies animales, la protection des cultures, l’irrigation ou le matériel. Les réponses détaillées et retours d’expérience des agriculteurs se débloquent dès votre connexion.
              </p>
            </div>
            <div class="res-vault-actions">
              <a class="res-vault-btn-primary" href="<?= route('inscription') ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">forum</span>
                <span>Rejoindre le Forum</span>
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">arrow_forward</span>
              </a>
              <a class="res-vault-btn-ghost" href="<?= route('connexion') ?>">
                <span>Déjà membre ? Entrer</span>
              </a>
            </div>
          </div>

          <div class="frm-home-grid reveal">
            <?php foreach ($forumTeasers as $ft):
              $fCat = (string) ($ft['categorie'] ?? 'Conseils généraux');
              $fTitle = (string) ($ft['titre'] ?? 'Question agricole');
              $fRep = max(1, (int) ($ft['nb_reponses'] ?? 2));
            ?>
              <a class="frm-home-bubble" href="<?= route('connexion') ?>">
                <div class="frm-home-b-top">
                  <span class="frm-home-cat"><?= e($fCat) ?></span>
                  <span class="material-symbols-outlined text-[18px]" style="color:#b5892a" aria-hidden="true">lock</span>
                </div>
                <h3 class="frm-home-q">« <?= e($fTitle) ?> »</h3>
                <div class="frm-home-locked-reply">
                  <span class="frm-home-blur-lines">Dans notre exploitation nous avons appliqué le protocole préventif dès les premiers signes et les résultats ont été rapides…</span>
                  <span class="frm-home-lock-pill">🔒 <?= $fRep ?> réponse(s) d’agriculteurs · Masquées</span>
                </div>
                <div class="frm-home-b-foot">
                  <span>Lire les réponses &amp; participer</span>
                  <span class="material-symbols-outlined text-[17px]" aria-hidden="true">arrow_forward</span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
      <!-- SECTION 4: POURQUOI PILOTER VOTRE DOMAINE AVEC AGRIGREEN ? (ATMOSPHERIC BACKGROUND ACCENTS) -->
      <section class="w-full bg-surface py-14 lg:py-16 relative overflow-hidden immersive"
        id="apropos">
        <div class="max-w-7xl mx-auto px-gutter relative z-10">
          <div class="text-center max-w-3xl mx-auto mb-12">
            <span
              class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-surface-container text-tertiary font-label-sm text-label-sm uppercase tracking-widest font-semibold mb-2.5 border border-outline-variant/30">
              Valeur Ajoutée Terroirs
            </span>
            <h2 class="font-headline-lg text-[28px] sm:text-headline-lg text-primary tracking-tight mb-3">
              Pourquoi piloter votre domaine avec AgriGreen ?
            </h2>
            <p class="font-body-lg text-[16px] sm:text-body-lg text-on-surface-variant">
              AgriGreen accompagne les agriculteurs tunisiens dans la gestion quotidienne de leurs activités grâce à des
              outils simples, accessibles et organisés autour de six modules complémentaires.
            </p>
          </div>
          <!-- Atmospheric Panorama Preview Panel (IMAGE_9: Tunisian orchards & basin) -->
          <div
            class="relative w-full rounded-2xl overflow-hidden mb-10 shadow-sm border border-outline-variant/30 h-44 sm:h-56">
            <img alt="Paysage agricole tunisien ensoleillé" class="w-full h-full object-cover"
              data-alt="Paysage agricole tunisien ensoleillé" decoding="async" loading="lazy"
              src="public/stitch/assets/images/Paysage agricole tunisien ensoleillé.png" />
            <div
              class="absolute inset-0 bg-gradient-to-r from-primary/85 via-primary/60 to-transparent flex items-center">
              <div class="px-6 sm:px-10 max-w-xl text-left">
                <span
                  class="inline-block font-label-sm text-secondary-fixed text-[11px] uppercase tracking-wider font-bold mb-1">
                  Enracinement Tunisien
                </span>
                <p class="font-headline-sm text-white text-[18px] sm:text-[22px] font-semibold leading-snug">
                  Une plateforme conçue pour accompagner les exploitations agricoles à travers toute la Tunisie.
                </p>
              </div>
            </div>
          </div>
          <!-- 4 Key Pillar Cards -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Carte agricole et climatique de Tunisie" class="w-full h-full object-cover" loading="lazy"
                    src="public/stitch/assets/images/Carte agricole et climatique de Tunisie.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Spécificité tunisienne</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Une plateforme en français pensée pour les besoins des agriculteurs tunisiens et l'organisation de
                  leurs activités agricoles.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-secondary"></span>
                <span class="font-label-sm text-[10px] text-secondary uppercase font-bold tracking-wider">Pensé pour la
                  Tunisie</span>
              </div>
            </div>
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Emblème circulaire de gestion de l’eau" class="w-full h-full object-cover" loading="lazy"
                    src="public/stitch/assets/images/Emblème circulaire de gestion de l’eau.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Maîtrise de l’eau</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Planifiez vos irrigations, enregistrez vos arrosages et consultez les historiques et statistiques de
                  consommation d'eau.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-secondary"></span>
                <span class="font-label-sm text-[10px] text-secondary uppercase font-bold tracking-wider">Ressource
                  vitale</span>
              </div>
            </div>
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Recyclage circulaire des résidus agricoles" class="w-full h-full object-cover"
                    loading="lazy" src="public/stitch/assets/images/Recyclage circulaire des résidus agricoles.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Valorisation locale</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Publiez vos annonces de résidus agricoles, consultez les offres disponibles et gérez les demandes
                  d'échange entre agriculteurs.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-tertiary"></span>
                <span class="font-label-sm text-[10px] text-tertiary uppercase font-bold tracking-wider">Économie
                  circulaire</span>
              </div>
            </div>
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Gestion financière agricole en 3D" class="w-full h-full object-cover" loading="lazy"
                    src="public/stitch/assets/images/Gestion financière agricole en 3D.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Clarté comptable</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Centralisez vos dépenses agricoles, suivez les montants par catégorie et consultez vos totaux mensuels
                  et statistiques.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-primary"></span>
                <span class="font-label-sm text-[10px] text-primary uppercase font-bold tracking-wider">Gestion
                  saine</span>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION 5: BANNIÈRE D'APPEL À L'ACTION (CTA REGISTRATION - NO HUMANS, BOTANICAL TEXTURE) -->
      <section class="w-full bg-surface pb-16 lg:pb-20 signupbox" id="rejoindre">
        <div class="max-w-7xl mx-auto px-gutter">
          <div
            class="relative w-full rounded-3xl bg-primary-container p-8 sm:p-12 lg:p-16 overflow-hidden shadow-xl text-center text-on-primary border border-primary-container/80">
            <!-- Ambient botanical glow overlays -->
            <div class="absolute -top-32 -left-32 w-80 h-80 rounded-full bg-secondary/20 blur-3xl pointer-events-none">
            </div>
            <div
              class="absolute -bottom-32 -right-32 w-80 h-80 rounded-full bg-tertiary/20 blur-3xl pointer-events-none">
            </div>
            <div
              class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(111,251,190,0.08)_0%,_transparent_70%)] pointer-events-none">
            </div>
            <div class="relative z-10 max-w-3xl mx-auto flex flex-col items-center">
              <!-- Subtle Emblem watermark in the CTA -->
              <div class="w-14 h-14 mb-4 opacity-90 transition-transform hover:scale-105">
                <img alt="Emblème circulaire éco-agricole tunisien"
                  class="w-full h-full object-contain filter drop-shadow" decoding="async" loading="lazy"
                  src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" />
              </div>
              <div
                class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-surface/10 text-on-primary font-label-sm text-label-sm uppercase tracking-wider mb-4 border border-white/10">
                <span class="w-1.5 h-1.5 rounded-full bg-secondary-fixed"></span>
                Un espace personnel pour chaque agriculteur
              </div>
              <h2
                class="font-headline-lg text-[26px] sm:text-[36px] lg:text-[42px] lg:leading-tight font-medium tracking-tight mb-4">
                Rejoignez la nouvelle ère de l’agriculture tunisienne durable
              </h2>
              <p
                class="font-body-lg text-[15px] sm:text-body-lg text-on-primary-container max-w-2xl mb-8 leading-relaxed">
                Créez votre compte agriculteur pour accéder à votre espace personnel et aux six modules AgriGreen. Les
                visiteurs peuvent consulter librement les annonces agricoles et les conseils écologiques sans créer de
                compte.
              </p>
              <div class="flex flex-col sm:flex-row items-center justify-center gap-4 w-full max-w-lg">
                <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-5 py-2.5 rounded-lg bg-secondary hover:bg-primary-container text-on-primary font-label-md text-label-md shadow-[0_3px_10px_rgba(0,108,73,0.18)] hover:shadow-[0_5px_16px_rgba(0,108,73,0.25)] transition-all font-semibold"
                  data-path="inscription" href="<?= route('inscription') ?>">
                  <span class="material-symbols-outlined text-[20px]">person_add</span>
                  <span>Créer un compte exploitant</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
                <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-3.5 py-2 rounded-lg text-on-primary hover:text-secondary-fixed hover:bg-surface/10 font-label-md text-label-md transition-colors"
                  data-path="connexion" href="<?= route('connexion') ?>">
                  <span class="material-symbols-outlined text-[20px]">login</span>
                  <span>Accéder à l’espace membre</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
