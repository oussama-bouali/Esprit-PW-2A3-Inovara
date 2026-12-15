<?php
/** Front Office — Élevage & Santé Animale : cheptel/troupeaux, carnet vétérinaire, journal de production et export Excel. */
$d = $context['data'];
$animals = $d['animals'] ?? [];
$allAnimals = $d['all_animals'] ?? [];
$vetRecords = $d['vet_records'] ?? [];
$productions = $d['productions'] ?? [];
$reminders = $d['reminders'] ?? [];
$parcelles = $d['parcelles'] ?? [];
$kpis = $d['kpis'] ?? [];
$filters = $d['filters'] ?? ['q' => '', 'espece' => '', 'etat_sante' => '', 'parcelle_id' => 0];
$today = (string) ($d['today'] ?? date('Y-m-d'));
$csrf = $context['csrf'] ?? '';
$mediaVer = (int) ($_SESSION['elv_media_v'] ?? 1);
$money = static fn(float $v): string => number_format($v, 2, ',', ' ') . ' DT';
$hasFilters = ($filters['q'] !== '' || $filters['espece'] !== '' || $filters['etat_sante'] !== '' || (int) $filters['parcelle_id'] > 0);
$hasOverdue = (bool) array_filter($reminders, static fn(array $r): bool => (int) ($r['jours_restants'] ?? 1) <= 0);
$healthClass = static fn(string $s): string => match ($s) {
    'Sain' => 'elv-health--ok',
    'Gestation' => 'elv-health--gest',
    'En traitement', 'Quarantaine' => 'elv-health--treat',
    default => 'elv-health--watch',
};
$unitLabel = static fn(string $espece): string => $espece === 'Apiculture (Ruches)' ? 'ruche(s)' : 'tête(s)';
?>
<div class="elv-page">
  <section class="hero" data-hero="elevage">
    <div class="eyebrow">Espace agriculteur › Élevage &amp; santé animale</div>
    <h1>Élevage &amp; santé animale</h1>
    <p>Pilotez votre cheptel et vos troupeaux, rattachez-les à vos parcelles de pâturage, tenez votre carnet sanitaire vétérinaire et suivez vos productions de lait, œufs, miel et naissances.</p>
    <div class="ag-export-bar">
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="primary-btn" href="#ajouter-animal">+ Ajouter un animal / troupeau</a>
        <a class="outline-btn" href="#carnet-veterinaire">Carnet vétérinaire (<?= count($vetRecords) ?>)</a>
        <a class="outline-btn" href="#journal-production">Productions (<?= count($productions) ?>)</a>
      </div>
      <?php
        $exportXlsxUrl = route('elevage') . '&export=xlsx';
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

  <?php if ($reminders): ?>
  <!-- Alertes & rappels vétérinaires prioritaires -->
  <section class="sheet elv-alert-sheet <?= $hasOverdue ? 'elv-alert-sheet--overdue' : '' ?>" id="alertes-veterinaires" aria-label="Rappels sanitaires et vétérinaires">
    <div class="elv-alert-head">
      <div class="elv-alert-title">
        <span class="elv-alert-ico" aria-hidden="true">🩺</span>
        <div>
          <h2 class="section-title" style="margin:0">Rappels vétérinaires &amp; vaccinations (<?= count($reminders) ?>)</h2>
          <p style="margin:2px 0 0;font-size:13.5px;color:#475a4e">Interventions prévues dans les 7 prochains jours ou arrivées à échéance.</p>
        </div>
      </div>
      <a class="outline-btn" href="#carnet-veterinaire">Enregistrer le soin</a>
    </div>
    <div class="elv-alert-grid">
      <?php foreach ($reminders as $rem):
        $days = (int) ($rem['jours_restants'] ?? 0);
        $tagTxt = $days < 0 ? ('En retard de ' . abs($days) . ' j') : ($days === 0 ? "Aujourd'hui" : ('Dans ' . $days . ' j'));
        $tagCls = $days <= 0 ? 'elv-health--treat' : 'elv-health--gest';
      ?>
        <article class="elv-reminder-card">
          <div class="elv-log-head">
            <strong><?= e((string) $rem['animal_nom']) ?></strong>
            <span class="elv-health-badge <?= $tagCls ?>"><?= e($tagTxt) ?></span>
          </div>
          <small><?= e((string) $rem['type_intervention']) ?> · Échéance : <strong><?= e((string) $rem['prochain_rappel']) ?></strong></small>
          <?php if (!empty($rem['veterinaire'])): ?><small>👨‍⚕️ <?= e((string) $rem['veterinaire']) ?></small><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- 4 KPIs Élevage -->
  <section class="ag-kpi-strip" aria-label="Indicateurs Élevage et Santé Animale">
    <article class="ag-kpi-card">
      <span class="ag-kpi-label">Effectif total</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_heads'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['total_lots'] ?? 0) ?> lot(s) / fiche(s) suivie(s)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--forest">
      <span class="ag-kpi-label">Bilan sanitaire</span>
      <strong class="ag-kpi-val"><?= number_format((float) ($kpis['healthy_rate'] ?? 100), 1, ',', ' ') ?> %</strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['attention_heads'] ?? 0) ?> sous suivi · <?= number_format((float) ($kpis['daily_feed_kg'] ?? 0), 1, ',', ' ') ?> kg/j ration</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--teal">
      <span class="ag-kpi-label">Carnet vétérinaire</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_vet'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= e($money((float) ($kpis['total_vet_cost'] ?? 0))) ?> en frais sanitaires</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--gold">
      <span class="ag-kpi-label">Production cumulée</span>
      <strong class="ag-kpi-val"><?= number_format((float) ($kpis['milk_liters'] ?? 0), 1, ',', ' ') ?> L</strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['eggs_count'] ?? 0) ?> œuf(s) · <?= number_format((float) ($kpis['honey_kg'] ?? 0), 1, ',', ' ') ?> kg miel · +<?= (int) ($kpis['births_count'] ?? 0) ?> naiss.</span>
    </article>
  </section>

  <?php if (!empty($kpis['by_species'])): ?>
  <!-- Répartition du cheptel par espèce -->
  <section class="sheet" aria-label="Répartition par espèce">
    <h2 class="section-title">Répartition du cheptel par espèce</h2>
    <div class="elv-species-bars">
      <?php
        $totHeads = max(1, (int) ($kpis['total_heads'] ?? 1));
        foreach ($kpis['by_species'] as $sp):
          $h = (int) $sp['nb_tetes'];
          $pct = min(100, round(($h / $totHeads) * 100, 1));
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

  <!-- Filtres Cheptel -->
  <section class="sheet" aria-label="Filtrer le cheptel">
    <h2 class="section-title">Rechercher &amp; filtrer mon cheptel</h2>
    <form method="get" action="index.php" class="elv-filter-grid">
      <input type="hidden" name="page" value="elevage">
      <label class="form-control">
        <span>Recherche</span>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nom, boucle TN-…, race…">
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
        <span>État de santé</span>
        <select name="etat_sante">
          <option value="">Tous les états</option>
          <?php foreach (ElevageModel::ETATS_SANTE as $st): ?>
            <option value="<?= e($st) ?>" <?= $filters['etat_sante'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="form-control">
        <span>Parcelle / Pâturage</span>
        <select name="parcelle_id">
          <option value="">Toutes les parcelles</option>
          <?php foreach ($parcelles as $parc): ?>
            <option value="<?= (int) $parc['id'] ?>" <?= (int) $filters['parcelle_id'] === (int) $parc['id'] ? 'selected' : '' ?>><?= e((string) $parc['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div style="display:flex;gap:8px;align-items:center">
        <button type="submit" class="primary-btn">Filtrer</button>
        <?php if ($hasFilters): ?>
          <a class="outline-btn" href="<?= e(route('elevage')) ?>">Réinitialiser</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <!-- Cartes et édition de mon cheptel -->
  <section class="sheet" id="mon-cheptel">
    <h2 class="section-title">Mon cheptel &amp; mes troupeaux (<?= count($animals) ?>)</h2>
    <?php if (!$animals): ?>
      <p>Aucun animal ou troupeau enregistré pour le moment. Utilisez le formulaire ci-dessous pour créer votre première fiche d'élevage.</p>
    <?php else: ?>
      <div class="elv-grid">
        <?php foreach ($animals as $an):
          $hasPhoto = !empty($an['has_photo']);
          $imgSrc = $hasPhoto
            ? route('elevage-media') . '&id=' . (int) $an['id'] . '&v=' . $mediaVer
            : 'public/stitch/assets/images/elevage-agrigreen.jpg';
          $uHead = $unitLabel((string) $an['espece']);
        ?>
        <article class="elv-card">
          <div class="elv-card-media">
            <img src="<?= e($imgSrc) ?>" alt="<?= e((string) $an['nom']) ?>" loading="lazy">
            <span class="elv-card-species"><?= e((string) $an['espece']) ?></span>
            <span class="elv-health-badge <?= $healthClass((string) $an['etat_sante']) ?>"><?= e((string) $an['etat_sante']) ?></span>
            <span class="elv-card-heads"><?= (int) $an['effectif'] ?> <?= e($uHead) ?></span>
          </div>
          <div class="elv-card-body">
            <div class="elv-card-title-row">
              <h3><?= e((string) $an['nom']) ?></h3>
              <?php if (!empty($an['code_identification'])): ?>
                <span class="elv-code-tag"><?= e((string) $an['code_identification']) ?></span>
              <?php endif; ?>
            </div>
            <div class="elv-card-meta">
              <?php if (!empty($an['race'])): ?><span>🏷️ <?= e((string) $an['race']) ?></span><?php endif; ?>
              <span>🎯 <?= e((string) $an['destination']) ?></span>
              <span>⚥ <?= e((string) $an['sexe']) ?></span>
              <?php if (!empty($an['parcelle_nom'])): ?><span>🌿 <?= e((string) $an['parcelle_nom']) ?></span><?php endif; ?>
              <?php if ($an['poids_moyen_kg'] !== null): ?><span>⚖️ <?= number_format((float) $an['poids_moyen_kg'], 1, ',', ' ') ?> kg</span><?php endif; ?>
              <?php if ($an['ration_jour_kg'] !== null): ?><span>🌾 <?= number_format((float) $an['ration_jour_kg'], 1, ',', ' ') ?> kg/j</span><?php endif; ?>
            </div>
            <div class="elv-card-meta">
              <span>🩺 <?= (int) $an['nb_soins'] ?> soin(s)</span>
              <span>🥛 <?= (int) $an['nb_productions'] ?> relevé(s)</span>
              <?php if (!empty($an['prochain_rappel'])): ?>
                <span>📅 Rappel : <?= e((string) $an['prochain_rappel']) ?></span>
              <?php endif; ?>
            </div>
            <?php if (!empty($an['notes'])): ?>
              <p class="elv-card-notes"><?= e((string) $an['notes']) ?></p>
            <?php endif; ?>

            <div class="elv-card-foot">
              <a class="elv-sell-link" href="<?= e(route('boutique') . '&prefill_animal=' . (int) $an['id'] . '#publier-produit') ?>">🛒 Vendre dans la Boutique</a>
            </div>

            <details class="mini-item" style="margin-top:8px">
              <summary>Modifier la fiche / photo</summary>
              <form method="post" action="<?= e(route('elevage')) ?>" enctype="multipart/form-data" style="margin-top:12px">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="update_animal">
                <input type="hidden" name="id" value="<?= (int) $an['id'] ?>">

                <div class="elv-photo-row">
                  <div class="elv-photo-preview" data-elv-photo-preview data-original-src="<?= e($imgSrc) ?>" data-original-alt="<?= e((string) $an['nom']) ?>">
                    <img src="<?= e($imgSrc) ?>" alt="<?= e((string) $an['nom']) ?>" loading="lazy">
                  </div>
                  <div style="flex:1;min-width:190px;display:flex;flex-direction:column;gap:8px">
                    <label class="form-control">
                      <span>Modifier la photo (JPG, PNG, WEBP)</span>
                      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-elv-photo-input>
                    </label>
                    <?php if ($hasPhoto): ?>
                      <label class="elv-remove-photo">
                        <input type="checkbox" name="remove_photo" value="1" data-elv-remove-photo>
                        <span>Supprimer la photo actuelle</span>
                      </label>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="form-grid">
                  <label class="form-control"><span>Nom / Lot *</span><input name="nom" minlength="2" maxlength="120" required value="<?= e((string) $an['nom']) ?>"></label>
                  <label class="form-control"><span>Code / Boucle</span><input name="code_identification" maxlength="60" value="<?= e((string) $an['code_identification']) ?>"></label>
                  <label class="form-control"><span>Espèce *</span><select name="espece" required><?php foreach (ElevageModel::ESPECES as $esp): ?><option value="<?= e($esp) ?>" <?= $an['espece'] === $esp ? 'selected' : '' ?>><?= e($esp) ?></option><?php endforeach; ?></select></label>
                  <label class="form-control"><span>Race</span><input name="race" maxlength="80" value="<?= e((string) $an['race']) ?>"></label>
                  <label class="form-control"><span>Effectif *</span><input type="number" name="effectif" min="1" max="100000" required value="<?= (int) $an['effectif'] ?>"></label>
                  <label class="form-control"><span>Sexe / Lot *</span><select name="sexe" required><?php foreach (ElevageModel::SEXES as $sx): ?><option value="<?= e($sx) ?>" <?= $an['sexe'] === $sx ? 'selected' : '' ?>><?= e($sx) ?></option><?php endforeach; ?></select></label>
                  <label class="form-control"><span>Destination *</span><select name="destination" required><?php foreach (ElevageModel::DESTINATIONS as $dst): ?><option value="<?= e($dst) ?>" <?= $an['destination'] === $dst ? 'selected' : '' ?>><?= e($dst) ?></option><?php endforeach; ?></select></label>
                  <label class="form-control"><span>État de santé *</span><select name="etat_sante" required><?php foreach (ElevageModel::ETATS_SANTE as $st): ?><option value="<?= e($st) ?>" <?= $an['etat_sante'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></label>
                  <label class="form-control"><span>Parcelle / Pâturage</span><select name="parcelle_id"><option value="">Aucune parcelle</option><?php foreach ($parcelles as $parc): ?><option value="<?= (int) $parc['id'] ?>" <?= (int) ($an['parcelle_id'] ?? 0) === (int) $parc['id'] ? 'selected' : '' ?>><?= e((string) $parc['nom']) ?></option><?php endforeach; ?></select></label>
                  <label class="form-control"><span>Naissance / Acquisition</span><input type="date" name="date_naissance" max="<?= e($today) ?>" value="<?= e((string) ($an['date_naissance'] ?? '')) ?>"></label>
                  <label class="form-control"><span>Poids moyen (kg)</span><input type="number" name="poids_moyen_kg" min="0.01" max="9999.99" step="0.01" value="<?= e((string) ($an['poids_moyen_kg'] ?? '')) ?>"></label>
                  <label class="form-control"><span>Ration (kg/jour)</span><input type="number" name="ration_jour_kg" min="0" max="99999.99" step="0.01" value="<?= e((string) ($an['ration_jour_kg'] ?? '')) ?>"></label>
                </div>
                <label class="form-control" style="margin-top:10px"><span>Notes d'élevage</span><textarea name="notes" rows="2" maxlength="1500"><?= e((string) ($an['notes'] ?? '')) ?></textarea></label>
                <div class="form-foot elv-edit-foot" style="margin-top:12px">
                  <button type="submit" class="primary-btn">Enregistrer</button>
                  <button type="button" class="outline-btn" data-elv-edit-cancel>Annuler</button>
                </div>
              </form>
              <form method="post" action="<?= e(route('elevage')) ?>" data-confirm-delete style="margin-top:8px">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_animal">
                <input type="hidden" name="id" value="<?= (int) $an['id'] ?>">
                <button type="submit" class="danger-btn">Supprimer la fiche</button>
              </form>
            </details>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Ajouter un nouvel animal / troupeau -->
  <section class="sheet" id="ajouter-animal">
    <h2 class="section-title">Ajouter un animal ou un troupeau</h2>
    <p>Créez une fiche individuelle (vache, reproducteur, cheval) ou un lot groupé (troupeau ovin, poulailler, rucher) et rattachez-le à une parcelle.</p>
    <form method="post" action="<?= e(route('elevage')) ?>" enctype="multipart/form-data" data-elv-create-form>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="create_animal">

      <div class="elv-photo-row">
        <div class="elv-photo-preview" data-elv-photo-preview>Aperçu photo</div>
        <label class="form-control" style="flex:1;min-width:220px">
          <span>Photo de l'animal / troupeau (JPG, PNG, WEBP — facultatif)</span>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-elv-photo-input>
        </label>
      </div>

      <div class="form-grid">
        <label class="form-control">
          <span>Nom de l'animal ou du troupeau *</span>
          <input name="nom" minlength="2" maxlength="120" required placeholder="Ex. Troupeau Brebis Barbarines Nord, Vache Yasmina…">
        </label>
        <label class="form-control">
          <span>Code / Boucle d'identification</span>
          <input name="code_identification" maxlength="60" placeholder="Ex. TN-OV-2026-04">
        </label>
        <label class="form-control">
          <span>Espèce *</span>
          <select name="espece" required>
            <option value="">Choisir une espèce</option>
            <?php foreach (ElevageModel::ESPECES as $esp): ?>
              <option value="<?= e($esp) ?>"><?= e($esp) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Race / Souche</span>
          <input name="race" maxlength="80" placeholder="Ex. Barbarine, Holstein, Noire de Thibar, Locale…">
        </label>
        <label class="form-control">
          <span>Effectif (têtes / ruches) *</span>
          <input type="number" name="effectif" min="1" max="100000" value="1" required>
        </label>
        <label class="form-control">
          <span>Sexe / Composition *</span>
          <select name="sexe" required>
            <?php foreach (ElevageModel::SEXES as $sx): ?>
              <option value="<?= e($sx) ?>"><?= e($sx) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Destination principale *</span>
          <select name="destination" required>
            <?php foreach (ElevageModel::DESTINATIONS as $dst): ?>
              <option value="<?= e($dst) ?>"><?= e($dst) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>État de santé actuel *</span>
          <select name="etat_sante" required>
            <?php foreach (ElevageModel::ETATS_SANTE as $st): ?>
              <option value="<?= e($st) ?>"><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Parcelle de pâturage / Abri</span>
          <select name="parcelle_id">
            <option value="">Aucune parcelle associée</option>
            <?php foreach ($parcelles as $parc): ?>
              <option value="<?= (int) $parc['id'] ?>"><?= e((string) $parc['nom']) ?> (<?= e((string) $parc['localisation']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Date de naissance / d'acquisition</span>
          <input type="date" name="date_naissance" max="<?= e($today) ?>">
        </label>
        <label class="form-control">
          <span>Poids moyen (kg — facultatif)</span>
          <input type="number" name="poids_moyen_kg" min="0.01" max="9999.99" step="0.01" placeholder="Ex. 55.00">
        </label>
        <label class="form-control">
          <span>Ration alimentaire globale (kg/jour)</span>
          <input type="number" name="ration_jour_kg" min="0" max="99999.99" step="0.01" placeholder="Ex. 35.00">
        </label>
      </div>
      <label class="form-control" style="margin-top:12px">
        <span>Notes &amp; alimentation (facultatif)</span>
        <textarea name="notes" rows="2" maxlength="1500" placeholder="Origine, régime fourrager, abri, particularités sanitaires…"></textarea>
      </label>
      <div class="form-foot" style="margin-top:14px">
        <button type="submit" class="primary-btn">Enregistrer la fiche d'élevage</button>
      </div>
    </form>
  </section>

  <!-- Deux colonnes opérationnelles : Carnet Sanitaire Vétérinaire (gauche) & Journal de Production (droite) -->
  <div class="elv-ops-grid">
    <!-- Carnet Vétérinaire -->
    <section class="sheet" id="carnet-veterinaire">
      <h2 class="section-title">Carnet sanitaire &amp; soins vétérinaires</h2>
      <?php if (!$allAnimals): ?>
        <p>Ajoutez d'abord un animal ou un troupeau pour enregistrer des interventions vétérinaires.</p>
      <?php else: ?>
        <form method="post" action="<?= e(route('elevage')) ?>" data-elv-vet-form data-today="<?= e($today) ?>">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="create_vet">
          <div class="form-grid">
            <label class="form-control">
              <span>Animal / Troupeau *</span>
              <select name="animal_id" required>
                <option value="">Choisir une fiche</option>
                <?php foreach ($allAnimals as $an): ?>
                  <option value="<?= (int) $an['id'] ?>"><?= e((string) $an['nom']) ?> (<?= (int) $an['effectif'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="form-control">
              <span>Intervention *</span>
              <select name="type_intervention" required>
                <?php foreach (ElevageModel::TYPES_INTERVENTION as $ti): ?>
                  <option value="<?= e($ti) ?>"><?= e($ti) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="form-control">
              <span>Date du soin *</span>
              <input type="date" name="date_intervention" max="<?= e($today) ?>" value="<?= e($today) ?>" required>
            </label>
            <label class="form-control">
              <span>Prochain rappel (alerte cloche)</span>
              <input type="date" name="prochain_rappel">
            </label>
            <label class="form-control">
              <span>Vétérinaire / Clinique</span>
              <input name="veterinaire" maxlength="100" placeholder="Ex. Dr. Ben Ali">
            </label>
            <label class="form-control">
              <span>Coût (DT)</span>
              <input type="number" name="cout" min="0" step="0.01" value="0.00">
            </label>
          </div>
          <label class="form-control" style="margin-top:10px">
            <span>Mettre à jour l'état de santé du troupeau (facultatif)</span>
            <select name="nouvel_etat_sante">
              <option value="">Ne pas modifier l'état actuel</option>
              <?php foreach (ElevageModel::ETATS_SANTE as $st): ?>
                <option value="<?= e($st) ?>"><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="form-control" style="margin-top:10px">
            <span>Vaccin, posologie ou diagnostic</span>
            <input name="observations" maxlength="500" placeholder="Ex. Vaccin entérotoxémie 2 ml/tête, lot RAS">
          </label>
          <div class="form-foot" style="margin-top:12px">
            <button type="submit" class="primary-btn">Ajouter au carnet sanitaire</button>
          </div>
        </form>
      <?php endif; ?>

      <div class="elv-log-list">
        <?php if (!$vetRecords): ?>
          <p style="margin:4px 0 0;color:#52675a">Aucun soin vétérinaire enregistré.</p>
        <?php else: ?>
          <?php foreach (array_slice($vetRecords, 0, 12) as $vr): ?>
            <article class="elv-log-card">
              <div class="elv-log-head">
                <strong><?= e((string) $vr['animal_nom']) ?> · <?= e((string) $vr['type_intervention']) ?></strong>
                <span class="elv-code-tag"><?= e($money((float) $vr['cout'])) ?></span>
              </div>
              <small>📅 Soin : <?= e((string) $vr['date_intervention']) ?><?= !empty($vr['prochain_rappel']) ? ' · 🔔 Rappel : ' . e((string) $vr['prochain_rappel']) : '' ?><?= !empty($vr['veterinaire']) ? ' · 👨‍⚕️ ' . e((string) $vr['veterinaire']) : '' ?></small>
              <?php if (!empty($vr['observations'])): ?><small>📝 <?= e((string) $vr['observations']) ?></small><?php endif; ?>
              <form method="post" action="<?= e(route('elevage')) ?>" data-confirm-delete style="margin-top:4px">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_vet">
                <input type="hidden" name="id" value="<?= (int) $vr['id'] ?>">
                <button type="submit" class="danger-btn" style="padding:5px 10px;font-size:12px">Supprimer</button>
              </form>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <!-- Journal de Production Animale -->
    <section class="sheet" id="journal-production">
      <h2 class="section-title">Journal de production animale</h2>
      <?php if (!$allAnimals): ?>
        <p>Ajoutez d'abord un animal ou un troupeau pour enregistrer des relevés de production.</p>
      <?php else: ?>
        <form method="post" action="<?= e(route('elevage')) ?>" data-elv-prod-form data-today="<?= e($today) ?>">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="create_prod">
          <div class="form-grid">
            <label class="form-control">
              <span>Animal / Troupeau *</span>
              <select name="animal_id" required>
                <option value="">Choisir une fiche</option>
                <?php foreach ($allAnimals as $an): ?>
                  <option value="<?= (int) $an['id'] ?>"><?= e((string) $an['nom']) ?> (<?= (int) $an['effectif'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="form-control">
              <span>Type de production *</span>
              <select name="type_production" required data-elv-prod-type>
                <?php foreach (ElevageModel::TYPES_PRODUCTION as $tp): ?>
                  <option value="<?= e($tp) ?>"><?= e($tp) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="form-control">
              <span>Quantité produite *</span>
              <span class="elv-qty-wrap">
                <input type="number" name="quantite" min="0.01" max="9999999" step="0.01" required placeholder="Ex. 24">
                <span class="elv-unit-pill" data-elv-unit-badge>L</span>
              </span>
            </label>
            <label class="form-control">
              <span>Date du relevé *</span>
              <input type="date" name="date_production" max="<?= e($today) ?>" value="<?= e($today) ?>" required>
            </label>
          </div>
          <label class="elv-birth-sync" data-elv-birth-sync hidden>
            <input type="checkbox" name="sync_effectif" value="1" checked>
            <span>Ajouter automatiquement ces naissances à l'effectif du troupeau</span>
          </label>
          <label class="form-control" style="margin-top:10px">
            <span>Observations / Qualité (facultatif)</span>
            <input name="qualite_notes" maxlength="250" placeholder="Ex. Traite du matin, miel toutes fleurs, agnelage…">
          </label>
          <div class="form-foot" style="margin-top:12px">
            <button type="submit" class="primary-btn">Enregistrer le relevé</button>
          </div>
        </form>
      <?php endif; ?>

      <div class="elv-log-list">
        <?php if (!$productions): ?>
          <p style="margin:4px 0 0;color:#52675a">Aucun relevé de production enregistré.</p>
        <?php else: ?>
          <?php foreach (array_slice($productions, 0, 12) as $pr):
            $isInt = in_array($pr['type_production'], ['Œufs', 'Naissances'], true);
            $qFmt = $isInt ? (string) (int) round((float) $pr['quantite']) : number_format((float) $pr['quantite'], 2, ',', ' ');
          ?>
            <article class="elv-log-card">
              <div class="elv-log-head">
                <strong><?= e((string) $pr['animal_nom']) ?> · <?= e((string) $pr['type_production']) ?></strong>
                <span class="elv-health-badge elv-health--ok">+<?= e($qFmt) ?> <?= e((string) $pr['unite']) ?></span>
              </div>
              <small>📅 Date : <?= e((string) $pr['date_production']) ?><?= !empty($pr['qualite_notes']) ? ' · 💬 ' . e((string) $pr['qualite_notes']) : '' ?></small>
              <form method="post" action="<?= e(route('elevage')) ?>" data-confirm-delete style="margin-top:4px">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_prod">
                <input type="hidden" name="id" value="<?= (int) $pr['id'] ?>">
                <button type="submit" class="danger-btn" style="padding:5px 10px;font-size:12px">Supprimer</button>
              </form>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
