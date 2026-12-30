<?php
declare(strict_types=1);

/**
 * Générateur Excel (.xlsx OpenXML) & CSV professionnel natif PHP (sans librairie externe ni ZipArchive).
 * Design harmonisé sur le modèle IrrigationExcelExporter :
 * - Bannière forêt #133320 (15pt blanc gras) + bandeau méta sauge #EBF0E9
 * - Cartes KPI horizontales sur 2 lignes (entête #DCE8DF 9pt + valeur #006C49 12pt gras)
 * - En-têtes tableau émeraude #006C49 + zébrage #F6FAF7 + alignements intelligents (ID/dates/statuts centrés)
 * - Ligne TOTAL avec vraies formules Excel =SUM(...) et bordures émeraude
 * - Onglet dédié "Statistiques" à sections numérotées (style Irrigation)
 * - Mise en page impression Paysage ajustée à 1 page en largeur + volet figé + filtres automatiques
 */
final class AgriExcelExporter
{
    /**
     * Construit un classeur .xlsx multi-onglets.
     *
     * Chaque onglet dans $sheets peut être :
     * - Feuille de données (par défaut) :
     *   ['name', 'title', 'subtitle', 'kpis' => [[label, val], ...], 'headers', 'types' => ['id'|'date'|'center'|'text'|'int'|'dec'|'pct'], 'widths', 'rows', 'totals', 'sum_cols' => [colIdx, ...]]
     * - Feuille Statistiques structurée ('kind' => 'stats') :
     *   ['kind' => 'stats', 'name', 'title', 'subtitle', 'sections' => [ ['title', 'headers' => [...], 'types' => [...], 'rows' => [...]] ]]
     *
     * @param array<int, array<string, mixed>> $sheets
     */
    public static function buildWorkbook(array $sheets): string
    {
        if (!$sheets) {
            $sheets = [['name' => 'Rapport', 'title' => 'AgriGreen', 'headers' => ['Info'], 'rows' => [['Aucune donnée']]]];
        }

        $usedNames = [];
        $normalized = [];
        foreach ($sheets as $idx => $sheet) {
            $rawName = (string) ($sheet['name'] ?? ('Feuille ' . ($idx + 1)));
            $clean = preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $rawName) ?: ('Feuille ' . ($idx + 1));
            $clean = mb_substr(trim($clean), 0, 31, 'UTF-8');
            if ($clean === '') {
                $clean = 'Feuille ' . ($idx + 1);
            }
            $base = $clean;
            $suffix = 2;
            while (isset($usedNames[mb_strtolower($clean, 'UTF-8')])) {
                $clean = mb_substr($base, 0, 28, 'UTF-8') . ' ' . $suffix++;
            }
            $usedNames[mb_strtolower($clean, 'UTF-8')] = true;
            $sheet['name'] = $clean;
            $normalized[] = $sheet;
        }

        $files = [
            '[Content_Types].xml' => self::contentTypesXml(count($normalized)),
            '_rels/.rels' => self::rootRelsXml(),
            'xl/workbook.xml' => self::workbookXml($normalized),
            'xl/_rels/workbook.xml.rels' => self::workbookRelsXml(count($normalized)),
            'xl/styles.xml' => self::stylesXml(),
        ];

        foreach ($normalized as $idx => $sheet) {
            $xml = ($sheet['kind'] ?? '') === 'stats'
                ? self::buildStatsSheetXml($sheet)
                : self::buildDataSheetXml($sheet);
            $files['xl/worksheets/sheet' . ($idx + 1) . '.xml'] = $xml;
        }

