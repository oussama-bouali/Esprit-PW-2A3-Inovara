<?php
/**
 * app/Views/front/pages/irrigation.php
 * Module B — Gestion complète de l'irrigation (Plans d'irrigation, Arrosages, Alertes & Statistiques).
 * Vue MVC pure : aucune requête SQL, affichage échappé par e() / htmlspecialchars().
 */

/** @var IrrigationPlanModel[] $plans */
/** @var IrrigationPlanModel[] $allUserPlans */
/** @var ArrosageModel[] $arrosages */
/** @var IrrigationPlanModel[] $duePlans */
/** @var IrrigationPlanModel|null $editPlan */
/** @var ArrosageModel|null $editArrosage */
$plans                = $context['plans'] ?? [];
$allUserPlans         = $context['allUserPlans'] ?? [];
$arrosages            = $context['arrosages'] ?? [];
$stats                = $context['stats'] ?? ['total_plans' => 0, 'active_plans' => 0, 'total_parcelles' => 0, 'arrosages_effectues' => 0, 'total_eau_m3' => 0.0, 'total_duree_min' => 0, 'eco_ratio' => 0];
$duePlans             = $context['duePlans'] ?? [];
$waterByParcel        = $context['waterByParcel'] ?? [];
$editPlan             = $context['editPlan'] ?? null;
$editArrosage         = $context['editArrosage'] ?? null;
$planErrors           = $context['planErrors'] ?? [];
$planOld              = $context['planOld'] ?? [];
$arrosageErrors       = $context['arrosageErrors'] ?? [];
$arrosageOld          = $context['arrosageOld'] ?? [];
$planSearch           = $context['planSearch'] ?? '';
$planStatut           = $context['planStatut'] ?? '';
$planMethode          = $context['planMethode'] ?? '';
$arrParcelle          = $context['arrParcelle'] ?? '';
$arrStatut            = $context['arrStatut'] ?? '';
$methodes             = $context['methodes'] ?? IrrigationController::METHODES;
$statutsPlan          = $context['statutsPlan'] ?? IrrigationController::STATUTS_PLAN;
$statutsArrosage      = $context['statutsArrosage'] ?? IrrigationController::STATUTS_ARROSAGE;
$parcellesSuggestions = $context['parcellesSuggestions'] ?? IrrigationController::PARCELLES_SUGGESTIONS;
$csrfToken            = $context['csrfToken'] ?? '';

$isEditPlan = $editPlan !== null;
$planVal = function (string $key, string $default = '') use ($planOld, $editPlan, $isEditPlan): string {
    if (isset($planOld[$key])) {
        return (string) $planOld[$key];
    }
    if ($isEditPlan) {
        return match ($key) {
            'nom'                => $editPlan->getNom(),
            'parcelle_code'      => $editPlan->getParcelleCode(),
            'culture'            => $editPlan->getCulture(),
            'methode'            => $editPlan->getMethode(),
            'frequence_jours'    => (string) $editPlan->getFrequenceJours(),
            'quantite_prevue_m3' => (string) $editPlan->getQuantitePrevueM3(),
            'duree_prevue_min'   => (string) $editPlan->getDureePrevueMin(),
            'prochain_arrosage'  => (string) ($editPlan->getProchainArrosage() ?? ''),
            'statut'             => $editPlan->getStatut(),
            'notes'              => $editPlan->getNotes(),
            default              => $default,
        };
    }
    return $default;
};

