<script src="<?= e(asset('public/js/app.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/validation-rules.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/form-validation.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/password-toggle.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/custom-select.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/notifications.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/support-widget.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/command-palette.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/pro-ux.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/module-themes.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/workspace-dock.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/site-animations.js')) ?>" defer></script>
<?php if (($page ?? '') === 'budget-depenses'): ?>
<script src="<?= e(asset('public/js/budget-dashboard.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'parametres'): ?>
<script src="<?= e(asset('public/js/settings.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'boutique'): ?>
<script src="<?= e(asset('public/js/boutique.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'elevage'): ?>
<script src="<?= e(asset('public/js/elevage.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'forum'): ?>
<script src="<?= e(asset('public/js/forum.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'carte'): ?>
<script src="<?= e(asset('public/vendor/leaflet/leaflet.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/agrimap.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/farm-time-machine-engine.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/farm-time-machine.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'intelligence'): ?>
<script src="<?= e(asset('public/js/intelligence.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'agriculteur'): ?>
<script src="<?= e(asset('public/js/tunisia-weather.js')) ?>" defer></script>
<script type="module" src="<?= e(asset('public/js/farm3d/main.js')) ?>"></script>
<?php endif; ?>
<?php if (function_exists('currentLang') && currentLang() === 'en'): ?>
<script src="<?= e(asset('public/js/i18n-en.js')) ?>" defer></script>
<?php endif; ?>
