<?php
$expense = $context['expense'] ?? [];
$form = $context['form'] ?? [];
$categories = $context['categories'] ?? [];
$token = $context['token'] ?? '';
$flashError = $context['flashError'] ?? '';
$errors = $context['errors'] ?? [];
$isAdmin = $context['isAdmin'] ?? false;
$id = (int) ($form['id'] ?? ($expense['id'] ?? 0));
?>
<section class="hero" data-hero="depenses">
    <div class="eyebrow"><a href="<?= route('depenses') ?>" style="color: inherit; text-decoration: underline;">Dépenses</a> › Modifier une dépense</div>
    <h1>Modifier la dépense #<?= $id ?></h1>
    <p>Mettez à jour les informations relatives à cette dépense agricole.</p>
</section>

<!-- Messages d'erreur serveur -->
<?php if (!empty($flashError)): ?>
    <div class="alert alert-danger" role="alert" style="padding: 14px 20px; margin-bottom: 20px; background: #fdf2f2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 12px; font-weight: 500;">
        <?= e($flashError) ?>
    </div>
<?php endif; ?>

<section class="sheet" style="max-width: 800px; margin: 0 auto;">
    <div class="section-heading">
        <h2 class="section-title">Formulaire de modification</h2>
        <a href="<?= route('depenses') ?>" class="outline-btn" style="text-decoration: none;">← Retour à la liste</a>
    </div>

    <!-- Conteneur d'erreurs JavaScript client -->
    <div id="edit-js-errors" class="alert alert-danger" style="display: none; padding: 12px 16px; margin-bottom: 16px; background: #fdf2f2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 8px;"></div>

    <form method="post" action="<?= route('depense-edit') ?>&id=<?= $id ?>" class="depense-form" id="form-edit-depense" novalidate>
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="form-grid">
            <label class="form-control">
                Date de la dépense *
                <input type="date" name="date_depense" id="edit_date_depense" value="<?= e($form['date_depense'] ?? '') ?>" required>
                <span class="field-error" style="color: #b91c1c; font-size: 13px; margin-top: 4px; display: <?= isset($errors['date_depense']) ? 'block' : 'none' ?>;">
                    <?= e($errors['date_depense'] ?? '') ?>
                </span>
            </label>

            <label class="form-control">
                Catégorie *
                <select name="categorie_id" id="edit_categorie_id" required>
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
                <input type="number" name="montant" id="edit_montant" step="0.01" min="0.01" max="9999999.99" placeholder="Ex. 180.50" value="<?= e((string) ($form['montant'] ?? '')) ?>" required>
                <span class="field-error" style="color: #b91c1c; font-size: 13px; margin-top: 4px; display: <?= isset($errors['montant']) ? 'block' : 'none' ?>;">
                    <?= e($errors['montant'] ?? '') ?>
                </span>
            </label>

            <label class="form-control" style="grid-column: 1 / -1;">
                Description *
                <input type="text" name="description" id="edit_description" maxlength="255" placeholder="Ex. Gazole pour tracteur" value="<?= e($form['description'] ?? '') ?>" required>
                <span class="field-error" style="color: #b91c1c; font-size: 13px; margin-top: 4px; display: <?= isset($errors['description']) ? 'block' : 'none' ?>;">
                    <?= e($errors['description'] ?? '') ?>
                </span>
            </label>
        </div>

        <div style="margin-top: 24px; display: flex; gap: 12px; align-items: center;">
            <button type="submit" class="primary-btn">Enregistrer les modifications</button>
            <a href="<?= route('depenses') ?>" class="outline-btn" style="text-decoration: none;">Annuler</a>
        </div>
    </form>
</section>

<!-- Script de validation JS client -->
<script src="public/js/depenses.js" defer></script>
