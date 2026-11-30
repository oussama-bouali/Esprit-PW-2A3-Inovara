<?php
$parcels = $context['parcelles'] ?? [];
$cultures = $context['cultures'] ?? [];
$token = $context['token'] ?? '';
$occupiedByParcel = [];
foreach ($cultures as $culture) {
    $parcelId = (int)$culture['parcelle_id'];
    $occupiedByParcel[$parcelId] = ($occupiedByParcel[$parcelId] ?? 0) + (float)$culture['superficie'];
}

$area = static fn(array $row): string => number_format((float) $row['superficie'], 2, ',', ' ');
?>
<section class="hero"><h1><?= e($title) ?></h1></section>
<section class="sheet">
    <nav class="action-bar" aria-label="Parcelles et cultures">
        <?php foreach (['parcelles' => 'Parcelles', 'ajouter-parcelle' => 'Ajouter une parcelle', 'cultures' => 'Cultures', 'archives' => 'Archives', 'statistiques' => 'Statistiques'] as $link => $label): ?>
            <a class="outline-btn" href="<?= route($link) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if (isset($context['blocked'])): ?>
        <p role="alert"><?= e($context['blocked']) ?></p>
        <a href="<?= route('accueil') ?>">Accueil</a>
    <?php else: ?>
        <?php if ($context['error']): ?><p role="alert"><?= e($context['error']) ?></p><?php endif; ?>
        <?php if ($context['flash']): ?><p role="status"><?= e($context['flash']) ?></p><?php endif; ?>
        <?php
        $form = static function (string $table, array $row, bool $editing) use ($parcels, $token, $occupiedByParcel): void {
            ?>
            <form method="post" data-validation-kind="<?= $table === 'cultures' ? 'culture' : 'parcelle' ?>" data-original-parcel-id="<?= $editing && $table === 'cultures' ? (int)($row['parcelle_id'] ?? 0) : 0 ?>" data-original-area="<?= $editing && $table === 'cultures' ? e((string)($row['superficie'] ?? '0')) : '0' ?>" data-occupied="<?= $editing && $table === 'parcelles' ? e((string)($occupiedByParcel[(int)($row['id'] ?? 0)] ?? 0)) : '0' ?>">
                <input type="hidden" name="csrf" value="<?= e($token) ?>">
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>
                <div class="form-grid">
                    <label class="form-control">Nom <input name="nom" required maxlength="100" value="<?= e($row['nom'] ?? '') ?>"></label>
                    <label class="form-control">Superficie (ha) <input name="superficie" type="number" required min="0.01" max="999999.99" step="0.01" value="<?= e(str_replace(',', '.', (string) ($row['superficie'] ?? ''))) ?>"></label>
                    <?php if ($table === 'parcelles'): ?>
                        <label class="form-control">Localisation <input name="localisation" required maxlength="150" value="<?= e($row['localisation'] ?? '') ?>"></label>
                    <?php else: ?>
                        <label class="form-control">Parcelle <select name="parcelle_id" required>
                            <option value="">Choisir une parcelle</option>
                            <?php foreach ($parcels as $parcel): ?>
                                <option data-area="<?= e((string) $parcel['superficie']) ?>" data-used="<?= e((string)($occupiedByParcel[(int)$parcel['id']] ?? 0)) ?>" value="<?= (int) $parcel['id'] ?>" <?= (string) $parcel['id'] === (string) ($row['parcelle_id'] ?? '') ? 'selected' : '' ?>><?= e($parcel['nom']) ?></option>
                            <?php endforeach; ?>
                        </select></label>
                        <label class="form-control">Plantation <input name="plantation" type="date" required value="<?= e($row['plantation'] ?? '') ?>"></label>
                    <?php endif; ?>
                </div>
                <button class="primary-btn" type="submit">Enregistrer</button>
            </form>
        <?php };
        if ($page === 'statistiques'): ?>
            <h2>Exploitation active</h2>
            <ul><li><?= count($parcels) ?> parcelle(s)</li><li><?= count($cultures) ?> culture(s)</li>
                <li><?= number_format(array_sum(array_column($parcels, 'superficie')), 2, ',', ' ') ?> ha de parcelles</li></ul>
        <?php elseif ($page === 'ajouter-parcelle'):
            $form('parcelles', $context['form'], false);
        else:
            if ($page === 'cultures' && $parcels): ?>
                <h2>Ajouter une culture</h2>
                <?php $form('cultures', ($_POST['action'] ?? '') === 'create' ? $context['form'] : [], false); ?>
            <?php elseif ($page === 'cultures'): ?>
                <p>Ajoutez une parcelle active avant de créer une culture.</p>
            <?php endif;
            $sections = match ($page) {
                'archives' => ['parcelles' => $parcels, 'cultures' => $cultures],
                'cultures' => ['cultures' => $cultures],
                default => ['parcelles' => $parcels],
            };
            foreach ($sections as $table => $rows): ?>
                <h2><?= e(ucfirst($table)) ?></h2>
                <?php if (!$rows): ?><p>Aucun élément à afficher.</p><?php endif; ?>
                <?php foreach ($rows as $row): ?>
                    <article class="sheet">
                        <h3><?= e($row['nom']) ?> · <?= $area($row) ?> ha</h3>
                        <p><?= e($row['localisation'] ?? $row['parcelle']) ?><?= isset($row['plantation']) ? ' · ' . e($row['plantation']) : '' ?></p>
                        <?php if ($page !== 'archives'):
                            $retry = $context['error'] && ($_POST['action'] ?? '') === 'update'
                                && (string) $row['id'] === ($_POST['id'] ?? ''); ?>
                            <details <?= $retry ? 'open' : '' ?>><summary>Modifier</summary>
                                <?php $form($table, $retry ? array_replace($row, $context['form']) : $row, true); ?>
                            </details>
                        <?php endif; ?>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= e($token) ?>">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <input type="hidden" name="type" value="<?= e($table) ?>">
                            <?php if ($page === 'archives'): ?>
                                <button class="outline-btn" name="action" value="restore">Restaurer</button>
                                <details><summary>Suppression définitive</summary>
                                    <button class="danger-btn" name="action" value="delete">Confirmer la suppression</button>
                                </details>
                            <?php else: ?>
                                <button class="outline-btn" name="action" value="archive">Archiver</button>
                            <?php endif; ?>
                        </form>
                    </article>
                <?php endforeach;
            endforeach;
        endif; ?>
    <?php endif; ?>
</section>
