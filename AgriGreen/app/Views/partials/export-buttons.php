<?php
/**
 * Bouton d'export Excel (.xlsx) réutilisable sur tous les modules FO & BO.
 * Variable attendue : $exportXlsxUrl (string).
 */
$xlsxUrl = $exportXlsxUrl ?? '#';
?>
<div class="ag-export-actions">
  <a class="ag-btn-excel" href="<?= e($xlsxUrl) ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13l4 5m0-5-4 5m8-5v5"/></svg>
    <span>Exporter en Excel (.xlsx)</span>
  </a>
</div>