        return self::packZip($files);
    }

    /** Envoie le fichier .xlsx (ou .pdf / .doc selon ?export=) en téléchargement direct. */
    public static function sendXlsx(array $sheets, string $filename): never
    {
        $reqFmt = is_string($_GET['export'] ?? null) ? strtolower($_GET['export']) : 'xlsx';
        if ($reqFmt === 'pdf') {
            AgriDocumentExporter::sendPdf($sheets, $filename);
        }
        if ($reqFmt === 'word' || $reqFmt === 'doc') {
            AgriDocumentExporter::sendWord($sheets, $filename);
        }
        $binary = self::buildWorkbook($sheets);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $binary;
        exit;
    }

    /** Envoie un fichier CSV UTF-8 (avec BOM pour Excel) en téléchargement direct. */
    public static function sendCsv(array $headers, array $rows, string $filename): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            throw new RuntimeException('Impossible de créer le flux CSV.');
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';');
        foreach ($rows as $row) {
            $clean = [];
            foreach ($row as $val) {
                $s = is_bool($val) ? ($val ? 'Oui' : 'Non') : (string) ($val ?? '');
                if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && !is_numeric($s)) {
                    $s = "'" . $s;
                }
                $clean[] = $s;
            }
            fputcsv($out, $clean, ';');
        }
        fclose($out);
        exit;
    }

    private static function buildDataSheetXml(array $sheet): string
    {
        $headers = array_values($sheet['headers'] ?? ['Information']);
        $rows = array_values($sheet['rows'] ?? []);
        $types = array_values($sheet['types'] ?? []);
        $kpis = array_values($sheet['kpis'] ?? []);
        $totals = $sheet['totals'] ?? null;

        $colCount = max(1, count($headers));
        $effectiveCols = max($colCount, min(6, count($kpis)));
        $lastCol = self::colLetter($effectiveCols);

        // Largeurs automatiques généreuses (style Irrigation)
        $widths = $sheet['widths'] ?? [];
        $colsXml = '<cols>';
        for ($c = 1; $c <= $effectiveCols; $c++) {
            $w = $widths[$c - 1] ?? null;
            if ($w === null) {
                $hText = (string) ($headers[$c - 1] ?? '');
                $maxLen = mb_strlen($hText, 'UTF-8');
                if (isset($kpis[$c - 1])) {
                    $maxLen = max($maxLen, mb_strlen((string) $kpis[$c - 1][0], 'UTF-8'), mb_strlen((string) $kpis[$c - 1][1], 'UTF-8'));
                }
                foreach (array_slice($rows, 0, 100) as $r) {
                    $cell = (string) ($r[$c - 1] ?? '');
                    $maxLen = max($maxLen, mb_strlen($cell, 'UTF-8'));
                }
                $w = min(46, max(13, $maxLen + 5));
            }
            $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $merges = [
            'A1:' . $lastCol . '1',
            'A2:' . $lastCol . '2',
        ];

        $title = (string) ($sheet['title'] ?? ('AgriGreen — ' . ($sheet['name'] ?? 'Rapport')));
        $subtitle = (string) ($sheet['subtitle'] ?? ('AgriGreen   |   Généré le ' . date('d/m/Y à H:i') . '   |   ' . count($rows) . ' enregistrement(s)'));

        $rowsXml = '';
        // Row 1 : Bannière titre AgriGreen (#133320, 15pt blanc gras)
        $rowsXml .= '<row r="1" ht="34" customHeight="1">' . self::strCell('A1', $title, 1);
        for ($c = 2; $c <= $effectiveCols; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '1" s="1"/>';
        }
        $rowsXml .= '</row>';

        // Row 2 : Sous-titre méta (#EBF0E9, 10pt italique)
        $rowsXml .= '<row r="2" ht="22" customHeight="1">' . self::strCell('A2', $subtitle, 2);
        for ($c = 2; $c <= $effectiveCols; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '2" s="2"/>';
        }
        $rowsXml .= '</row>';

        $rNum = 3;
        $rowsXml .= '<row r="' . $rNum . '" ht="8" customHeight="1"/>';
        $rNum++;

        // Bandeau horizontal de cartes KPI sur 2 lignes (identique à IrrigationExcelExporter)
        if ($kpis) {
            $cards = array_slice($kpis, 0, 6);
            $rowsXml .= '<row r="' . $rNum . '" ht="19" customHeight="1">';
            foreach ($cards as $idx => $card) {
                $rowsXml .= self::strCell(self::colLetter($idx + 1) . $rNum, (string) $card[0], 10);
            }
            $rowsXml .= '</row>';
            $rNum++;

            $rowsXml .= '<row r="' . $rNum . '" ht="25" customHeight="1">';
            foreach ($cards as $idx => $card) {
                $col = self::colLetter($idx + 1);
                $val = $card[1];
                if (is_int($val)) {
                    $rowsXml .= self::numCell($col . $rNum, (float) $val, 13);
                } elseif (is_float($val)) {
                    $rowsXml .= self::numCell($col . $rNum, $val, 12);
                } else {
                    $rowsXml .= self::strCell($col . $rNum, (string) $val, 11);
                }
            }
            $rowsXml .= '</row>';
            $rNum++;

            $rowsXml .= '<row r="' . $rNum . '" ht="10" customHeight="1"/>';
            $rNum++;
        }

        // En-tête du tableau (#006C49 émeraude, 11pt blanc gras)
        $headerRow = $rNum;
        $rowsXml .= '<row r="' . $headerRow . '" ht="26" customHeight="1">';
        foreach ($headers as $i => $h) {
            $rowsXml .= self::strCell(self::colLetter($i + 1) . $headerRow, (string) $h, 3);
        }
        $rowsXml .= '</row>';
        $rNum++;

        $startDataRow = $rNum;
        if (!$rows) {
            $merges[] = 'A' . $rNum . ':' . self::colLetter($colCount) . $rNum;
            $rowsXml .= '<row r="' . $rNum . '" ht="24" customHeight="1">'
                . self::strCell('A' . $rNum, 'Aucune donnée enregistrée pour les critères sélectionnés.', 5);
            for ($c = 2; $c <= $colCount; $c++) {
                $rowsXml .= '<c r="' . self::colLetter($c) . $rNum . '" s="5"/>';
            }
            $rowsXml .= '</row>';
            $rNum++;
        } else {
            foreach ($rows as $idx => $row) {
                $alt = ($idx % 2 === 1);
                $rowsXml .= '<row r="' . $rNum . '" ht="21" customHeight="1">';
                foreach ($headers as $cIdx => $hLabel) {
                    $ref = self::colLetter($cIdx + 1) . $rNum;
                    $val = $row[$cIdx] ?? '';
                    $type = $types[$cIdx] ?? self::inferColumnType((string) $hLabel, $val);
                    $rowsXml .= self::renderDataCell($ref, $val, $type, $alt);
                }
                $rowsXml .= '</row>';
                $rNum++;
            }
        }
        $endDataRow = $rNum - 1;

        // Ligne TOTAL avec formules Excel =SUM(...) automatiques quand pertinent
        if (is_array($totals) && $totals && $rows) {
            $rowsXml .= '<row r="' . $rNum . '" ht="25" customHeight="1">';
            foreach ($headers as $cIdx => $hLabel) {
                $col = self::colLetter($cIdx + 1);
                $ref = $col . $rNum;
                $val = $totals[$cIdx] ?? '';
                $type = $types[$cIdx] ?? self::inferColumnType((string) $hLabel, $val);

                if ($val === '' || $val === null) {
                    $rowsXml .= '<c r="' . $ref . '" s="9"/>';
                } elseif (($type === 'dec' || $type === 'int') && is_numeric($val) && $cIdx > 0 && !str_contains(mb_strtolower((string) $hLabel, 'UTF-8'), 'id') && !str_contains(mb_strtolower((string) $hLabel, 'UTF-8'), '%')) {
                    // Vérifier si la colonne entière est sommable (numérique)
                    $styleTotal = $type === 'int' ? 21 : 20;
                    $rowsXml .= self::formulaCell(
                        $ref,
                        'SUM(' . $col . $startDataRow . ':' . $col . $endDataRow . ')',
                        round((float) $val, 2),
                        $styleTotal
                    );
                } elseif ($type === 'pct' && is_numeric($val)) {
                    $numVal = (float) $val > 1.0001 ? ((float) $val / 100.0) : (float) $val;
                    $rowsXml .= self::numCell($ref, $numVal, 25);
                } elseif (is_numeric($val) && ($type === 'dec' || $type === 'int')) {
                    $rowsXml .= self::numCell($ref, (float) $val, $type === 'int' ? 21 : 20);
                } else {
                    $rowsXml .= self::strCell($ref, (string) $val, 9);
                }
            }
            $rowsXml .= '</row>';
            $rNum++;
        }

        $autoFilter = '<autoFilter ref="A' . $headerRow . ':' . self::colLetter($colCount) . max($headerRow, $rNum - 1) . '"/>';
        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $m) {
            $mergeXml .= '<mergeCell ref="' . $m . '"/>';
        }
        $mergeXml .= '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRow . '" topLeftCell="A' . ($headerRow + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $autoFilter
            . $mergeXml
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    /** Feuille Statistiques & Analyses à sections numérotées (style Irrigation Sheet 2). */
    private static function buildStatsSheetXml(array $sheet): string
    {
        $sections = array_values($sheet['sections'] ?? []);
        $maxCols = 5;
        foreach ($sections as $sec) {
            $maxCols = max($maxCols, count($sec['headers'] ?? []));
        }
        $lastCol = self::colLetter($maxCols);

        $colsXml = '<cols>'
            . '<col min="1" max="1" width="32" customWidth="1"/>'
            . '<col min="2" max="2" width="20" customWidth="1"/>'
            . '<col min="3" max="3" width="20" customWidth="1"/>'
            . '<col min="4" max="4" width="20" customWidth="1"/>'
            . '<col min="5" max="5" width="18" customWidth="1"/>';
        for ($c = 6; $c <= $maxCols; $c++) {
            $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="18" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $merges = ['A1:' . $lastCol . '1', 'A2:' . $lastCol . '2'];
        $title = (string) ($sheet['title'] ?? 'AgriGreen — Statistiques & Analyses');
        $subtitle = (string) ($sheet['subtitle'] ?? ('Synthèse générée le ' . date('d/m/Y à H:i')));

        $rowsXml = '<row r="1" ht="34" customHeight="1">' . self::strCell('A1', $title, 1);
        for ($c = 2; $c <= $maxCols; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '1" s="1"/>';
        }
        $rowsXml .= '</row>';

        $rowsXml .= '<row r="2" ht="22" customHeight="1">' . self::strCell('A2', $subtitle, 2);
        for ($c = 2; $c <= $maxCols; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '2" s="2"/>';
        }
        $rowsXml .= '</row>';
        $rowsXml .= '<row r="3" ht="10" customHeight="1"/>';

        $r = 4;
        foreach ($sections as $sec) {
            $secHeaders = array_values($sec['headers'] ?? []);
            $secRows = array_values($sec['rows'] ?? []);
            $secTypes = array_values($sec['types'] ?? []);
            $secCols = max(2, count($secHeaders), $secRows ? count($secRows[0]) : 2);
            $secEnd = self::colLetter(max($secCols, $maxCols));

            $merges[] = 'A' . $r . ':' . $secEnd . $r;
            $rowsXml .= '<row r="' . $r . '" ht="24" customHeight="1">' . self::strCell('A' . $r, (string) ($sec['title'] ?? ''), 3);
            for ($c = 2; $c <= max($secCols, $maxCols); $c++) {
                $rowsXml .= '<c r="' . self::colLetter($c) . $r . '" s="3"/>';
            }
            $rowsXml .= '</row>';
            $r++;

            if ($secHeaders) {
                $rowsXml .= '<row r="' . $r . '" ht="22" customHeight="1">';
                foreach ($secHeaders as $i => $h) {
                    $rowsXml .= self::strCell(self::colLetter($i + 1) . $r, (string) $h, 10);
                }
                $rowsXml .= '</row>';
                $r++;
            }

            if (!$secRows) {
                $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">' . self::strCell('A' . $r, 'Aucune donnée disponible.', 4) . '</row>';
                $r++;
            } else {
                foreach ($secRows as $idx => $row) {
                    $alt = ($idx % 2 === 1);
                    $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">';
                    foreach ($row as $cIdx => $val) {
                        $ref = self::colLetter($cIdx + 1) . $r;
                        $type = $secTypes[$cIdx] ?? (is_int($val) ? 'int' : (is_float($val) ? 'dec' : 'text'));
                        $rowsXml .= self::renderDataCell($ref, $val, $type, $alt);
                    }
                    $rowsXml .= '</row>';
                    $r++;
                }
            }
            $rowsXml .= '<row r="' . $r . '" ht="10" customHeight="1"/>';
            $r++;
        }

        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="' . $ref . '"/>';
        }
        $mergeXml .= '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergeXml
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="portrait" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private static function inferColumnType(string $header, mixed $val): string
    {
        $h = mb_strtolower($header, 'UTF-8');
        if ($h === 'id') {
            return 'id';
        }
        if (str_contains($h, 'date') || str_contains($h, 'mois') || str_contains($h, 'publié') || str_contains($h, 'acquisition') || str_contains($h, 'plantation')) {
            return 'center';
        }
        if (str_contains($h, 'statut') || str_contains($h, 'état') || str_contains($h, 'unité')) {
            return 'center';
        }
        if (str_contains($h, '%')) {
            return 'pct';
        }
        if (is_int($val)) {
            return 'int';
        }
        if (is_float($val)) {
            return 'dec';
        }
        return 'text';
    }

    private static function renderDataCell(string $ref, mixed $val, string $type, bool $alt): string
    {
        if ($type === 'id' && is_numeric($val)) {
            return self::numCell($ref, (float) (int) $val, $alt ? 16 : 15);
        }
        if ($type === 'center') {
            return self::strCell($ref, (string) $val, $alt ? 16 : 15);
        }
        if ($type === 'int' && is_numeric($val)) {
            return self::numCell($ref, (float) (int) $val, $alt ? 18 : 17);
        }
        if ($type === 'dec' && is_numeric($val)) {
            return self::numCell($ref, (float) $val, $alt ? 7 : 6);
        }
        if ($type === 'pct' && is_numeric($val)) {
            $numVal = (float) $val > 1.0001 ? ((float) $val / 100.0) : (float) $val;
            return self::numCell($ref, $numVal, $alt ? 24 : 23);
        }
        return self::strCell($ref, (string) $val, $alt ? 5 : 4);
    }

    private static function strCell(string $ref, string $value, int $style): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
    }

    private static function numCell(string $ref, int|float $value, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>';
    }

    private static function formulaCell(string $ref, string $formula, int|float $cachedValue, int $style): string
    {
        $f = htmlspecialchars($formula, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $ref . '" s="' . $style . '"><f>' . $f . '</f><v>' . $cachedValue . '</v></c>';
    }

    private static function colLetter(int $index): string
    {
        $out = '';
        while ($index > 0) {
            $rem = ($index - 1) % 26;
            $out = chr(65 + $rem) . $out;
            $index = intdiv($index - 1, 26);
        }
        return $out;
    }

    private static function contentTypesXml(int $count): string
    {
        $overrides = '';
        for ($i = 1; $i <= $count; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(array $sheets): string
    {
        $list = '';
        foreach ($sheets as $i => $sheet) {
            $name = htmlspecialchars((string) $sheet['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $idx = $i + 1;
            $list .= '<sheet name="' . $name . '" sheetId="' . $idx . '" r:id="rId' . $idx . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $list . '</sheets>'
            . '</workbook>';
    }

    private static function workbookRelsXml(int $count): string
    {
        $rels = '';
        for ($i = 1; $i <= $count; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    /** Palette et styles exacts d'IrrigationExcelExporter (26 cellXfs). */
    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="4">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '<numFmt numFmtId="166" formatCode="0.000"/>'
            . '<numFmt numFmtId="167" formatCode="0.0%"/>'
            . '</numFmts>'
            . '<fonts count="7">'
            . '<font><sz val="10"/><color rgb="FF133320"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="15"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF2C4A38"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF133320"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF133320"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF006C49"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="7">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF133320"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEBF0E9"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF006C49"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF6FAF7"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCE8DF"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="4">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD5DFD8"/></left>'
            . '<right style="thin"><color rgb="FFD5DFD8"/></right>'
            . '<top style="thin"><color rgb="FFD5DFD8"/></top>'
            . '<bottom style="thin"><color rgb="FFD5DFD8"/></bottom>'
            . '</border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFB5C9BC"/></left>'
            . '<right style="thin"><color rgb="FFB5C9BC"/></right>'
            . '<top style="medium"><color rgb="FF006C49"/></top>'
            . '<bottom style="double"><color rgb="FF133320"/></bottom>'
            . '</border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFC2D4C8"/></left>'
            . '<right style="thin"><color rgb="FFC2D4C8"/></right>'
            . '<top style="thin"><color rgb="FFC2D4C8"/></top>'
            . '<bottom style="thin"><color rgb="FF006C49"/></bottom>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="26">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" indent="1"/></xf>' // 1 banner
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" indent="1"/></xf>' // 2 subtitle
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 3 table/section header
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" indent="1"/></xf>' // 4 text even
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" indent="1"/></xf>' // 5 text odd
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 6 dec even
            . '<xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 7 dec odd
            . '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 8 dec3 even
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>' // 9 total text
            . '<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 10 kpi label / subheader
            . '<xf numFmtId="0" fontId="6" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 11 kpi text val
            . '<xf numFmtId="164" fontId="6" fillId="5" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 12 kpi dec val
            . '<xf numFmtId="165" fontId="6" fillId="5" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 13 kpi int val
            . '<xf numFmtId="166" fontId="6" fillId="5" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 14 kpi dec3 val
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 15 center even
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 16 center odd
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 17 int even
            . '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 18 int odd
            . '<xf numFmtId="166" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 19 dec3 odd
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 20 total dec
            . '<xf numFmtId="165" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 21 total int
            . '<xf numFmtId="166" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 22 total dec3
            . '<xf numFmtId="167" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 23 pct even
            . '<xf numFmtId="167" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 24 pct odd
            . '<xf numFmtId="167" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 25 total pct
            . '</cellXfs>'
            . '</styleSheet>';
    }

    /** Assemble un fichier ZIP valide en PHP pur (Deflate via gzdeflate). */
    private static function packZip(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $nameBytes = str_replace('\\', '/', $name);
            $crc = crc32($content) & 0xFFFFFFFF;
            $uncompLen = strlen($content);
            $compressed = function_exists('gzdeflate') ? gzdeflate($content, 6) : false;
            $method = $compressed !== false ? 8 : 0;
            $data = $compressed !== false ? $compressed : $content;
            $compLen = strlen($data);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50, 20, 0, $method, 0, 0,
                $crc, $compLen, $uncompLen,
                strlen($nameBytes), 0
            );
            $localData .= $localHeader . $nameBytes . $data;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50, 20, 20, 0, $method, 0, 0,
                $crc, $compLen, $uncompLen,
                strlen($nameBytes), 0, 0, 0, 0, 0, $offset
            );
            $centralDir .= $centralHeader . $nameBytes;

            $offset += strlen($localHeader) + strlen($nameBytes) + $compLen;
            $count++;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50, 0, 0, $count, $count,
            strlen($centralDir), $offset, 0
        );

        return $localData . $centralDir . $eocd;
    }
}
