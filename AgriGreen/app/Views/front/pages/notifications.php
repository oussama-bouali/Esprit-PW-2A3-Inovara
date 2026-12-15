<section class="hero"><div class="eyebrow">AgriGreen › Espace personnel</div><h1>Mes notifications</h1><p>Alertes concernant vos équipements, maintenances et compte.</p></section>
<section class="sheet">
<?php if (!$data['notifications']): ?>
<p>Aucune notification pour le moment.</p>
<?php else: ?>
<?php foreach ($data['notifications'] as $notification): ?>
<article class="mini-item"><strong><?=e($notification['titre'])?></strong><p><?=e($notification['message'])?></p><span class="fine"><?=e($notification['created_at'])?></span></article>
<?php endforeach; ?>
<?php endif; ?>
</section>
