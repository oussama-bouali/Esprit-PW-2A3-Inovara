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
