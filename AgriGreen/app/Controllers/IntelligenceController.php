<?php
declare(strict_types=1);

/**
 * Contrôleur Centre d'Intelligence Agronomique & Laboratoire de Diagnostic Visuel IA.
 */
final class IntelligenceController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $isAdminPage = ($zone === 'back');
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        if ($isAdminPage && ($account['role'] ?? '') !== 'admin') {
            stopPage(403, 'Votre rôle ne permet pas d’ouvrir cette page.');
        }
        $userId = (int) $account['id'];
        $db = database();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string) ($_POST['action'] ?? '') === 'export_leaf_pdf') {
            $this->exportLeafPdf($db, $account);
            return;
        }

        $service = new FarmIntelligenceService($db);
        $intel = $service->compute($userId, $isAdminPage);
        $diseaseGuides = $this->resolveDiseaseGuides($db);

        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => '',
            'data' => [
                'intel' => $intel,
                'disease_guides' => $diseaseGuides,
                'is_admin' => $isAdminPage,
                'account' => $account,
            ],
        ];

        $layout = $isAdminPage ? '/../Views/back/layout.php' : '/../Views/front/layout.php';
        require __DIR__ . $layout;
    }

    /**
     * Ensures dedicated ecological disease guides (including Spilocaea oleagina) exist in MySQL `articles`
     * and returns direct-jump metadata keyed by Vision Lab diagnosis IDs.
     *
     * @return array<string, array<string, mixed>>
     */
    private function resolveDiseaseGuides(PDO $db): array
    {
        $definitions = [
            'olive_peacock' => [
                'icon' => '🫒',
                'pathogen' => 'Spilocaea oleagina',
                'crop_fr' => 'Olivier · Œil de paon',
                'crop_en' => 'Olive · Peacock Spot',
                'short_fr' => 'Spilocaea oleagina (Œil de paon)',
                'short_en' => 'Spilocaea oleagina (Olive Peacock Spot)',
                'search' => '%Spilocaea oleagina%',
                'titre' => 'Spilocaea oleagina (Œil de paon de l’olivier) : diagnostic, cycle et protocole écologique',
                'summary_fr' => 'Taches circulaires sombres à halo jaune sur feuilles d’olivier : taille d’aération, bouillie bordelaise bio et calendrier Tunisie.',
                'summary_en' => 'Circular dark lesions with yellow halos on olive leaves: canopy pruning, organic Bordeaux mixture & Tunisia spray calendar.',
                'contenu' => "L’œil de paon de l’olivier, causé par le champignon Spilocaea oleagina (anciennement Cycloconium oleaginum), est la maladie foliaire la plus répandue dans les oliveraies tunisiennes (Cap Bon, Sahel, Sfax, Béja et Zaghouan), particulièrement après les pluies d’automne et de printemps (10 à 20 °C et humidité > 80 %).\n\n"
                    . "1. Reconnaissance et dépistage précoce :\n"
                    . "• Symptômes typiques : taches circulaires gris-olive à brun foncé sur la face supérieure des feuilles, entourées d’un halo jaune chlorotique rappelant l’œil d’une plume de paon.\n"
                    . "• Test rapide à la soude (NaOH 5 %) : plongez 20 feuilles prélevées dans le bas de la frondaison dans une solution de soude à 5 % pendant 2 à 3 minutes ; les infections latentes invisibles apparaissent en points noirs. Au-delà de 10 % de feuilles touchées, un traitement préventif est indispensable.\n\n"
                    . "2. Lutte culturale agroécologique :\n"
                    . "• Taille d’éclaircie et d’aération : ouvrez le centre de l’arbre après récolte pour réduire la durée d’humectation du feuillage par la rosée et les pluies.\n"
                    . "• Gestion des feuilles tombées : broyez ou incorporez légèrement les feuilles infectées au sol avec du compost mûr pour accélérer leur décomposition et réduire l’inoculum.\n"
                    . "• Fertilisation équilibrée : évitez tout excès d’azote qui rend les jeunes pousses très sensibles à Spilocaea oleagina.\n\n"
                    . "3. Traitement écologique homologué (Cuivre) :\n"
                    . "• Appliquez de la bouillie bordelaise (sulfate de cuivre neutralisé à la chaux, 1,5 à 2 kg / 100 L d’eau) ou de l’hydroxyde de cuivre en fin d’automne (après récolte) puis avant le débourrement printanier (février–mars).\n"
                    . "• Traitez par temps calme, hors gel et avant les épisodes pluvieux pour former un bouclier protecteur sur la cuticule.",
            ],
            'tomato_blight' => [
                'icon' => '🍅',
                'pathogen' => 'Phytophthora infestans',
                'crop_fr' => 'Tomate · Mildiou',
                'crop_en' => 'Tomato · Late Blight',
                'short_fr' => 'Mildiou de la tomate (Phytophthora)',
                'short_en' => 'Tomato Late Blight (Phytophthora)',
                'search' => '%Phytophthora infestans%',
                'titre' => 'Mildiou de la tomate (Phytophthora infestans) : détection précoce et lutte écologique',
                'summary_fr' => 'Plages brunes nécrotiques par temps humide : goutte-à-goutte matinal, effeuillage sanitaire, prêle et cuivre raisonné.',
                'summary_en' => 'Dark brown necrotic patches in humid weather: dawn drip watering, sanitation pruning, horsetail & preventive copper.',
                'contenu' => "Le mildiou (Phytophthora infestans) est un oomycète redoutable sur tomate et pomme de terre sous serre et en plein champ en Tunisie (Sidi Bouzid, Nabeul, Kairouan) lors des nuits fraîches et humides.\n\n"
                    . "1. Symptômes clés :\n"
                    . "• Taches huileuses vert pâle virant rapidement au brun foncé nécrotique sur les feuilles, avec léger feutrage blanchâtre au revers par forte humidité.\n"
                    . "• Extension rapide aux tiges et fruits en 48 à 72 heures sans intervention.\n\n"
                    . "2. Mesures préventives écologiques :\n"
                    . "• Irrigation stricte au goutte-à-goutte tôt le matin : ne jamais mouiller le feuillage.\n"
                    . "• Aération des serres dès le lever du soleil et effeuillage des feuilles basses touchant le sol.\n"
                    . "• Rotation culturale d’au moins 3 ans hors Solanacées (tomate, pomme de terre, piment).\n\n"
                    . "3. Protocole bio de protection :\n"
                    . "• Retirez et évacuez immédiatement les folioles fortement atteintes.\n"
                    . "• Pulvérisez préventivement de l’hydroxyde de cuivre ou de la bouillie bordelaise (dose réduite bio) avant tout épisode pluvieux, en alternance avec une décoction de prêle (riche en silice renforçant l’épiderme).",
            ],
            'citrus_chlorosis' => [
                'icon' => '🍊',
                'pathogen' => 'Carence Fe / Chlorose',
                'crop_fr' => 'Agrumes · Chlorose ferrique',
                'crop_en' => 'Citrus · Iron Chlorosis',
                'short_fr' => 'Chlorose ferrique des agrumes',
                'short_en' => 'Citrus Iron Chlorosis',
                'search' => '%Chlorose ferrique%',
                'titre' => 'Chlorose ferrique des agrumes (Cap Bon & sols calcaires) : correction écologique au fer EDDHA',
                'summary_fr' => 'Jaunissement inter-nervaire sur sols calcaires tunisiens : fer chélaté EDDHA en fertigation, compost de grignons et drainage.',
                'summary_en' => 'Interveinal yellowing in Tunisian calcareous soils: Fe-EDDHA chelated iron fertigation, olive compost & drainage.',
                'contenu' => "Très fréquente dans les vergers d’agrumes du Cap Bon (Soliman, Menzel Bouzelfa, Beni Khalled), la chlorose ferrique survient sur sols calcaires (pH > 7,8) qui bloquent l’assimilation du fer par les racines.\n\n"
                    . "1. Diagnostic visuel :\n"
                    . "• Les jeunes feuilles jaunissent entre les nervures tandis que les nervures restent nettement vertes (jaunissement inter-nervaire caractéristique).\n"
                    . "• En stade avancé, la feuille blanchit, chute prématurément et le calibre des oranges Maltaises diminue.\n\n"
                    . "2. Correction agroécologique durable :\n"
                    . "• Apportez du fer chélaté Fe-EDDHA (seule forme stable en sol calcaire basique) via le réseau goutte-à-goutte en 2 à 3 fractions au printemps (mars à mai).\n"
                    . "• Enrichissez la zone racinaire avec du compost organique mûr (grignons d’olive compostés + fumier ovin) et des acides humiques pour abaisser localement le pH rhizosphérique.\n"
                    . "• Évitez l’excès d’eau stagnante qui asphyxie les radicelles et aggrave le blocage du fer.",
            ],
            'mildew' => [
                'icon' => '🍃',
                'pathogen' => 'Leveillula / Oïdium',
                'crop_fr' => 'Maraîchage & Vigne · Oïdium',
                'crop_en' => 'Vegetables & Vine · Powdery Mildew',
                'short_fr' => 'Oïdium (Feutrage blanc)',
                'short_en' => 'Powdery Mildew (Oïdium)',
                'search' => '%Oïdium (Leveillula%',
                'titre' => 'Oïdium (Leveillula taurica & Podosphaera) : soufre mouillable et lutte agroécologique',
                'summary_fr' => 'Feutrage poudreux blanc par temps chaud et sec : soufre micronisé sous 28 °C, bicarbonate de potassium et équilibre azoté.',
                'summary_en' => 'White powdery fungal film in warm dry weather: wettable sulfur below 28 °C, potassium bicarbonate & balanced nitrogen.',
                'contenu' => "Contrairement au mildiou, l’oïdium (Leveillula taurica sur tomate/piment, Erysiphe necator sur vigne, Podosphaera sur cucurbitacées) se développe par temps chaud, sec et ensoleillé avec une simple rosée nocturne.\n\n"
                    . "1. Symptômes :\n"
                    . "• Feutrage poudreux blanc-grisâtre sur la face supérieure ou inférieure des feuilles, entraînant enroulement, dessèchement et baisse de photosynthèse.\n\n"
                    . "2. Lutte écologique efficace :\n"
                    . "• Pulvérisez du soufre mouillable micronisé (250 à 300 g / 100 L) tôt le matin lorsque la température est inférieure à 28 °C pour éviter toute brûlure foliaire.\n"
                    . "• En alternative bio par forte chaleur, utilisez du bicarbonate de potassium (3 à 5 g/L + mouillant naturel).\n"
                    . "• Maîtrisez la vigueur végétative en évitant la sur-fertilisation azotée et en espaçant les plants.",
            ],
        ];

        $catId = 70;
        try {
            $existingCatId = $db->query("SELECT categorie_id FROM articles WHERE categorie = 'Santé des plantes' AND categorie_id IS NOT NULL LIMIT 1")->fetchColumn();
            if ($existingCatId) {
                $catId = (int) $existingCatId;
            }
        } catch (Throwable) {
            $catId = 70;
        }

        $authorId = 2;
        try {
            $admId = $db->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn();
            if ($admId) {
                $authorId = (int) $admId;
            }
        } catch (Throwable) {
            $authorId = 2;
        }

        $guides = [];
        $findStmt = $db->prepare("SELECT id, titre, categorie FROM articles WHERE statut = 'Publié' AND titre LIKE ? ORDER BY id DESC LIMIT 1");
        $insStmt = $db->prepare("INSERT INTO articles (titre, categorie, categorie_id, contenu, image_path, auteur_id, statut, views, created_at, updated_at) VALUES (?, 'Santé des plantes', ?, ?, '', ?, 'Publié', 0, NOW(), NOW())");

        foreach ($definitions as $key => $def) {
            $row = null;
            try {
                $findStmt->execute([$def['search']]);
                $found = $findStmt->fetch(PDO::FETCH_ASSOC);
                if (is_array($found) && !empty($found['id'])) {
                    $row = $found;
                } else {
                    $insStmt->execute([$def['titre'], $catId, $def['contenu'], $authorId]);
                    $newId = (int) $db->lastInsertId();
                    $row = ['id' => $newId, 'titre' => $def['titre'], 'categorie' => 'Santé des plantes'];
                }
            } catch (Throwable) {
                $row = ['id' => 0, 'titre' => $def['titre'], 'categorie' => 'Santé des plantes'];
            }

            $artId = (int) ($row['id'] ?? 0);
            $guides[$key] = [
                'key' => $key,
                'id' => $artId,
                'icon' => $def['icon'],
                'pathogen' => $def['pathogen'],
                'crop_fr' => $def['crop_fr'],
                'crop_en' => $def['crop_en'],
                'short_fr' => $def['short_fr'],
                'short_en' => $def['short_en'],
                'titre' => (string) ($row['titre'] ?? $def['titre']),
                'summary_fr' => $def['summary_fr'],
                'summary_en' => $def['summary_en'],
                'url' => $artId > 0 ? ('index.php?page=conseil&id=' . $artId) : route('conseils'),
            ];
        }

        return $guides;
    }

    /**
     * Generates a SHA-256 certified A4 print/PDF Leaf Vision Lab diagnostic sheet
     * and logs the cryptographic certificate in `report_certificates` + `audit_logs`.
     */
    private function exportLeafPdf(PDO $db, array $account): void
    {
        $sessionCsrf = (string) ($_SESSION['csrf'] ?? '');
        $postedCsrf = (string) ($_POST['csrf'] ?? '');
        if ($sessionCsrf === '' || !hash_equals($sessionCsrf, $postedCsrf)) {
            stopPage(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
        }

        $cleanImg = static function (string $val): string {
            $val = trim($val);
            if ($val === '' || strlen($val) > 550000) {
                return '';
            }
            return preg_match('/^data:image\/(?:jpeg|png|webp);base64,[A-Za-z0-9+\/=]+$/', $val) ? $val : '';
        };
        $cleanText = static fn(string $val, int $max): string => trim(mb_substr(strip_tags($val), 0, $max, 'UTF-8'));

        $en = function_exists('currentLang') && currentLang() === 'en';
        $diagTitle = $cleanText((string) ($_POST['diag_title'] ?? ''), 180)
            ?: ($en ? 'Foliar Computer Vision Diagnostic' : 'Diagnostic Foliaire par Vision IA');
        $diagSub = $cleanText((string) ($_POST['diag_sub'] ?? ''), 320);
        $protocol = $cleanText((string) ($_POST['protocol'] ?? ''), 900);
        $pathogen = $cleanText((string) ($_POST['pathogen'] ?? ''), 120);
        $sevTxt = $cleanText((string) ($_POST['sev_txt'] ?? ''), 60);
        $sevCls = (string) ($_POST['sev_cls'] ?? 'is-mid');
        if (!in_array($sevCls, ['is-high', 'is-mid', 'is-low'], true)) {
            $sevCls = 'is-mid';
        }
        $guideLabel = $cleanText((string) ($_POST['guide_label'] ?? ''), 120);
        $rawGuideUrl = trim((string) ($_POST['guide_url'] ?? ''));
        $guideUrl = preg_match('/^index\.php\?page=(?:conseil|conseils|admin-articles)(?:&id=\d+)?$/', $rawGuideUrl)
            ? $rawGuideUrl
            : route('conseils');

        $pctGreen = max(0.0, min(100.0, (float) ($_POST['pct_green'] ?? 0)));
        $pctYellow = max(0.0, min(100.0, (float) ($_POST['pct_yellow'] ?? 0)));
        $pctBrown = max(0.0, min(100.0, (float) ($_POST['pct_brown'] ?? 0)));
        $pctMildew = max(0.0, min(100.0, (float) ($_POST['pct_mildew'] ?? 0)));
        $avgExg = max(-2.0, min(2.0, (float) ($_POST['avg_exg'] ?? 0)));

        $leafReport = [
            'src_img' => $cleanImg((string) ($_POST['src_img'] ?? '')),
            'heat_img' => $cleanImg((string) ($_POST['heat_img'] ?? '')),
            'diag_title' => $diagTitle,
            'diag_sub' => $diagSub,
            'protocol' => $protocol,
            'pathogen' => $pathogen,
            'sev_txt' => $sevTxt,
            'sev_cls' => $sevCls,
            'pct_green' => $pctGreen,
            'pct_yellow' => $pctYellow,
            'pct_brown' => $pctBrown,
            'pct_mildew' => $pctMildew,
            'avg_exg' => $avgExg,
            'guide_label' => $guideLabel,
            'guide_url' => $guideUrl,
        ];

        $certTitle = ($en ? 'Leaf Vision Lab — ' : 'Labo Vision Foliaire — ') . $diagTitle;
        $canonical = json_encode([
            'diagnosis' => $diagTitle,
            'pathogen' => $pathogen,
            'severity' => $sevTxt,
            'green_pct' => round($pctGreen, 2),
            'yellow_pct' => round($pctYellow, 2),
            'brown_pct' => round($pctBrown, 2),
            'mildew_pct' => round($pctMildew, 2),
            'exg' => round($avgExg, 4),
        ], JSON_UNESCAPED_UNICODE) ?: $diagTitle;

        $leafCert = (new ReportCertificateModel($db))->issue($certTitle, $canonical, 'pdf', $account, 4);

        try {
            (new AuditLogModel($db))->log(
                'report.leaf_lab.pdf',
                'Vision IA · Labo Foliaire',
                sprintf(
                    'Rapport diagnostic foliaire certifié SHA-256 (%s) : %s [Sain %.1f%%, Chlorose %.1f%%, Nécrose %.1f%%].',
                    (string) ($leafCert['code'] ?? ''),
                    $diagTitle,
                    $pctGreen,
                    $pctYellow,
                    $pctBrown
                ),
                'info',
                $account,
                ['certificate' => $leafCert['code'] ?? '', 'pathogen' => $pathogen]
            );
        } catch (Throwable) {
            // Audit logging never blocks certificate rendering.
        }

        require __DIR__ . '/../Views/front/pages/leaf-report-pdf.php';
    }
}
