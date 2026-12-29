<script src="public/js/app.js" defer></script>
<script src="public/js/validation-rules.js" defer></script>
<script src="public/js/form-validation.js" defer></script>
<script src="public/js/password-toggle.js" defer></script>
<script src="public/js/custom-select.js" defer></script>
<script src="public/js/notifications.js" defer></script>
<script src="public/js/support-widget.js" defer></script>
<script src="public/js/command-palette.js" defer></script>
<script src="public/js/module-themes.js" defer></script>
<script src="public/js/site-animations.js" defer></script>
<?php if (in_array(($page ?? ''), ['admin-budget', 'budget-depenses'], true)): ?>
<script src="public/js/budget-dashboard.js" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'admin-categories'): ?>
<script src="public/js/category-analytics.js" defer></script>
<?php endif; ?>
<script src="public/js/conseils-charts.js" defer></script>
<script src="public/js/conseils-admin.js" defer></script>
<?php if (($page ?? '') === 'admin-parametres'): ?>
<script src="public/js/settings.js" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'admin-elevage'): ?>
<script src="public/js/elevage.js" defer></script>
<?php endif; ?>
<?php if (function_exists('currentLang') && currentLang() === 'en'): ?>
<script src="public/js/i18n-en.js" defer></script>
<?php endif; ?>
