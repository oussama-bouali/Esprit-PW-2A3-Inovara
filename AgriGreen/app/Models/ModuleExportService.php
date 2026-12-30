<?php
declare(strict_types=1);

/**
 * Service unifié d'exports Excel (.xlsx stylisés multi-onglets) et CSV pour les 6 modules AgriGreen + Synthèse Admin.
 */
final class ModuleExportService
{
    public static function handleExportIfRequested(PDO $db, string $module, ?int $ownerId, bool $isAdmin = false): void
    {
        $fmt = $_GET['export'] ?? '';
        if (!is_string($fmt) || !in_array(strtolower($fmt), ['xlsx', 'pdf', 'word', 'doc'], true)) {
            return;
        }
        $fmt = strtolower($fmt);
        $date = date('Y-m-d');
        $prefix = $isAdmin ? 'agrigreen_admin_' : 'agrigreen_';
        match ($module) {
            'parcelles' => self::exportParcelles($db, $isAdmin ? null : $ownerId, $fmt, $prefix . 'parcelles_cultures_' . $date),
            'residus' => self::exportResidus($db, $isAdmin ? null : $ownerId, $fmt, $prefix . 'residus_' . $date),
            'conseils' => self::exportConseils($db, $isAdmin, $fmt, $prefix . 'conseils_' . $date),
            'equipements' => self::exportEquipements($db, $isAdmin ? null : $ownerId, $fmt, $prefix . 'equipements_maintenances_' . $date),
            'depenses' => self::exportDepenses($db, $isAdmin ? null : $ownerId, $fmt, $prefix . 'depenses_budget_' . $date),
            'boutique' => self::exportBoutique($db, $isAdmin ? null : $ownerId, $fmt, $prefix . 'boutique_' . $date),
            'elevage' => self::exportElevage($db, $isAdmin ? null : $ownerId, $fmt, $prefix . 'elevage_sante_' . $date),
            'forum' => self::exportForum($db, $isAdmin ? null : $ownerId, $fmt, $prefix . 'forum_' . $date),
            'admin-global' => self::exportAdminGlobal($db, $fmt, 'agrigreen_rapport_global_' . $date),
            'farmer-global' => self::exportFarmerGlobal($db, (int) $ownerId, $fmt, 'agrigreen_mon_exploitation_' . $date),
            default => null,
        };
    }