$isEditArr = $editArrosage !== null;
$arrVal = function (string $key, string $default = '') use ($arrosageOld, $editArrosage, $isEditArr): string {
    if (isset($arrosageOld[$key])) {
        return (string) $arrosageOld[$key];
    }
    if ($isEditArr) {
        return match ($key) {
            'plan_id'         => $editArrosage->getPlanId() !== null ? (string) $editArrosage->getPlanId() : '',
            'parcelle_code'   => $editArrosage->getParcelleCode(),
            'date_arrosage'   => $editArrosage->getDateArrosage(),
            'heure_arrosage'  => substr($editArrosage->getHeureArrosage(), 0, 5),
            'quantite_eau_m3' => (string) $editArrosage->getQuantiteEauM3(),
            'duree_minutes'   => (string) $editArrosage->getDureeMinutes(),
            'methode'         => $editArrosage->getMethode(),
            'statut'          => $editArrosage->getStatut(),
            'observations'    => $editArrosage->getObservations(),
            default           => $default,
        };
    }
    return $default;
};

$showPlanForm = $isEditPlan || !empty($planErrors);
$today = date('Y-m-d');
$maxParcelVolume = 1.0;
foreach ($waterByParcel as $wp) {
    if ((float) $wp['volume_m3'] > $maxParcelVolume) {
        $maxParcelVolume = (float) $wp['volume_m3'];
    }
}
?>

<section class="hero" data-hero="irrigation">
  <div class="eyebrow">Accueil › Module B · Irrigation</div>
  <h1>Gestion de l'irrigation</h1>
  <p>Planifiez vos arrosages, optimisez votre consommation d'eau et suivez l'historique complet de chaque parcelle.</p>
</section>

<?php if (!empty($duePlans)): ?>
  <div class="alert-box alert-warning" role="alert">
    <strong>💧 Rappel d'irrigation (<?= count($duePlans) ?> plan<?= count($duePlans) > 1 ? 's' : '' ?> à traiter) :</strong>
    <?php foreach ($duePlans as $dp): ?>
      <div class="due-line">
        • <strong><?= e($dp->getNom()) ?></strong> (Parcelle <?= e($dp->getParcelleCode()) ?> · <?= e($dp->getCulture()) ?>) — prévu le <strong><?= e($dp->getProchainArrosage()) ?></strong>
        (<?= number_format($dp->getQuantitePrevueM3(), 1, ',', ' ') ?> m³, <?= $dp->getDureePrevueMin() ?> min).
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="kpi-grid kpi-grid-5">
  <div class="kpi">
    <div class="kpi-icon">💧</div>
    <div><strong><?= (int) $stats['total_plans'] ?></strong><span>Plans d'irrigation</span></div>
  </div>
  <div class="kpi">
    <div class="kpi-icon">☘</div>
    <div><strong><?= (int) $stats['active_plans'] ?></strong><span>Plans actifs</span></div>
  </div>
  <div class="kpi">
    <div class="kpi-icon">▦</div>
    <div><strong><?= (int) $stats['total_parcelles'] ?></strong><span>Parcelles irriguées</span></div>
  </div>
  <div class="kpi">
    <div class="kpi-icon">▤</div>
    <div><strong><?= (int) $stats['arrosages_effectues'] ?></strong><span>Arrosages effectués</span></div>
  </div>
  <div class="kpi">
    <div class="kpi-icon">🌊</div>
    <div>
      <strong><?= number_format((float) $stats['total_eau_m3'], 1, ',', ' ') ?> m³</strong>
      <span>Volume consommé · <?= (int) $stats['eco_ratio'] ?>% éco</span>
    </div>
  </div>
</div>

