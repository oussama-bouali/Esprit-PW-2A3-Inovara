<?php
$values = $record ?? [];
$parcelChoice = $_GET['parcelle_id'] ?? null;
if ($isCrop && !$record && is_scalar($parcelChoice) && isset($parcelsById[(int) $parcelChoice])) {
    $values['parcelle_id'] = (int) $parcelChoice;
}
if ($context['error']) {
    $values = array_replace($values, $context['form']);
}
$value = static fn(string $key): string => e((string) ($values[$key] ?? ''));
$selectedStatus = ($values['statut'] ?? '') ?: 'production';
$back = $record ? $urls($listPage, ['id' => $record['id']]) : $urls($listPage);
if ($isCrop && !$record && isset($parcelsById[$values['parcelle_id'] ?? 0])) {
    $back = $urls('parcelles', ['id' => $values['parcelle_id']]);
}
$action = $record ? $urls($page, ['modifier' => $record['id']])
    : ($isCrop ? $urls('cultures', ['ajouter' => 1] + (isset($values['parcelle_id']) ? ['parcelle_id' => $values['parcelle_id']] : []))
        : $urls('ajouter-parcelle'));
$bytes = ParcelleImage::uploadLimit();
$limit = $bytes >= 1024 ** 2 ? floor($bytes / 1024 ** 2) . ' Mo' : max(1, floor($bytes / 1024)) . ' Ko';
$upload = static function (string $slot, string $label, string $glyph, ?string $current) use ($icon, $limit, $isCrop): void {
    ?>
    <div class="ma-upload-group" id="media-<?= e($slot) ?>">
        <h2><?= $icon($glyph) ?> <?= e($label) ?></h2>
        <label class="ma-upload" data-upload>
            <input type="file" name="<?= e($slot) ?>" accept="image/jpeg,image/png,image/webp" data-image-input="<?= e($slot) ?>">
            <span class="ma-upload-symbol"><?= $icon('cloud_upload') ?></span>
            <span class="ma-upload-title">Téléverser une image</span>
            <span class="ma-muted">Déposez un fichier ou cliquez pour le choisir.</span>
            <span class="ma-upload-formats">JPG, PNG, WEBP · <?= e($limit) ?> max.</span>
            <span class="ma-file-name" data-file-name aria-live="polite"></span>
        </label>
        <?php if ($current || $slot === 'carte' || $isCrop): ?>
            <img class="ma-upload-thumb" data-image-preview="<?= e($slot) ?>" <?= $current ? 'src="' . e($current) . '"' : 'hidden' ?> alt="<?= e('Aperçu · ' . $label) ?>" width="360" height="150">
        <?php endif; ?>
        <?php if ($current): ?>
            <label class="ma-remove"><input type="checkbox" name="retirer_<?= e($slot) ?>" value="1"> Retirer cette image</label>
        <?php endif; ?>
    </div>
    <?php
};
?>
<a class="ma-back" href="<?= e($back) ?>"><?= $icon('arrow_back') ?><?= $record || ($isCrop && $back !== $urls('cultures')) ? 'Retour à la fiche' : ($isCrop ? 'Retour aux cultures' : 'Retour aux parcelles') ?></a>
<header class="ma-heading ma-heading--inside">
    <div><p class="ma-kicker">Mes <?= $isCrop ? 'cultures' : 'parcelles' ?></p>
        <h1><?= $icon($isCrop ? 'potted_plant' : 'add_location_alt') ?><?= e($title) ?></h1>
        <p><?= $isCrop ? 'Renseignez les dates, la surface cultivée et sa photo.' : 'Renseignez les caractéristiques et ajoutez les images de votre parcelle.' ?></p></div>
</header>

<?php if ($isCrop && !$parcels): ?>
    <section class="ma-empty"><h2>Une parcelle active est nécessaire</h2>
        <p>Créez la parcelle avant d’y ajouter une culture.</p>
        <a class="ma-btn ma-btn--primary" href="<?= $urls('ajouter-parcelle') ?>"><?= $icon('add') ?> Ajouter une parcelle</a>
    </section>
