<?php
declare(strict_types=1);

/**
 * Designed PDF (print-ready vector A4 report) and Word (.doc Office HTML) exporter
 * consuming the exact same multi-sheet data arrays as AgriExcelExporter.
 */
final class AgriDocumentExporter
{
    /**
     * Sends a richly designed Microsoft Word (.doc) document that opens natively
     * in MS Word, LibreOffice Writer, and Google Docs with full colors, KPI cards,
     * zebra tables, totals, and UTF-8 French/English accent support.
     *
     * @param array<int, array<string, mixed>> $sheets
     */
    public static function sendWord(array $sheets, string $filename): never
    {
        $filename = preg_replace('/\.xlsx$/i', '.doc', $filename) ?: ($filename . '.doc');
        if (!str_ends_with(strtolower($filename), '.doc')) {
            $filename .= '.doc';
        }
        $html = self::buildHtmlDocument($sheets, true);
        header('Content-Type: application/msword; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo "\xEF\xBB\xBF" . $html;
        exit;
    }

    /**
     * Renders a standalone, executive A4 landscape PDF report page with exact-color
     * print CSS and automatic print/Save-as-PDF trigger via external CSP-safe script.
     *
     * @param array<int, array<string, mixed>> $sheets
     */
    public static function sendPdf(array $sheets, string $filename): never
    {
        $baseTitle = preg_replace('/\.(xlsx|pdf|doc)$/i', '', $filename) ?: 'AgriGreen_Rapport';
        $html = self::buildHtmlDocument($sheets, false, $baseTitle);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $html;
        exit;
    }

    /**
     * @param array<int, array<string, mixed>> $sheets
     */
    private static function buildHtmlDocument(array $sheets, bool $forWord, string $docTitle = 'Rapport AgriGreen'): string
    {
        $isEn = function_exists('currentLang') && currentLang() === 'en';
        $first = $sheets[0] ?? [];
        $mainTitle = (string) ($first['title'] ?? 'AgriGreen — Rapport');
        $mainSub = (string) ($first['subtitle'] ?? ('Généré le ' . date('d/m/Y à H:i')));
        $h = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        $formatCell = static function (mixed $val, string $type): string {
            if ($val === '' || $val === null) {
                return '—';
            }
            if (is_numeric($val)) {
                $num = (float) $val;
                return match ($type) {
                    'int', 'id' => number_format($num, 0, ',', ' '),
                    'pct' => number_format($num, 1, ',', ' ') . ' %',
                    'dec' => number_format($num, 2, ',', ' '),
                    default => (string) $val,
                };
            }
            return (string) $val;
        };

        $body = '';
        foreach ($sheets as $sIdx => $sheet) {
            $sName = (string) ($sheet['name'] ?? ('Section ' . ($sIdx + 1)));
            $sTitle = (string) ($sheet['title'] ?? $sName);
            $sSub = (string) ($sheet['subtitle'] ?? '');
            $kind = (string) ($sheet['kind'] ?? 'data');

            $body .= '<section class="doc-section' . ($sIdx > 0 ? ' doc-break' : '') . '">';
            if ($sIdx > 0) {
                $body .= '<div class="sec-head"><h2>' . $h($sTitle) . '</h2>'
                    . ($sSub !== '' ? '<p>' . $h($sSub) . '</p>' : '') . '</div>';
            }

            // KPI cards row
            $kpis = $sheet['kpis'] ?? [];
            if (is_array($kpis) && count($kpis) > 0) {
                $body .= '<table class="kpi-table" cellspacing="8" cellpadding="0"><tr>';
                foreach ($kpis as $kpi) {
                    $kLbl = is_array($kpi) ? (string) ($kpi[0] ?? ($kpi['label'] ?? '')) : '';
                    $kVal = is_array($kpi) ? (string) ($kpi[1] ?? ($kpi['value'] ?? '')) : '';
                    $body .= '<td class="kpi-cell"><div class="kpi-lbl">' . $h($kLbl) . '</div><div class="kpi-val">' . $h($kVal) . '</div></td>';
                }
                $body .= '</tr></table>';
            }

            if ($kind === 'stats' && !empty($sheet['sections']) && is_array($sheet['sections'])) {
                foreach ($sheet['sections'] as $subSec) {
                    $stTitle = (string) ($subSec['title'] ?? '');
                    $stHeaders = $subSec['headers'] ?? [];
                    $stTypes = $subSec['types'] ?? [];
                    $stRows = $subSec['rows'] ?? [];
                    if ($stTitle !== '') {
                        $body .= '<h3 class="sub-sec-title">' . $h($stTitle) . '</h3>';
                    }
                    $body .= self::renderTable($stHeaders, $stTypes, $stRows, [], $formatCell, $h, $isEn);
                }
            } else {
                $headers = $sheet['headers'] ?? [];
                $types = $sheet['types'] ?? [];
                $rows = $sheet['rows'] ?? [];
                $totals = $sheet['totals'] ?? [];
                $body .= self::renderTable($headers, $types, $rows, $totals, $formatCell, $h, $isEn);
            }

            $body .= '</section>';
        }

        // Build alternate format links for PDF toolbar
        $curUri = (string) ($_SERVER['REQUEST_URI'] ?? 'index.php');
        $xlsxUrl = preg_replace('/([?&]export=)[^&]+/', '$1xlsx', $curUri) ?: $curUri;
        $wordUrl = preg_replace('/([?&]export=)[^&]+/', '$1word', $curUri) ?: $curUri;

        $nsAttrs = $forWord
            ? ' xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"'
            : '';

        $wordXml = $forWord
            ? '<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>95</w:Zoom><w:DoNotOptimizeForBrowser/></w:WordDocument></xml><![endif]-->'
            : '';

        $toolbar = $forWord ? '' : (
            '<div class="pdf-toolbar">'
            . '<div class="pdf-tb-left"><strong>AgriGreen · INOVARA</strong><span>' . $h($isEn ? 'Executive PDF Preview' : 'Aperçu Rapport PDF') . '</span></div>'
            . '<div class="pdf-tb-actions">'
            . '<a class="tb-btn tb-btn--ghost" href="' . $h($xlsxUrl) . '">📊 Excel</a>'
            . '<a class="tb-btn tb-btn--ghost" href="' . $h($wordUrl) . '">📝 Word</a>'
            . '<button type="button" class="tb-btn tb-btn--primary" data-pdf-print>🖨️ ' . $h($isEn ? 'Save / Print PDF' : 'Enregistrer / Imprimer PDF') . '</button>'
            . '<button type="button" class="tb-btn tb-btn--ghost" data-pdf-back>← ' . $h($isEn ? 'Back' : 'Retour') . '</button>'
            . '</div></div>'
        );

        $scriptTag = $forWord ? '' : '<script src="public/js/pdf-print.js" defer></script>';

        // Cryptographic SHA-256 Certificate + Deterministic QR Matrix Seal
        $certBlock = '';
        try {
            if (function_exists('database') && class_exists('ReportCertificateModel')) {
                $totalRows = 0;
                foreach ($sheets as $sh) {
                    if (!empty($sh['rows']) && is_array($sh['rows'])) {
                        $totalRows += count($sh['rows']);
                    } elseif (!empty($sh['sections']) && is_array($sh['sections'])) {
                        foreach ($sh['sections'] as $ss) {
                            $totalRows += is_array($ss['rows'] ?? null) ? count($ss['rows']) : 0;
                        }
                    }
                }
                $canonical = json_encode($sheets, JSON_UNESCAPED_UNICODE) ?: $mainTitle;
                $fmt = $forWord ? 'word' : 'pdf';
                $db = database();
                $cert = (new ReportCertificateModel($db))->issue($mainTitle, $canonical, $fmt, null, $totalRows);
                if (class_exists('AuditLogModel')) {
                    (new AuditLogModel($db))->log(
                        'report.export.' . $fmt,
                        'Certification ' . strtoupper($fmt),
                        sprintf('Rapport certifié %s (%s · %d lignes)', $cert['code'], $mainTitle, $totalRows),
                        'info',
                        null,
                        ['code' => $cert['code'], 'format' => $fmt]
                    );
                }
                $svgQr = ReportCertificateModel::renderSvgMatrix((string) $cert['sha256_hash'], 84);
                $verifyHref = (string) $cert['verify_url'];
                $certBlock = '<div class="cert-seal">'
                    . ($forWord ? '' : '<div class="cert-qr">' . $svgQr . '</div>')
                    . '<div class="cert-meta">'
                    . '<div class="cert-kicker">🔐 ' . $h($isEn ? 'CRYPTOGRAPHIC INTEGRITY SEAL · SHA-256 VERIFIED' : 'SCEAU D’INTÉGRITÉ CRYPTOGRAPHIQUE · CERTIFIÉ SHA-256') . '</div>'
                    . '<div class="cert-row"><strong>' . $h($isEn ? 'Certificate ID:' : 'Code Certificat :') . '</strong> <code>' . $h($cert['code']) . '</code>'
                    . ' &nbsp;·&nbsp; <strong>' . $h($isEn ? 'Issuer:' : 'Émetteur :') . '</strong> ' . $h($cert['issuer_name'])
                    . ' &nbsp;·&nbsp; <strong>' . $h($isEn ? 'Timestamp:' : 'Horodatage :') . '</strong> ' . $h($cert['created_at']) . '</div>'
                    . '<div class="cert-hash"><strong>SHA-256:</strong> <code>' . $h($cert['sha256_hash']) . '</code></div>'
                    . '<div class="cert-verify">' . $h($isEn ? 'Verify authenticity online:' : 'Vérifier l’authenticité en ligne :') . ' <a href="' . $h($verifyHref) . '">' . $h($verifyHref) . '</a></div>'
                    . '</div></div>';
            }
        } catch (Throwable) {
            $certBlock = '';
        }

        return '<!doctype html><html lang="' . ($isEn ? 'en' : 'fr') . '"' . $nsAttrs . '><head>'
            . '<meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $h($docTitle) . '</title>'
            . $wordXml
            . '<style>'
            . '@page { size: A4 landscape; margin: 12mm; }'
            . 'body { margin: 0; padding: ' . ($forWord ? '10px' : '24px') . '; background: ' . ($forWord ? '#ffffff' : '#eef4f0') . '; color: #133320; font-family: "Segoe UI", Calibri, Arial, sans-serif; font-size: 10.5pt; line-height: 1.45; -webkit-print-color-adjust: exact; print-color-adjust: exact; }'
            . '.doc-sheet { max-width: 1120px; margin: 0 auto; background: #ffffff; ' . ($forWord ? '' : 'border-radius: 16px; box-shadow: 0 18px 46px rgba(19,51,32,0.12); padding: 28px 32px;') . ' }'
            . '.banner { background: #133320; color: #ffffff; padding: 20px 24px; border-bottom: 4px solid #d97706; border-radius: 10px; margin-bottom: 18px; }'
            . '.banner-brand { font-size: 9pt; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #86efac; margin-bottom: 4px; }'
            . '.banner h1 { margin: 0 0 6px; font-size: 18pt; font-weight: 800; color: #ffffff; }'
            . '.banner p { margin: 0; font-size: 9.5pt; color: #d5e8dc; }'
            . '.sec-head { margin: 22px 0 10px; padding-bottom: 6px; border-bottom: 2px solid #006c49; }'
            . '.sec-head h2 { margin: 0; font-size: 13.5pt; color: #133320; }'
            . '.sec-head p { margin: 3px 0 0; font-size: 9pt; color: #4b6154; }'
            . '.sub-sec-title { margin: 16px 0 8px; font-size: 11pt; font-weight: 800; color: #006c49; border-left: 4px solid #006c49; padding-left: 8px; }'
            . '.kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px; margin: 0 -8px 14px; }'
            . '.kpi-cell { background: #f2f8f4; border: 1px solid #cce0d3; border-top: 3px solid #006c49; border-radius: 8px; padding: 10px 12px; text-align: left; vertical-align: top; }'
            . '.kpi-lbl { font-size: 8.5pt; font-weight: 700; text-transform: uppercase; color: #466050; letter-spacing: 0.04em; }'
            . '.kpi-val { font-size: 13pt; font-weight: 800; color: #006c49; margin-top: 4px; }'
            . '.data-tbl { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9.2pt; }'
            . '.data-tbl th { background: #006c49; color: #ffffff; font-weight: 700; padding: 8px 9px; text-align: left; border: 1px solid #00593b; }'
            . '.data-tbl td { padding: 7px 9px; border: 1px solid #d7e3da; color: #133320; vertical-align: top; }'
            . '.data-tbl tr.alt td { background: #f6faf7; }'
            . '.data-tbl tr.tot td { background: #e6f4ec; font-weight: 800; color: #0d3a24; border-top: 2px solid #006c49; }'
            . '.num { text-align: right; white-space: nowrap; }'
            . '.ctr { text-align: center; }'
            . '.cert-seal { margin-top: 22px; padding: 14px 16px; border-radius: 10px; background: #f2faf5; border: 1.5px solid #059669; display: flex; align-items: center; gap: 16px; page-break-inside: avoid; }'
            . '.cert-qr { flex: none; padding: 4px; background: #ffffff; border: 1px solid #cce0d3; border-radius: 8px; line-height: 0; }'
            . '.cert-meta { flex: 1 1 auto; min-width: 0; font-size: 8.5pt; color: #1c3a28; line-height: 1.5; }'
            . '.cert-kicker { font-size: 8pt; font-weight: 800; letter-spacing: 0.08em; color: #047857; margin-bottom: 4px; }'
            . '.cert-row code { background: #dcfce7; color: #065f46; padding: 1px 6px; border-radius: 4px; font-weight: 800; }'
            . '.cert-hash { margin-top: 3px; word-break: break-all; font-size: 7.8pt; color: #365242; }'
            . '.cert-verify { margin-top: 4px; font-size: 8pt; }'
            . '.cert-verify a { color: #006c49; font-weight: 700; text-decoration: underline; }'
            . '.doc-foot { margin-top: 16px; padding-top: 10px; border-top: 1px solid #d7e3da; font-size: 8.5pt; color: #5c7265; display: flex; justify-content: space-between; }'
            . '.pdf-toolbar { max-width: 1120px; margin: 0 auto 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; background: #133320; color: #ffffff; padding: 12px 18px; border-radius: 14px; box-shadow: 0 10px 26px rgba(19,51,32,0.2); }'
            . '.pdf-tb-left { display: flex; align-items: center; gap: 10px; font-size: 13px; }'
            . '.pdf-tb-left span { color: #a7f3d0; font-size: 12px; }'
            . '.pdf-tb-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }'
            . '.tb-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; font: inherit; font-size: 12.5px; font-weight: 700; text-decoration: none; cursor: pointer; border: 1px solid transparent; }'
            . '.tb-btn--primary { background: #059669; color: #ffffff; }'
            . '.tb-btn--primary:hover { background: #10b981; }'
            . '.tb-btn--ghost { background: rgba(255,255,255,0.12); color: #ffffff; border-color: rgba(255,255,255,0.22); }'
            . '.tb-btn--ghost:hover { background: rgba(255,255,255,0.22); }'
            . '@media print { body { background: #ffffff !important; padding: 0 !important; } .pdf-toolbar { display: none !important; } .doc-sheet { box-shadow: none !important; padding: 0 !important; max-width: none !important; border-radius: 0 !important; } .doc-break { page-break-before: auto; } }'
            . '</style></head><body>'
            . $toolbar
            . '<div class="doc-sheet">'
            . '<div class="banner"><div class="banner-brand">AgriGreen Tunisie · INOVARA</div><h1>' . $h($mainTitle) . '</h1><p>' . $h($mainSub) . '</p></div>'
            . $body
            . $certBlock
            . '<div class="doc-foot"><span>AgriGreen Tunisie — Plateforme d’agriculture durable</span><span>' . $h($isEn ? 'Generated on ' : 'Généré le ') . date('d/m/Y H:i') . ' · INOVARA</span></div>'
            . '</div>'
            . $scriptTag
            . '</body></html>';
    }

    private static function renderTable(array $headers, array $types, array $rows, array $totals, callable $formatCell, callable $h, bool $isEn): string
    {
        if (!$headers && !$rows) {
            return '';
        }
        $html = '<table class="data-tbl"><thead><tr>';
        foreach ($headers as $i => $col) {
            $t = (string) ($types[$i] ?? 'text');
            $cls = in_array($t, ['int', 'dec', 'pct'], true) ? ' class="num"' : (in_array($t, ['id', 'date', 'center'], true) ? ' class="ctr"' : '');
            $html .= '<th' . $cls . '>' . $h($col) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        if (!$rows) {
            $span = max(1, count($headers));
            $html .= '<tr><td colspan="' . $span . '" class="ctr">' . $h($isEn ? 'No records available.' : 'Aucune donnée enregistrée.') . '</td></tr>';
        } else {
            foreach ($rows as $rIdx => $row) {
                $html .= '<tr' . ($rIdx % 2 === 1 ? ' class="alt"' : '') . '>';
                $colCount = max(count($headers), count($row));
                for ($i = 0; $i < $colCount; $i++) {
                    $t = (string) ($types[$i] ?? 'text');
                    $cls = in_array($t, ['int', 'dec', 'pct'], true) ? ' class="num"' : (in_array($t, ['id', 'date', 'center'], true) ? ' class="ctr"' : '');
                    $val = $row[$i] ?? '';
                    $html .= '<td' . $cls . '>' . $h($formatCell($val, $t)) . '</td>';
                }
                $html .= '</tr>';
            }
        }

        if ($totals) {
            $html .= '<tr class="tot">';
            $colCount = max(count($headers), count($totals));
            for ($i = 0; $i < $colCount; $i++) {
                $t = (string) ($types[$i] ?? 'text');
                $cls = in_array($t, ['int', 'dec', 'pct'], true) ? ' class="num"' : (in_array($t, ['id', 'date', 'center'], true) ? ' class="ctr"' : '');
                $val = $totals[$i] ?? '';
                $html .= '<td' . $cls . '>' . $h($val === '' ? '' : $formatCell($val, $t)) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        return $html;
    }
}