<!-- ====================================================================== -->
<!-- SECTION 1 : PLANS D'IRRIGATION (CRUD COMPLET)                           -->
<!-- ====================================================================== -->
<section class="sheet" id="section-plans">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Mes plans d'irrigation</h2>
      <p class="subtitle">Créez, modifiez, activez, désactivez ou supprimez vos programmes d'arrosage récurrents.</p>
    </div>
    <div class="action-bar">
      <button type="button" class="primary-btn" id="toggle-plan-form" aria-expanded="<?= $showPlanForm ? 'true' : 'false' ?>">
        <?= $isEditPlan ? '✎ Modification en cours' : '＋ Créer un plan' ?>
      </button>
    </div>
  </div>

  <!-- Formulaire Création / Modification de Plan -->
  <div class="collapsible-form <?= $showPlanForm ? 'is-open' : '' ?>" id="plan-form-panel">
    <div class="form-panel-header">
      <h3><?= $isEditPlan ? 'Modifier le plan « ' . e($editPlan->getNom()) . ' »' : 'Nouveau plan d\'irrigation' ?></h3>
      <?php if ($isEditPlan): ?>
        <a href="<?= route('irrigation') ?>" class="ghost-btn">Annuler l'édition</a>
      <?php endif; ?>
    </div>

    <?php if (!empty($planErrors)): ?>
      <div class="alert-box alert-error" role="alert">
        <?php foreach ($planErrors as $err): ?>
          <div>• <?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= route('irrigation') ?>" class="validated-form" data-validate="irrigation-plan" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="irrigation_action" value="<?= $isEditPlan ? 'update_plan' : 'create_plan' ?>">
      <?php if ($isEditPlan): ?>
        <input type="hidden" name="id" value="<?= $editPlan->getId() ?>">
      <?php endif; ?>

      <div class="form-grid">
        <div class="form-control">
          <label for="plan-nom">Nom du plan *</label>
          <input type="text" id="plan-nom" name="nom" required minlength="3" maxlength="100" value="<?= e($planVal('nom')) ?>" placeholder="ex : Plan Tomate P002">
          <span class="field-error" data-error-for="nom"></span>
        </div>

        <div class="form-control">
          <label for="plan-parcelle">Code parcelle *</label>
          <input type="text" id="plan-parcelle" name="parcelle_code" list="parcelles-list" required pattern="^[A-Za-z0-9\-]{2,20}$" value="<?= e($planVal('parcelle_code')) ?>" placeholder="ex : P001">
          <datalist id="parcelles-list">
            <?php foreach ($parcellesSuggestions as $code => $label): ?>
              <option value="<?= e($code) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </datalist>
          <span class="field-error" data-error-for="parcelle_code"></span>
        </div>

        <div class="form-control">
          <label for="plan-culture">Culture *</label>
          <input type="text" id="plan-culture" name="culture" required minlength="2" maxlength="80" value="<?= e($planVal('culture')) ?>" placeholder="ex : Tomate, Olivier, Blé">
          <span class="field-error" data-error-for="culture"></span>
        </div>

        <div class="form-control">
          <label for="plan-methode">Méthode d'irrigation *</label>
          <?php $curMeth = $planVal('methode', 'Goutte-à-goutte'); ?>
          <select id="plan-methode" name="methode" required>
            <?php foreach ($methodes as $m): ?>
              <option value="<?= e($m) ?>" <?= $curMeth === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="field-error" data-error-for="methode"></span>
        </div>

        <div class="form-control">
          <label for="plan-freq">Fréquence (tous les X jours) *</label>
          <input type="number" id="plan-freq" name="frequence_jours" required min="1" max="60" value="<?= e($planVal('frequence_jours', '2')) ?>">
          <span class="field-error" data-error-for="frequence_jours"></span>
        </div>

        <div class="form-control">
          <label for="plan-qte">Volume prévu par arrosage (m³) *</label>
          <input type="number" id="plan-qte" name="quantite_prevue_m3" required step="0.1" min="0.1" max="5000" value="<?= e($planVal('quantite_prevue_m3', '15')) ?>">
          <span class="field-error" data-error-for="quantite_prevue_m3"></span>
        </div>

        <div class="form-control">
          <label for="plan-duree">Durée prévue (minutes) *</label>
          <input type="number" id="plan-duree" name="duree_prevue_min" required min="5" max="1440" value="<?= e($planVal('duree_prevue_min', '45')) ?>">
          <span class="field-error" data-error-for="duree_prevue_min"></span>
        </div>

        <div class="form-control">
          <label for="plan-next">Prochain arrosage prévu</label>
          <input type="date" id="plan-next" name="prochain_arrosage" value="<?= e($planVal('prochain_arrosage', $today)) ?>">
          <span class="field-error" data-error-for="prochain_arrosage"></span>
        </div>

        <div class="form-control">
          <label for="plan-statut">Statut *</label>
          <?php $curPlanStatut = $planVal('statut', 'Actif'); ?>
          <select id="plan-statut" name="statut" required>
            <?php foreach ($statutsPlan as $st): ?>
              <option value="<?= e($st) ?>" <?= $curPlanStatut === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-control form-control-full">
          <label for="plan-notes">Notes agronomiques (optionnel, max. 500 car.)</label>
          <textarea id="plan-notes" name="notes" rows="2" maxlength="500" placeholder="Horaires recommandés, débit des goutteurs, recommandations…"><?= e($planVal('notes')) ?></textarea>
          <span class="field-error" data-error-for="notes"></span>
        </div>
      </div>

      <div class="form-foot">
        <button type="submit" class="primary-btn"><?= $isEditPlan ? 'Mettre à jour le plan' : 'Enregistrer le plan' ?></button>
      </div>
    </form>
  </div>

  <!-- Barre de recherche et filtres (GET) -->
  <form method="GET" action="index.php" class="action-bar filter-inline filter-bar-spaced">
    <input type="hidden" name="page" value="irrigation">
    <input class="field-search" type="search" name="q_plan" value="<?= e($planSearch) ?>" placeholder="Rechercher un plan, parcelle ou culture…">
    <select name="methode_plan" class="filter-select" aria-label="Filtrer par méthode">
      <option value="">Toutes les méthodes</option>
      <?php foreach ($methodes as $m): ?>
        <option value="<?= e($m) ?>" <?= $planMethode === $m ? 'selected' : '' ?>><?= e($m) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="statut_plan" class="filter-select" aria-label="Filtrer par statut">
      <option value="">Tous les statuts</option>
      <?php foreach ($statutsPlan as $st): ?>
        <option value="<?= e($st) ?>" <?= $planStatut === $st ? 'selected' : '' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="outline-btn">Filtrer</button>
    <?php if ($planSearch !== '' || $planStatut !== '' || $planMethode !== ''): ?>
      <a href="<?= route('irrigation') ?>" class="ghost-btn">Réinitialiser</a>
    <?php endif; ?>
  </form>

  <!-- Tableau des plans d'irrigation -->
  <div class="table-scroll">
    <table class="data-table" id="table-plans">
      <thead>
        <tr>
          <th>Plan</th>
          <th>Parcelle</th>
          <th>Culture</th>
          <th>Méthode</th>
          <th>Fréquence &amp; Dose</th>
          <th>Prochain arrosage</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($plans)): ?>
          <tr>
            <td colspan="8" class="empty-cell">Aucun plan d'irrigation enregistré. Cliquez sur « ＋ Créer un plan » pour commencer.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($plans as $p): ?>
            <?php
              $isDue = $p->getStatut() === 'Actif' && $p->getProchainArrosage() !== null && $p->getProchainArrosage() <= $today;
              $isEco = in_array($p->getMethode(), ['Goutte-à-goutte', 'Micro-aspersion'], true);
            ?>
            <tr>
              <td>
                <strong><?= e($p->getNom()) ?></strong>
                <?php if ($p->getNotes() !== ''): ?>
                  <div class="small-muted"><?= e($p->getNotes()) ?></div>
                <?php endif; ?>
              </td>
              <td><strong><?= e($p->getParcelleCode()) ?></strong></td>
              <td><?= e($p->getCulture()) ?></td>
              <td>
                <?= e($p->getMethode()) ?>
                <?php if ($isEco): ?><span class="eco-tag">Éco</span><?php endif; ?>
              </td>
              <td>
                Tous les <?= $p->getFrequenceJours() ?> jour<?= $p->getFrequenceJours() > 1 ? 's' : '' ?>
                <div class="small-muted"><?= number_format($p->getQuantitePrevueM3(), 1, ',', ' ') ?> m³ · <?= $p->getDureePrevueMin() ?> min</div>
              </td>
              <td>
                <?php if ($p->getProchainArrosage()): ?>
                  <span class="<?= $isDue ? 'due-badge' : '' ?>">
                    <?= e($p->getProchainArrosage()) ?><?= $isDue ? ' (À faire)' : '' ?>
                  </span>
                <?php else: ?>
                  <span class="small-muted">Non planifié</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="status <?= $p->getStatut() === 'Actif' ? '' : 'muted' ?>"><?= e($p->getStatut()) ?></span>
              </td>
              <td>
                <div class="actions">
                  <a class="outline-btn" href="<?= route('irrigation') ?>&amp;edit_plan=<?= $p->getId() ?>#section-plans">Modifier</a>

                  <form method="POST" action="<?= route('irrigation') ?>" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="irrigation_action" value="toggle_plan">
                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                    <button type="submit" class="ghost-btn">
                      <?= $p->getStatut() === 'Actif' ? 'Désactiver' : 'Activer' ?>
                    </button>
                  </form>

                  <form method="POST" action="<?= route('irrigation') ?>" class="inline-form" data-confirm-delete="le plan « <?= e($p->getNom()) ?> »">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="irrigation_action" value="delete_plan">
                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                    <button type="submit" class="danger-btn">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- ====================================================================== -->