<?php else: ?>
    <form method="post" enctype="multipart/form-data" action="<?= e($action) ?>" data-fiche-form>
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <input type="hidden" name="action" value="<?= $record ? 'update' : 'create' ?>">
        <input type="hidden" name="presentation" value="1">
        <?php if ($record): ?><input type="hidden" name="id" value="<?= (int) $record['id'] ?>"><?php endif; ?>
        <div class="ma-form-layout">
            <section class="ma-panel ma-field-panel">
                <h2><?= $icon($isCrop ? 'potted_plant' : 'edit_note') ?><?= $isCrop ? 'Informations de la culture' : 'Informations de la parcelle' ?></h2>
                <div class="ma-fields">
                    <?php if ($isCrop): ?>
                        <label>Parcelle <span class="ma-required" aria-hidden="true">*</span>
                            <select name="parcelle_id" required>
                                <option value="">Choisir une parcelle</option>
                                <?php foreach ($parcels as $parcel): ?>
                                    <option value="<?= (int) $parcel['id'] ?>" <?= (string) $parcel['id'] === (string) ($values['parcelle_id'] ?? '') ? 'selected' : '' ?>><?= e($parcel['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <label><?= $isCrop ? 'Nom de la culture' : 'Nom de la parcelle' ?> <span class="ma-required" aria-hidden="true">*</span>
                        <input name="nom" placeholder="<?= $isCrop ? 'Ex. Tomate' : 'Ex. Les Oliviers' ?>" value="<?= $value('nom') ?>" maxlength="100" required>
                    </label>
                    <?php if ($isCrop): ?>
                        <label>Date de plantation <span class="ma-required" aria-hidden="true">*</span>
                            <input type="date" name="plantation" value="<?= $value('plantation') ?>" required>
                        </label>
                        <label>Date prévue de récolte<input type="date" name="recolte" value="<?= $value('recolte') ?>"></label>
                    <?php endif; ?>
                    <label>Superficie <span class="ma-required" aria-hidden="true">*</span>
                        <span class="ma-field-unit"><input name="superficie" inputmode="decimal" placeholder="Ex. 3,50" value="<?= $value('superficie') ?>" required><span>ha</span></span>
                    </label>
                    <?php if ($isCrop): ?>
                        <label>Variété <small>facultatif</small><input name="variete" placeholder="Ex. Tomate ronde" value="<?= $value('variete') ?>" maxlength="100"></label>
                    <?php else: ?>
                        <label>Localisation <span class="ma-required" aria-hidden="true">*</span><input name="localisation" placeholder="Ex. Ariana, Bizerte…" value="<?= $value('localisation') ?>" maxlength="150" required></label>
                        <label>Type de sol <small>facultatif</small><input name="sol" list="ma-soils" placeholder="Choisir ou saisir" value="<?= $value('sol') ?>" maxlength="80"></label>
                        <datalist id="ma-soils"><option>Argileux</option><option>Limoneux</option><option>Sableux</option><option>Sablo-limoneux</option><option>Argilo-calcaire</option></datalist>
                    <?php endif; ?>
                    <fieldset class="ma-wide ma-options">
                        <legend>Statut</legend>
                        <?php foreach (ParcellePresentation::STATUTS[$table] as $code => $label): ?>
                            <label class="ma-option"><input type="radio" name="statut" value="<?= e($code) ?>" <?= $selectedStatus === $code ? 'checked' : '' ?>>
                                <?= $icon($code === 'production' ? 'eco' : ($code === 'preparation' ? 'schedule' : 'inventory_2')) ?><?= e($label) ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                    <?php $textField = $isCrop ? 'notes' : 'description'; ?>
                    <label class="ma-wide"><?= $isCrop ? 'Notes' : 'Description' ?> <small>facultatif</small>
                        <textarea name="<?= $textField ?>" maxlength="500" rows="4" placeholder="<?= $isCrop ? 'Ex. Culture sous serre, irrigation goutte à goutte…' : 'Ex. Âge des arbres, système d’irrigation, remarques…' ?>"><?= $value($textField) ?></textarea>
                    </label>
                </div>
            </section>
            <section class="ma-panel ma-uploads">
                <?php $upload('photo', $isCrop ? 'Image de la culture' : 'Image de la parcelle', 'image',
                    $record && !empty($record['photo']) ? $image($record, $isCrop ? 'culture' : 'photo') : null); ?>
                <?php if ($isCrop): ?>
                    <h2><?= $icon('collections') ?> Illustrations de culture</h2>
                    <fieldset class="ma-presets">
                        <legend class="ma-sr">Choisir une illustration</legend>
                        <?php foreach (ParcellePresentation::ILLUSTRATIONS as $code => [$label, $src]): ?>
                            <label><input type="radio" name="illustration" value="<?= e($code) ?>" <?= ($values['illustration'] ?? '') === $code ? 'checked' : '' ?>>
                                <span><img src="<?= e($src) ?>" alt="" width="110" height="76"><?= e($label) ?></span></label>
                        <?php endforeach; ?>
                        <label><input type="radio" name="illustration" value="" <?= empty($values['illustration']) ? 'checked' : '' ?>><span><?= $icon('hide_image') ?> Aucune</span></label>
                    </fieldset>
                    <p class="ma-muted">Votre photo téléversée apparaît en priorité.</p>
                <?php else: ?>
                    <?php $upload('carte', 'Carte de la parcelle', 'map', $record && !empty($record['carte']) ? $image($record, 'carte') : null); ?>
                <?php endif; ?>
            </section>
            <?php if (!$isCrop): ?>
                <aside class="ma-panel ma-preview">
                    <h2><?= $icon('visibility') ?> Aperçu de la parcelle</h2>
                    <img data-image-preview="photo" src="<?= e($image($record ?? [], 'photo')) ?>" alt="Aperçu de la parcelle" width="350" height="180">
                    <dl>
                        <?php foreach ([['badge','nom','Nom'], ['square_foot','superficie','Superficie'], ['location_on','localisation','Localisation'], ['layers','sol','Type de sol'], ['eco','statut','Statut']] as [$glyph, $key, $label]): ?>
                            <div><?= $icon($glyph) ?><dt><?= e($label) ?></dt><dd data-preview-field="<?= e($key) ?>"><?= $key === 'statut' ? e(ParcellePresentation::STATUTS[$table][$selectedStatus] ?? 'En production') : ($value($key) ?: '—') ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </aside>
            <?php endif; ?>
        </div>
        <footer class="ma-form-actions">
            <button class="ma-btn ma-btn--primary"><?= $icon($record ? 'save' : 'add') ?><?= $record ? 'Enregistrer' : e($title) ?></button>
            <a class="ma-btn ma-btn--outline" href="<?= e($back) ?>"><?= $icon('close') ?> Annuler</a>
        </footer>
    </form>
<?php endif; ?>
