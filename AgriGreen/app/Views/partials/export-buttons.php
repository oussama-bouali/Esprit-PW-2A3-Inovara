<?php
/**
 * Barre de boutons d'export Excel (.xlsx) & CSV réutilisable sur tous les modules FO & BO.
 * Variables attendues : $exportXlsxUrl (string), $exportCsvUrl (string), $exportLabel (string, facultatif).
 */
$xlsxUrl = $exportXlsxUrl ?? '#';
$csvUrl = $exportCsvUrl ?? '#';
?>
<div class="ag-export-actions">
  <a class="ag-btn-excel" href="<?= e($xlsxUrl) ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13l4 5m0-5-4 5m8-5v5"/></svg>
    <span>Exporter en Excel (.xlsx)</span>
  </a>
  <a class="ag-btn-csv" href="<?= e($csvUrl) ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
    <span>Exporter en CSV</span>
  </a>
</div>
