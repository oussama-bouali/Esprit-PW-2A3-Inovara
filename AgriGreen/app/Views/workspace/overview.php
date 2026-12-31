<section class="overview-hero" aria-labelledby="overview-title">
  <div class="overview-copy">
    <p class="space-kicker"><span></span><?= e($spaceName) ?></p>
    <h1 id="overview-title"><?= e($heading) ?> <em><?= e($accent) ?></em></h1>
    <p><?= e($intro) ?></p>
    <a class="space-cta" href="<?= route($actionRoute) ?>"><?= e($actionLabel) ?>
      <svg aria-hidden="true"><use href="public/stitch/assets/icons.svg#arrow-right"></use></svg>
    </a>
  </div>
  <figure class="overview-image"><img src="public/stitch/assets/images/<?= e($photo) ?>" alt="<?= e($photoAlt) ?>"></figure>
</section>
<dl class="space-metrics">
<?php foreach ($metrics as $label => $value): ?>
  <div><dt><?= e($label) ?></dt><dd><?= e((string)$value) ?></dd></div>
<?php endforeach; ?>
</dl>
<?php $wEn = function_exists('currentLang') && currentLang() === 'en'; ?>
<section class="ag-weather-card" data-tn-weather aria-label="<?= $wEn ? 'Live Tunisia farm weather' : 'Météo agricole Tunisie en direct' ?>">
  <div>
    <div class="ag-weather-loc-row">
      <label for="ag-tn-gov-select" class="sr-only"><?= $wEn ? 'Governorate' : 'Gouvernorat' ?></label>
      <select id="ag-tn-gov-select" data-tn-gov data-native-select aria-label="<?= $wEn ? 'Select Tunisian governorate' : 'Choisir un gouvernorat tunisien' ?>">
        <option value="tunis">Tunis</option>
        <option value="nabeul">Nabeul</option>
        <option value="bizerte">Bizerte</option>
        <option value="beja">Béja</option>
        <option value="jendouba">Jendouba</option>
        <option value="siliana">Siliana</option>
        <option value="sousse">Sousse</option>
        <option value="monastir">Monastir</option>
        <option value="mahdia">Mahdia</option>
        <option value="kairouan">Kairouan</option>
        <option value="kasserine">Kasserine</option>
        <option value="sfax">Sfax</option>
        <option value="gafsa">Gafsa</option>
        <option value="gabes">Gabès</option>
        <option value="tozeur">Tozeur</option>
        <option value="medenine">Médenine</option>
      </select>
      <span style="font-size:11.5px;font-weight:700;color:#059669">● <?= $wEn ? 'Live Weather' : 'Météo en direct' ?></span>
    </div>
    <div class="ag-weather-main">
      <span class="ag-weather-ico" data-tn-ico aria-hidden="true">🌤️</span>
      <div>
        <div class="ag-weather-temp" data-tn-temp>--°C</div>
        <div class="ag-weather-cond" data-tn-cond><?= $wEn ? 'Loading forecast…' : 'Chargement météo…' ?></div>
      </div>
    </div>
    <div class="ag-weather-stats" style="margin-top:8px">
      <span>💧 <?= $wEn ? 'Humidity' : 'Humidité' ?>: <strong data-tn-hum>--%</strong></span>
      <span>💨 <?= $wEn ? 'Wind' : 'Vent' ?>: <strong data-tn-wind>-- km/h</strong></span>
      <span>🌧️ <?= $wEn ? 'Rain' : 'Pluie' ?>: <strong data-tn-rain>--%</strong></span>
    </div>
  </div>
  <div class="ag-weather-days" data-tn-days></div>
  <div class="ag-weather-tip">
    <strong><?= $wEn ? 'Agronomic tip' : 'Conseil agronomique' ?></strong>
    <span data-tn-tip><?= $wEn ? 'Fetching local field conditions…' : 'Analyse des conditions locales en cours…' ?></span>
  </div>
