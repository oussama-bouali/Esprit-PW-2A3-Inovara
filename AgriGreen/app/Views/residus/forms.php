<?php
$formStart = static function (string $action, ?int $id = null) use ($page, $csrf): void { ?>
<form method="post" action="<?= e(route($page)) ?>" data-residus-write>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="<?= e($action) ?>">
    <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
<?php };
$listingFields = static function (array $row = []): void { ?>
    <div class="form-grid">
    <?php foreach (['titre'=>['Titre',120], 'type'=>['Type de résidu',80], 'localisation'=>['Localisation',150]] as $name=>[$label,$length]): ?>
        <label class="form-control"><?= e($label) ?><input required name="<?= e($name) ?>" maxlength="<?= $length ?>" value="<?= e($row[$name] ?? '') ?>"></label>
    <?php endforeach; ?>
        <label class="form-control">Quantité<input required type="number" name="quantite" min="0.01" max="9999999999.99" step="0.01" value="<?= e($row['quantite'] ?? '') ?>"></label>
        <label class="form-control">Unité<select required name="unite">
        <?php foreach (AnnonceResidu::UNITS as $unit): ?><option<?= ($row['unite'] ?? 'kg') === $unit ? ' selected' : '' ?>><?= e($unit) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <label class="form-control">Description publique (facultative)
        <textarea name="description" maxlength="280"><?= e($row['description'] ?? '') ?></textarea>
    </label>
<?php };
$demandFields = static function (string $unit, string $stock, array $row = []): void { ?>
    <div class="form-grid">
        <label class="form-control">Quantité (<?= e($unit) ?>)<input required type="number" name="quantite" min="0.01" max="<?= e($stock) ?>" step="0.01" value="<?= e($row['quantite'] ?? '') ?>"></label>
        <label class="form-control">Message<textarea required name="message" maxlength="1000"><?= e($row['message'] ?? '') ?></textarea></label>
    </div>
<?php }; ?>
