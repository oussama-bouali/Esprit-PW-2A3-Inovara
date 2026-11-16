<section class="hero" data-hero="admin">
  <div class="eyebrow">Administration › Vue d’ensemble</div>
  <h1>Back Office — AgriGreen</h1>
  <p>Supervision globale : modération des annonces de résidus, gestion des articles de sensibilisation et contrôle des catégories de dépenses.</p>
</section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">♻</div><div><strong>3</strong><span>Annonces — démo</span></div></div>
  <div class="kpi"><div class="kpi-icon">✿</div><div><strong>3</strong><span>Articles publiés</span></div></div>
  <div class="kpi"><div class="kpi-icon">◉</div><div><strong>4</strong><span>Catégories</span></div></div>
  <div class="kpi"><div class="kpi-icon">⚠</div><div><strong>1</strong><span>En attente modération</span></div></div>
</div>

<div class="three-grid">
  <a class="mini-item" href="<?=route('admin-annonces')?>">
    <div class="card-thumb-wrap"><img class="card-thumb" src="public/img/09_residus_agricoles.png" alt="Modération des annonces"></div>
    <span class="mini-icon">♻</span>
    <h3>Modération des annonces</h3>
    <p>Examiner, valider, masquer ou rétablir les annonces de résidus agricoles publiées par les exploitants.</p>
    <span class="fine" style="display:block;margin-top:12px;color:#1a8c43;font-weight:800">Accéder à la modération →</span>
  </a>
  <a class="mini-item" href="<?=route('admin-articles')?>">
    <div class="card-thumb-wrap"><img class="card-thumb" src="public/img/10_conseils_ecologiques.png" alt="Articles écologiques"></div>
    <span class="mini-icon">✿</span>
    <h3>Articles écologiques</h3>
    <p>Créer, éditer, publier ou archiver des fiches pratiques d'agro-écologie et d'irrigation raisonnée.</p>
    <span class="fine" style="display:block;margin-top:12px;color:#1a8c43;font-weight:800">Gérer les articles →</span>
  </a>
  <a class="mini-item" href="<?=route('admin-categories')?>">
    <div class="card-thumb-wrap"><img class="card-thumb" src="public/img/07_monnaie.png" alt="Catégories de dépenses"></div>
    <span class="mini-icon">◉</span>
    <h3>Catégories de dépenses</h3>
    <p>Configurer et mettre à jour la nomenclature comptable mise à disposition des exploitants.</p>
    <span class="fine" style="display:block;margin-top:12px;color:#1a8c43;font-weight:800">Gérer les catégories →</span>
  </a>
</div>

<div class="notice" style="margin-top:24px;display:flex;align-items:center;gap:12px">
  <span style="font-size:22px">🔒</span>
  <div>
    <strong>Espace d'administration sécurisé</strong>
    <p class="fine" style="margin:2px 0 0">Les données agricoles privées des exploitants ne sont pas accessibles dans cette interface de démonstration.</p>
  </div>
</div>
