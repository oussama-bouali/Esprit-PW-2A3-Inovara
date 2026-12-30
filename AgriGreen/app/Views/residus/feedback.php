<?php if ($context['error']): ?>
<div class="residu-feedback residu-feedback--error" role="alert"><strong>Vérifiez votre saisie</strong><p><?= e($context['error']) ?></p></div>
<?php endif; ?>
<?php if ($context['notice']): ?>
<div class="residu-feedback residu-feedback--success" role="status" data-residu-toast><span aria-hidden="true">✓</span><p><?= e($context['notice']) ?></p><button type="button" data-residu-dismiss hidden aria-label="Fermer la notification"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
<?php endif; ?>
