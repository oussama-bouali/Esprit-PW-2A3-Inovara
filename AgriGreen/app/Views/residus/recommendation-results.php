<?php if ($result === null): ?>
<p class="residu-result-count">Renseignez les critères pour obtenir un classement.</p>
<?php elseif (!$result): ?>
<div class="residu-empty"><h2>Aucun résultat.</h2><p>Aucune annonce éligible.</p></div>
<?php else: ?>
<p class="residu-result-count"><?= count($result) ?> recommandation(s), 24 au maximum</p>
<div class="residu-grid">
<?php foreach ($result as $row): ?>
<article class="residu-card"><div class="residu-card__body">
<h2><a href="<?= e(route('residus') . '&id=' . (int) $row['id']) ?>"><?= e($row['titre']) ?></a></h2>
<p class="residu-stock"><strong><?= (int) $row['score'] ?> %</strong> · <?= e($row['type']) ?> · <?= e($row['localisation']) ?></p>
<p>Disponible : <?= e((string) $row['disponible']) ?> <?= e($row['unite']) ?></p>
<ul>
<li><?= $row['type_ok'] ? 'Type correspondant (+40)' : 'Type différent (+0)' ?></li>
<li><?= $row['lieu_ok'] ? 'Localisation correspondante (+30)' : 'Localisation différente (+0)' ?></li>
<li><?= $row['quantite_ok'] ? 'Quantité suffisante (+30)' : ($row['unite_ok'] ? 'Quantité insuffisante (+0)' : 'Unités incompatibles (+0)') ?></li>
</ul>
</div></article>
<?php endforeach; ?>
</div>
<?php endif; ?>