    /** Synthèse globale de l'exploitation (Agriculteur) */
    public static function exportFarmerGlobal(PDO $db, int $ownerId, string $format, string $baseName): never
    {
        $farm = new ParcelleModel($db);
        $parcelles = $farm->list('parcelles', $ownerId, false);
        $cultures = $farm->list('cultures', $ownerId, false);
        $team = new TeamModuleModel($db);
        $depenses = $team->rows('depenses', $ownerId);
        $equipements = $team->rows('equipements', $ownerId);
        $ik = (new IrrigationModel($db))->kpis($ownerId);
        $ek = (new ElevageModel($db))->kpis($ownerId);
        $animals = (new ElevageModel($db))->listAnimals($ownerId);

        $totalHa = array_sum(array_map(static fn(array $p): float => (float) ($p['superficie'] ?? 0), $parcelles));
        $totalDep = array_sum(array_map(static fn(array $d): float => (float) ($d['montant'] ?? 0), $depenses));
        $totalWater = (float) ($ik['total_water'] ?? 0);
        $totalHeads = (int) ($ek['total_heads'] ?? 0);
        $sub = 'Espace Agriculteur | Généré le ' . date('d/m/Y à H:i');

        $pRows = array_map(static fn(array $p): array => [
            (int) ($p['id'] ?? 0),
            (string) ($p['nom'] ?? ''),
            (string) ($p['localisation'] ?? ''),
            (float) ($p['superficie'] ?? 0),
            (string) ($p['statut'] ?? 'Active'),
        ], $parcelles);

        $aRows = array_map(static fn(array $a): array => [
            (int) ($a['id'] ?? 0),
            (string) ($a['nom'] ?? ''),
            (string) ($a['espece'] ?? ''),
            (int) ($a['effectif'] ?? 0),
            (string) ($a['etat_sante'] ?? 'Sain'),
        ], $animals);

        $dRows = array_map(static fn(array $d): array => [
            (int) ($d['id'] ?? 0),
            (string) ($d['date_depense'] ?? ''),
            (string) ($d['categorie'] ?? ''),
            (string) ($d['description'] ?? $d['titre'] ?? ''),
            (float) ($d['montant'] ?? 0),
        ], $depenses);

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Synthèse & Parcelles',
                'title' => 'AgriGreen — Rapport Global de l’Exploitation',
                'subtitle' => $sub,
                'kpis' => [
                    ['Parcelles', count($parcelles) . ' (' . number_format($totalHa, 2, ',', ' ') . ' ha)'],
                    ['Cultures', (string) count($cultures)],
                    ['Élevage', $totalHeads . ' têtes'],
                    ['Eau irriguée', number_format($totalWater, 1, ',', ' ') . ' m³'],
                    ['Équipements', (string) count($equipements)],
                    ['Dépenses', number_format($totalDep, 2, ',', ' ') . ' DT'],
                ],
                'headers' => ['ID', 'Parcelle', 'Localisation', 'Superficie (ha)', 'Statut'],
                'types' => ['id', 'text', 'text', 'dec', 'center'],
                'rows' => $pRows,
                'totals' => ['', 'TOTAL', count($parcelles) . ' parcelle(s)', $totalHa, ''],
            ],
            [
                'name' => 'Élevage',
                'title' => 'Cheptel & Santé Animale',
                'subtitle' => $sub,
                'headers' => ['ID', 'Lot / Animal', 'Espèce', 'Effectif', 'État sanitaire'],
                'types' => ['id', 'text', 'text', 'int', 'center'],
                'rows' => $aRows,
                'totals' => ['', 'TOTAL', count($animals) . ' lot(s)', $totalHeads, ''],
            ],
            [
                'name' => 'Dépenses',
                'title' => 'Journal des Dépenses Agricoles',
                'subtitle' => $sub,
                'headers' => ['ID', 'Date', 'Catégorie', 'Libellé', 'Montant (DT)'],
                'types' => ['id', 'date', 'text', 'text', 'dec'],
                'rows' => $dRows,
                'totals' => ['', 'TOTAL', count($depenses) . ' dépense(s)', '', $totalDep],
            ],
        ], $baseName . '.xlsx');
    }

    /** Module A — Parcelles & Cultures */
    public static function exportParcelles(PDO $db, ?int $ownerId, string $format, string $baseName): never
    {
        $isAdmin = $ownerId === null;
        $whereP = $isAdmin ? '' : ' WHERE p.proprietaire_id = ?';
        $paramsP = $isAdmin ? [] : [$ownerId];

        $stmtP = $db->prepare(
            "SELECT p.id, p.nom, p.localisation, p.superficie, p.archived_at, u.username AS proprietaire,
                    COALESCE((SELECT SUM(c.superficie) FROM cultures c WHERE c.parcelle_id = p.id AND c.archived_at IS NULL), 0) AS occupee,
                    COALESCE((SELECT COUNT(*) FROM cultures c WHERE c.parcelle_id = p.id AND c.archived_at IS NULL), 0) AS nb_cultures
             FROM parcelles p
             INNER JOIN users u ON u.id = p.proprietaire_id
             $whereP
             ORDER BY p.archived_at IS NOT NULL, p.id DESC"
        );
        $stmtP->execute($paramsP);
        $parcelles = $stmtP->fetchAll();

        $stmtC = $db->prepare(
            "SELECT c.id, c.nom, p.nom AS parcelle, u.username AS proprietaire, c.superficie, c.plantation, c.archived_at
             FROM cultures c
             INNER JOIN parcelles p ON p.id = c.parcelle_id
             INNER JOIN users u ON u.id = p.proprietaire_id
             $whereP
             ORDER BY c.archived_at IS NOT NULL, c.plantation DESC, c.id DESC"
        );
        $stmtC->execute($paramsP);
        $cultures = $stmtC->fetchAll();

        $activeP = array_filter($parcelles, static fn(array $r): bool => $r['archived_at'] === null);
        $activeC = array_filter($cultures, static fn(array $r): bool => $r['archived_at'] === null);
        $totalHa = array_sum(array_map(static fn(array $r): float => (float) $r['superficie'], $activeP));
        $usedHa = array_sum(array_map(static fn(array $r): float => (float) $r['superficie'], $activeC));
        $occPct = $totalHa > 0 ? round(($usedHa / $totalHa) * 100, 1) : 0.0;

        $pHeaders = $isAdmin
            ? ['ID', 'Agriculteur', 'Parcelle', 'Localisation', 'Superficie (ha)', 'Occupée (ha)', 'Occupation (%)', 'Cultures actives', 'Statut']
            : ['ID', 'Parcelle', 'Localisation', 'Superficie (ha)', 'Occupée (ha)', 'Occupation (%)', 'Cultures actives', 'Statut'];
        $pTypes = $isAdmin
            ? ['id', 'text', 'text', 'text', 'dec', 'dec', 'pct', 'int', 'center']
            : ['id', 'text', 'text', 'dec', 'dec', 'pct', 'int', 'center'];

        $pRows = [];
        foreach ($parcelles as $p) {
            $sup = (float) $p['superficie'];
            $occ = (float) $p['occupee'];
            $pct = $sup > 0 ? round(($occ / $sup) * 100, 1) : 0.0;
            $stat = $p['archived_at'] === null ? 'Active' : 'Archivée';
            $row = [(int) $p['id']];
            if ($isAdmin) {
                $row[] = (string) $p['proprietaire'];
            }
            array_push($row, (string) $p['nom'], (string) $p['localisation'], $sup, $occ, $pct, (int) $p['nb_cultures'], $stat);
            $pRows[] = $row;
        }

        if ($format === 'csv') {
            AgriExcelExporter::sendCsv($pHeaders, $pRows, $baseName . '.csv');
        }

        $cHeaders = $isAdmin
            ? ['ID', 'Agriculteur', 'Culture', 'Parcelle', 'Superficie (ha)', 'Date plantation', 'Statut']
            : ['ID', 'Culture', 'Parcelle', 'Superficie (ha)', 'Date plantation', 'Statut'];
        $cTypes = $isAdmin
            ? ['id', 'text', 'text', 'text', 'dec', 'center', 'center']
            : ['id', 'text', 'text', 'dec', 'center', 'center'];
        $cRows = [];
        foreach ($cultures as $c) {
            $row = [(int) $c['id']];
            if ($isAdmin) {
                $row[] = (string) $c['proprietaire'];
            }
            array_push($row, (string) $c['nom'], (string) $c['parcelle'], (float) $c['superficie'], (string) $c['plantation'], $c['archived_at'] === null ? 'Active' : 'Archivée');
            $cRows[] = $row;
        }

        $pTotals = $isAdmin
            ? ['', 'TOTAL ACTIF', count($activeP) . ' parcelle(s)', '', $totalHa, $usedHa, $occPct, count($activeC), '']
            : ['', 'TOTAL ACTIF', count($activeP) . ' parcelle(s)', $totalHa, $usedHa, $occPct, count($activeC), ''];
        $cTotals = $isAdmin
            ? ['', 'TOTAL ACTIF', count($activeC) . ' culture(s)', '', $usedHa, '', '']
            : ['', 'TOTAL ACTIF', count($activeC) . ' culture(s)', $usedHa, '', ''];

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Parcelles',
                'title' => 'AgriGreen — Rapport Parcelles & Surfaces',
                'subtitle' => ($isAdmin ? 'Administration Globale' : 'Espace Agriculteur') . ' | Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Parcelles actives', count($activeP)],
                    ['Cultures actives', count($activeC)],
                    ['Surface totale (ha)', $totalHa],
                    ['Surface cultivée (ha)', $usedHa],
                    ['Taux d’occupation', $occPct . ' %'],
                    ['Total parcelles (incl. archives)', count($parcelles)],
                ],
                'headers' => $pHeaders,
                'types' => $pTypes,
                'rows' => $pRows,
                'totals' => $pTotals,
            ],
            [
                'name' => 'Cultures',
                'title' => 'AgriGreen — Détail des Cultures',
                'subtitle' => ($isAdmin ? 'Toutes les exploitations' : 'Mes cultures') . '   |   ' . count($cultures) . ' culture(s)',
                'headers' => $cHeaders,
                'types' => $cTypes,
                'rows' => $cRows,
                'totals' => $cTotals,
            ],
            [
                'kind' => 'stats',
                'name' => 'Statistiques',
                'title' => 'AgriGreen — Statistiques Parcelles & Cultures',
                'subtitle' => ($isAdmin ? 'Administration Globale' : 'Espace Agriculteur') . '   |   Synthèse générée le ' . date('d/m/Y à H:i'),
                'sections' => [
                    [
                        'title' => '1. Indicateurs clés de performance',
                        'rows' => [
                            ['Parcelles actives', count($activeP)],
                            ['Cultures actives', count($activeC)],
                            ['Surface totale active (ha)', round($totalHa, 2)],
                            ['Surface cultivée active (ha)', round($usedHa, 2)],
                            ['Surface disponible restante (ha)', round(max(0.0, $totalHa - $usedHa), 2)],
                            ['Taux moyen d\'occupation (%)', $totalHa > 0 ? round($usedHa / $totalHa, 4) : 0.0],
                        ],
                        'types' => ['text', 'dec'],
                    ],
                    [
                        'title' => '2. Taux d\'occupation par parcelle active',
                        'headers' => ['Parcelle', 'Localisation', 'Superficie (ha)', 'Occupée (ha)', 'Occupation (%)'],
                        'types' => ['text', 'text', 'dec', 'dec', 'pct'],
                        'rows' => array_values(array_map(static function (array $p): array {
                            $s = (float) $p['superficie'];
                            $o = (float) $p['occupee'];
                            return [(string) $p['nom'], (string) $p['localisation'], $s, $o, $s > 0 ? round($o / $s, 4) : 0.0];
                        }, $activeP)),
                    ],
                ],
            ],
        ], $baseName . '.xlsx');
    }

    /** Module C — Résidus Agricoles & Demandes */
    public static function exportResidus(PDO $db, ?int $ownerId, string $format, string $baseName): never
    {
        $isAdmin = $ownerId === null;
        $whereA = $isAdmin ? '' : ' WHERE a.user_id = ?';
        $paramsA = $isAdmin ? [] : [$ownerId];

        $stmtA = $db->prepare(
            "SELECT a.id, a.titre, a.type, a.quantite, a.unite, a.localisation, a.statut, a.masquee, a.publie_le,
                    u.username AS auteur,
                    COALESCE((SELECT COUNT(*) FROM residu_demandes d WHERE d.annonce_id = a.id), 0) AS nb_demandes
             FROM residu_annonces a
             INNER JOIN users u ON u.id = a.user_id
             $whereA
             ORDER BY a.id DESC"
        );
        $stmtA->execute($paramsA);
        $annonces = $stmtA->fetchAll();

        $whereD = $isAdmin ? '' : ' WHERE d.demandeur_id = ? OR a.user_id = ?';
        $paramsD = $isAdmin ? [] : [$ownerId, $ownerId];
        $stmtD = $db->prepare(
            "SELECT d.id, a.titre AS annonce, u.username AS demandeur, d.quantite, a.unite, d.statut, d.envoyee_le, d.message
             FROM residu_demandes d
             INNER JOIN residu_annonces a ON a.id = d.annonce_id
             INNER JOIN users u ON u.id = d.demandeur_id
             $whereD
             ORDER BY d.id DESC"
        );
        $stmtD->execute($paramsD);
        $demandes = $stmtD->fetchAll();

        $publishedCnt = count(array_filter($annonces, static fn(array $r): bool => ($r['statut'] ?? '') === 'Publiée' && empty($r['masquee'])));
        $totalQty = array_sum(array_map(static fn(array $r): float => (float) $r['quantite'], $annonces));
        $acceptedQty = array_sum(array_map(static fn(array $r): float => ($r['statut'] ?? '') === 'Acceptée' ? (float) $r['quantite'] : 0.0, $demandes));
        $acceptedCnt = count(array_filter($demandes, static fn(array $r): bool => ($r['statut'] ?? '') === 'Acceptée'));

        $aHeaders = ['ID', 'Titre', 'Type résidu', 'Quantité', 'Unité', 'Localisation', 'Propriétaire', 'Statut', 'Demandes', 'Publié le'];
        $aTypes = ['int', 'text', 'text', 'dec', 'text', 'text', 'text', 'text', 'int', 'text'];
        $aRows = [];
        foreach ($annonces as $a) {
            $st = !empty($a['masquee']) ? 'Masquée' : (string) $a['statut'];
            $aRows[] = [
                (int) $a['id'], (string) $a['titre'], (string) $a['type'], (float) $a['quantite'],
                (string) ($a['unite'] ?: 'kg'), (string) $a['localisation'], (string) $a['auteur'],
                $st, (int) $a['nb_demandes'], (string) ($a['publie_le'] ?? ''),
            ];
        }

        if ($format === 'csv') {
            AgriExcelExporter::sendCsv($aHeaders, $aRows, $baseName . '.csv');
        }

        $dHeaders = ['ID', 'Annonce', 'Demandeur', 'Quantité', 'Unité', 'Statut', 'Envoyée le', 'Message'];
        $dTypes = ['int', 'text', 'text', 'dec', 'text', 'text', 'text', 'text'];
        $dRows = [];
        foreach ($demandes as $d) {
            $dRows[] = [
                (int) $d['id'], (string) $d['annonce'], (string) $d['demandeur'], (float) $d['quantite'],
                (string) ($d['unite'] ?: 'kg'), (string) $d['statut'], (string) ($d['envoyee_le'] ?? ''),
                mb_substr((string) ($d['message'] ?? ''), 0, 120, 'UTF-8'),
            ];
        }

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Annonces Résidus',
                'title' => 'AgriGreen — Valorisation des Résidus Agricoles',
                'subtitle' => ($isAdmin ? 'Modération & Bourse Globale' : 'Mes annonces résidus') . ' | Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Annonces totales', count($annonces)],
                    ['Annonces publiées', $publishedCnt],
                    ['Stock disponible cumulé', round($totalQty, 2)],
                    ['Demandes totales', count($demandes)],
                    ['Demandes acceptées', $acceptedCnt],
                    ['Quantité attribuée', round($acceptedQty, 2)],
                ],
                'headers' => $aHeaders,
                'types' => $aTypes,
                'rows' => $aRows,
                'totals' => ['', 'TOTAL', '', $totalQty, '', '', '', '', count($demandes), ''],
            ],
            [
                'name' => 'Demandes',
                'title' => 'AgriGreen — Suivi des Demandes de Résidus',
                'headers' => $dHeaders,
                'types' => $dTypes,
                'rows' => $dRows,
                'totals' => ['', 'TOTAL ACCEPTÉ', '', $acceptedQty, '', $acceptedCnt . ' acceptée(s)', '', ''],
            ],
            [
                'kind' => 'stats',
                'name' => 'Statistiques',
                'title' => 'AgriGreen — Statistiques & Analyses des Résidus',
                'subtitle' => ($isAdmin ? 'Administration Globale' : 'Espace Agriculteur') . '   |   Synthèse générée le ' . date('d/m/Y à H:i'),
                'sections' => [
                    [
                        'title' => '1. Indicateurs clés de valorisation',
                        'rows' => [
                            ['Annonces totales', count($annonces)],
                            ['Annonces publiées actives', $publishedCnt],
                            ['Stock total disponible', round($totalQty, 2)],
                            ['Total des demandes', count($demandes)],
                            ['Demandes acceptées', $acceptedCnt],
                            ['Volume total attribué', round($acceptedQty, 2)],
                        ],
                        'types' => ['text', 'dec'],
                    ],
                ],
            ],
        ], $baseName . '.xlsx');
    }

    /** Module D — Conseils Écologiques */
    public static function exportConseils(PDO $db, bool $isAdmin, string $format, string $baseName): never
    {
        $where = $isAdmin ? '' : " WHERE a.statut = 'Publié'";
        $articles = $db->query(
            "SELECT a.id, a.titre, a.categorie, a.statut, COALESCE(a.views, 0) AS views, a.created_at,
                    COALESCE(u.username, 'Équipe AgriGreen') AS auteur
             FROM articles a
             LEFT JOIN users u ON u.id = a.auteur_id
             $where
             ORDER BY a.id DESC"
        )->fetchAll();

        $totalViews = array_sum(array_map(static fn(array $r): int => (int) $r['views'], $articles));
        $publishedCnt = count(array_filter($articles, static fn(array $r): bool => ($r['statut'] ?? '') === 'Publié'));
        $draftCnt = count($articles) - $publishedCnt;

        $byCat = [];
        foreach ($articles as $a) {
            $cat = (string) ($a['categorie'] ?: 'Général');
            $byCat[$cat] ??= ['count' => 0, 'views' => 0];
            $byCat[$cat]['count']++;
            $byCat[$cat]['views'] += (int) $a['views'];
        }
        arsort($byCat);

        $headers = ['ID', 'Titre', 'Catégorie', 'Auteur', 'Statut', 'Vues', 'Date de création'];
        $types = ['int', 'text', 'text', 'text', 'text', 'int', 'text'];
        $rows = [];
        foreach ($articles as $a) {
            $rows[] = [
                (int) $a['id'], (string) $a['titre'], (string) ($a['categorie'] ?: 'Général'),
                (string) $a['auteur'], (string) $a['statut'], (int) $a['views'],
                substr((string) ($a['created_at'] ?? ''), 0, 10),
            ];
        }

        if ($format === 'csv') {
            AgriExcelExporter::sendCsv($headers, $rows, $baseName . '.csv');
        }

        $catRows = [];
        foreach ($byCat as $cat => $info) {
            $share = count($articles) > 0 ? round(($info['count'] / count($articles)) * 100, 1) : 0.0;
            $catRows[] = [$cat, $info['count'], $info['views'], $share];
        }

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Articles Écologiques',
                'title' => 'AgriGreen — Catalogue des Conseils Écologiques',
                'subtitle' => ($isAdmin ? 'Gestion Éditoriale Admin' : 'Bibliothèque Publique') . ' | Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Articles totaux', count($articles)],
                    ['Articles publiés', $publishedCnt],
                    ['Brouillons', $draftCnt],
                    ['Vues cumulées', $totalViews],
                    ['Catégories actives', count($byCat)],
                    ['Moyenne vues / article', count($articles) > 0 ? round($totalViews / count($articles), 1) : 0.0],
                ],
                'headers' => $headers,
                'types' => $types,
                'rows' => $rows,
                'totals' => ['', 'TOTAL', count($byCat) . ' catégorie(s)', '', $publishedCnt . ' publié(s)', $totalViews, ''],
            ],
            [
                'name' => 'Par Catégorie',
                'title' => 'AgriGreen — Statistiques par Thématique',
                'headers' => ['Catégorie', 'Articles', 'Vues totales', 'Part (%)'],
                'types' => ['text', 'int', 'int', 'pct'],
                'rows' => $catRows,
                'totals' => ['TOTAL', count($articles), $totalViews, 100.0],
            ],
            [
                'kind' => 'stats',
                'name' => 'Statistiques',
                'title' => 'AgriGreen — Statistiques Éditoriales',
                'subtitle' => ($isAdmin ? 'Administration Globale' : 'Bibliothèque Publique') . '   |   Synthèse générée le ' . date('d/m/Y à H:i'),
                'sections' => [
                    [
                        'title' => '1. Indicateurs éditoriaux',
                        'rows' => [
                            ['Articles totaux', count($articles)],
                            ['Articles publiés', $publishedCnt],
                            ['Brouillons', $draftCnt],
                            ['Vues cumulées', $totalViews],
                            ['Catégories actives', count($byCat)],
                        ],
                        'types' => ['text', 'int'],
                    ],
                    [
                        'title' => '2. Répartition par thématique',
                        'headers' => ['Catégorie', 'Articles', 'Vues totales', 'Part (%)'],
                        'types' => ['text', 'int', 'int', 'pct'],
                        'rows' => $catRows,
                    ],
                ],
            ],
        ], $baseName . '.xlsx');
    }

    /** Module E — Équipements & Maintenances */
    public static function exportEquipements(PDO $db, ?int $ownerId, string $format, string $baseName): never
    {
        $isAdmin = $ownerId === null;
        $whereE = $isAdmin ? '' : ' WHERE e.user_id = ?';
        $paramsE = $isAdmin ? [] : [$ownerId];

        $stmtE = $db->prepare(
            "SELECT e.id, e.nom, e.type, e.etat, e.date_acquisition, u.username AS proprietaire,
                    COALESCE((SELECT COUNT(*) FROM maintenances m WHERE m.equipement_id = e.id), 0) AS nb_maint,
                    COALESCE((SELECT SUM(m.cout) FROM maintenances m WHERE m.equipement_id = e.id), 0) AS cout_total
             FROM equipements e
             INNER JOIN users u ON u.id = e.user_id
             $whereE
             ORDER BY e.id DESC"
        );
        $stmtE->execute($paramsE);
        $equipements = $stmtE->fetchAll();

        $stmtM = $db->prepare(
            "SELECT m.id, e.nom AS equipement, u.username AS proprietaire, m.date_maintenance, m.description, m.cout
             FROM maintenances m
             INNER JOIN equipements e ON e.id = m.equipement_id
             INNER JOIN users u ON u.id = e.user_id
             $whereE
             ORDER BY m.date_maintenance DESC, m.id DESC"
        );
        $stmtM->execute($paramsE);
        $maintenances = $stmtM->fetchAll();

        $opCnt = count(array_filter($equipements, static fn(array $r): bool => ($r['etat'] ?? '') === 'Opérationnel'));
        $totalCost = array_sum(array_map(static fn(array $r): float => (float) $r['cout'], $maintenances));
        $opRate = count($equipements) > 0 ? round(($opCnt / count($equipements)) * 100, 1) : 0.0;

        $eHeaders = $isAdmin
            ? ['ID', 'Propriétaire', 'Équipement', 'Type', 'État', 'Acquisition', 'Maintenances', 'Coût entretien (DT)']
            : ['ID', 'Équipement', 'Type', 'État', 'Acquisition', 'Maintenances', 'Coût entretien (DT)'];
        $eTypes = $isAdmin
            ? ['int', 'text', 'text', 'text', 'text', 'text', 'int', 'dec']
            : ['int', 'text', 'text', 'text', 'text', 'int', 'dec'];

        $eRows = [];
        foreach ($equipements as $e) {
            $row = [(int) $e['id']];
            if ($isAdmin) {
                $row[] = (string) $e['proprietaire'];
            }
            array_push($row, (string) $e['nom'], (string) $e['type'], (string) $e['etat'], (string) $e['date_acquisition'], (int) $e['nb_maint'], (float) $e['cout_total']);
            $eRows[] = $row;
        }

        if ($format === 'csv') {
            AgriExcelExporter::sendCsv($eHeaders, $eRows, $baseName . '.csv');
        }

        $mHeaders = $isAdmin
            ? ['ID', 'Propriétaire', 'Équipement', 'Date', 'Description', 'Coût (DT)']
            : ['ID', 'Équipement', 'Date', 'Description', 'Coût (DT)'];
        $mTypes = $isAdmin
            ? ['int', 'text', 'text', 'text', 'text', 'dec']
            : ['int', 'text', 'text', 'text', 'dec'];
        $mRows = [];
        foreach ($maintenances as $m) {
            $row = [(int) $m['id']];
            if ($isAdmin) {
                $row[] = (string) $m['proprietaire'];
            }
            array_push($row, (string) $m['equipement'], (string) $m['date_maintenance'], (string) $m['description'], (float) $m['cout']);
            $mRows[] = $row;
        }

        $eTotals = $isAdmin
            ? ['', 'TOTAL', count($equipements) . ' machine(s)', '', $opCnt . ' opérationnel(s)', '', count($maintenances), $totalCost]
            : ['', 'TOTAL', count($equipements) . ' machine(s)', $opCnt . ' opérationnel(s)', '', count($maintenances), $totalCost];
        $mTotals = $isAdmin
            ? ['', 'TOTAL', count($maintenances) . ' intervention(s)', '', '', $totalCost]
            : ['', 'TOTAL', count($maintenances) . ' intervention(s)', '', $totalCost];

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Équipements',
                'title' => 'AgriGreen — Inventaire du Parc Équipements',
                'subtitle' => ($isAdmin ? 'Supervision Globale du Parc' : 'Mon parc matériel') . ' | Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Équipements totaux', count($equipements)],
                    ['Opérationnels', $opCnt],
                    ['Taux opérationnel', $opRate . ' %'],
                    ['Maintenances effectuées', count($maintenances)],
                    ['Coût total entretien (DT)', $totalCost],
                    ['Coût moyen / intervention (DT)', count($maintenances) > 0 ? round($totalCost / count($maintenances), 2) : 0.0],
                ],
                'headers' => $eHeaders,
                'types' => $eTypes,
                'rows' => $eRows,
                'totals' => $eTotals,
            ],
            [
                'name' => 'Maintenances',
                'title' => 'AgriGreen — Historique des Maintenances',
                'headers' => $mHeaders,
                'types' => $mTypes,
                'rows' => $mRows,
                'totals' => $mTotals,
            ],
            [
                'kind' => 'stats',
                'name' => 'Statistiques',
                'title' => 'AgriGreen — Statistiques du Parc Équipements',
                'subtitle' => ($isAdmin ? 'Administration Globale' : 'Mon parc matériel') . '   |   Synthèse générée le ' . date('d/m/Y à H:i'),
                'sections' => [
                    [
                        'title' => '1. Indicateurs clés de disponibilité & coûts',
                        'rows' => [
                            ['Équipements enregistrés', count($equipements)],
                            ['Équipements opérationnels', $opCnt],
                            ['Taux opérationnel (%)', count($equipements) > 0 ? round($opCnt / count($equipements), 4) : 0.0],
                            ['Maintenances documentées', count($maintenances)],
                            ['Coût total entretien (DT)', round($totalCost, 2)],
                            ['Coût moyen par intervention (DT)', count($maintenances) > 0 ? round($totalCost / count($maintenances), 2) : 0.0],
                        ],
                        'types' => ['text', 'dec'],
                    ],
                ],
            ],
        ], $baseName . '.xlsx');
    }

    /** Module F — Dépenses & Budget */
    public static function exportDepenses(PDO $db, ?int $ownerId, string $format, string $baseName): never
    {
        $isAdmin = $ownerId === null;
        $where = $isAdmin ? '' : ' WHERE d.user_id = ?';
        $params = $isAdmin ? [] : [$ownerId];

        $stmt = $db->prepare(
            "SELECT d.id, d.date_depense, COALESCE(c.nom, d.categorie, 'Autre') AS categorie, d.description, d.montant, u.username AS agriculteur
             FROM depenses d
             INNER JOIN users u ON u.id = d.user_id
             LEFT JOIN depense_categories c ON c.id = d.categorie_id
             $where
             ORDER BY d.date_depense DESC, d.id DESC"
        );
        $stmt->execute($params);
        $depenses = $stmt->fetchAll();

        $total = array_sum(array_map(static fn(array $r): float => (float) $r['montant'], $depenses));
        $avg = count($depenses) > 0 ? round($total / count($depenses), 2) : 0.0;
        $thisMonth = array_sum(array_map(static fn(array $r): float => str_starts_with((string) $r['date_depense'], date('Y-m')) ? (float) $r['montant'] : 0.0, $depenses));

        $byCat = [];
        $byMonth = [];
        foreach ($depenses as $d) {
            $cat = (string) $d['categorie'];
            $byCat[$cat] ??= ['cnt' => 0, 'total' => 0.0];
            $byCat[$cat]['cnt']++;
            $byCat[$cat]['total'] += (float) $d['montant'];

            $ym = substr((string) $d['date_depense'], 0, 7);
            $byMonth[$ym] ??= ['cnt' => 0, 'total' => 0.0];
            $byMonth[$ym]['cnt']++;
            $byMonth[$ym]['total'] += (float) $d['montant'];
        }
        uasort($byCat, static fn(array $a, array $b): int => $b['total'] <=> $a['total']);
        krsort($byMonth);
        $topCat = $byCat ? (string) array_key_first($byCat) : '—';

        $headers = $isAdmin
            ? ['ID', 'Agriculteur', 'Date', 'Catégorie', 'Description', 'Montant (DT)']
            : ['ID', 'Date', 'Catégorie', 'Description', 'Montant (DT)'];
        $types = $isAdmin
            ? ['int', 'text', 'text', 'text', 'text', 'dec']
            : ['int', 'text', 'text', 'text', 'dec'];

        $rows = [];
        foreach ($depenses as $d) {
            $row = [(int) $d['id']];
            if ($isAdmin) {
                $row[] = (string) $d['agriculteur'];
            }
            array_push($row, (string) $d['date_depense'], (string) $d['categorie'], (string) $d['description'], (float) $d['montant']);
            $rows[] = $row;
        }

        if ($format === 'csv') {
            AgriExcelExporter::sendCsv($headers, $rows, $baseName . '.csv');
        }

        $catRows = [];
        foreach ($byCat as $cat => $info) {
            $pct = $total > 0 ? round(($info['total'] / $total) * 100, 1) : 0.0;
            $catRows[] = [$cat, $info['cnt'], round($info['total'], 2), $pct];
        }
        $monthRows = [];
        foreach ($byMonth as $ym => $info) {
            $monthRows[] = [$ym, $info['cnt'], round($info['total'], 2)];
        }

        $totals = $isAdmin
            ? ['', 'TOTAL', count($depenses) . ' dépense(s)', '', '', $total]
            : ['', 'TOTAL', count($depenses) . ' dépense(s)', '', $total];

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Dépenses',
                'title' => 'AgriGreen — Rapport des Dépenses Agricoles',
                'subtitle' => ($isAdmin ? 'Finances Globales Plateforme' : 'Mes dépenses personnelles') . ' | Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Total dépenses (DT)', $total],
                    ['Dépenses ce mois (DT)', $thisMonth],
                    ['Nombre de dépenses', count($depenses)],
                    ['Moyenne / dépense (DT)', $avg],
                    ['Catégorie principale', $topCat],
                    ['Mois actifs', count($byMonth)],
                ],
                'headers' => $headers,
                'types' => $types,
                'rows' => $rows,
                'totals' => $totals,
            ],
            [
                'name' => 'Par Catégorie',
                'title' => 'AgriGreen — Répartition par Catégorie',
                'headers' => ['Catégorie', 'Nb dépenses', 'Total (DT)', 'Part (%)'],
                'types' => ['text', 'int', 'dec', 'pct'],
                'rows' => $catRows,
                'totals' => ['TOTAL', count($depenses), $total, 100.0],
            ],
            [
                'name' => 'Évolution Mensuelle',
                'title' => 'AgriGreen — Évolution Mensuelle des Dépenses',
                'headers' => ['Mois (AAAA-MM)', 'Nb dépenses', 'Total (DT)'],
                'types' => ['center', 'int', 'dec'],
                'rows' => $monthRows,
                'totals' => ['TOTAL', count($depenses), $total],
            ],
            [
                'kind' => 'stats',
                'name' => 'Statistiques',
                'title' => 'AgriGreen — Synthèse & Analyses Financières',
                'subtitle' => ($isAdmin ? 'Finances Globales Plateforme' : 'Mes finances') . '   |   Synthèse générée le ' . date('d/m/Y à H:i'),
                'sections' => [
                    [
                        'title' => '1. Indicateurs clés financiers',
                        'rows' => [
                            ['Total des dépenses (DT)', round($total, 2)],
                            ['Dépenses du mois en cours (DT)', round($thisMonth, 2)],
                            ['Nombre total de dépenses', count($depenses)],
                            ['Montant moyen par dépense (DT)', $avg],
                            ['Catégorie principale', $topCat],
                        ],
                        'types' => ['text', 'dec'],
                    ],
                    [
                        'title' => '2. Répartition par catégorie',
                        'headers' => ['Catégorie', 'Nb dépenses', 'Total (DT)', 'Part (%)'],
                        'types' => ['text', 'int', 'dec', 'pct'],
                        'rows' => $catRows,
                    ],
                    [
                        'title' => '3. Évolution mensuelle',
                        'headers' => ['Mois', 'Nb dépenses', 'Total (DT)'],
                        'types' => ['center', 'int', 'dec'],
                        'rows' => $monthRows,
                    ],
                ],
            ],
        ], $baseName . '.xlsx');
    }

    /** Module G — Boutique Agricole (Annonces & Commandes) */
    public static function exportBoutique(PDO $db, ?int $ownerId, string $format, string $baseName): never
    {
        $isAdmin = $ownerId === null;
        $whereP = $isAdmin ? '' : ' WHERE p.user_id = ?';
        $paramsP = $isAdmin ? [] : [$ownerId];

        $stmtP = $db->prepare(
            "SELECT p.id, p.nom, p.type, p.prix, p.localisation, p.contact, p.statut, p.created_at,
                    u.username AS vendeur,
                    COALESCE((SELECT COUNT(*) FROM boutique_commandes c WHERE c.produit_id = p.id), 0) AS nb_cmd
             FROM boutique_produits p
             INNER JOIN users u ON u.id = p.user_id
             $whereP
             ORDER BY p.id DESC"
        );
        $stmtP->execute($paramsP);
        $products = $stmtP->fetchAll();

        $whereC = $isAdmin ? '' : ' WHERE c.acheteur_id = ? OR p.user_id = ?';
        $paramsC = $isAdmin ? [] : [$ownerId, $ownerId];
        $stmtC = $db->prepare(
            "SELECT c.id, p.nom AS produit, seller.username AS vendeur, buyer.username AS acheteur,
                    c.quantite, c.montant_total, c.telephone, c.statut, c.created_at
             FROM boutique_commandes c
             INNER JOIN boutique_produits p ON p.id = c.produit_id
             INNER JOIN users seller ON seller.id = p.user_id
             INNER JOIN users buyer ON buyer.id = c.acheteur_id
             $whereC
             ORDER BY c.id DESC"
        );
        $stmtC->execute($paramsC);
        $orders = $stmtC->fetchAll();

        $availCnt = count(array_filter($products, static fn(array $r): bool => ($r['statut'] ?? '') === 'Disponible'));
        $totalVal = array_sum(array_map(static fn(array $r): float => (float) $r['prix'], $products));
        $accRev = array_sum(array_map(static fn(array $r): float => ($r['statut'] ?? '') === 'Acceptée' ? (float) $r['montant_total'] : 0.0, $orders));

        $pHeaders = $isAdmin
            ? ['ID', 'Produit', 'Type', 'Prix (DT)', 'Localisation', 'Vendeur', 'Téléphone', 'Statut', 'Commandes', 'Date']
            : ['ID', 'Produit', 'Type', 'Prix (DT)', 'Localisation', 'Téléphone', 'Statut', 'Commandes', 'Date'];
        $pTypes = $isAdmin
            ? ['id', 'text', 'text', 'dec', 'text', 'text', 'center', 'center', 'int', 'center']
            : ['id', 'text', 'text', 'dec', 'text', 'center', 'center', 'int', 'center'];
        $pRows = [];
        foreach ($products as $p) {
            $row = [(int) $p['id'], (string) $p['nom'], (string) $p['type'], (float) $p['prix'], (string) $p['localisation']];
            if ($isAdmin) {
                $row[] = (string) $p['vendeur'];
            }
            array_push($row, (string) $p['contact'], (string) $p['statut'], (int) $p['nb_cmd'], substr((string) $p['created_at'], 0, 10));
            $pRows[] = $row;
        }

        $pTotals = $isAdmin
            ? ['', 'TOTAL', '', $totalVal, '', '', '', $availCnt . ' disponible(s)', count($orders), '']
            : ['', 'TOTAL', '', $totalVal, '', '', $availCnt . ' disponible(s)', count($orders), ''];

        $oHeaders = ['ID', 'Produit', 'Vendeur', 'Acheteur', 'Quantité', 'Total (DT)', 'Téléphone', 'Statut', 'Date'];
        $oTypes = ['int', 'text', 'text', 'text', 'int', 'dec', 'text', 'text', 'text'];
        $oRows = [];
        foreach ($orders as $o) {
            $oRows[] = [
                (int) $o['id'], (string) $o['produit'], (string) $o['vendeur'], (string) $o['acheteur'],
                (int) $o['quantite'], (float) $o['montant_total'], (string) $o['telephone'],
                (string) $o['statut'], substr((string) $o['created_at'], 0, 10),
            ];
        }

        AgriExcelExporter::sendXlsx([
            [
                'name' => $isAdmin ? 'Produits Boutique' : 'Mes Annonces',
                'title' => $isAdmin ? 'AgriGreen — Rapport Global Boutique Agricole' : 'AgriGreen — Mes Annonces Boutique',
                'subtitle' => ($isAdmin ? 'Modération Boutique Globale' : 'Espace Personnel · Mes annonces uniquement') . '   |   Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    [$isAdmin ? 'Annonces totales' : 'Mes annonces', count($products)],
                    ['Disponibles', $availCnt],
                    ['Valeur catalogue (DT)', round($totalVal, 2)],
                    ['Commandes', count($orders)],
                    ['Ventes acceptées (DT)', round($accRev, 2)],
                ],
                'headers' => $pHeaders,
                'types' => $pTypes,
                'rows' => $pRows,
                'totals' => $pTotals,
            ],
            [
                'name' => $isAdmin ? 'Commandes' : 'Mes Commandes',
                'title' => $isAdmin ? 'AgriGreen — Toutes les Commandes Boutique' : 'AgriGreen — Mes Commandes & Ventes',
                'headers' => $oHeaders,
                'types' => $oTypes,
                'rows' => $oRows,
                'totals' => ['', 'TOTAL ACCEPTÉ', '', '', '', $accRev, '', '', ''],
            ],
            [
                'kind' => 'stats',
                'name' => 'Statistiques',
                'title' => 'AgriGreen — Statistiques & Analyses Boutique',
                'subtitle' => ($isAdmin ? 'Modération Boutique Globale' : 'Mon activité Boutique') . '   |   Synthèse générée le ' . date('d/m/Y à H:i'),
                'sections' => [
                    [
                        'title' => '1. Indicateurs clés de la Boutique',
                        'rows' => [
                            ['Annonces publiées', count($products)],
                            ['Articles disponibles', $availCnt],
                            ['Valeur catalogue cumulée (DT)', round($totalVal, 2)],
                            ['Commandes totales', count($orders)],
                            ['Chiffre d\'affaires accepté (DT)', round($accRev, 2)],
                        ],
                        'types' => ['text', 'dec'],
                    ],
                ],
            ],
        ], $baseName . '.xlsx');
    }

    /** Synthèse Globale Back Office (Tableau de bord Admin — 7 onglets consolidés) */
    public static function exportAdminGlobal(PDO $db, string $format, string $baseName): never
    {
        $usersCnt = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $farmersCnt = (int) $db->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")->fetchColumn();
        $pActive = (int) $db->query('SELECT COUNT(*) FROM parcelles WHERE archived_at IS NULL')->fetchColumn();
        $pArea = (float) $db->query('SELECT COALESCE(SUM(superficie),0) FROM parcelles WHERE archived_at IS NULL')->fetchColumn();
        $cActive = (int) $db->query('SELECT COUNT(*) FROM cultures WHERE archived_at IS NULL')->fetchColumn();
        $cArea = (float) $db->query('SELECT COALESCE(SUM(superficie),0) FROM cultures WHERE archived_at IS NULL')->fetchColumn();
        $irrPlans = (int) $db->query('SELECT COUNT(*) FROM irrigation_plans')->fetchColumn();
        $irrWater = (float) $db->query('SELECT COALESCE(SUM(quantite_eau),0) FROM arrosages')->fetchColumn();
        $irrCount = (int) $db->query('SELECT COUNT(*) FROM arrosages')->fetchColumn();
        $resTotal = (int) $db->query('SELECT COUNT(*) FROM residu_annonces')->fetchColumn();
        $resQty = (float) $db->query('SELECT COALESCE(SUM(quantite),0) FROM residu_annonces')->fetchColumn();
        $resDem = (int) $db->query('SELECT COUNT(*) FROM residu_demandes')->fetchColumn();
        $artTotal = (int) $db->query('SELECT COUNT(*) FROM articles')->fetchColumn();
        $artPub = (int) $db->query("SELECT COUNT(*) FROM articles WHERE statut = 'Publié'")->fetchColumn();
        $artViews = (int) $db->query('SELECT COALESCE(SUM(views),0) FROM articles')->fetchColumn();
        $eqTotal = (int) $db->query('SELECT COUNT(*) FROM equipements')->fetchColumn();
        $eqOp = (int) $db->query("SELECT COUNT(*) FROM equipements WHERE etat = 'Opérationnel'")->fetchColumn();
        $mTotal = (int) $db->query('SELECT COUNT(*) FROM maintenances')->fetchColumn();
        $mCost = (float) $db->query('SELECT COALESCE(SUM(cout),0) FROM maintenances')->fetchColumn();
        $expTotal = (int) $db->query('SELECT COUNT(*) FROM depenses')->fetchColumn();
        $expSum = (float) $db->query('SELECT COALESCE(SUM(montant),0) FROM depenses')->fetchColumn();
        $btqTotal = (int) $db->query('SELECT COUNT(*) FROM boutique_produits')->fetchColumn();
        $btqVal = (float) $db->query('SELECT COALESCE(SUM(prix),0) FROM boutique_produits')->fetchColumn();
        $btqOrd = (int) $db->query('SELECT COUNT(*) FROM boutique_commandes')->fetchColumn();
        $elvLots = (int) $db->query('SELECT COUNT(*) FROM animaux')->fetchColumn();
        $elvHeads = (int) $db->query('SELECT COALESCE(SUM(effectif),0) FROM animaux')->fetchColumn();
        $elvVet = (int) $db->query('SELECT COUNT(*) FROM suivis_veterinaires')->fetchColumn();
        $frmTopics = (int) $db->query('SELECT COUNT(*) FROM forum_sujets')->fetchColumn();
        $frmReplies = (int) $db->query('SELECT COUNT(*) FROM forum_reponses')->fetchColumn();

        $summaryHeaders = ['Module', 'Enregistrements', 'Indicateur principal', 'Indicateur secondaire'];
        $summaryRows = [
            ['Utilisateurs & Comptes', $usersCnt, $farmersCnt . ' agriculteur(s)', ($usersCnt - $farmersCnt) . ' administrateur(s)'],
            ['Parcelles & Cultures', $pActive + $cActive, number_format($pArea, 2, ',', ' ') . ' ha total', number_format($cArea, 2, ',', ' ') . ' ha cultivés (' . $cActive . ' cultures)'],
            ['Élevage & Santé Animale', $elvLots + $elvVet, $elvHeads . ' tête(s) / ruche(s)', $elvLots . ' lot(s) · ' . $elvVet . ' soin(s) vétérinaire(s)'],
            ['Forum d’Entraide Agricole', $frmTopics + $frmReplies, $frmTopics . ' question(s)', $frmReplies . ' réponse(s) communautaire(s)'],
            ['Irrigation & Arrosages', $irrPlans + $irrCount, number_format($irrWater, 2, ',', ' ') . ' m³ eau', $irrPlans . ' plan(s) · ' . $irrCount . ' arrosage(s)'],
            ['Résidus Agricoles', $resTotal + $resDem, number_format($resQty, 2, ',', ' ') . ' kg stock', $resTotal . ' annonce(s) · ' . $resDem . ' demande(s)'],
            ['Conseils Écologiques', $artTotal, $artPub . ' publié(s)', $artViews . ' vue(s) cumulée(s)'],
            ['Équipements & Maintenances', $eqTotal + $mTotal, $eqOp . ' / ' . $eqTotal . ' opérationnel(s)', number_format($mCost, 2, ',', ' ') . ' DT entretien'],
            ['Dépenses & Finances', $expTotal, number_format($expSum, 2, ',', ' ') . ' DT total', $expTotal . ' dépense(s) enregistrée(s)'],
            ['Boutique Agricole', $btqTotal + $btqOrd, number_format($btqVal, 2, ',', ' ') . ' DT catalogue', $btqTotal . ' annonce(s) · ' . $btqOrd . ' commande(s)'],
        ];

        if ($format === 'csv') {
            AgriExcelExporter::sendCsv($summaryHeaders, $summaryRows, $baseName . '.csv');
        }

        // Onglets détaillés consolidés
        $pRows = $db->query(
            'SELECT p.id, u.username, p.nom, p.localisation, p.superficie, IF(p.archived_at IS NULL,"Active","Archivée")
             FROM parcelles p INNER JOIN users u ON u.id=p.proprietaire_id ORDER BY p.id DESC'
        )->fetchAll(PDO::FETCH_NUM);
        $iRows = $db->query(
            'SELECT a.id, u.username, p.nom, ip.nom, ip.methode, a.date_arrosage, a.quantite_eau, a.duree_minutes
             FROM arrosages a INNER JOIN irrigation_plans ip ON ip.id=a.plan_id
             INNER JOIN parcelles p ON p.id=ip.parcelle_id INNER JOIN users u ON u.id=ip.user_id
             ORDER BY a.date_arrosage DESC, a.id DESC'
        )->fetchAll(PDO::FETCH_NUM);
        $rRows = $db->query(
            'SELECT a.id, u.username, a.titre, a.type, a.quantite, a.unite, a.localisation, a.statut
             FROM residu_annonces a INNER JOIN users u ON u.id=a.user_id ORDER BY a.id DESC'
        )->fetchAll(PDO::FETCH_NUM);
        $cRows = $db->query(
            'SELECT id, titre, categorie, statut, COALESCE(views,0), SUBSTR(COALESCE(created_at,""),1,10)
             FROM articles ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_NUM);
        $eRows = $db->query(
            'SELECT e.id, u.username, e.nom, e.type, e.etat, e.date_acquisition,
                    COALESCE((SELECT SUM(m.cout) FROM maintenances m WHERE m.equipement_id=e.id),0)
             FROM equipements e INNER JOIN users u ON u.id=e.user_id ORDER BY e.id DESC'
        )->fetchAll(PDO::FETCH_NUM);
        $dRows = $db->query(
            'SELECT d.id, u.username, d.date_depense, COALESCE(c.nom,d.categorie,"Autre"), d.description, d.montant
             FROM depenses d INNER JOIN users u ON u.id=d.user_id LEFT JOIN depense_categories c ON c.id=d.categorie_id
             ORDER BY d.date_depense DESC, d.id DESC'
        )->fetchAll(PDO::FETCH_NUM);
        $bRows = $db->query(
            'SELECT p.id, u.username, p.nom, p.type, p.prix, p.localisation, p.contact, p.statut
             FROM boutique_produits p INNER JOIN users u ON u.id=p.user_id ORDER BY p.id DESC'
        )->fetchAll(PDO::FETCH_NUM);
        $elvRows = $db->query(
            'SELECT a.id, u.username, a.nom, a.espece, a.race, a.effectif, a.destination, a.etat_sante, COALESCE(p.nom, "—")
             FROM animaux a INNER JOIN users u ON u.id=a.user_id LEFT JOIN parcelles p ON p.id=a.parcelle_id ORDER BY a.id DESC'
        )->fetchAll(PDO::FETCH_NUM);

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Synthèse Globale',
                'title' => 'AgriGreen — Rapport Exécutif Consolidé (6 Modules)',
                'subtitle' => 'Console Administration · Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Utilisateurs', $usersCnt],
                    ['Parcelles actives', $pActive],
                    ['Volume eau total (m³)', round($irrWater, 2)],
                    ['Dépenses cumulées (DT)', round($expSum, 2)],
                    ['Équipements', $eqTotal],
                    ['Articles publiés', $artPub],
                ],
                'headers' => $summaryHeaders,
                'types' => ['text', 'int', 'text', 'text'],
                'rows' => $summaryRows,
            ],
            [
                'name' => 'Parcelles',
                'title' => 'Module A — Parcelles',
                'headers' => ['ID', 'Agriculteur', 'Parcelle', 'Localisation', 'Superficie (ha)', 'Statut'],
                'types' => ['int', 'text', 'text', 'text', 'dec', 'text'],
                'rows' => $pRows,
            ],
            [
                'name' => 'Irrigation',
                'title' => 'Module B — Historique Arrosages',
                'headers' => ['ID', 'Agriculteur', 'Parcelle', 'Plan', 'Méthode', 'Date', 'Eau (m³)', 'Durée (min)'],
                'types' => ['int', 'text', 'text', 'text', 'text', 'text', 'dec', 'int'],
                'rows' => $iRows,
            ],
            [
                'name' => 'Résidus',
                'title' => 'Module C — Annonces Résidus',
                'headers' => ['ID', 'Propriétaire', 'Titre', 'Type', 'Quantité', 'Unité', 'Localisation', 'Statut'],
                'types' => ['int', 'text', 'text', 'text', 'dec', 'text', 'text', 'text'],
                'rows' => $rRows,
            ],
            [
                'name' => 'Conseils',
                'title' => 'Module D — Articles Écologiques',
                'headers' => ['ID', 'Titre', 'Catégorie', 'Statut', 'Vues', 'Date'],
                'types' => ['int', 'text', 'text', 'text', 'int', 'text'],
                'rows' => $cRows,
            ],
            [
                'name' => 'Équipements',
                'title' => 'Module E — Parc Équipements',
                'headers' => ['ID', 'Propriétaire', 'Équipement', 'Type', 'État', 'Acquisition', 'Coût maint. (DT)'],
                'types' => ['int', 'text', 'text', 'text', 'text', 'text', 'dec'],
                'rows' => $eRows,
            ],
            [
                'name' => 'Dépenses',
                'title' => 'Module F — Dépenses Agricoles',
                'headers' => ['ID', 'Agriculteur', 'Date', 'Catégorie', 'Description', 'Montant (DT)'],
                'types' => ['id', 'text', 'center', 'text', 'text', 'dec'],
                'rows' => $dRows,
            ],
            [
                'name' => 'Élevage',
                'title' => 'Élevage & Santé Animale — Cheptel Global',
                'headers' => ['ID', 'Agriculteur', 'Nom / Lot', 'Espèce', 'Race', 'Effectif', 'Destination', 'Santé', 'Parcelle'],
                'types' => ['id', 'text', 'text', 'text', 'text', 'int', 'center', 'center', 'text'],
                'rows' => $elvRows,
            ],
            [
                'name' => 'Boutique',
                'title' => 'Module G — Boutique Agricole',
                'headers' => ['ID', 'Vendeur', 'Produit', 'Type', 'Prix (DT)', 'Localisation', 'Téléphone', 'Statut'],
                'types' => ['id', 'text', 'text', 'text', 'dec', 'text', 'center', 'center'],
                'rows' => $bRows,
            ],
        ], $baseName . '.xlsx');
    }

    /** Module Élevage & Santé Animale (4 feuilles : Cheptel, Carnet Vétérinaire, Productions, Synthèse par Espèce) */
    public static function exportElevage(PDO $db, ?int $ownerId, string $format, string $baseName): never
    {
        $isAdmin = $ownerId === null;
        $model = new ElevageModel($db);
        $animals = $model->listAnimals($ownerId, []);
        $vets = $model->listVetRecords($ownerId);
        $prods = $model->listProductions($ownerId);
        $kpis = $model->kpis($ownerId);

        $aHeaders = $isAdmin
            ? ['ID', 'Agriculteur', 'Code / Boucle', 'Nom / Troupeau', 'Espèce', 'Race', 'Effectif', 'Sexe', 'Destination', 'État santé', 'Poids moy. (kg)', 'Ration (kg/j)', 'Parcelle / Pâturage']
            : ['ID', 'Code / Boucle', 'Nom / Troupeau', 'Espèce', 'Race', 'Effectif', 'Sexe', 'Destination', 'État santé', 'Poids moy. (kg)', 'Ration (kg/j)', 'Parcelle / Pâturage'];
        $aTypes = $isAdmin
            ? ['id', 'text', 'center', 'text', 'text', 'text', 'int', 'center', 'center', 'center', 'dec', 'dec', 'text']
            : ['id', 'center', 'text', 'text', 'text', 'int', 'center', 'center', 'center', 'dec', 'dec', 'text'];

        $aRows = [];
        foreach ($animals as $a) {
            $row = [(int) $a['id']];
            if ($isAdmin) {
                $row[] = (string) $a['proprietaire'];
            }
            array_push(
                $row,
                (string) ($a['code_identification'] ?: '—'),
                (string) $a['nom'],
                (string) $a['espece'],
                (string) ($a['race'] ?: '—'),
                (int) $a['effectif'],
                (string) $a['sexe'],
                (string) $a['destination'],
                (string) $a['etat_sante'],
                $a['poids_moyen_kg'] !== null ? (float) $a['poids_moyen_kg'] : 0.0,
                $a['ration_jour_kg'] !== null ? (float) $a['ration_jour_kg'] : 0.0,
                (string) ($a['parcelle_nom'] ?: 'Non affecté')
            );
            $aRows[] = $row;
        }

        $aTotals = $isAdmin
            ? ['', 'TOTAL CHEPTEL', '', count($animals) . ' lot(s)', '', '', (int) $kpis['total_heads'], '', '', $kpis['healthy_rate'] . ' % sains', '', (float) $kpis['daily_feed_kg'], '']
            : ['', 'TOTAL CHEPTEL', count($animals) . ' lot(s)', '', '', (int) $kpis['total_heads'], '', '', $kpis['healthy_rate'] . ' % sains', '', (float) $kpis['daily_feed_kg'], ''];

        $vHeaders = $isAdmin
            ? ['ID', 'Agriculteur', 'Animal / Troupeau', 'Espèce', 'Intervention', 'Date soin', 'Prochain rappel', 'Vétérinaire', 'Coût (DT)', 'Observations']
            : ['ID', 'Animal / Troupeau', 'Espèce', 'Intervention', 'Date soin', 'Prochain rappel', 'Vétérinaire', 'Coût (DT)', 'Observations'];
        $vTypes = $isAdmin
            ? ['id', 'text', 'text', 'text', 'text', 'center', 'center', 'text', 'dec', 'text']
            : ['id', 'text', 'text', 'text', 'center', 'center', 'text', 'dec', 'text'];
        $vRows = [];
        foreach ($vets as $v) {
            $row = [(int) $v['id']];
            if ($isAdmin) {
                $row[] = (string) $v['proprietaire'];
            }
            array_push(
                $row,
                (string) $v['animal_nom'],
                (string) $v['animal_espece'],
                (string) $v['type_intervention'],
                (string) $v['date_intervention'],
                (string) ($v['prochain_rappel'] ?: '—'),
                (string) ($v['veterinaire'] ?: '—'),
                (float) $v['cout'],
                (string) ($v['observations'] ?: '')
            );
            $vRows[] = $row;
        }
        $vTotals = $isAdmin
            ? ['', 'TOTAL SOINS', count($vets) . ' acte(s)', '', '', '', '', '', (float) $kpis['total_vet_cost'], '']
            : ['', 'TOTAL SOINS', count($vets) . ' acte(s)', '', '', '', '', (float) $kpis['total_vet_cost'], ''];

        $pHeaders = $isAdmin
            ? ['ID', 'Agriculteur', 'Animal / Troupeau', 'Type production', 'Quantité', 'Unité', 'Date', 'Notes qualité']
            : ['ID', 'Animal / Troupeau', 'Type production', 'Quantité', 'Unité', 'Date', 'Notes qualité'];
        $pTypes = $isAdmin
            ? ['id', 'text', 'text', 'center', 'dec', 'center', 'center', 'text']
            : ['id', 'text', 'center', 'dec', 'center', 'center', 'text'];
        $pRows = [];
        foreach ($prods as $pr) {
            $row = [(int) $pr['id']];
            if ($isAdmin) {
                $row[] = (string) $pr['proprietaire'];
            }
            array_push(
                $row,
                (string) $pr['animal_nom'],
                (string) $pr['type_production'],
                (float) $pr['quantite'],
                (string) $pr['unite'],
                (string) $pr['date_production'],
                (string) ($pr['qualite_notes'] ?: '')
            );
            $pRows[] = $row;
        }

        $spRows = [];
        $totH = max(1, (int) $kpis['total_heads']);
        foreach ($kpis['by_species'] as $sp) {
            $heads = (int) $sp['nb_tetes'];
            $spRows[] = [
                (string) $sp['espece'],
                (int) $sp['nb_lots'],
                $heads,
                round(($heads / $totH) * 100, 1),
                (float) $sp['ration_kg'],
            ];
        }

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Cheptel & Troupeaux',
                'title' => 'AgriGreen — Rapport Élevage & Santé Animale',
                'subtitle' => ($isAdmin ? 'Supervision Globale Administration' : 'Registre Privé Agriculteur') . ' | Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Effectif total (têtes/ruches)', (int) $kpis['total_heads']],
                    ['Lots / Fiches suivies', (int) $kpis['total_lots']],
                    ['Taux sanitaire sain', $kpis['healthy_rate'] . ' %'],
                    ['Ration globale (kg/jour)', round((float) $kpis['daily_feed_kg'], 2)],
                    ['Coût vétérinaire (DT)', round((float) $kpis['total_vet_cost'], 2)],
                    ['Production lait (L)', round((float) $kpis['milk_liters'], 2)],
                ],
                'headers' => $aHeaders,
                'types' => $aTypes,
                'rows' => $aRows,
                'totals' => $aTotals,
            ],
            [
                'name' => 'Carnet Vétérinaire',
                'title' => 'AgriGreen — Carnet Sanitaire & Interventions Vétérinaires',
                'subtitle' => count($vets) . ' intervention(s) enregistrée(s) · ' . (int) $kpis['overdue_vet'] . ' rappel(s) échu(s)',
                'headers' => $vHeaders,
                'types' => $vTypes,
                'rows' => $vRows,
                'totals' => $vTotals,
            ],
            [
                'name' => 'Productions Animales',
                'title' => 'AgriGreen — Journal de Production (Lait, Œufs, Miel, Laine, Naissances)',
                'subtitle' => 'Lait : ' . number_format((float) $kpis['milk_liters'], 1, ',', ' ') . ' L · Œufs : ' . (int) $kpis['eggs_count'] . ' · Miel : ' . number_format((float) $kpis['honey_kg'], 1, ',', ' ') . ' kg · Naissances : ' . (int) $kpis['births_count'],
                'headers' => $pHeaders,
                'types' => $pTypes,
                'rows' => $pRows,
            ],
            [
                'name' => 'Synthèse Espèces',
                'title' => 'AgriGreen — Répartition du Cheptel par Espèce',
                'headers' => ['Espèce', 'Nombre de lots', 'Effectif (têtes / ruches)', 'Part du cheptel (%)', 'Ration journalière (kg/j)'],
                'types' => ['text', 'int', 'int', 'pct', 'dec'],
                'rows' => $spRows,
            ],
        ], $baseName . '.xlsx');
    }

    /** Module Forum d'Entraide Agricole (3 feuilles : Sujets, Réponses, Synthèse Catégories) */
    public static function exportForum(PDO $db, ?int $ownerId, string $format, string $baseName): never
    {
        $isAdmin = $ownerId === null;
        $model = new ForumModel($db);
        $topics = $model->listTopics([], $isAdmin);
        if (!$isAdmin) {
            $topics = array_values(array_filter($topics, static fn(array $t): bool => (int) $t['user_id'] === $ownerId));
        }
        $kpis = $model->kpis($isAdmin ? null : $ownerId);

        $tHeaders = $isAdmin
            ? ['ID', 'Auteur', 'Titre', 'Catégorie', 'Statut', 'Réponses', 'Date']
            : ['ID', 'Titre', 'Catégorie', 'Statut', 'Réponses', 'Date'];
        $tTypes = $isAdmin
            ? ['id', 'text', 'text', 'center', 'center', 'int', 'center']
            : ['id', 'text', 'center', 'center', 'int', 'center'];

        $tRows = [];
        $rRows = [];
        foreach ($topics as $t) {
            $row = [(int) $t['id']];
            if ($isAdmin) {
                $row[] = (string) $t['auteur'];
            }
            array_push($row, (string) $t['titre'], (string) $t['categorie'], (string) $t['statut'], (int) $t['nb_reponses'], substr((string) $t['created_at'], 0, 16));
            $tRows[] = $row;
            foreach ($t['reponses'] as $rep) {
                $rRows[] = [
                    (int) $rep['id'],
                    (string) $t['titre'],
                    (string) $rep['auteur'],
                    (string) $rep['contenu'],
                    ((int) ($t['best_reply_id'] ?? 0) === (int) $rep['id']) ? 'Meilleure réponse' : 'Réponse',
                    substr((string) $rep['created_at'], 0, 16),
                ];
            }
        }

        $cRows = [];
        $totT = max(1, count($topics));
        foreach ($kpis['by_category'] as $c) {
            $cnt = (int) $c['cnt'];
            $cRows[] = [(string) $c['categorie'], $cnt, round(($cnt / $totT) * 100, 1)];
        }

        AgriExcelExporter::sendXlsx([
            [
                'name' => 'Sujets Forum',
                'title' => 'AgriGreen — Rapport Forum d’Entraide Agricole',
                'subtitle' => ($isAdmin ? 'Modération Globale' : 'Mes questions publiées') . ' | Généré le ' . date('d/m/Y à H:i'),
                'kpis' => [
                    ['Questions suivies', count($topics)],
                    ['Questions résolues', (int) $kpis['resolved_topics']],
                    ['Questions ouvertes', (int) $kpis['open_topics']],
                    ['Réponses échangées', count($rRows)],
                ],
                'headers' => $tHeaders,
                'types' => $tTypes,
                'rows' => $tRows,
            ],
            [
                'name' => 'Réponses',
                'title' => 'AgriGreen — Détail des Réponses du Forum',
                'headers' => ['ID', 'Question', 'Répondeur', 'Réponse', 'Statut', 'Date'],
                'types' => ['id', 'text', 'text', 'text', 'center', 'center'],
                'rows' => $rRows,
            ],
            [
                'name' => 'Catégories',
                'title' => 'AgriGreen — Répartition par Catégorie',
                'headers' => ['Catégorie', 'Nombre de sujets', 'Part (%)'],
                'types' => ['text', 'int', 'pct'],
                'rows' => $cRows,
            ],
        ], $baseName . '.xlsx');
    }
}