<!-- SECTION 2 : ENREGISTRER UN ARROSAGE + HISTORIQUE & CONSOMMATION         -->
<!-- ====================================================================== -->
<div class="two-grid" id="section-arrosages">
  <!-- Formulaire Enregistrer / Modifier un arrosage -->
  <section class="sheet">
    <div class="section-heading">
      <div>
        <h2 class="section-title"><?= $isEditArr ? 'Modifier l\'arrosage #' . $editArrosage->getId() : 'Enregistrer un arrosage' ?></h2>
        <p class="subtitle">Sélectionnez un plan existant pour pré-remplir automatiquement les valeurs, ou saisissez un arrosage libre.</p>
      </div>
      <?php if ($isEditArr): ?>
        <a href="<?= route('irrigation') ?>#section-arrosages" class="ghost-btn">Annuler</a>
      <?php endif; ?>
    </div>

    <?php if (!empty($arrosageErrors)): ?>
      <div class="alert-box alert-error" role="alert">
        <?php foreach ($arrosageErrors as $err): ?>
          <div>• <?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= route('irrigation') ?>#section-arrosages" class="validated-form" data-validate="arrosage" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="irrigation_action" value="<?= $isEditArr ? 'update_arrosage' : 'create_arrosage' ?>">
      <?php if ($isEditArr): ?>
        <input type="hidden" name="id" value="<?= $editArrosage->getId() ?>">
      <?php endif; ?>

      <div class="form-grid">
        <div class="form-control form-control-full">
          <label for="arr-plan">Plan d'irrigation associé (optionnel)</label>
          <?php $curPlanId = $arrVal('plan_id'); ?>
          <select id="arr-plan" name="plan_id" data-autofill-plan>
            <option value="">— Arrosage hors plan —</option>
            <?php foreach ($allUserPlans as $up): ?>
              <option
                value="<?= $up->getId() ?>"
                data-parcelle="<?= e($up->getParcelleCode()) ?>"
                data-methode="<?= e($up->getMethode()) ?>"
                data-quantite="<?= e((string) $up->getQuantitePrevueM3()) ?>"
                data-duree="<?= e((string) $up->getDureePrevueMin()) ?>"
                <?= $curPlanId === (string) $up->getId() ? 'selected' : '' ?>
              >
                <?= e($up->getNom()) ?> (<?= e($up->getParcelleCode()) ?> · <?= e($up->getMethode()) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-control">
          <label for="arr-parcelle">Parcelle *</label>
          <input type="text" id="arr-parcelle" name="parcelle_code" list="parcelles-list" required pattern="^[A-Za-z0-9\-]{2,20}$" value="<?= e($arrVal('parcelle_code')) ?>" placeholder="ex : P002">
          <span class="field-error" data-error-for="parcelle_code"></span>
        </div>

        <div class="form-control">
          <label for="arr-methode">Méthode *</label>
          <?php $curArrMeth = $arrVal('methode', 'Goutte-à-goutte'); ?>
          <select id="arr-methode" name="methode" required>
            <?php foreach ($methodes as $m): ?>
              <option value="<?= e($m) ?>" <?= $curArrMeth === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-control">
          <label for="arr-date">Date *</label>
          <input type="date" id="arr-date" name="date_arrosage" required value="<?= e($arrVal('date_arrosage', $today)) ?>">
          <span class="field-error" data-error-for="date_arrosage"></span>
        </div>

        <div class="form-control">
          <label for="arr-heure">Heure *</label>
          <input type="time" id="arr-heure" name="heure_arrosage" required value="<?= e($arrVal('heure_arrosage', '06:30')) ?>">
          <span class="field-error" data-error-for="heure_arrosage"></span>
        </div>

        <div class="form-control">
          <label for="arr-qte">Quantité d'eau (m³) *</label>
          <input type="number" id="arr-qte" name="quantite_eau_m3" required step="0.1" min="0.1" max="5000" value="<?= e($arrVal('quantite_eau_m3', '15')) ?>">
          <span class="field-error" data-error-for="quantite_eau_m3"></span>
        </div>

        <div class="form-control">
          <label for="arr-duree">Durée (minutes) *</label>
          <input type="number" id="arr-duree" name="duree_minutes" required min="1" max="1440" value="<?= e($arrVal('duree_minutes', '45')) ?>">
          <span class="field-error" data-error-for="duree_minutes"></span>
        </div>

        <div class="form-control form-control-full">
          <label for="arr-statut">Statut *</label>
          <?php $curArrStatut = $arrVal('statut', 'Effectué'); ?>
          <select id="arr-statut" name="statut" required>
            <?php foreach ($statutsArrosage as $st): ?>
              <option value="<?= e($st) ?>" <?= $curArrStatut === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-control form-control-full">
          <label for="arr-obs">Observations (optionnel, max. 255 car.)</label>
          <input type="text" id="arr-obs" name="observations" maxlength="255" value="<?= e($arrVal('observations')) ?>" placeholder="Humidité du sol, météo, pression…">
          <span class="field-error" data-error-for="observations"></span>
        </div>
      </div>

      <div class="form-foot">
        <button type="submit" class="primary-btn"><?= $isEditArr ? 'Mettre à jour l\'arrosage' : 'Enregistrer l\'arrosage' ?></button>
      </div>
    </form>
  </section>

  <!-- Consommation par parcelle + Historique des arrosages -->
  <section class="sheet">
    <div class="section-heading">
      <div>
        <h2 class="section-title">Historique des arrosages (<?= count($arrosages) ?>)</h2>
        <p class="subtitle">Suivi chronologique et export CSV.</p>
      </div>
      <div class="action-bar">
        <a href="<?= route('irrigation') ?>&amp;export=csv" class="outline-btn">⬇ Exporter CSV</a>
      </div>
    </div>

    <!-- Filtres historique -->
    <form method="GET" action="index.php#section-arrosages" class="action-bar filter-inline filter-bar-spaced">
      <input type="hidden" name="page" value="irrigation">
      <input class="field-search" type="text" name="parcelle" value="<?= e($arrParcelle) ?>" placeholder="Parcelle (ex : P002)">
      <select name="statut_arrosage" class="filter-select" aria-label="Filtrer par statut d'arrosage">
        <option value="">Tous les statuts</option>
        <?php foreach ($statutsArrosage as $st): ?>
          <option value="<?= e($st) ?>" <?= $arrStatut === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="outline-btn">Filtrer</button>
      <?php if ($arrParcelle !== '' || $arrStatut !== ''): ?>
        <a href="<?= route('irrigation') ?>#section-arrosages" class="ghost-btn">Tout</a>
      <?php endif; ?>
    </form>

    <div class="stack arrosage-list">
      <?php if (empty($arrosages)): ?>
        <div class="mini-item empty-cell">Aucun arrosage enregistré pour le moment.</div>
      <?php else: ?>
        <?php foreach ($arrosages as $a): ?>
          <div class="mini-item arrosage-card">
            <div class="arrosage-card-top">
              <div>
                <strong>💧 <?= e($a->getDateArrosage()) ?> à <?= e(substr($a->getHeureArrosage(), 0, 5)) ?> · <?= e($a->getParcelleCode()) ?></strong>
                <div class="small-muted">
                  <?= number_format($a->getQuantiteEauM3(), 1, ',', ' ') ?> m³ · <?= $a->getDureeMinutes() ?> min · <?= e($a->getMethode()) ?>
                  <?php if ($a->getPlanNom() !== ''): ?>
                    · Plan : <em><?= e($a->getPlanNom()) ?></em>
                  <?php endif; ?>
                </div>
                <?php if ($a->getObservations() !== ''): ?>
                  <div class="small-muted">« <?= e($a->getObservations()) ?> »</div>
                <?php endif; ?>
              </div>
              <span class="status <?= $a->getStatut() === 'Effectué' ? '' : 'muted' ?>"><?= e($a->getStatut()) ?></span>
            </div>

            <div class="actions arrosage-card-actions">
              <?php if ($a->getStatut() === 'Planifié'): ?>
                <form method="POST" action="<?= route('irrigation') ?>#section-arrosages" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="irrigation_action" value="mark_arrosage_done">
                  <input type="hidden" name="id" value="<?= $a->getId() ?>">
                  <button type="submit" class="outline-btn">✓ Marquer effectué</button>
                </form>
              <?php endif; ?>

              <a class="ghost-btn" href="<?= route('irrigation') ?>&amp;edit_arrosage=<?= $a->getId() ?>#section-arrosages">Modifier</a>

              <form method="POST" action="<?= route('irrigation') ?>#section-arrosages" class="inline-form" data-confirm-delete="l'arrosage du <?= e($a->getDateArrosage()) ?> (<?= e($a->getParcelleCode()) ?>)">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="irrigation_action" value="delete_arrosage">
                <input type="hidden" name="id" value="<?= $a->getId() ?>">
                <button type="submit" class="danger-btn">Supprimer</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
</div>

<!-- ====================================================================== -->
<!-- SECTION 3 : CONSOMMATION D'EAU PAR PARCELLE                             -->
<!-- ====================================================================== -->
<section class="sheet">
  <h2 class="section-title">Consommation d'eau par parcelle</h2>
  <p class="subtitle">Synthèse des volumes réellement irrigués (arrosages effectués) et durée cumulée.</p>

  <?php if (empty($waterByParcel)): ?>
    <p class="small-muted">Enregistrez au moins un arrosage « Effectué » pour visualiser la répartition par parcelle.</p>
  <?php else: ?>
    <div class="water-bars">
      <?php foreach ($waterByParcel as $wp): ?>
        <?php $pct = (int) min(100, round(((float) $wp['volume_m3'] / $maxParcelVolume) * 100)); ?>
        <div class="water-bar-row">
          <div class="water-bar-meta">
            <strong>Parcelle <?= e((string) $wp['parcelle_code']) ?></strong>
            <span>
              <?= number_format((float) $wp['volume_m3'], 1, ',', ' ') ?> m³ ·
              <?= (int) $wp['nb_arrosages'] ?> arrosage<?= (int) $wp['nb_arrosages'] > 1 ? 's' : '' ?> ·
              <?= (int) $wp['duree_min'] ?> min
            </span>
          </div>
          <div class="water-bar-track">
            <div class="water-bar-fill" style="width: <?= $pct ?>%"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
