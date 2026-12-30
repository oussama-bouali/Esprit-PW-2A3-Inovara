<?php
/**
 * Menu d'export unifié AgriGreen : Excel (.xlsx), PDF (.pdf) et Word (.doc).
 * Variables attendues :
 * - $exportXlsxUrl (string) : URL d'export contenant export=xlsx (ou export=irrigation-xlsx)
 * - $exportLabel   (string, optionnel) : libellé du bouton (défaut : "Exporter" / "Export")
 * - $exportCompact (bool, optionnel)   : style puce compacte (ex. grille Admin Dashboard)
 */
$expEn = function_exists('currentLang') && currentLang() === 'en';
$xlsxUrl = (string) ($exportXlsxUrl ?? '#');
$pdfUrl  = preg_replace('/(export=[a-z-]*?)xlsx\b/i', '$1pdf', $xlsxUrl) ?: $xlsxUrl;
$wordUrl = preg_replace('/(export=[a-z-]*?)xlsx\b/i', '$1word', $xlsxUrl) ?: $xlsxUrl;
$btnLabel = isset($exportLabel) && is_string($exportLabel) && $exportLabel !== ''
    ? $exportLabel
    : ($expEn ? 'Export' : 'Exporter');
$isCompact = !empty($exportCompact);
?>
<div class="ag-export-actions ag-export-menu<?= $isCompact ? ' ag-export-menu--compact' : '' ?>" data-export-menu>
  <button type="button" class="<?= $isCompact ? 'dk-export-chip ag-export-trigger' : 'ag-btn-excel ag-export-trigger' ?>" data-export-trigger aria-expanded="false" aria-haspopup="menu">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
      <polyline points="7 10 12 15 17 10"/>
      <line x1="12" y1="15" x2="12" y2="3"/>
    </svg>
    <span><?= e($btnLabel) ?></span>
    <svg class="ag-export-chev" viewBox="0 0 20 20" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M5.5 7.5 10 12l4.5-4.5"/>
    </svg>
  </button>

  <div class="ag-export-dropdown" data-export-dropdown role="menu" hidden>
    <a class="ag-export-opt" role="menuitem" href="<?= e($xlsxUrl) ?>">
      <span class="ag-export-ico ag-export-ico--xls" aria-hidden="true">XLS</span>
      <span>
        <strong>Excel (.xlsx)</strong>
        <small><?= $expEn ? 'Styled multi-sheet workbook' : 'Classeur stylisé multi-onglets' ?></small>
      </span>
    </a>
    <a class="ag-export-opt" role="menuitem" href="<?= e($pdfUrl) ?>" target="_blank" rel="noopener">
      <span class="ag-export-ico ag-export-ico--pdf" aria-hidden="true">PDF</span>
      <span>
        <strong>PDF (.pdf)</strong>
        <small><?= $expEn ? 'A4 executive print report' : 'Rapport A4 mis en page' ?></small>
      </span>
    </a>
    <a class="ag-export-opt" role="menuitem" href="<?= e($wordUrl) ?>">
      <span class="ag-export-ico ag-export-ico--doc" aria-hidden="true">DOC</span>
      <span>
        <strong>Word (.doc)</strong>
        <small><?= $expEn ? 'Editable designed document' : 'Document Word éditable' ?></small>
      </span>
    </a>
  </div>
</div>
<?php unset($exportLabel, $exportCompact); ?>
