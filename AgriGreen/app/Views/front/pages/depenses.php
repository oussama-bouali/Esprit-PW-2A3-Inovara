<?php
$depenses = $context['depenses'] ?? [];
$categories = $context['categories'] ?? [];
$stats = $context['stats'] ?? [];
$token = $context['token'] ?? '';
$flashSuccess = $context['flashSuccess'] ?? '';
$flashError = $context['flashError'] ?? '';
$errors = $context['errors'] ?? [];
$form = $context['form'] ?? [];
$isAdmin = $context['isAdmin'] ?? false;
$currentUserId = $context['currentUserId'] ?? 0;
?>
<section class="hero" data-hero="depenses">
    <div class="eyebrow">Accueil › Dépenses</div>
    <h1>Dépenses agricoles</h1>
    <p>Enregistrez, analysez et suivez les dépenses de votre exploitation en toute simplicité.</p>
</section>

<!-- Messages Flash -->
<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success" role="status" style="padding: 14px 20px; margin-bottom: 20px; background: #e8f7ee; color: #145c3f; border: 1px solid #7bd5a3; border-radius: 12px; font-weight: 500;">
        <?= e($flashSuccess) ?>
    </div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
    <div class="alert alert-danger" role="alert" style="padding: 14px 20px; margin-bottom: 20px; background: #fdf2f2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 12px; font-weight: 500;">
        <?= e($flashError) ?>
    </div>
<?php endif; ?>

<!-- Grille KPI -->
<div class="kpi-grid">
    <div class="kpi">
        <div class="kpi-icon">◉</div>
        <div>
            <strong><?= number_format((float) ($stats['total_month'] ?? 0), 2, ',', ' ') ?> DT</strong>
            <span>Dépenses ce mois-ci</span>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-icon">▦</div>
        <div>
            <strong><?= (int) ($stats['total_count'] ?? 0) ?></strong>
            <span><?= $isAdmin ? 'Dépenses enregistrées (Total)' : 'Mes dépenses enregistrées' ?></span>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-icon">▤</div>
        <div>
            <strong><?= (int) ($stats['categories_count'] ?? 0) ?></strong>
            <span>Catégories utilisées</span>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-icon">↗</div>
        <div>
            <strong><?= number_format((float) ($stats['top_category_amount'] ?? 0), 2, ',', ' ') ?> DT</strong>
            <span><?= e($stats['top_category'] ?? 'Aucune') ?></span>
        </div>
    </div>
</div>

