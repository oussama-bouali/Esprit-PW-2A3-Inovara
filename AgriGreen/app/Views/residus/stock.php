<?php
$opening = (float) $row['quantite'];
$pct = $opening > 0 ? round(100 * (float) $row['disponible'] / $opening, 1) : 0;
$stockState = $pct <= 0 ? 'Épuisé' : ($pct <= 20 ? 'Stock faible' : 'Disponible');
?>
<section class="residu-stock-panel" data-stock data-capacity="<?= e($row['quantite']) ?>" data-unit="<?= e($row['unite']) ?>">
    <strong data-stock-state><?= e($stockState) ?></strong>
    <progress aria-label="Part du stock restant" max="100" value="<?= $pct ?>" data-stock-bar></progress>
    <p>Initiale : <?= e($row['quantite_initiale'] ?? $row['quantite']) ?> <?= e($row['unite_initiale'] ?? $row['unite']) ?></p>
    <p>Déclarée : <span data-stock-declared><?= e($row['quantite']) ?></span> <span data-stock-unit><?= e($row['unite']) ?></span> · Attribuée : <span data-stock-allocated><?= e((string) $row['attribue']) ?></span> <span data-stock-unit><?= e($row['unite']) ?></span></p>
    <p>Disponible : <strong data-stock-value><?= e($row['disponible']) ?></strong> <span data-stock-unit><?= e($row['unite']) ?></span> (<span data-stock-percent><?= $pct ?></span> %)</p>
</section>