</section>
<?php if (!empty($storeSpotlight)): ?>
<section class="store-spotlight" aria-labelledby="store-spotlight-title">
  <div class="store-spotlight-copy">
    <span class="store-spotlight-badge"><span></span>AgriGreen Store · Espace Marketplace Indépendant</span>
    <h2 id="store-spotlight-title">Boutique agricole AgriGreen</h2>
    <p>Un espace dédié et indépendant de vos modules de gestion pour acheter, vendre et échanger directement avec la communauté agricole tunisienne.</p>
    <div class="store-spotlight-tags" aria-hidden="true">
      <span>Animaux &amp; Élevage</span>
      <span>Véhicules &amp; Matériel</span>
      <span>Cultures &amp; Récoltes</span>
      <span>Semences &amp; Équipements</span>
    </div>
    <a class="store-spotlight-cta" href="<?= route('boutique') ?>">
      <span>Accéder à la Boutique</span>
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
    </a>
  </div>
  <figure class="store-spotlight-media">
    <img src="public/stitch/assets/images/boutique-agrigreen.jpg" alt="AgriGreen Store — Achetez, Vendez, Échangez" loading="lazy">
  </figure>
</section>
<?php endif; ?>
<section class="space-tools" aria-labelledby="tools-title">
  <h2 id="tools-title"><?= e($toolsTitle) ?></h2>
  <div class="tools-grid">
  <?php foreach ($cards as [$key, $name, $description, $image]): ?>
    <a class="tool-tile" href="<?= route($key) ?>">
      <img src="public/stitch/assets/images/<?= e($image) ?>" alt="" loading="lazy">
      <div class="tool-title"><h3><?= e($name) ?></h3><svg aria-hidden="true"><use href="public/stitch/assets/icons.svg#arrow-up-right"></use></svg></div>
      <p><?= e($description) ?></p>
    </a>
  <?php endforeach; ?>
  </div>
</section>
<?php if (!empty($livestockSpotlight)): ?>
<section class="livestock-spotlight" aria-labelledby="livestock-spotlight-title">
  <figure class="livestock-spotlight-media">
    <img src="public/stitch/assets/images/elevage-agrigreen.jpg" alt="Élevage & santé animale — AgriGreen" loading="lazy">
  </figure>
  <div class="livestock-spotlight-copy">
    <span class="livestock-spotlight-badge"><span></span>Pôle Élevage · Espace Indépendant</span>
    <h2 id="livestock-spotlight-title">Élevage &amp; santé animale</h2>
    <p>Un espace dédié et séparé de vos cultures pour gérer simplement votre cheptel, vos soins vétérinaires, vos rappels de vaccination et vos productions (lait, œufs, miel, naissances).</p>
    <div class="livestock-spotlight-tags">
      <span><?= (int) ($livestockSpotlight['heads'] ?? 0) ?> tête(s) suivie(s)</span>
      <span><?= (int) ($livestockSpotlight['lots'] ?? 0) ?> lot(s)</span>
      <span><?= (int) ($livestockSpotlight['vet'] ?? 0) ?> soin(s) vétérinaire(s)</span>
    </div>
    <a class="livestock-spotlight-cta" href="<?= route('elevage') ?>">
      <span>Accéder à mon élevage</span>
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
    </a>
  </div>
