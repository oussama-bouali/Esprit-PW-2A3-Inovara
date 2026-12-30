<?php
/** Front Office — Boutique Agricole : acheter, vendre, filtrer (type, prix, lieu) avec charte obligatoire. */
$d = $context['data'];
$products = $d['products'] ?? [];
$myProducts = $d['my_products'] ?? [];
$ordersSent = $d['orders_sent'] ?? [];
$ordersReceived = $d['orders_received'] ?? [];
$kpis = $d['kpis'] ?? [];
$myKpis = $d['my_kpis'] ?? [];
$filters = $d['filters'] ?? ['q' => '', 'type' => '', 'localisation' => '', 'prix_min' => '', 'prix_max' => '', 'sort' => 'newest'];
$types = $d['types'] ?? BoutiqueModel::TYPES;
$userId = (int) ($d['user_id'] ?? 0);
$prefillAnimal = $d['prefill_animal'] ?? null;
$pfNom = $prefillAnimal ? trim($prefillAnimal['nom'] . (!empty($prefillAnimal['race']) ? ' (' . $prefillAnimal['race'] . ')' : '')) : '';
$pfType = $prefillAnimal ? 'Animal / Élevage' : '';
$pfQty = $prefillAnimal ? (string) max(1, (int) ($prefillAnimal['effectif'] ?? 1)) : '';
$pfLoc = $prefillAnimal ? (string) ($prefillAnimal['parcelle_localisation'] ?? '') : '';
$pfDesc = $prefillAnimal ? trim((string) ($prefillAnimal['espece'] ?? '') . ' · État sanitaire : ' . (string) ($prefillAnimal['etat_sante'] ?? 'Sain')) : '';
$csrf = $context['csrf'] ?? '';
$money = static fn(float $v): string => number_format($v, 2, ',', ' ') . ' DT';
$fallbackByType = static fn(string $t): string => match ($t) {
    'Véhicule & Matériel' => 'public/stitch/assets/images/Atelier agricole sous l’olivier.png',
    'Irrigation & Eau' => 'public/stitch/assets/images/irrigation-agrigreen.jpg',
    'Engrais & Compost' => 'public/stitch/assets/images/Gestion des résidus agricoles à l’oliveraie.png',
    'Culture & Récolte', 'Semences & Plants' => 'public/stitch/assets/images/Paysage agricole tunisien ensoleillé.png',
    default => 'public/stitch/assets/images/boutique-agrigreen.jpg',
};
$hasFilters = ($filters['q'] !== '' || $filters['type'] !== '' || $filters['localisation'] !== '' || $filters['prix_min'] !== '' || $filters['prix_max'] !== '' || $filters['sort'] !== 'newest');
$pendingReceived = array_values(array_filter(
    $ordersReceived,
    static fn(array $o): bool => ($o['statut'] ?? '') === 'En attente'
));
$processedReceived = array_values(array_filter(
    $ordersReceived,
    static fn(array $o): bool => ($o['statut'] ?? '') !== 'En attente'
));
?>
<div class="btq-page">
  <section class="hero" data-hero="boutique">
    <div class="eyebrow">Espace agriculteur › Boutique</div>
    <h1>Boutique agricole</h1>
    <p>Achetez et vendez des animaux, véhicules agricoles, cultures, semences et équipements directement entre agriculteurs.</p>
    <div class="ag-export-bar">
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="primary-btn" href="#publier-produit">+ Publier un article</a>
        <?php if ($pendingReceived): ?>
          <a class="btq-priority-cta" href="#commandes-en-attente"><span class="btq-bell-mini" aria-hidden="true">🔔</span> Commandes reçues (<?= count($pendingReceived) ?>)</a>
        <?php endif; ?>
        <a class="outline-btn" href="#mes-commandes">Mes commandes (<?= count($ordersSent) + count($ordersReceived) ?>)</a>
      </div>
      <?php
        $exportXlsxUrl = route('boutique') . '&export=xlsx';
        $exportCsvUrl = route('boutique') . '&export=csv';
        require __DIR__ . '/../../partials/export-buttons.php';
      ?>
    </div>
  </section>

  <?php if (!empty($context['error'])): ?>
    <section class="sheet" role="alert" style="border-left:4px solid #b91c1c;color:#991b1b;font-weight:600"><?= e($context['error']) ?></section>
  <?php endif; ?>
  <?php if (!empty($context['notice'])): ?>
    <section class="sheet" role="status" style="border-left:4px solid #006c49;color:#133320;font-weight:600"><?= e($context['notice']) ?></section>
  <?php endif; ?>

  <?php if ($pendingReceived): ?>
  <!-- PRIORITÉ HAUTE : Commandes reçues en attente (uniquement En attente) -->
  <section class="sheet btq-priority-sheet" id="commandes-en-attente" aria-label="Commandes reçues en attente">
    <div class="btq-priority-head">
      <div class="btq-priority-title-wrap">
        <span class="btq-priority-bell" aria-hidden="true">🔔</span>
        <div>
          <h2 class="section-title" style="margin:0">Commandes reçues (<?= count($pendingReceived) ?>)</h2>
          <p class="btq-priority-sub">Demandes en attente de votre validation — contactez l'acheteur avant d'accepter.</p>
        </div>
      </div>
      <span class="btq-priority-pill">Priorité · En attente</span>
    </div>
    <div class="btq-priority-grid">
      <?php foreach ($pendingReceived as $ord):
        $ordUnit = (string) ($ord['produit_unite'] ?: BoutiqueModel::unitForType((string) ($ord['produit_type'] ?? '')));
        $cleanPhone = preg_replace('/\s+/', '', (string) ($ord['telephone'] ?? ''));
      ?>
        <article class="btq-order-card btq-order-card--priority">
          <div class="btq-order-head">
            <strong><?= e((string) $ord['produit_nom']) ?></strong>
            <span class="btq-badge btq-badge--pending">En attente</span>
          </div>
          <small>Acheteur : <strong><?= e((string) $ord['acheteur']) ?></strong> · Qté : <?= (int) $ord['quantite'] ?> <?= e($ordUnit) ?> · Total : <strong class="btq-price-highlight"><?= e($money((float) $ord['montant_total'])) ?></strong></small>
          <?php if (!empty($ord['telephone'])): ?>
            <small>📞 <a class="btq-inline-phone" href="tel:<?= e((string) $cleanPhone) ?>"><?= e((string) $ord['telephone']) ?></a></small>
          <?php endif; ?>
          <?php if (!empty($ord['message'])): ?>
            <small>💬 <?= e((string) $ord['message']) ?></small>
          <?php endif; ?>
          <div class="btq-priority-actions">
            <form method="post" action="<?= e(route('boutique')) ?>" data-btq-accept-form
                  data-product-name="<?= e((string) $ord['produit_nom']) ?>"
                  data-buyer-name="<?= e((string) $ord['acheteur']) ?>"
                  data-buyer-email="<?= e((string) ($ord['acheteur_email'] ?? '')) ?>"
                  data-buyer-phone="<?= e((string) ($ord['telephone'] ?? '')) ?>"
                  data-buyer-msg="<?= e((string) ($ord['message'] ?? '')) ?>"
                  data-order-qty="<?= (int) $ord['quantite'] ?>"
                  data-unit="<?= e($ordUnit) ?>"
                  data-total="<?= e($money((float) $ord['montant_total'])) ?>"
                  data-stock-remaining="<?= $ord['stock_restant'] !== null ? (int) $ord['stock_restant'] : '' ?>">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="accept_order">
              <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
              <button type="submit" class="primary-btn">Accepter</button>
            </form>
            <form method="post" action="<?= e(route('boutique')) ?>">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="reject_order">
              <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
              <button class="danger-btn">Refuser</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- KPIs Boutique -->
  <section class="ag-kpi-strip" aria-label="Indicateurs Boutique agricole">
    <article class="ag-kpi-card">
      <span class="ag-kpi-label">Articles disponibles</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['available_products'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['total_products'] ?? 0) ?> publiés sur la plateforme</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--forest">
      <span class="ag-kpi-label">Mes annonces</span>
      <strong class="ag-kpi-val"><?= count($myProducts) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($myKpis['available_products'] ?? 0) ?> disponible(s)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--teal">
      <span class="ag-kpi-label">Commandes</span>
      <strong class="ag-kpi-val"><?= count($ordersSent) + count($ordersReceived) ?></strong>
      <span class="ag-kpi-sub"><?= count($ordersSent) ?> envoyée(s) · <?= count($ordersReceived) ?> reçue(s)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--gold">
      <span class="ag-kpi-label">Ventes validées</span>
      <strong class="ag-kpi-val"><?= e($money((float) ($myKpis['accepted_revenue'] ?? 0))) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($myKpis['accepted_orders'] ?? 0) ?> commande(s) acceptée(s)</span>
    </article>
  </section>

  <!-- Filtres avancés (Nom, Type, Prix Min/Max, Localisation, Tri) -->
  <section class="sheet" aria-label="Filtrer la Boutique">
    <h2 class="section-title">Rechercher &amp; filtrer les annonces</h2>
    <form method="get" action="index.php" class="btq-filter-grid">
      <input type="hidden" name="page" value="boutique">
      <label class="form-control">
        <span>Mot-clé / Nom</span>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Tracteur, brebis, blé, olive…">
      </label>
      <label class="form-control">
        <span>Type</span>
        <select name="type">
          <option value="">Tous les types</option>
          <?php foreach ($types as $t): ?>
            <option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="form-control">
        <span>Prix min (DT)</span>
        <input type="number" name="prix_min" min="0" step="0.01" value="<?= e($filters['prix_min']) ?>" placeholder="0">
      </label>
      <label class="form-control">
        <span>Prix max (DT)</span>
        <input type="number" name="prix_max" min="0" step="0.01" value="<?= e($filters['prix_max']) ?>" placeholder="50000">
      </label>
      <label class="form-control">
        <span>Localisation</span>
        <input type="text" name="localisation" value="<?= e($filters['localisation']) ?>" placeholder="Sfax, Béja, Nabeul…">
      </label>
      <label class="form-control">
        <span>Trier par</span>
        <select name="sort">
          <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Plus récentes</option>
          <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
          <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
        </select>
      </label>
      <div style="display:flex;gap:8px;align-items:center">
        <button type="submit" class="primary-btn">Filtrer</button>
        <?php if ($hasFilters): ?>
          <a class="outline-btn" href="<?= e(route('boutique')) ?>">Réinitialiser</a>
        <?php endif; ?>
      </div>
    </form>
    <div class="btq-type-pills" aria-label="Filtres rapides par type">
      <a class="btq-type-pill <?= $filters['type'] === '' ? 'is-active' : '' ?>" href="<?= e(route('boutique')) ?>">Tous</a>
      <?php foreach ($types as $t): ?>
        <a class="btq-type-pill <?= $filters['type'] === $t ? 'is-active' : '' ?>" href="<?= e(route('boutique') . '&type=' . rawurlencode($t)) ?>"><?= e($t) ?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Catalogue Boutique -->
  <section class="sheet">
    <h2 class="section-title">Annonces en vente (<?= count($products) ?>)</h2>
    <?php if (!$products): ?>
      <p>Aucun article disponible ne correspond à vos critères pour le moment.</p>
    <?php else: ?>
      <div class="btq-grid">
        <?php $mediaVer = (int) ($_SESSION['btq_media_v'] ?? 1); ?>
        <?php foreach ($products as $prod):
          $imgSrc = !empty($prod['has_photo'])
            ? route('boutique-media') . '&id=' . (int) $prod['id'] . '&v=' . $mediaVer
            : $fallbackByType((string) $prod['type']);
          $isMine = (int) $prod['user_id'] === $userId;
          $prodUnit = (string) ($prod['unite'] ?: BoutiqueModel::unitForType((string) $prod['type']));
          $hasStock = $prod['quantite'] !== null;
          $maxOrderQty = $hasStock ? max(1, (int) $prod['quantite']) : 10000;
        ?>
        <article class="btq-card">
          <div class="btq-card-media">
            <img src="<?= e($imgSrc) ?>" alt="<?= e((string) $prod['nom']) ?>" loading="lazy">
            <span class="btq-card-type"><?= e((string) $prod['type']) ?></span>
            <?php if ($hasStock): ?>
              <span class="btq-status-tag">Stock : <?= (int) $prod['quantite'] ?> <?= e($prodUnit) ?></span>
            <?php endif; ?>
            <span class="btq-card-price"><?= e($money((float) $prod['prix'])) ?></span>
          </div>
          <div class="btq-card-body">
            <h3><?= e((string) $prod['nom']) ?></h3>
            <div class="btq-card-meta">
              <span>📍 <?= e((string) $prod['localisation']) ?></span>
              <span>👤 <?= e((string) $prod['vendeur']) ?></span>
              <?php if (!empty($prod['contact'])): ?><span>📞 <?= e((string) $prod['contact']) ?></span><?php endif; ?>
              <?php if ($hasStock): ?><span>📦 <?= (int) $prod['quantite'] ?> <?= e($prodUnit) ?></span><?php endif; ?>
            </div>
            <?php if (!empty($prod['description'])): ?>
              <p class="btq-card-desc"><?= e((string) $prod['description']) ?></p>
            <?php endif; ?>
            <?php if ($isMine): ?>
              <div class="btq-buy-box"><span class="btq-badge btq-badge--accepted">Votre annonce</span></div>
            <?php else: ?>
              <details class="btq-buy-box">
                <summary>Acheter / Commander</summary>
                <form method="post" action="<?= e(route('boutique')) ?>" class="btq-buy-form" data-btq-buy-form
                      data-unit-price="<?= e((string) $prod['prix']) ?>"
                      data-product-name="<?= e((string) $prod['nom']) ?>"
                      data-seller-name="<?= e((string) $prod['vendeur']) ?>"
                      data-unit="<?= e($prodUnit) ?>">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="buy">
                  <input type="hidden" name="produit_id" value="<?= (int) $prod['id'] ?>">
                  <label class="form-control"><span>Quantité (<?= e($prodUnit) ?>)<?= $hasStock ? ' · max ' . (int) $prod['quantite'] : '' ?></span><input type="number" name="quantite" min="1" max="<?= $maxOrderQty ?>" value="1" required></label>
                  <label class="form-control"><span>Votre téléphone *</span><input type="tel" name="telephone" minlength="8" maxlength="30" pattern="[0-9+\s\-\(\)]{8,30}" required placeholder="Ex. 98 123 456"></label>
                  <label class="form-control"><span>Message au vendeur</span><input type="text" name="message" maxlength="250" placeholder="Lieu de livraison, questions…"></label>
                  <div class="btq-total-preview"><span>Total estimé</span><span data-btq-total><?= e($money((float) $prod['prix'])) ?></span></div>
                  <button type="submit" class="primary-btn">Envoyer la demande d'achat</button>
                </form>
              </details>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Publier un nouvel article -->
  <section class="sheet" id="publier-produit">
    <h2 class="section-title">Publier un article dans la Boutique</h2>
    <p>Ajoutez une photo, le nom, le prix et la catégorie agricole. Un rappel du règlement s'affiche avant la publication.</p>
    <form method="post" action="<?= e(route('boutique')) ?>" enctype="multipart/form-data" data-btq-publish-form data-validation-kind="boutique">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="create">

      <div class="btq-photo-row">
        <div class="btq-photo-preview" data-btq-photo-preview>Aperçu photo</div>
        <label class="form-control" style="flex:1;min-width:220px">
          <span>Photo du produit (JPG, PNG, WEBP)</span>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-btq-photo-input>
        </label>
      </div>

      <div class="form-grid">
        <label class="form-control">
          <span>Nom du produit</span>
          <input name="nom" minlength="3" maxlength="120" required value="<?= e($pfNom) ?>" placeholder="Ex. Tracteur Massey Ferguson, Brebis Barbarine, Huile d'olive…">
        </label>
        <label class="form-control">
          <span>Type agricole</span>
          <select name="type" required data-btq-type-select>
            <option value="">Choisir un type</option>
            <?php foreach ($types as $t): ?>
              <option value="<?= e($t) ?>" <?= $pfType === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Prix unitaire (DT)</span>
          <input type="number" name="prix" min="0" step="0.01" max="999999999.99" required placeholder="Ex. 450.00">
        </label>
        <label class="form-control">
          <span>Quantité disponible (facultatif)</span>
          <span class="btq-qty-wrap">
            <input type="number" name="quantite" min="1" max="1000000" step="1" value="<?= e($pfQty) ?>" placeholder="Ex. 10">
            <span class="btq-unit-pill" data-btq-unit-badge>unité(s)</span>
          </span>
        </label>
        <label class="form-control">
          <span>Localisation</span>
          <input name="localisation" maxlength="120" required value="<?= e($pfLoc) ?>" placeholder="Ex. Béja, Kairouan, Sfax…">
        </label>
        <label class="form-control">
          <span>Téléphone / Contact *</span>
          <input type="tel" name="contact" minlength="8" maxlength="30" pattern="[0-9+\s\-\(\)]{8,30}" required placeholder="Ex. 98 123 456">
        </label>
      </div>
      <label class="form-control" style="margin-top:12px">
        <span>Description détaillée (facultatif)</span>
        <textarea name="description" rows="3" maxlength="1500" placeholder="État, race, année, quantité, conditions de vente…"><?= e($pfDesc) ?></textarea>
      </label>
      <label class="btq-accept-check" style="margin-top:12px">
        <input type="checkbox" name="accept_rules" value="1" required>
        <span>J’accepte le règlement agricole de la Boutique AgriGreen (produits agricoles réels, informations exactes et loyales).</span>
      </label>
      <div class="form-foot" style="margin-top:14px">
        <button type="submit" class="primary-btn">Publier l'annonce</button>
      </div>
    </form>
  </section>

  <!-- Mes annonces publiées (En vente + Articles vendus) -->
  <?php
    $myActiveProducts = array_values(array_filter($myProducts, static fn(array $r): bool => ($r['statut'] ?? '') === 'Disponible' && ($r['quantite'] === null || (int) $r['quantite'] > 0)));
    $mySoldProducts = array_values(array_filter($myProducts, static fn(array $r): bool => ($r['statut'] ?? '') === 'Vendu' || ($r['quantite'] !== null && (int) $r['quantite'] <= 0)));
  ?>
  <section class="sheet" id="mes-annonces-boutique">
    <h2 class="section-title">Mes annonces en vente (<?= count($myActiveProducts) ?>)</h2>
    <?php if (!$myActiveProducts): ?>
      <p>Vous n'avez aucune annonce active en vente pour le moment.</p>
    <?php else: ?>
      <?php $mediaVer = (int) ($_SESSION['btq_media_v'] ?? 1); ?>
      <?php foreach ($myActiveProducts as $mp):
        $mpUnit = (string) ($mp['unite'] ?: BoutiqueModel::unitForType((string) $mp['type']));
        $mpHasPhoto = !empty($mp['has_photo']);
        $mpImgSrc = $mpHasPhoto
          ? route('boutique-media') . '&id=' . (int) $mp['id'] . '&v=' . $mediaVer
          : $fallbackByType((string) $mp['type']);
      ?>
        <details class="mini-item" style="margin-top:12px">
          <summary>
            <strong>#<?= (int) $mp['id'] ?> — <?= e((string) $mp['nom']) ?></strong> · <?= e((string) $mp['type']) ?> · <?= e($money((float) $mp['prix'])) ?><?= $mp['quantite'] !== null ? ' · Stock : ' . (int) $mp['quantite'] . ' ' . e($mpUnit) : '' ?> · <?= (int) $mp['nb_commandes'] ?> commande(s)
          </summary>
          <form method="post" action="<?= e(route('boutique')) ?>" enctype="multipart/form-data" style="margin-top:14px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int) $mp['id'] ?>">
            <div class="btq-photo-row">
              <div class="btq-photo-preview" data-btq-photo-preview data-original-src="<?= e($mpImgSrc) ?>" data-original-alt="<?= e((string) $mp['nom']) ?>">
                <img src="<?= e($mpImgSrc) ?>" alt="<?= e((string) $mp['nom']) ?>" loading="lazy">
              </div>
              <div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:8px">
                <label class="form-control">
                  <span>Modifier la photo (JPG, PNG, WEBP)</span>
                  <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-btq-photo-input>
                </label>
                <?php if ($mpHasPhoto): ?>
                  <label class="btq-remove-photo">
                    <input type="checkbox" name="remove_photo" value="1" data-btq-remove-photo>
                    <span>Supprimer la photo actuelle</span>
                  </label>
                <?php endif; ?>
              </div>
            </div>
            <div class="form-grid">
              <label class="form-control"><span>Nom du produit</span><input name="nom" minlength="3" maxlength="120" required value="<?= e((string) $mp['nom']) ?>"></label>
              <label class="form-control"><span>Type agricole</span><select name="type" required data-btq-type-select><?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $mp['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
              <label class="form-control"><span>Prix (DT)</span><input type="number" name="prix" min="0" step="0.01" required value="<?= e((string) $mp['prix']) ?>"></label>
              <label class="form-control"><span>Quantité (facultatif)</span><span class="btq-qty-wrap"><input type="number" name="quantite" min="0" max="1000000" step="1" value="<?= $mp['quantite'] !== null ? (int) $mp['quantite'] : '' ?>"><span class="btq-unit-pill" data-btq-unit-badge><?= e($mpUnit) ?></span></span></label>
              <label class="form-control"><span>Localisation</span><input name="localisation" maxlength="120" required value="<?= e((string) $mp['localisation']) ?>"></label>
              <label class="form-control"><span>Téléphone / Contact *</span><input type="tel" name="contact" minlength="8" maxlength="30" pattern="[0-9+\s\-\(\)]{8,30}" required value="<?= e((string) $mp['contact']) ?>"></label>
              <label class="form-control"><span>Statut</span><select name="statut" required><?php foreach (BoutiqueModel::STATUTS as $st): ?><option value="<?= e($st) ?>" <?= $mp['statut'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></label>
            </div>
            <label class="form-control" style="margin-top:10px"><span>Description</span><textarea name="description" rows="2" maxlength="1500"><?= e((string) ($mp['description'] ?? '')) ?></textarea></label>
            <div class="form-foot btq-edit-foot" style="margin-top:12px">
              <button type="submit" class="primary-btn">Enregistrer les modifications</button>
              <button type="button" class="outline-btn" data-btq-edit-cancel>Annuler</button>
            </div>
          </form>
          <form method="post" action="<?= e(route('boutique')) ?>" data-confirm-delete style="margin-top:8px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $mp['id'] ?>">
            <button type="submit" class="danger-btn">Supprimer l'annonce</button>
          </form>
        </details>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($mySoldProducts): ?>
      <h3 class="section-title" style="margin-top:24px;font-size:18px">Articles vendus (<?= count($mySoldProducts) ?>)</h3>
      <p style="margin-top:2px;font-size:13px;color:#52675a">Ces articles ne sont plus affichés dans la Boutique publique.</p>
      <?php foreach ($mySoldProducts as $sp):
        $spUnit = (string) ($sp['unite'] ?: BoutiqueModel::unitForType((string) $sp['type']));
      ?>
        <details class="mini-item" style="margin-top:10px">
          <summary>
            <strong>#<?= (int) $sp['id'] ?> — <?= e((string) $sp['nom']) ?></strong> · <?= e((string) $sp['type']) ?> · <?= e($money((float) $sp['prix'])) ?> · <span class="btq-badge btq-badge--pending">Vendu</span>
          </summary>
          <form method="post" action="<?= e(route('boutique')) ?>" enctype="multipart/form-data" style="margin-top:12px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int) $sp['id'] ?>">
            <input type="hidden" name="nom" value="<?= e((string) $sp['nom']) ?>">
            <input type="hidden" name="type" value="<?= e((string) $sp['type']) ?>">
            <input type="hidden" name="prix" value="<?= e((string) $sp['prix']) ?>">
            <input type="hidden" name="localisation" value="<?= e((string) $sp['localisation']) ?>">
            <input type="hidden" name="contact" value="<?= e((string) $sp['contact']) ?>">
            <input type="hidden" name="description" value="<?= e((string) ($sp['description'] ?? '')) ?>">
            <input type="hidden" name="statut" value="Disponible">
            <div class="form-grid">
              <label class="form-control"><span>Remettre en vente avec un nouveau stock (<?= e($spUnit) ?>)</span><input type="number" name="quantite" min="1" max="1000000" step="1" placeholder="Ex. 5"></label>
            </div>
            <div class="form-foot btq-edit-foot" style="margin-top:10px">
              <button type="submit" class="outline-btn">Remettre en vente</button>
              <button type="button" class="outline-btn" data-btq-edit-cancel>Annuler</button>
            </div>
          </form>
          <form method="post" action="<?= e(route('boutique')) ?>" data-confirm-delete style="margin-top:8px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $sp['id'] ?>">
            <button type="submit" class="danger-btn">Supprimer l'annonce</button>
          </form>
        </details>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- Mes achats (gauche) & Historique des commandes reçues traitées (droite) -->
  <div class="btq-orders-grid" id="mes-commandes">
    <section class="sheet">
      <h2 class="section-title">Mes achats &amp; commandes envoyées (<?= count($ordersSent) ?>)</h2>
      <?php if (!$ordersSent): ?><p>Vous n'avez envoyé aucune demande d'achat.</p><?php endif; ?>
      <?php foreach ($ordersSent as $ord):
        $badgeCls = match ($ord['statut']) { 'Acceptée' => 'btq-badge--accepted', 'Refusée', 'Annulée' => 'btq-badge--rejected', default => 'btq-badge--pending' };
        $isAccepted = ($ord['statut'] ?? '') === 'Acceptée';
        $sentUnit = (string) ($ord['produit_unite'] ?: BoutiqueModel::unitForType((string) ($ord['produit_type'] ?? '')));
      ?>
        <article class="btq-order-card <?= $isAccepted ? 'btq-order-card--accepted' : '' ?>">
          <div class="btq-order-head"><strong><?= e((string) $ord['produit_nom']) ?></strong><span class="btq-badge <?= $badgeCls ?>"><?= e((string) $ord['statut']) ?></span></div>
          <small>Vendeur : <?= e((string) $ord['vendeur']) ?> · Qté : <?= (int) $ord['quantite'] ?> <?= e($sentUnit) ?> · Total : <strong><?= e($money((float) $ord['montant_total'])) ?></strong></small>
          <?php if (!empty($ord['vendeur_contact'])): ?><small>📞 Contact vendeur : <?= e((string) $ord['vendeur_contact']) ?></small><?php endif; ?>
          <?php if ($ord['statut'] === 'En attente'): ?>
            <form method="post" action="<?= e(route('boutique')) ?>" style="margin-top:6px"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="cancel_order"><input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>"><button class="outline-btn">Annuler la commande</button></form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="sheet">
      <h2 class="section-title">Commandes reçues — Traités (<?= count($processedReceived) ?>)</h2>
      <?php if ($pendingReceived): ?>
        <p class="btq-pending-hint"><a href="#commandes-en-attente">🔔 <?= count($pendingReceived) ?> commande(s) en attente affichée(s) en priorité en haut ↑</a></p>
      <?php endif; ?>
      <?php if (!$processedReceived): ?><p>Aucune commande acceptée ou refusée pour le moment.</p><?php endif; ?>
      <?php foreach ($processedReceived as $ord):
        $badgeCls = match ($ord['statut']) { 'Acceptée' => 'btq-badge--accepted', 'Refusée', 'Annulée' => 'btq-badge--rejected', default => 'btq-badge--pending' };
        $ordUnit = (string) ($ord['produit_unite'] ?: BoutiqueModel::unitForType((string) ($ord['produit_type'] ?? '')));
      ?>
        <article class="btq-order-card <?= ($ord['statut'] ?? '') === 'Acceptée' ? 'btq-order-card--accepted' : '' ?>">
          <div class="btq-order-head"><strong><?= e((string) $ord['produit_nom']) ?></strong><span class="btq-badge <?= $badgeCls ?>"><?= e((string) $ord['statut']) ?></span></div>
          <small>Acheteur : <?= e((string) $ord['acheteur']) ?> · Qté : <?= (int) $ord['quantite'] ?> <?= e($ordUnit) ?> · Total : <strong><?= e($money((float) $ord['montant_total'])) ?></strong></small>
          <?php if (!empty($ord['telephone'])): ?><small>📞 <?= e((string) $ord['telephone']) ?></small><?php endif; ?>
          <?php if (!empty($ord['message'])): ?><small>💬 <?= e((string) $ord['message']) ?></small><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>
  </div>
</div>

<!-- Modale d'avertissement obligatoire avant publication -->
<div class="btq-modal-backdrop" data-btq-rules-modal hidden role="dialog" aria-modal="true" aria-labelledby="btq-rules-title">
  <div class="btq-modal">
    <div class="btq-modal-head">
      <div class="btq-modal-badge" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
      </div>
      <div>
        <h2 id="btq-rules-title">Avertissement — Règlement de la Boutique</h2>
        <p>Veuillez lire et confirmer ces règles avant de publier votre annonce.</p>
      </div>
    </div>
    <ul class="btq-rules-list">
      <li><strong>Contenu exclusivement agricole :</strong> seuls les articles liés à l'agriculture sont autorisés (animaux, véhicules et matériel agricole, cultures, récoltes, semences, engrais, irrigation).</li>
      <li><strong>Contenus strictement interdits :</strong> toute publication à caractère politique, religieux, offensant, haineux, illégal ou sans lien avec l'agriculture est formellement proscrite.</li>
      <li><strong>Sanction immédiate :</strong> tout non-respect de ces règles entraînera la suppression immédiate de l'annonce et pourra être sanctionné par le <strong>bannissement définitif de votre compte</strong> par un administrateur.</li>
    </ul>
    <label class="btq-accept-check">
      <input type="checkbox" data-btq-rules-check>
      <span>J'ai lu le règlement et je certifie que mon annonce est strictement agricole et respectueuse.</span>
    </label>
    <div class="btq-modal-actions">
      <button type="button" class="outline-btn" data-btq-rules-cancel>Annuler</button>
      <button type="button" class="primary-btn" data-btq-rules-confirm disabled>Confirmer et publier</button>
    </div>
  </div>
</div>

<!-- Modale polie de confirmation avant envoi d'une commande (Acheteur) -->
<div class="btq-modal-backdrop" data-btq-order-modal hidden role="dialog" aria-modal="true" aria-labelledby="btq-order-title">
  <div class="btq-modal btq-modal--confirm">
    <div class="btq-modal-head">
      <div class="btq-modal-badge btq-modal-badge--green" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4ZM3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
      </div>
      <div>
        <h2 id="btq-order-title">Confirmer votre commande ?</h2>
        <p>Êtes-vous sûr de vouloir envoyer cette demande d'achat au vendeur ?</p>
      </div>
    </div>
    <div class="btq-contact-card">
      <div class="btq-info-row"><span>Article</span><strong data-om-product>—</strong></div>
      <div class="btq-info-row"><span>Vendeur</span><strong data-om-seller>—</strong></div>
      <div class="btq-info-row"><span>Quantité</span><strong data-om-qty>—</strong></div>
      <div class="btq-info-row"><span>Total estimé</span><strong data-om-total class="btq-info-accent">—</strong></div>
      <div class="btq-info-row"><span>Votre téléphone</span><strong data-om-phone>—</strong></div>
    </div>
    <div class="btq-modal-actions">
      <button type="button" class="outline-btn" data-btq-order-cancel>Annuler</button>
      <button type="button" class="primary-btn" data-btq-order-confirm>Oui, envoyer la commande</button>
    </div>
  </div>
</div>

<!-- Modale polie de vérification avant acceptation d'une commande (Vendeur) -->
<div class="btq-modal-backdrop" data-btq-accept-modal hidden role="dialog" aria-modal="true" aria-labelledby="btq-accept-title">
  <div class="btq-modal btq-modal--accept">
    <div class="btq-modal-head">
      <div class="btq-modal-badge btq-modal-badge--amber" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
      </div>
      <div>
        <h2 id="btq-accept-title">Contacter l'acheteur avant d'accepter</h2>
        <p>Êtes-vous sûr de vouloir accepter cette commande ? Contactez d'abord l'acheteur pour confirmer le paiement et la livraison.</p>
      </div>
    </div>
    <div class="btq-contact-card">
      <div class="btq-info-row"><span>Acheteur</span><strong data-am-buyer>—</strong></div>
      <div class="btq-info-row"><span>Téléphone</span><a class="btq-phone-pill" href="#" data-am-phone>—</a></div>
      <div class="btq-info-row" data-am-email-row><span>E-mail</span><strong data-am-email>—</strong></div>
      <div class="btq-info-row"><span>Article</span><strong data-am-product>—</strong></div>
      <div class="btq-info-row"><span>Quantité &amp; Total</span><strong data-am-qty-total class="btq-info-accent">—</strong></div>
      <div class="btq-info-row" data-am-msg-row><span>Message</span><strong data-am-msg>—</strong></div>
    </div>
    <div class="btq-stock-impact" data-am-stock-impact></div>
    <div class="btq-modal-actions">
      <button type="button" class="outline-btn" data-btq-accept-cancel>Annuler</button>
      <button type="button" class="primary-btn" data-btq-accept-confirm>Oui, accepter la commande</button>
    </div>
  </div>
</div>
