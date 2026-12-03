<?php if ($context['error']): ?>
<div class="residu-feedback residu-feedback--error" role="alert"><strong>Vérifiez votre saisie</strong><p><?= e($context['error']) ?></p></div>
<?php endif; ?>
<?php if ($context['notice']): ?>
<div class="residu-feedback residu-feedback--success" role="status" data-residu-toast><span aria-hidden="true">✓</span><p><?= e($context['notice']) ?></p><button type="button" data-residu-dismiss hidden aria-label="Fermer la notification">×</button></div>
<?php endif; ?>
