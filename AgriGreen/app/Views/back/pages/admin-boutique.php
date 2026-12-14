<?php
/** Back Office — Modération Boutique Agricole : KPI, exports Excel/CSV, suppression d'annonces & bannissement utilisateurs. */
$d = $context['data'];
$products = $d['products'] ?? [];
$orders = $d['orders'] ?? [];
$kpis = $d['kpis'] ?? [];
$bannedUsers = $d['banned_users'] ?? [];
$filters = $d['filters'] ?? ['q' => '', 'type' => '', 'localisation' => '', 'prix_min' => '', 'prix_max' => '', 'statut' => '', 'sort' => 'newest'];
$types = $d['types'] ?? BoutiqueModel::TYPES;
$currentAdminId = (int) (($d['account']['id'] ?? 0));
$csrf = $context['csrf'] ?? '';
$money = static fn(float $v): string => number_format($v, 2, ',', ' ') . ' DT';
$byType = $kpis['by_type'] ?? [];
$totalProds = max(1, (int) ($kpis['total_products'] ?? 0));
$fallbackByType = static fn(string $t): string => match ($t) {
    'Véhicule & Matériel' => 'public/stitch/assets/images/Atelier agricole sous l’olivier.png',
    'Irrigation & Eau' => 'public/stitch/assets/images/Ferme méditerranéenne irriguée sous le soleil.png',
    'Engrais & Compost' => 'public/stitch/assets/images/Gestion des résidus agricoles à l’oliveraie.png',
    'Culture & Récolte', 'Semences & Plants' => 'public/stitch/assets/images/Paysage agricole tunisien ensoleillé.png',
    default => 'public/stitch/assets/images/Vallée agricole et oliveraie ensoleillée.png',
};
$hasFilters = ($filters['q'] !== '' || $filters['type'] !== '' || $filters['localisation'] !== '' || $filters['prix_min'] !== '' || $filters['prix_max'] !== '' || $filters['statut'] !== '' || $filters['sort'] !== 'newest');
?>
<div class="btq-page">
  <section class="hero">
    <div class="eyebrow">Administration › Boutique Agricole</div>
    <h1>Modération de la Boutique</h1>
    <p>Supervisez les annonces publiées, supprimez tout contenu non conforme et bannissez les utilisateurs en infraction au règlement agricole.</p>
    <div class="ag-export-bar">
      <a class="outline-btn" href="#utilisateurs-bannis">Utilisateurs bannis (<?= count($bannedUsers) ?>)</a>
      <?php
        $exportXlsxUrl = route('admin-boutique') . '&export=xlsx';
        $exportCsvUrl = route('admin-boutique') . '&export=csv';
        require __DIR__ . '/../../partials/export-buttons.php';
      ?>
    </div>
  </section>

  <?php if (!empty($context['error'])): ?>
    <section class="sheet adm-alert adm-alert--error" role="alert"><?= e($context['error']) ?></section>
  <?php endif; ?>
  <?php if (!empty($context['notice'])): ?>
    <section class="sheet adm-alert adm-alert--success" role="status"><?= e($context['notice']) ?></section>
  <?php endif; ?>

  <!-- KPIs Boutique Admin -->
  <section class="ag-kpi-strip" aria-label="Indicateurs modération Boutique">
    <article class="ag-kpi-card">
      <span class="ag-kpi-label">Annonces totales</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_products'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['available_products'] ?? 0) ?> disponible(s) · <?= (int) ($kpis['sold_products'] ?? 0) ?> vendu(s)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--forest">
      <span class="ag-kpi-label">Valeur catalogue</span>
      <strong class="ag-kpi-val"><?= e($money((float) ($kpis['total_value'] ?? 0))) ?></strong>
      <span class="ag-kpi-sub">Cumul des prix publiés</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--teal">
      <span class="ag-kpi-label">Commandes</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_orders'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['accepted_orders'] ?? 0) ?> acceptée(s) · <?= e($money((float) ($kpis['accepted_revenue'] ?? 0))) ?></span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--gold">
      <span class="ag-kpi-label">Utilisateurs bannis</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['banned_users'] ?? 0) ?></strong>
      <span class="ag-kpi-sub">Comptes suspendus</span>
    </article>
  </section>

  <?php if ($byType): ?>
  <section class="ag-breakdown-grid" aria-label="Répartition par type Boutique">
    <article class="ag-breakdown-card">
      <h3>Répartition des annonces par type</h3>
      <div class="ag-bar-list">
        <?php foreach ($byType as $row):
          $pct = round(((int) $row['cnt'] / $totalProds) * 100, 1);
        ?>
        <div class="ag-bar-row">
          <div class="ag-bar-meta">
            <span><?= e((string) $row['type']) ?></span>
            <strong><?= (int) $row['cnt'] ?> (<?= $pct ?> %) · <?= e($money((float) $row['total_prix'])) ?></strong>
          </div>
          <div class="ag-bar-track"><div class="ag-bar-fill" style="width:<?= $pct ?>%"></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </article>
  </section>
  <?php endif; ?>

  <!-- Filtres Admin -->
  <section class="sheet">
    <h2 class="section-title">Filtrer les annonces</h2>
    <form method="get" action="index.php" class="btq-filter-grid">
      <input type="hidden" name="page" value="admin-boutique">
      <label class="form-control"><span>Recherche</span><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Produit, vendeur, lieu…"></label>
      <label class="form-control"><span>Type</span>
        <select name="type">
          <option value="">Tous les types</option>
          <?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="form-control"><span>Statut</span>
        <select name="statut">
          <option value="">Tous les statuts</option>
          <?php foreach (BoutiqueModel::STATUTS as $st): ?><option value="<?= e($st) ?>" <?= $filters['statut'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="form-control"><span>Prix min (DT)</span><input type="number" name="prix_min" min="0" step="0.01" value="<?= e($filters['prix_min']) ?>"></label>
      <label class="form-control"><span>Prix max (DT)</span><input type="number" name="prix_max" min="0" step="0.01" value="<?= e($filters['prix_max']) ?>"></label>
      <label class="form-control"><span>Trier par</span>
        <select name="sort">
          <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Plus récentes</option>
          <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
          <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
        </select>
      </label>
      <div style="display:flex;gap:8px;align-items:center">
        <button type="submit" class="primary-btn">Filtrer</button>
        <?php if ($hasFilters): ?><a class="outline-btn" href="<?= e(route('admin-boutique')) ?>">Réinitialiser</a><?php endif; ?>
      </div>
    </form>
  </section>

  <!-- Liste des annonces à modérer -->
  <section class="sheet">
    <h2 class="section-title">Toutes les annonces Boutique (<?= count($products) ?>)</h2>
    <?php if (!$products): ?>
      <p>Aucune annonce publiée pour le moment.</p>
    <?php else: ?>
      <div class="btq-grid">
        <?php foreach ($products as $prod):
          $imgSrc = !empty($prod['has_photo'])
            ? route('boutique-media') . '&id=' . (int) $prod['id']
            : $fallbackByType((string) $prod['type']);
          $isBanned = !empty($prod['vendeur_banni']);
          $isSelf = (int) $prod['user_id'] === $currentAdminId;
        ?>
        <article class="btq-card">
          <div class="btq-card-media">
            <img src="<?= e($imgSrc) ?>" alt="<?= e((string) $prod['nom']) ?>" loading="lazy">
            <span class="btq-card-type"><?= e((string) $prod['type']) ?></span>
            <?php if ($isBanned): ?>
              <span class="btq-status-tag btq-status-tag--banned">Vendeur banni</span>
            <?php elseif ($prod['statut'] === 'Vendu'): ?>
              <span class="btq-status-tag btq-status-tag--sold">Vendu</span>
            <?php else: ?>
              <span class="btq-status-tag">Disponible</span>
            <?php endif; ?>
            <span class="btq-card-price"><?= e($money((float) $prod['prix'])) ?></span>
          </div>
          <div class="btq-card-body">
            <h3>#<?= (int) $prod['id'] ?> — <?= e((string) $prod['nom']) ?></h3>
            <div class="btq-card-meta">
              <span>👤 <?= e((string) $prod['vendeur']) ?> (<?= e((string) $prod['vendeur_email']) ?>)</span>
              <span>📍 <?= e((string) $prod['localisation']) ?></span>
              <span>🛒 <?= (int) $prod['nb_commandes'] ?> commande(s)</span>
            </div>
            <?php if (!empty($prod['description'])): ?>
              <p class="btq-card-desc"><?= e((string) $prod['description']) ?></p>
            <?php endif; ?>
            <div class="btq-admin-actions">
              <div class="btq-admin-row">
                <form method="post" action="<?= e(route('admin-boutique')) ?>" data-confirm-delete data-confirm-message="Supprimer définitivement cette annonce ?">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="admin_delete">
                  <input type="hidden" name="id" value="<?= (int) $prod['id'] ?>">
                  <button type="submit" class="danger-btn">Supprimer l'annonce</button>
                </form>
              </div>
              <?php if (!$isSelf && !$isBanned): ?>
              <details class="mini-item">
                <summary>Sanctionner / Bannir <?= e((string) $prod['vendeur']) ?></summary>
                <form method="post" action="<?= e(route('admin-boutique')) ?>" style="margin-top:10px;display:flex;flex-direction:column;gap:8px">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $prod['id'] ?>">
                  <input type="hidden" name="user_id" value="<?= (int) $prod['user_id'] ?>">
                  <label class="form-control">
                    <span>Motif du bannissement</span>
                    <input type="text" name="ban_reason" maxlength="250" value="Non-respect du règlement agricole (contenu non agricole, politique, religieux ou offensant).">
                  </label>
                  <div class="btq-admin-row">
                    <button type="submit" class="btq-ban-btn" name="action" value="admin_delete_and_ban">Supprimer l'annonce &amp; Bannir</button>
                    <button type="submit" class="outline-btn" name="action" value="admin_ban">Bannir uniquement</button>
                  </div>
                </form>
              </details>
              <?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Utilisateurs bannis -->
  <section class="sheet" id="utilisateurs-bannis">
    <h2 class="section-title">Utilisateurs bannis (<?= count($bannedUsers) ?>)</h2>
    <?php if (!$bannedUsers): ?>
      <p>Aucun utilisateur n'est actuellement banni.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Utilisateur</th><th>E-mail</th><th>Motif</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($bannedUsers as $bu): ?>
            <tr>
              <td><strong>#<?= (int) $bu['id'] ?> — <?= e((string) $bu['name']) ?></strong></td>
              <td><?= e((string) $bu['email']) ?></td>
              <td><?= e((string) ($bu['ban_reason'] ?? '—')) ?></td>
              <td><?= e(substr((string) ($bu['banned_at'] ?? ''), 0, 16)) ?></td>
              <td>
                <form method="post" action="<?= e(route('admin-boutique')) ?>">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="admin_unban">
                  <input type="hidden" name="user_id" value="<?= (int) $bu['id'] ?>">
                  <button type="submit" class="btq-unban-btn">Débannir</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