<!-- Section Formulaire d'ajout -->
<details class="sheet" <?= !empty($errors) ? 'open' : '' ?> style="margin-bottom: 24px;">
    <summary class="section-title" style="cursor: pointer; display: flex; justify-content: space-between; align-items: center; user-select: none;">
        <span>＋ Enregistrer une nouvelle dépense</span>
        <span style="font-size: 13px; font-weight: normal; color: var(--muted);"><?= !empty($errors) ? 'Fermer' : 'Déplier le formulaire' ?></span>
    </summary>

    <div style="margin-top: 18px;">
        <div id="create-js-errors" class="alert alert-danger" style="display: none; padding: 12px 16px; margin-bottom: 16px; background: #fdf2f2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 8px;"></div>

        <form method="post" action="<?= route('depenses') ?>" class="depense-form" id="form-create-depense" novalidate>
            <input type="hidden" name="csrf" value="<?= e($token) ?>">
            <input type="hidden" name="action" value="create">

            <div class="form-grid">
                <label class="form-control">
                    Date de la dépense *
                    <input type="date" name="date_depense" id="create_date_depense" value="<?= e($form['date_depense'] ?? date('Y-m-d')) ?>" required>
                    <span class="field-error" style="color: #b91c1c; font-size: 13px; margin-top: 4px; display: <?= isset($errors['date_depense']) ? 'block' : 'none' ?>;">
                        <?= e($errors['date_depense'] ?? '') ?>
                    </span>
                </label>

                <label class="form-control">
                    Catégorie *
                    <select name="categorie_id" id="create_categorie_id" required>
                        <option value="">-- Choisir une catégorie --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= ((string) ($form['categorie_id'] ?? '') === (string) $cat['id']) ? 'selected' : '' ?>>
                                <?= e($cat['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" style="color: #b91c1c; font-size: 13px; margin-top: 4px; display: <?= isset($errors['categorie_id']) ? 'block' : 'none' ?>;">
                        <?= e($errors['categorie_id'] ?? '') ?>
                    </span>
                </label>

                <label class="form-control">
                    Montant (DT) *
                    <input type="number" name="montant" id="create_montant" step="0.01" min="0.01" max="9999999.99" placeholder="Ex. 180.50" value="<?= e($form['montant'] ?? '') ?>" required>
                    <span class="field-error" style="color: #b91c1c; font-size: 13px; margin-top: 4px; display: <?= isset($errors['montant']) ? 'block' : 'none' ?>;">
                        <?= e($errors['montant'] ?? '') ?>
                    </span>
                </label>

                <label class="form-control" style="grid-column: 1 / -1;">
                    Description *
                    <input type="text" name="description" id="create_description" maxlength="255" placeholder="Ex. Gazole pour tracteur, engrais phosphaté..." value="<?= e($form['description'] ?? '') ?>" required>
                    <span class="field-error" style="color: #b91c1c; font-size: 13px; margin-top: 4px; display: <?= isset($errors['description']) ? 'block' : 'none' ?>;">
                        <?= e($errors['description'] ?? '') ?>
                    </span>
                </label>
            </div>

            <div style="margin-top: 16px; display: flex; gap: 10px;">
                <button type="submit" class="primary-btn">Enregistrer la dépense</button>
                <button type="reset" class="outline-btn">Réinitialiser</button>
            </div>
        </form>
    </div>
</details>

<!-- Tableau des dépenses -->
<section class="sheet">
    <div class="section-heading">
        <h2 class="section-title"><?= $isAdmin ? 'Toutes les dépenses (Vue Administrateur)' : 'Mes dépenses agricoles' ?></h2>
        <span style="font-size: 14px; color: var(--muted);"><?= count($depenses) ?> enregistrement(s)</span>
    </div>

    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Catégorie</th>
                    <th>Description</th>
                    <th>Montant</th>
                    <?php if ($isAdmin): ?><th>Agriculteur</th><?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($depenses)): ?>
                    <tr>
                        <td colspan="<?= $isAdmin ? 6 : 5 ?>" style="text-align: center; padding: 24px; color: var(--muted);">
                            Aucune dépense enregistrée pour le moment.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($depenses as $d): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($d['date_depense']))) ?></td>
                            <td><span class="tag"><?= e($d['categorie_nom']) ?></span></td>
                            <td><?= e($d['description']) ?></td>
                            <td><strong><?= number_format((float) $d['montant'], 2, ',', ' ') ?> DT</strong></td>
                            <?php if ($isAdmin): ?>
                                <td><span style="font-size: 13px; color: var(--muted);"><?= e($d['user_nom']) ?></span></td>
                            <?php endif; ?>
                            <td>
                                <div class="actions" style="display: flex; gap: 8px; align-items: center;">
                                    <?php if ($isAdmin || (int) $d['user_id'] === $currentUserId): ?>
                                        <a href="<?= route('depense-edit') ?>&id=<?= (int) $d['id'] ?>" class="outline-btn" style="text-decoration: none; padding: 6px 12px; font-size: 13px;">
                                            Modifier
                                        </a>
                                        <form method="post" action="<?= route('depense-delete') ?>" class="depense-delete-form" style="display: inline; margin: 0;">
                                            <input type="hidden" name="csrf" value="<?= e($token) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                            <button type="submit" class="danger-btn" style="padding: 6px 12px; font-size: 13px;" data-confirm-text="Êtes-vous sûr de vouloir supprimer la dépense « <?= e($d['description']) ?> » de <?= number_format((float) $d['montant'], 2, ',', ' ') ?> DT ?">
                                                Supprimer
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--muted);">Lecture seule</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Graphiques illustratifs -->
<div class="two-grid" style="margin-top: 24px;">
    <section class="sheet chart-shell">
        <h2 class="section-title">Évolution mensuelle</h2>
        <div class="chartbars" role="img" aria-label="Graphique illustratif des dépenses mensuelles">
            <span style="--h:36%"><small>Jan</small></span>
            <span style="--h:51%"><small>Fév</small></span>
            <span style="--h:42%"><small>Mar</small></span>
            <span style="--h:67%"><small>Avr</small></span>
            <span style="--h:58%"><small>Mai</small></span>
            <span style="--h:75%"><small>Jun</small></span>
        </div>
    </section>
    <section class="sheet">
        <h2 class="section-title">Répartition par catégorie</h2>
        <div class="donut" style="background:conic-gradient(#43af39 0 34%,#f5b63d 34% 77%,#5ecbe8 77% 100%)"></div>
        <p class="fine">Suivi visuel des postes de dépenses principaux de l'exploitation.</p>
    </section>
</div>

<!-- Script de validation JS client -->
<script src="public/js/depenses.js" defer></script>
