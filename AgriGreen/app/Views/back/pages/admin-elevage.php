<?php
/** Back Office — Administration Élevage & Santé Animale : supervision multi-exploitations, CRUD, analytique & export Excel. */
$d = $context['data'];
$animals = $d['animals'] ?? [];
$allAnimals = $d['all_animals'] ?? [];
$vetRecords = $d['vet_records'] ?? [];
$productions = $d['productions'] ?? [];
$parcelles = $d['parcelles'] ?? [];
$farmers = $d['farmers'] ?? [];
$kpis = $d['kpis'] ?? [];
$filters = $d['filters'] ?? ['q' => '', 'espece' => '', 'etat_sante' => '', 'user_id' => 0];
$today = (string) ($d['today'] ?? date('Y-m-d'));
$csrf = $context['csrf'] ?? '';
$mediaVer = (int) ($_SESSION['elv_media_v'] ?? 1);
$money = static fn(float $v): string => number_format($v, 2, ',', ' ') . ' DT';
$hasFilters = ($filters['q'] !== '' || $filters['espece'] !== '' || $filters['etat_sante'] !== '' || (int) $filters['user_id'] > 0);
$healthClass = static fn(string $s): string => match ($s) {
    'Sain' => 'elv-health--ok',
    'Gestation' => 'elv-health--gest',
    'En traitement', 'Quarantaine' => 'elv-health--treat',
    default => 'elv-health--watch',
};
?>
<div class="elv-page">
  <section class="hero" data-hero="elevage">
    <div class="eyebrow">Administration › Élevage &amp; santé animale</div>
    <h1>Supervision Élevage &amp; Santé Animale</h1>
    <p>Vue consolidée sur le cheptel, l'état sanitaire, les interventions vétérinaires et les productions animales de toutes les exploitations AgriGreen.</p>
    <div class="ag-export-bar">
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="primary-btn" href="#admin-ajouter-animal">+ Ajouter une fiche animale</a>
        <a class="outline-btn" href="#admin-soins-vet">Soins vétérinaires (<?= count($vetRecords) ?>)</a>
      </div>
      <?php
        $exportXlsxUrl = route('admin-elevage') . '&export=xlsx';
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

  <!-- KPIs Globaux Élevage -->
  <section class="ag-kpi-strip" aria-label="Indicateurs globaux élevage">
    <article class="ag-kpi-card">
      <span class="ag-kpi-label">Cheptel national suivi</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_heads'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['total_lots'] ?? 0) ?> lot(s) / troupeau(x)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--forest">
      <span class="ag-kpi-label">Santé du cheptel</span>
      <strong class="ag-kpi-val"><?= number_format((float) ($kpis['healthy_rate'] ?? 100), 1, ',', ' ') ?> %</strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['attention_heads'] ?? 0) ?> en suivi / quarantaine · <?= (int) ($kpis['overdue_vet'] ?? 0) ?> rappel(s) échu(s)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--teal">
      <span class="ag-kpi-label">Actes vétérinaires</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_vet'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= e($money((float) ($kpis['total_vet_cost'] ?? 0))) ?> engagés</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--gold">
      <span class="ag-kpi-label">Productions déclarées</span>
      <strong class="ag-kpi-val"><?= number_format((float) ($kpis['milk_liters'] ?? 0), 1, ',', ' ') ?> L</strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['eggs_count'] ?? 0) ?> œufs · <?= number_format((float) ($kpis['honey_kg'] ?? 0), 1, ',', ' ') ?> kg miel · +<?= (int) ($kpis['births_count'] ?? 0) ?> naiss.</span>
    </article>
  </section>

  <?php if (!empty($kpis['by_species'])): ?>
  <section class="sheet">
    <h2 class="section-title">Répartition globale par espèce</h2>
    <div class="elv-species-bars">
      <?php
        $totH = max(1, (int) ($kpis['total_heads'] ?? 1));
        foreach ($kpis['by_species'] as $sp):
          $h = (int) $sp['nb_tetes'];
          $pct = min(100, round(($h / $totH) * 100, 1));
      ?>
        <div class="elv-sp-card">
          <div class="elv-sp-top">
            <span><?= e((string) $sp['espece']) ?></span>
            <span><?= $h ?> (<?= number_format($pct, 0) ?> %)</span>
          </div>
          <div class="elv-sp-track"><div class="elv-sp-fill" style="width:<?= $pct ?>%"></div></div>
          <span class="elv-sp-sub"><?= (int) $sp['nb_lots'] ?> lot(s) · Ration : <?= number_format((float) $sp['ration_kg'], 1, ',', ' ') ?> kg/j</span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Filtres Administration -->
  <section class="sheet">
    <h2 class="section-title">Filtrer les élevages</h2>
    <form method="get" action="index.php" class="elv-filter-grid">
      <input type="hidden" name="page" value="admin-elevage">
      <label class="form-control">
        <span>Recherche</span>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Troupeau, agriculteur, boucle, race…">
      </label>
      <label class="form-control">
        <span>Agriculteur</span>
        <select name="user_id">
          <option value="">Tous les agriculteurs</option>
          <?php foreach ($farmers as $f): ?>
            <option value="<?= (int) $f['id'] ?>" <?= (int) $filters['user_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= e((string) $f['username']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="form-control">
        <span>Espèce</span>
        <select name="espece">
          <option value="">Toutes les espèces</option>
          <?php foreach (ElevageModel::ESPECES as $esp): ?>
            <option value="<?= e($esp) ?>" <?= $filters['espece'] === $esp ? 'selected' : '' ?>><?= e($esp) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="form-control">
        <span>État sanitaire</span>
        <select name="etat_sante">
          <option value="">Tous les états</option>
          <?php foreach (ElevageModel::ETATS_SANTE as $st): ?>
            <option value="<?= e($st) ?>" <?= $filters['etat_sante'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div style="display:flex;gap:8px;align-items:center">
        <button type="submit" class="primary-btn">Filtrer</button>
        <?php if ($hasFilters): ?>
          <a class="outline-btn" href="<?= e(route('admin-elevage')) ?>">Réinitialiser</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <!-- Liste de toutes les fiches animales -->
  <section class="sheet">
    <h2 class="section-title">Registre complet du cheptel (<?= count($animals) ?>)</h2>
    <?php if (!$animals): ?>
      <p>Aucune fiche d'élevage enregistrée selon ces critères.</p>
    <?php else: ?>
      <?php foreach ($animals as $an):
        $imgSrc = !empty($an['has_photo'])
          ? route('elevage-media') . '&id=' . (int) $an['id'] . '&v=' . $mediaVer
          : 'public/stitch/assets/images/elevage-agrigreen.jpg';
      ?>
        <details class="mini-item" style="margin-top:10px">
          <summary>
            <strong>#<?= (int) $an['id'] ?> — <?= e((string) $an['nom']) ?></strong>
            · 👤 <?= e((string) $an['proprietaire']) ?>
            · <?= e((string) $an['espece']) ?> (<?= (int) $an['effectif'] ?>)
            · <span class="elv-health-badge <?= $healthClass((string) $an['etat_sante']) ?>"><?= e((string) $an['etat_sante']) ?></span>
            <?php if (!empty($an['parcelle_nom'])): ?> · 🌿 <?= e((string) $an['parcelle_nom']) ?><?php endif; ?>
          </summary>
          <form method="post" action="<?= e(route('admin-elevage')) ?>" enctype="multipart/form-data" style="margin-top:12px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="update_animal">
            <input type="hidden" name="id" value="<?= (int) $an['id'] ?>">
            <div class="elv-photo-row">
              <div class="elv-photo-preview" data-elv-photo-preview data-original-src="<?= e($imgSrc) ?>" data-original-alt="<?= e((string) $an['nom']) ?>">
                <img src="<?= e($imgSrc) ?>" alt="<?= e((string) $an['nom']) ?>" loading="lazy">
              </div>
              <div style="flex:1;min-width:200px">
                <label class="form-control">
                  <span>Remplacer la photo</span>
                  <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-elv-photo-input>
                </label>
              </div>
            </div>
            <div class="form-grid">
              <label class="form-control"><span>Nom / Lot *</span><input name="nom" minlength="2" maxlength="120" required value="<?= e((string) $an['nom']) ?>"></label>
              <label class="form-control"><span>Code / Boucle</span><input name="code_identification" maxlength="60" value="<?= e((string) $an['code_identification']) ?>"></label>
              <label class="form-control"><span>Espèce *</span><select name="espece" required><?php foreach (ElevageModel::ESPECES as $esp): ?><option value="<?= e($esp) ?>" <?= $an['espece'] === $esp ? 'selected' : '' ?>><?= e($esp) ?></option><?php endforeach; ?></select></label>
              <label class="form-control"><span>Race</span><input name="race" maxlength="80" value="<?= e((string) $an['race']) ?>"></label>
              <label class="form-control"><span>Effectif *</span><input type="number" name="effectif" min="1" max="100000" required value="<?= (int) $an['effectif'] ?>"></label>
              <label class="form-control"><span>Sexe *</span><select name="sexe" required><?php foreach (ElevageModel::SEXES as $sx): ?><option value="<?= e($sx) ?>" <?= $an['sexe'] === $sx ? 'selected' : '' ?>><?= e($sx) ?></option><?php endforeach; ?></select></label>
              <label class="form-control"><span>Destination *</span><select name="destination" required><?php foreach (ElevageModel::DESTINATIONS as $dst): ?><option value="<?= e($dst) ?>" <?= $an['destination'] === $dst ? 'selected' : '' ?>><?= e($dst) ?></option><?php endforeach; ?></select></label>
              <label class="form-control"><span>État sanitaire *</span><select name="etat_sante" required><?php foreach (ElevageModel::ETATS_SANTE as $st): ?><option value="<?= e($st) ?>" <?= $an['etat_sante'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></label>
              <label class="form-control"><span>Poids moyen (kg)</span><input type="number" name="poids_moyen_kg" min="0.01" step="0.01" value="<?= e((string) ($an['poids_moyen_kg'] ?? '')) ?>"></label>
              <label class="form-control"><span>Ration (kg/jour)</span><input type="number" name="ration_jour_kg" min="0" step="0.01" value="<?= e((string) ($an['ration_jour_kg'] ?? '')) ?>"></label>
            </div>
            <label class="form-control" style="margin-top:10px"><span>Notes</span><textarea name="notes" rows="2" maxlength="1500"><?= e((string) ($an['notes'] ?? '')) ?></textarea></label>
            <div class="form-foot elv-edit-foot" style="margin-top:12px">
              <button type="submit" class="primary-btn">Enregistrer</button>
              <button type="button" class="outline-btn" data-elv-edit-cancel>Annuler</button>
            </div>
          </form>
          <form method="post" action="<?= e(route('admin-elevage')) ?>" data-confirm-delete style="margin-top:8px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete_animal">
            <input type="hidden" name="id" value="<?= (int) $an['id'] ?>">
            <button type="submit" class="danger-btn">Supprimer cette fiche</button>
          </form>
        </details>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- Création Admin pour un agriculteur -->
  <section class="sheet" id="admin-ajouter-animal">
    <h2 class="section-title">Ajouter une fiche d'élevage (Administration)</h2>
    <form method="post" action="<?= e(route('admin-elevage')) ?>" enctype="multipart/form-data" data-elv-create-form>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="create_animal">
      <div class="form-grid">
        <label class="form-control">
          <span>Agriculteur propriétaire *</span>
          <select name="owner_id" required>
            <option value="">Choisir un agriculteur</option>
            <?php foreach ($farmers as $f): ?>
              <option value="<?= (int) $f['id'] ?>"><?= e((string) $f['username']) ?> (<?= e((string) $f['email']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control"><span>Nom / Troupeau *</span><input name="nom" minlength="2" maxlength="120" required placeholder="Ex. Troupeau Ovin Kairouan"></label>
        <label class="form-control"><span>Code / Boucle</span><input name="code_identification" maxlength="60" placeholder="Ex. TN-OV-01"></label>
        <label class="form-control"><span>Espèce *</span><select name="espece" required><?php foreach (ElevageModel::ESPECES as $esp): ?><option value="<?= e($esp) ?>"><?= e($esp) ?></option><?php endforeach; ?></select></label>
        <label class="form-control"><span>Race</span><input name="race" maxlength="80" placeholder="Ex. Barbarine"></label>
        <label class="form-control"><span>Effectif *</span><input type="number" name="effectif" min="1" max="100000" value="1" required></label>
        <label class="form-control"><span>Sexe *</span><select name="sexe" required><?php foreach (ElevageModel::SEXES as $sx): ?><option value="<?= e($sx) ?>"><?= e($sx) ?></option><?php endforeach; ?></select></label>
        <label class="form-control"><span>Destination *</span><select name="destination" required><?php foreach (ElevageModel::DESTINATIONS as $dst): ?><option value="<?= e($dst) ?>"><?= e($dst) ?></option><?php endforeach; ?></select></label>
        <label class="form-control"><span>État sanitaire *</span><select name="etat_sante" required><?php foreach (ElevageModel::ETATS_SANTE as $st): ?><option value="<?= e($st) ?>"><?= e($st) ?></option><?php endforeach; ?></select></label>
        <label class="form-control"><span>Ration (kg/jour)</span><input type="number" name="ration_jour_kg" min="0" step="0.01" placeholder="Ex. 25.00"></label>
      </div>
      <div class="form-foot" style="margin-top:14px">
        <button type="submit" class="primary-btn">Créer la fiche d'élevage</button>
      </div>
    </form>
  </section>

  <!-- Historique consolidé Soins vétérinaires & Productions -->
  <div class="elv-ops-grid" id="admin-soins-vet">
    <section class="sheet">
      <h2 class="section-title">Interventions vétérinaires récentes (<?= count($vetRecords) ?>)</h2>
      <?php if (!$vetRecords): ?>
        <p>Aucune intervention vétérinaire enregistrée.</p>
      <?php else: ?>
        <?php foreach (array_slice($vetRecords, 0, 15) as $vr): ?>
          <article class="elv-log-card">
            <div class="elv-log-head">
              <strong><?= e((string) $vr['animal_nom']) ?> (👤 <?= e((string) $vr['proprietaire']) ?>)</strong>
              <span class="elv-code-tag"><?= e($money((float) $vr['cout'])) ?></span>
            </div>
            <small><?= e((string) $vr['type_intervention']) ?> · 📅 <?= e((string) $vr['date_intervention']) ?><?= !empty($vr['prochain_rappel']) ? ' · 🔔 Rappel : ' . e((string) $vr['prochain_rappel']) : '' ?></small>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <section class="sheet">
      <h2 class="section-title">Relevés de production récents (<?= count($productions) ?>)</h2>
      <?php if (!$productions): ?>
        <p>Aucun relevé de production animale enregistré.</p>
      <?php else: ?>
        <?php foreach (array_slice($productions, 0, 15) as $pr): ?>
          <article class="elv-log-card">
            <div class="elv-log-head">
              <strong><?= e((string) $pr['animal_nom']) ?> (👤 <?= e((string) $pr['proprietaire']) ?>)</strong>
              <span class="elv-health-badge elv-health--ok"><?= e((string) $pr['type_production']) ?> : <?= number_format((float) $pr['quantite'], 1, ',', ' ') ?> <?= e((string) $pr['unite']) ?></span>
            </div>
            <small>📅 <?= e((string) $pr['date_production']) ?><?= !empty($pr['qualite_notes']) ? ' · ' . e((string) $pr['qualite_notes']) : '' ?></small>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>
</div>
