<?php
declare(strict_types=1);

require_once __DIR__ . '/../ThirdParty/tcpdf/qrcode.php';

final class ResiduPoster
{
    public const PAPER = ['A4' => [210, 297], 'A3' => [297, 420], 'A2' => [420, 594]];
    public const MODELS = ['nature' => 'Agriculture Nature', 'pro' => 'Professionnel Premium',
        'ecologie' => 'Campagne écologique', 'publicite' => 'Publicité moderne'];
    public const COLORS = ['foret' => [0.08, 0.32, 0.18], 'olive' => [0.29, 0.38, 0.17], 'terre' => [0.43, 0.24, 0.15]];

    public static function url(int $id): string
    {
        $base = rtrim(getenv('APP_BASE_URL') ?: '', '/');
        $parts = parse_url($base);
        $host = strtolower($parts['host'] ?? '');
        $loopback = $host === 'localhost' || str_ends_with($host, '.localhost')
            || str_starts_with($host, '127.') || in_array($host, ['[::1]','0.0.0.0','[::]'], true);
        if (!filter_var($base, FILTER_VALIDATE_URL) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || $host === '' || $loopback || isset($parts['user']) || isset($parts['query'])
            || isset($parts['fragment']) || strlen($base) > 145) {
            throw new DomainException('Configurez APP_BASE_URL avec une adresse joignable par le téléphone.');
        }
        return $base . '/index.php?page=residu-public&id=' . $id;
    }

    public static function matrix(string $url): array
    {
        return (new QRcode($url, 'M'))->getBarcodeArray()['bcode'];
    }

