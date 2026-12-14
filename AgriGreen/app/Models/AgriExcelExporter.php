<?php
declare(strict_types=1);

/**
 * Générateur Excel (.xlsx OpenXML) & CSV générique natif PHP (sans librairie externe ni ZipArchive).
 * Reprend le design professionnel AgriGreen (bannière forêt #133320, sous-titre, cartes KPI,
 * en-têtes émeraude #006c49, zébrage, largeurs automatiques et multi-onglets).
 */
final class AgriExcelExporter
{
    /**
     * Construit un classeur .xlsx multi-onglets.
     *
     * Chaque onglet dans $sheets a la forme :
     * [
     *   'name' => 'Nom onglet (<=31 car)',
     *   'title' => 'Titre bannière',
     *   'subtitle' => 'Sous-titre méta (facultatif)',
     *   'kpis' => [ ['Label', 'Valeur'], ... ],          // facultatif
     *   'headers' => ['Col 1', 'Col 2', ...],
     *   'types' => ['int','text','dec','text',...],      // facultatif : text|int|dec|pct
     *   'widths' => [10, 24, 16, ...],                   // facultatif
     *   'rows' => [ [v1, v2, ...], ... ],
     *   'totals' => [null, 'TOTAL', 123.45, ...],        // facultatif
     * ]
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
            $files['xl/worksheets/sheet' . ($idx + 1) . '.xml'] = self::buildSheetXml($sheet);
        }

        return self::packZip($files);
    }

    /** Envoie le fichier .xlsx en téléchargement direct. */
    public static function sendXlsx(array $sheets, string $filename): never
    {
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
                // Protection anti-injection de formule Excel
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

    private static function buildSheetXml(array $sheet): string
    {
        $headers = array_values($sheet['headers'] ?? ['Information']);
        $rows = array_values($sheet['rows'] ?? []);
        $types = array_values($sheet['types'] ?? []);
        $kpis = array_values($sheet['kpis'] ?? []);
        $totals = $sheet['totals'] ?? null;

        $colCount = max(1, count($headers));
        $effectiveCols = max($colCount, min(6, count($kpis) * 2));
        $lastCol = self::colLetter($effectiveCols);

        // Largeurs automatiques si non fournies
        $widths = $sheet['widths'] ?? [];
        $colsXml = '<cols>';
        for ($c = 1; $c <= $effectiveCols; $c++) {
            $w = $widths[$c - 1] ?? null;
            if ($w === null) {
                $maxLen = mb_strlen((string) ($headers[$c - 1] ?? ''), 'UTF-8');
                foreach (array_slice($rows, 0, 80) as $r) {
                    $cell = (string) ($r[$c - 1] ?? '');
                    $maxLen = max($maxLen, mb_strlen($cell, 'UTF-8'));
                }
                $w = min(44, max(12, $maxLen + 4));
            }
            $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $merges = [
            'A1:' . $lastCol . '1',
            'A2:' . $lastCol . '2',
        ];

        $title = (string) ($sheet['title'] ?? ('AgriGreen — ' . ($sheet['name'] ?? 'Rapport')));
        $subtitle = (string) ($sheet['subtitle'] ?? ('AgriGreen · Généré le ' . date('d/m/Y à H:i') . ' · ' . count($rows) . ' enregistrement(s)'));

        $rowsXml = '';
        // Row 1 : Bannière titre
        $rowsXml .= '<row r="1" ht="32" customHeight="1">' . self::strCell('A1', $title, 1);
        for ($c = 2; $c <= $effectiveCols; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '1" s="1"/>';
        }
        $rowsXml .= '</row>';

        // Row 2 : Sous-titre
        $rowsXml .= '<row r="2" ht="21" customHeight="1">' . self::strCell('A2', $subtitle, 2);
        for ($c = 2; $c <= $effectiveCols; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '2" s="2"/>';
        }
        $rowsXml .= '</row>';

        $rNum = 3;
        $rowsXml .= '<row r="' . $rNum . '" ht="8" customHeight="1"/>';
        $rNum++;

        // Bloc KPI synthétique (par lignes de 3 paires max)
        if ($kpis) {
            $chunks = array_chunk($kpis, 3);
            foreach ($chunks as $chunk) {
                $rowsXml .= '<row r="' . $rNum . '" ht="22" customHeight="1">';
                $colIdx = 1;
                foreach ($chunk as [$kLabel, $kVal]) {
                    $rowsXml .= self::strCell(self::colLetter($colIdx) . $rNum, (string) $kLabel, 3);
                    $valCell = self::colLetter($colIdx + 1) . $rNum;
                    if (is_int($kVal)) {
                        $rowsXml .= self::numCell($valCell, $kVal, 11);
                    } elseif (is_float($kVal)) {
                        $rowsXml .= self::numCell($valCell, $kVal, 12);
                    } else {
                        $rowsXml .= self::strCell($valCell, (string) $kVal, 4);
                    }
                    $colIdx += 2;
                }
                $rowsXml .= '</row>';
                $rNum++;
            }
            $rowsXml .= '<row r="' . $rNum . '" ht="10" customHeight="1"/>';
            $rNum++;
        }

        // En-tête du tableau
        $headerRow = $rNum;
        $rowsXml .= '<row r="' . $headerRow . '" ht="24" customHeight="1">';
        foreach ($headers as $i => $h) {
            $rowsXml .= self::strCell(self::colLetter($i + 1) . $headerRow, (string) $h, 5);
        }
        $rowsXml .= '</row>';
        $rNum++;

        // Lignes de données
        if (!$rows) {
            $merges[] = 'A' . $rNum . ':' . self::colLetter($colCount) . $rNum;
            $rowsXml .= '<row r="' . $rNum . '" ht="22" customHeight="1">'
                . self::strCell('A' . $rNum, 'Aucune donnée enregistrée.', 6)
                . '</row>';
            $rNum++;
        } else {
            foreach ($rows as $idx => $row) {
                $zebra = ($idx % 2 === 1);
                $rowsXml .= '<row r="' . $rNum . '" ht="20" customHeight="1">';
                foreach ($headers as $cIdx => $_) {
                    $ref = self::colLetter($cIdx + 1) . $rNum;
                    $val = $row[$cIdx] ?? '';
                    $type = $types[$cIdx] ?? (is_int($val) ? 'int' : (is_float($val) ? 'dec' : 'text'));
                    if ($type === 'int' && is_numeric($val)) {
                        $rowsXml .= self::numCell($ref, (int) $val, $zebra ? 9 : 8);
                    } elseif ($type === 'dec' && is_numeric($val)) {
                        $rowsXml .= self::numCell($ref, (float) $val, $zebra ? 14 : 13);
                    } else {
                        $rowsXml .= self::strCell($ref, (string) $val, $zebra ? 7 : 6);
                    }
                }
                $rowsXml .= '</row>';
                $rNum++;
            }
        }

        // Ligne de total optionnelle
        if (is_array($totals) && $totals) {
            $rowsXml .= '<row r="' . $rNum . '" ht="23" customHeight="1">';
            foreach ($headers as $cIdx => $_) {
                $ref = self::colLetter($cIdx + 1) . $rNum;
                $val = $totals[$cIdx] ?? '';
                $type = $types[$cIdx] ?? (is_int($val) ? 'int' : (is_float($val) ? 'dec' : 'text'));
                if ($val === '' || $val === null) {
                    $rowsXml .= '<c r="' . $ref . '" s="10"/>';
                } elseif ($type === 'int' && is_numeric($val)) {
                    $rowsXml .= self::numCell($ref, (int) $val, 15);
                } elseif ($type === 'dec' && is_numeric($val)) {
                    $rowsXml .= self::numCell($ref, (float) $val, 16);
                } else {
                    $rowsXml .= self::strCell($ref, (string) $val, 10);
                }
            }
            $rowsXml .= '</row>';
        }

        $autoFilter = '<autoFilter ref="A' . $headerRow . ':' . self::colLetter($colCount) . max($headerRow, $rNum - 1) . '"/>';
        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $m) {
            $mergeXml .= '<mergeCell ref="' . $m . '"/>';
        }
        $mergeXml .= '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRow . '" topLeftCell="A' . ($headerRow + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $autoFilter
            . $mergeXml
            . '</worksheet>';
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

    private static function stylesXml(): string
    {
        // 0: default, 1: banner title, 2: subtitle, 3: KPI label, 4: KPI text val,
        // 5: table header, 6: text even, 7: text odd (zebra), 8: int even, 9: int odd,
        // 10: total text, 11: KPI int, 12: KPI dec, 13: dec even, 14: dec odd,
        // 15: total int, 16: total dec
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.00"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            . '<font><sz val="10"/><color rgb="FF1F2E24"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FFE6F4EC"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF133320"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF006C49"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="7">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF133320"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D4A31"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF006C49"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F8F5"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE4F2EA"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD8E4DC"/></left><right style="thin"><color rgb="FFD8E4DC"/></right><top style="thin"><color rgb="FFD8E4DC"/></top><bottom style="thin"><color rgb="FFD8E4DC"/></bottom></border>'
            . '<border><top style="medium"><color rgb="FF133320"/></top><bottom style="medium"><color rgb="FF133320"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="17">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" indent="1"/></xf>' // 1 banner
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" indent="1"/></xf>' // 2 subtitle
            . '<xf numFmtId="0" fontId="3" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 3 KPI label
            . '<xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 4 KPI text
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>' // 5 header
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 6 text even
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 7 text odd
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 8 int even
            . '<xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 9 int odd
            . '<xf numFmtId="0" fontId="3" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 10 total text
            . '<xf numFmtId="164" fontId="5" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 11 KPI int
            . '<xf numFmtId="165" fontId="5" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 12 KPI dec
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 13 dec even
            . '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 14 dec odd
            . '<xf numFmtId="164" fontId="3" fillId="6" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 15 total int
            . '<xf numFmtId="165" fontId="3" fillId="6" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>' // 16 total dec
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
