<?php
require_once __DIR__ . '/../../residus/presentation.php';
require __DIR__ . '/../../residus/forms.php';
?>
<div class="residu-ui" data-c-module>
<?php require __DIR__ . '/../../residus/hero.php'; ?>
<?php require __DIR__ . '/../../residus/feedback.php'; ?>
<?php if ($details): ?>
    <?php require __DIR__ . '/../../residus/detail.php'; ?>
<?php else: ?>
    <?php require __DIR__ . '/../../residus/filters.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/../../residus/dialog.php'; ?>
</div>
<script src="public/js/residus.js" defer></script>