    public static function png(array $matrix): string
    {
        $scale = 10;
        $n = (count($matrix) + 8) * $scale;
        $chunk = static fn(string $type, string $data): string =>
            pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $white = "\0" . str_repeat("\xff", $n);
        $pixels = str_repeat($white, 4 * $scale);
        foreach ($matrix as $row) {
            $line = "\0" . str_repeat("\xff", 4 * $scale);
            foreach ($row as $pixel) $line .= str_repeat($pixel ? "\0" : "\xff", $scale);
            $pixels .= str_repeat($line . str_repeat("\xff", 4 * $scale), $scale);
        }
        $pixels .= str_repeat($white, 4 * $scale);
        return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $n, $n, 8, 0, 0, 0, 0))
            . $chunk('IDAT', gzcompress($pixels)) . $chunk('IEND', '');
    }

    public static function options(): array
    {
        return [
            'papier' => InputValidator::choice(InputValidator::post('papier'), array_keys(self::PAPER), 'Papier'),
            'orientation' => InputValidator::choice(InputValidator::post('orientation'), ['portrait','paysage'], 'Orientation'),
            'modele' => InputValidator::choice(InputValidator::post('modele'), array_keys(self::MODELS), 'Modèle'),
            'couleur' => InputValidator::choice(InputValidator::post('couleur'), array_keys(self::COLORS), 'Couleur'),
            'illustration' => InputValidator::choice(InputValidator::post('illustration'), ['type','champs','aucune'], 'Illustration'),
            'quantite' => InputValidator::post('quantite') === '1',
            'description' => InputValidator::post('description') === '1',
            'taille' => InputValidator::integer(InputValidator::post('taille'), 'QR en mm', 38, 75),
            'titre' => InputValidator::text(InputValidator::post('titre'), 'Titre', 120, false),
            'texte' => InputValidator::text(InputValidator::post('texte'), 'Description', 280, false),
            'disposition' => InputValidator::choice(InputValidator::post('disposition') ?: 'droite', ['gauche','droite'], 'Disposition'),
        ];
    }

    public static function pdf(array $row, array $qr, array $options): string
    {
        [$width, $height] = self::PAPER[$options['papier']];
        if ($options['orientation'] === 'paysage') [$width, $height] = [$height, $width];
        $mm = 72 / 25.4;
        $w = $width * $mm;
        $h = $height * $mm;
        $margin = 12 * $mm;
        $side = $options['taille'] * $mm;
        $ink = self::COLORS[$options['couleur']];
        $rgb = implode(' ', $ink);
        $rect = static fn(float $x, float $y, float $rw, float $rh): string =>
            sprintf("%.4F %.4F %.4F %.4F re f\n", $x, $y, $rw, $rh);
        $encode = static fn(string $value): string => iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE',
            preg_replace('/[\x00-\x1F]+/', ' ', $value) ?? '') ?: '';
        $text = static function (string $bytes, float $x, float $y, float $size, bool $bold = false): string {
            $escaped = str_replace(["\\", '(', ')'], ["\\\\", "\\(", "\\)"], $bytes);
            return sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, $escaped);
        };
        $caption = 'Scannez pour découvrir l’annonce et envoyer une demande.';
        $content = "1 1 1 rg\n" . $rect(0,0,$w,$h) . "$rgb rg\n";
        $header = match ($options['modele']) { 'pro' => 19, 'ecologie' => 30, default => 26 };
        $content .= $rect(0,$h-$header*$mm,$w,$header*$mm);
        $content .= "1 1 1 rg\n" . $text('AgriGreen', $margin, $h-13*$mm, 23, true) . "$rgb rg\n";
        $size = match ($options['modele']) { 'publicite' => 34, 'pro' => 25, default => 29 };
        $y = $h - ($header+16)*$mm;
        $titleWidth = (int) floor(($w - 2*$margin) / ($size * .91));
        foreach (explode("\n", wordwrap($encode(($options['titre'] ?? '') ?: $row['titre']), $titleWidth, "\n", true)) as $line) {
            $content .= $text($line, $margin, $y, $size, true);
            $y -= $size + 2;
        }
        $lines = [
            $row['type'] . ' | ' . $row['localisation'],
            'Publié le : ' . ($row['publie_le'] ? substr($row['publie_le'],0,10) : 'date inconnue') . ' | Réf. ' . $row['id'],
        ];
        if ($options['quantite']) $lines[] = 'Disponible à la génération : ' . $row['disponible'] . ' ' . $row['unite'];
        if ($options['description']) $lines[] = ($options['texte'] ?? '') ?: ($row['description'] ?? '');
        foreach ($lines as $line) {
            foreach (explode("\n", wordwrap($encode($line), (int) floor(($w-2*$margin)/9), "\n", true)) as $part) {
                $content .= $text($part,$margin,$y,13);
                $y -= 16;
            }
        }
        $base = $margin + 16;
        $qrLeft = ($options['disposition'] ?? '') === 'gauche';
        $x = $qrLeft ? $margin : $w - $margin - $side;
        $captionX = $qrLeft ? $margin + $side + 12 : $margin + 12;
        $content .= "0.93 0.95 0.90 rg\n" . $rect($margin, $base, $w - 2*$margin, $side);
        if ($options['illustration'] !== 'aucune') {
            $content .= "$rgb rg\n";
            $seed = $options['illustration'] === 'champs' ? 3 : crc32($row['type']) % 7 + 2;
            $stripBottom = min($base + $side + 5*$mm, $y - 8*$mm);
            $stripHeight = min(37*$mm, $y - $stripBottom - 5*$mm);
            if ($stripHeight > 8*$mm) {
                for ($i=0; $i<16; $i++) {
                    $content .= $rect($margin + $i * ($w-2*$margin)/16, $stripBottom,
                        ($w-2*$margin)/27, $stripHeight * (0.5 + (($i*$seed)%7)/15));
                }
            }
        }
        $content .= "1 1 1 rg\n" . $rect($x,$base,$side,$side) . "0 0 0 rg\n";
        $module = $side / (count($qr)+8);
        foreach ($qr as $r => $pixels) foreach ($pixels as $c => $bit) {
            if ($bit) $content .= $rect($x + ($c+4)*$module, $base + (count($qr)+3-$r)*$module, $module + .01, $module + .01);
        }
        $content .= "$rgb rg\n";
        $cw = max(12, (int) floor(($w-2*$margin-$side-26)/9));
        $y = $base + $side - 22;
        foreach (explode("\n", wordwrap($encode($caption . ' Quantité actuelle après scan.'), $cw, "\n", true)) as $line) {
            $content .= $text($line,$captionX,$y,12,true);
            $y -= 15;
        }
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.6F %.6F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>', $w, $h),
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index+1) . " 0 obj\n$object\nendobj\n";
        }
        $start = strlen($pdf);
        $pdf .= "xref\n0 7\n0000000000 65535 f \n";
        foreach (array_slice($offsets,1) as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
        return $pdf . "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n$start\n%%EOF\n";
    }
}
