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
<script src="<?= e(asset('public/js/site-animations.js')) ?>" defer></script>
<?php if (in_array(($page ?? ''), ['admin-budget', 'budget-depenses'], true)): ?>
<script src="<?= e(asset('public/js/budget-dashboard.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'admin-categories'): ?>
<script src="<?= e(asset('public/js/category-analytics.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('public/js/conseils-charts.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/conseils-admin.js')) ?>" defer></script>
<?php if (($page ?? '') === 'admin-parametres'): ?>
<script src="<?= e(asset('public/js/settings.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'admin-elevage'): ?>
<script src="<?= e(asset('public/js/elevage.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'admin-carte'): ?>
<script src="<?= e(asset('public/vendor/leaflet/leaflet.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/agrimap.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/farm-time-machine-engine.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/farm-time-machine.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'admin-intelligence'): ?>
<script src="<?= e(asset('public/js/intelligence.js')) ?>" defer></script>
<?php endif; ?>
<?php if (function_exists('currentLang') && currentLang() === 'en'): ?>
<script src="<?= e(asset('public/js/i18n-en.js')) ?>" defer></script>
<?php endif; ?>
