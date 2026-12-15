<?php
declare(strict_types=1);

/**
 * Validation et gestion sécurisée des images d'articles écologiques.
 * Formats autorisés : JPG, JPEG, PNG et WEBP (5 Mo max).
 */
final class ArticleImage
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const RELATIVE_DIR = 'public/uploads/articles';

    private const ALLOWED = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    private const CANONICAL_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const IMAGETYPE_TO_MIME = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    public static function projectRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function uploadDirectory(): string
    {
        return self::projectRoot() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'articles';
    }

    public static function uploadLimit(): int
    {
        $setting = trim((string) ini_get('upload_max_filesize'));
        $unit = strtolower(substr($setting, -1));
        $multiplier = ['k' => 1024, 'm' => 1024 ** 2, 'g' => 1024 ** 3][$unit] ?? 1;
        $limit = (int) $setting * $multiplier;
        return $limit > 0 ? (int) min(self::MAX_BYTES, $limit) : self::MAX_BYTES;
    }

    /**
     * Valide et enregistre une image téléversée sur disque.
     * Retourne le chemin relatif web (ex. public/uploads/articles/article_xxx.jpg) ou null si aucun fichier.
     */
    public static function store(?array $file, string $label = 'Image de l’article'): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || ((int) ($file['size'] ?? 0)) > self::MAX_BYTES) {
            throw new DomainException($label . ' : le fichier dépasse la limite autorisée de 5 Mo.');
        }

        $tmpPath = $file['tmp_name'] ?? null;
        if ($error !== UPLOAD_ERR_OK || !is_string($tmpPath) || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new DomainException($label . ' : le téléversement du fichier a échoué.');
        }

        $actualSize = @filesize($tmpPath);
        if ($actualSize === false || $actualSize < 1 || $actualSize > self::MAX_BYTES) {
            throw new DomainException($label . ' : taille de fichier invalide (5 Mo maximum).');
        }

        $originalName = (string) ($file['name'] ?? '');
        if ($originalName === '' || str_contains($originalName, "\0")) {
            throw new DomainException($label . ' : nom de fichier invalide.');
        }

        $baseName = basename($originalName);
        $ext = strtolower((string) pathinfo($baseName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExts, true)) {
            throw new DomainException($label . ' : extension non autorisée. Utilisez JPG, JPEG, PNG ou WEBP.');
        }

        // Rejeter les doubles extensions suspectes (ex. shell.php.jpg)
        $nameWithoutExt = (string) pathinfo($baseName, PATHINFO_FILENAME);
        if (preg_match('/\.(?:php\d*|phtml|phar|cgi|pl|py|sh|exe|bat|cmd|js|html?)(?:\.|$)/i', $nameWithoutExt)) {
            throw new DomainException($label . ' : nom de fichier refusé pour des raisons de sécurité.');
        }

        $finfoMime = null;
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = @finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if (is_string($detected)) {
                    $finfoMime = strtolower(trim($detected));
                }
            }
        }

        $imageInfo = @getimagesize($tmpPath);
        $detectedMime = self::IMAGETYPE_TO_MIME[$imageInfo[2] ?? 0] ?? null;

        if ($detectedMime === null || !isset(self::ALLOWED[$detectedMime])) {
            throw new DomainException($label . ' : le fichier n’est pas une image JPG, PNG ou WEBP valide.');
        }
        if ($finfoMime !== null && $finfoMime !== $detectedMime) {
            throw new DomainException($label . ' : le type MIME réel ne correspond pas à une image autorisée.');
        }
        if (!in_array($ext, self::ALLOWED[$detectedMime], true)) {
            throw new DomainException($label . ' : l’extension du fichier ne correspond pas à son contenu réel.');
        }
        if (($imageInfo[0] ?? 0) < 1 || ($imageInfo[1] ?? 0) < 1 || ($imageInfo[0] * $imageInfo[1]) > 25_000_000) {
            throw new DomainException($label . ' : dimensions d’image invalides (25 mégapixels maximum).');
        }

        $dir = self::uploadDirectory();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Impossible de créer le dossier de téléversement des articles.');
        }

        $filename = 'article_' . bin2hex(random_bytes(16)) . '.' . self::CANONICAL_EXT[$detectedMime];
        $destination = $dir . DIRECTORY_SEPARATOR . $filename;
        if (!@move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('Impossible d’enregistrer l’image sur le serveur.');
        }

        return self::RELATIVE_DIR . '/' . $filename;
    }

    /**
     * Retourne un chemin web sécurisé si l'image existe sur disque, sinon null.
     */
    public static function resolveExistingWebPath(?string $relativePath): ?string
    {
        if (!is_string($relativePath) || $relativePath === '') {
            return null;
        }
        $normalized = str_replace('\\', '/', trim($relativePath));
        if (!str_starts_with($normalized, self::RELATIVE_DIR . '/') || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            return null;
        }
        $baseDir = realpath(self::uploadDirectory());
        if ($baseDir === false) {
            return null;
        }
        $filename = substr($normalized, strlen(self::RELATIVE_DIR) + 1);
        if ($filename === '' || str_contains($filename, '/')) {
            return null;
        }
        $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . $filename);
        if ($fullPath === false || !str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
            return null;
        }
        return $normalized;
    }

    /**
     * Supprime une image uniquement si elle appartient au dossier articles et n'est utilisée par aucun autre article.
     */
    public static function deleteSafely(PDO $db, ?string $relativePath, int $excludeArticleId = 0): void
    {
        $validPath = self::resolveExistingWebPath($relativePath);
        if ($validPath === null) {
            return;
        }
        $query = $db->prepare('SELECT COUNT(*) FROM articles WHERE image_path = ? AND id <> ?');
        $query->execute([$validPath, $excludeArticleId]);
        if ((int) $query->fetchColumn() > 0) {
            return;
        }
        self::deleteFile($validPath);
    }

    /**
     * Supprime un fichier fraîchement téléversé (ex. annulation après échec SQL).
     */
    public static function deleteFile(?string $relativePath): void
    {
        $validPath = self::resolveExistingWebPath($relativePath);
        if ($validPath === null) {
            return;
        }
        $fullPath = self::uploadDirectory() . DIRECTORY_SEPARATOR . basename($validPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Retourne une photo de couverture haute définition adaptée au sujet précis de l'article
     * (ou l'image téléversée si l'article en possède une).
     */
    public static function coverForArticle(array $article): string
    {
        $uploaded = self::resolveExistingWebPath($article['image_path'] ?? null);
        if ($uploaded !== null) {
            return $uploaded;
        }

        $title = mb_strtolower((string) ($article['titre'] ?? ''), 'UTF-8');
        $cat = (string) ($article['categorie_nom'] ?? $article['categorie'] ?? '');

        $subjectMap = [
            [['langue bleue', 'bluetongue', 'catarrhale'], 'public/stitch/assets/images/elevage-agrigreen.jpg'],
            [['entérotoxémie', 'enterotoxemie', 'clostridi', 'agneau'], 'public/stitch/assets/images/guide-sheep-care.jpg'],
            [['parasit', 'vermifug', 'tique', 'strongle', 'douve'], 'public/stitch/assets/images/hero-slide-3-circular.jpg'],
            [['mammite', 'vache', 'hygiène de traite', 'laitier', 'laitière'], 'public/stitch/assets/images/guide-dairy-cow.jpg'],
            [['œil de paon', 'oeil de paon', 'mouche de l’olive', "mouche de l'olive"], 'public/stitch/assets/images/Branche d’olivier aux olives fraîches.png'],
            [['mildiou', 'oïdium', 'oidium', 'tomate', 'vigne'], 'public/stitch/assets/images/guide-tomato-crops.jpg'],
            [['puceron', 'cochenille', 'tuta', 'lutte biologique'], 'public/stitch/assets/images/conseils-ecologiques-agrigreen.jpg'],
            [['goutte-à-goutte', 'goutte a goutte'], 'public/stitch/assets/images/Irrigation goutte-à-goutte dans un verger tunisien.png'],
            [['pluviale', 'bassin', 'stockage'], 'public/stitch/assets/images/irrigation-agrigreen.jpg'],
            [['grignon', 'compost'], 'public/stitch/assets/images/residus-agricoles-agrigreen.jpg'],
            [['couvert', 'non-labour'], 'public/stitch/assets/images/conseil-couvert.webp'],
            [['rotation', 'céréal', 'légumineuse'], 'public/stitch/assets/images/parcelles-cultures-agrigreen.jpg'],
            [['haie', 'pollinisateur', 'brise-vent', 'biodiversité'], 'public/stitch/assets/images/Paysage agricole tunisien ensoleillé.png'],
        ];
        foreach ($subjectMap as [$keywords, $imgPath]) {
            foreach ($keywords as $kw) {
                if (str_contains($title, $kw)) {
                    return $imgPath;
                }
            }
        }

        $categoryFallbacks = [
            'Santé animale' => 'public/stitch/assets/images/guide-sheep-care.jpg',
            'Santé des plantes' => 'public/stitch/assets/images/guide-tomato-crops.jpg',
            'Irrigation' => 'public/stitch/assets/images/irrigation-agrigreen.jpg',
            'Compostage' => 'public/stitch/assets/images/residus-agricoles-agrigreen.jpg',
            'Sol' => 'public/stitch/assets/images/conseil-couvert.webp',
            'Agroécologie' => 'public/stitch/assets/images/parcelles-cultures-agrigreen.jpg',
            'Biodiversité' => 'public/stitch/assets/images/Paysage agricole tunisien ensoleillé.png',
        ];
        return $categoryFallbacks[$cat] ?? 'public/stitch/assets/images/conseils-ecologiques-agrigreen.jpg';
    }
}