</section>
<?php endif; ?>
<?php if (!empty($forumSpotlight)): ?>
<section class="forum-spotlight" aria-labelledby="forum-spotlight-title">
  <div class="forum-spotlight-top">
    <div class="forum-spotlight-copy">
      <span class="forum-spotlight-badge"><span></span>Communauté AgriGreen · Entraide &amp; Conseils</span>
      <h2 id="forum-spotlight-title">Forum d’entraide agricole</h2>
      <p>Besoin d'un avis sur une maladie animale ou végétale, un réglage d'irrigation ou un traitement ? Posez votre question et échangez directement avec d'autres agriculteurs tunisiens.</p>
    </div>
    <div class="forum-spotlight-actions">
      <a class="forum-spotlight-btn" href="<?= route('forum') ?>#poser-question">
        <span>+ Poser une question</span>
      </a>
      <a class="forum-spotlight-ghost" href="<?= route('forum') ?>">
        <span>Ouvrir le Forum (<?= (int) ($forumSpotlight['topics'] ?? 0) ?>)</span>
      </a>
    </div>
  </div>
  <div class="forum-spotlight-stats">
    <span>💬 <strong><?= (int) ($forumSpotlight['topics'] ?? 0) ?></strong> question(s)</span>
    <span>🤝 <strong><?= (int) ($forumSpotlight['replies'] ?? 0) ?></strong> réponse(s) partagée(s)</span>
    <span>✓ <strong><?= (int) ($forumSpotlight['resolved'] ?? 0) ?></strong> résolue(s)</span>
  </div>
  <?php if (!empty($forumSpotlight['recent'])): ?>
    <div class="forum-spotlight-bubbles">
      <?php foreach ($forumSpotlight['recent'] as $ft): ?>
        <a class="forum-bubble-link" href="<?= route('forum') ?>#sujet-<?= (int) $ft['id'] ?>">
          <span class="forum-bubble-cat"><?= e((string) $ft['categorie']) ?></span>
          <strong><?= e((string) $ft['titre']) ?></strong>
          <small>👤 <?= e((string) $ft['auteur']) ?> · 💬 <?= (int) $ft['nb_reponses'] ?> réponse(s)</small>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php if (!empty($mapSpotlight)): ?>
<section class="store-spotlight map-spotlight" aria-labelledby="map-spotlight-title">
  <div class="store-spotlight-copy">
    <span class="store-spotlight-badge"><span></span>AgriMap · Carte GPS &amp; Services Agricoles en Tunisie</span>
    <h2 id="map-spotlight-title">Carte des services agricoles &amp; itinéraires GPS</h2>
    <p>Un espace cartographique indépendant pour trouver autour de votre ferme où acheter matériel, médicaments vétérinaires, semences, irrigation solaire, aliments de bétail ou contacter votre CRDA — avec itinéraire routier GPS en un clic.</p>
    <div class="store-spotlight-tags" aria-hidden="true">
      <span>🚜 Matériel &amp; Pièces</span>
      <span>💊 Vétérinaires &amp; Vaccins</span>
      <span>🌱 Semences &amp; Engrais</span>
      <span>💧 Irrigation Solaire</span>
      <span>🏛️ CRDA &amp; Marchés</span>
    </div>
    <div class="store-spotlight-actions" style="display:flex;flex-wrap:wrap;gap:10px">
      <a class="store-spotlight-cta" href="<?= route('carte') ?>">
        <span>Ouvrir la carte GPS</span>
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
      </a>
      <a class="store-spotlight-cta" href="<?= e(route('carte') . '#farm-time-machine') ?>" style="background:linear-gradient(135deg,#064e3b,#0ea5e9)">
        <span>🎬 <?= $wEn ? 'Farm Time Machine · Season replay' : 'Farm Time Machine · Replay de saison' ?></span>
      </a>
    </div>
  </div>
  <figure class="store-spotlight-media map-spotlight-media intel-spotlight-media">
    <a class="spot-media-link" href="<?= route('carte') ?>" aria-label="<?= $wEn ? 'Open Agri-Services Map & GPS' : 'Ouvrir la carte des services agricoles et GPS' ?>">
      <img src="<?= e(asset('public/stitch/assets/images/agrimap-agrigreen.gif')) ?>" alt="AgriMap — Carte GPS des services agricoles en Tunisie" loading="eager">
      <div class="map-spot-overlay" aria-hidden="true">
        <svg class="map-spot-route" viewBox="0 0 320 200" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M46 156 C92 146 112 96 164 102 C214 108 232 62 276 48" stroke="#34d399" stroke-width="10" stroke-linecap="round" opacity="0.28"/>
          <path class="map-spot-dash" d="M46 156 C92 146 112 96 164 102 C214 108 232 62 276 48" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="8 7"/>
          <circle cx="46" cy="156" r="11" fill="#0284c7" stroke="#ffffff" stroke-width="3"/>
          <circle cx="276" cy="48" r="12" fill="#10b981" stroke="#ffffff" stroke-width="3"/>
        </svg>
        <span class="map-spot-chip map-spot-chip--top">🧭 <?= $wEn ? 'Live GPS Route · 12 min' : 'Itinéraire GPS · 12 min' ?></span>
        <span class="map-spot-chip map-spot-chip--bot">📍 <?= $wEn ? '50+ Services across Tunisia' : '50+ Points partout en Tunisie' ?></span>
      </div>
    </a>
  </figure>
</section>
<?php endif; ?>
<?php if (!empty($intelSpotlight)): ?>
<section class="store-spotlight map-spotlight" aria-labelledby="intel-spotlight-title">
  <div class="store-spotlight-copy">
    <span class="store-spotlight-badge"><span></span>AgriGreen AI · <?= $wEn ? 'Predictive Analytics & Computer Vision Lab' : 'Intelligence Prédictive & Vision IA' ?></span>
    <h2 id="intel-spotlight-title"><?= $wEn ? 'Agronomic Intelligence & Leaf Vision Lab' : 'Intelligence agronomique & Diagnostic foliaire IA' ?></h2>
    <p><?= $wEn
      ? 'Calculate FAO-56 Penman-Monteith water needs, forecast farm expenses with OLS linear regression, detect spending anomalies (Z-score), compute your IPCC CO₂ offset, and scan leaf photos for plant diseases in real time.'
      : 'Simulez vos besoins hydriques FAO-56 (ET₀ → ETc), prévoyez vos dépenses par régression linéaire OLS, détectez les anomalies budgétaires (Z-score), calculez votre bilan carbone CO₂ et diagnostiquez les maladies foliaires par vision IA.' ?></p>
    <div class="store-spotlight-tags" aria-hidden="true">
      <span>🧠 <?= $wEn ? '5-Axis Sustainability Radar' : 'Radar Durabilité 5 Axes' ?></span>
      <span>💧 <?= $wEn ? 'FAO-56 Climate Simulator' : 'Simulateur Hydrique FAO-56' ?></span>
      <span>📈 <?= $wEn ? 'OLS Forecast & Z-Score' : 'Prévision OLS & Z-Score' ?></span>
      <span>🔬 <?= $wEn ? 'HSV Leaf Disease Scanner' : 'Vision Foliaire HSV' ?></span>
      <span>🌍 <?= $wEn ? 'Carbon Offset CO₂e' : 'Bilan Carbone CO₂e' ?></span>
    </div>
    <a class="store-spotlight-cta" href="<?= route('intelligence') ?>">
      <span><?= $wEn ? 'Open AI & Vision Lab' : 'Ouvrir le Labo IA & Vision' ?></span>
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
    </a>
  </div>
  <figure class="store-spotlight-media map-spotlight-media intel-spotlight-media intel-lab-card-media">
    <a class="spot-media-link" href="<?= route('intelligence') ?>" aria-label="<?= $wEn ? 'Open Agronomic Intelligence & Leaf Vision Lab' : 'Ouvrir le Labo Intelligence Agronomique et Vision IA' ?>">
      <img src="<?= e(asset('public/stitch/assets/images/intelligence-lab-agrigreen.gif')) ?>" alt="AgriGreen AI — Agronomic Intelligence & Leaf Vision Lab" loading="eager">
      <div class="map-spot-overlay" aria-hidden="true">
        <span class="intel-scan-beam"></span>
        <span class="map-spot-chip map-spot-chip--top intel-live-chip"><i></i>🧠 FAO-56 · OLS · Z-Score · HSV</span>
        <span class="map-spot-chip map-spot-chip--bot">🔬 <?= $wEn ? 'Real-Time Leaf Vision Scanner' : 'Scanner Foliaire en Temps Réel' ?></span>
      </div>
    </a>
  </figure>
</section>
<?php endif; ?>
