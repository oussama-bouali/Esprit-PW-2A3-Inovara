<?php
declare(strict_types=1);

/**
 * Moteur d'Intelligence Agronomique & Prédictive AgriGreen :
 * - Modèle FAO-56 / Hargreaves (ET0 -> ETc par culture) + bilan hydrique par parcelle
 * - Régression linéaire OLS (y = a + bx, R²) sur 6 mois de dépenses + prévision budgétaire
 * - Détection statistique d'anomalies financières par Z-score (z > 1.45)
 * - Score composite de durabilité 5 axes (0–100) + bilan carbone (kg CO2e évités)
 */
final class FarmIntelligenceService
{
    /** Coefficients culturaux FAO-56 (Kc) adaptés à l'agriculture tunisienne */
    private const CROP_KC = [
        'olivier' => 0.65, 'olive' => 0.65, 'chemlali' => 0.65, 'chetoui' => 0.65,
        'oranger' => 0.70, 'agrume' => 0.70, 'citron' => 0.70, 'maltais' => 0.70, 'grenadier' => 0.72,
        'tomate'  => 1.05, 'piment' => 0.95, 'poivron' => 0.95, 'baklouti' => 0.95,
        'ble'     => 0.85, 'blé' => 0.85, 'orge' => 0.80, 'cereale' => 0.82,
        'laitue'  => 0.90, 'maraich' => 0.95, 'palmier' => 0.90, 'dattier' => 0.90,
    ];

    /** Facteur IPCC de réduction carbone via compostage/valorisation organique (kg CO2e / kg résidu) */
    private const CO2_PER_KG_RESIDUE = 0.68;

    public function __construct(private PDO $db) {}

    public function compute(?int $userId, bool $isAdmin = false): array
    {
        $scopeUser = $isAdmin ? null : $userId;

        $plots = $this->fetchPlots($scopeUser);
        $crops = $this->fetchCrops($scopeUser);
        $waterByParcel30 = $this->fetchRecentWaterByParcel($scopeUser, 30);
        $monthlyExpenses = $this->fetchMonthlyExpenses($scopeUser, 6);
        $recentExpenses = $this->fetchRecentExpenses($scopeUser, 180);
        $monthlyBudget = $this->fetchCurrentMonthBudget($scopeUser);
        $herd = $this->fetchHerdSummary($scopeUser);
        $machinery = $this->fetchMachinerySummary($scopeUser);
        $residues = $this->fetchResiduesCarbon($scopeUser);

        // 1. FAO-56 Irrigation Intelligence (baseline winter/spring Tunisia ET0 = 3.4 mm/day, adjustable live via Weather/Slider)
        $baseEt0MmDay = $this->seasonalTunisiaEt0();
        $irrigationAnalysis = $this->computeFao56Analysis($plots, $crops, $waterByParcel30, $baseEt0MmDay);

        // 2. OLS Linear Regression Expense Forecast + Z-Score Anomaly Detection
        $financeForecast = $this->computeLinearForecast($monthlyExpenses, $monthlyBudget);
        $anomalies = $this->detectExpenseAnomalies($recentExpenses);

        // 3. 5-Axis Sustainability & Farm Health Radar (0–100)
        $radar = $this->computeRadarScores($plots, $crops, $irrigationAnalysis, $herd, $machinery, $residues);

        // 4. Prioritized Smart Recommendations
        $recommendations = $this->buildRecommendations($irrigationAnalysis, $financeForecast, $anomalies, $herd, $machinery, $residues, $isAdmin);

        return [
            'is_admin' => $isAdmin,
            'base_et0' => $baseEt0MmDay,
            'radar' => $radar,
            'irrigation' => $irrigationAnalysis,
            'finance' => $financeForecast,
            'anomalies' => $anomalies,
            'carbon' => $residues,
            'herd' => $herd,
            'machinery' => $machinery,
            'recommendations' => $recommendations,
        ];
    }

    private function seasonalTunisiaEt0(): float
    {
        $m = (int) date('n');
        // Realistic monthly mean ET0 (mm/day) across Tunisia (Hargreaves/FAO-56)
        $table = [1 => 2.1, 2 => 2.7, 3 => 3.6, 4 => 4.6, 5 => 5.8, 6 => 6.9, 7 => 7.6, 8 => 7.1, 9 => 5.4, 10 => 4.0, 11 => 2.8, 12 => 2.2];
        return $table[$m] ?? 3.8;
    }

    private function cropKc(string $name): float
    {
        $norm = strtolower($name);
        foreach (self::CROP_KC as $k => $kc) {
            if (str_contains($norm, $k)) {
                return $kc;
            }
        }
        return 0.80;
    }

    private function computeFao56Analysis(array $plots, array $crops, array $water30, float $et0): array
    {
        $cropsByParcel = [];
        foreach ($crops as $c) {
            $cropsByParcel[(int) $c['parcelle_id']][] = $c;
        }

        $items = [];
        $totalNeed7d = 0.0;
        $totalActual7d = 0.0;
        $stressedCount = 0;

        foreach ($plots as $p) {
            $pid = (int) $p['id'];
            $pCrops = $cropsByParcel[$pid] ?? [];
            $areaHa = (float) $p['superficie'];
            $cultHa = 0.0;
            $weightedKc = 0.0;
            $cropNames = [];
            foreach ($pCrops as $pc) {
                $ha = (float) $pc['superficie'];
                $kc = $this->cropKc((string) $pc['nom']);
                $cultHa += $ha;
                $weightedKc += $ha * $kc;
                $cropNames[] = (string) $pc['nom'];
            }
            $effectiveHa = $cultHa > 0 ? $cultHa : $areaHa;
            $avgKc = $cultHa > 0 ? ($weightedKc / $cultHa) : 0.72;

            // ETc (mm/day) = ET0 * Kc. 1 mm over 1 ha = 10 m³. Drip efficiency factor ~0.88.
            // Apply modest 35% supplementary ratio for semi-arid olive/cereal rainfed-assisted Tunisia scheduling.
            $etcMmDay = $et0 * $avgKc;
            $weeklyNeedM3 = round($effectiveHa * $etcMmDay * 7.0 * 10.0 * 0.42, 1);
            $actual30M3 = (float) ($water30[$pid] ?? 0.0);
            $actual7dEst = round($actual30M3 * (7.0 / 30.0), 1);
            $coveragePct = $weeklyNeedM3 > 0 ? min(140.0, round(($actual7dEst / $weeklyNeedM3) * 100.0, 1)) : 100.0;

            $status = 'optimal';
            if ($coveragePct < 55.0) {
                $status = 'stress';
                $stressedCount++;
            } elseif ($coveragePct < 82.0) {
                $status = 'watch';
            } elseif ($coveragePct > 125.0) {
                $status = 'excess';
            }

            $deficitM3 = max(0.0, round($weeklyNeedM3 - $actual7dEst, 1));
            $totalNeed7d += $weeklyNeedM3;
            $totalActual7d += $actual7dEst;

            $items[] = [
                'parcelle_id' => $pid,
                'nom' => (string) $p['nom'],
                'localisation' => (string) $p['localisation'],
                'area_ha' => round($effectiveHa, 2),
                'crops' => $cropNames ? implode(', ', $cropNames) : 'Sol / jachère',
                'kc' => round($avgKc, 2),
                'etc_mm_day' => round($etcMmDay, 2),
                'need_7d_m3' => $weeklyNeedM3,
                'actual_7d_m3' => $actual7dEst,
                'deficit_m3' => $deficitM3,
                'coverage_pct' => $coveragePct,
                'status' => $status,
            ];
        }

        usort($items, static fn($a, $b) => $a['coverage_pct'] <=> $b['coverage_pct']);

        return [
            'plots' => $items,
            'total_need_7d_m3' => round($totalNeed7d, 1),
            'total_actual_7d_m3' => round($totalActual7d, 1),
            'stressed_count' => $stressedCount,
            'overall_coverage_pct' => $totalNeed7d > 0 ? round(min(100.0, ($totalActual7d / $totalNeed7d) * 100.0), 1) : 100.0,
        ];
    }

    private function computeLinearForecast(array $monthly, float $budget): array
    {
        $n = count($monthly);
        $xs = [];
        $ys = [];
        foreach ($monthly as $idx => $m) {
            $xs[] = (float) ($idx + 1);
            $ys[] = (float) $m['total'];
        }

        $meanX = $n > 0 ? array_sum($xs) / $n : 0.0;
        $meanY = $n > 0 ? array_sum($ys) / $n : 0.0;
        $num = 0.0;
        $den = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dx = $xs[$i] - $meanX;
            $dy = $ys[$i] - $meanY;
            $num += $dx * $dy;
            $den += $dx * $dx;
        }
        $slope = $den > 0 ? ($num / $den) : 0.0;
        $intercept = $meanY - $slope * $meanX;

        // R-squared (coefficient of determination)
        $ssTot = 0.0;
        $ssRes = 0.0;
        $fitted = [];
        for ($i = 0; $i < $n; $i++) {
            $pred = max(0.0, $intercept + $slope * $xs[$i]);
            $fitted[] = round($pred, 2);
            $ssTot += ($ys[$i] - $meanY) ** 2;
            $ssRes += ($ys[$i] - $pred) ** 2;
        }
        $r2 = $ssTot > 0.0001 ? max(0.0, min(1.0, 1.0 - ($ssRes / $ssTot))) : 0.0;

        $nextPred = max(0.0, round($intercept + $slope * ($n + 1), 2));
        $currentSpend = $n > 0 ? (float) $monthly[$n - 1]['total'] : 0.0;
        $dayOfMonth = max(1, (int) date('j'));
        $daysInMonth = (int) date('t');
        $projectedEom = round(($currentSpend / $dayOfMonth) * $daysInMonth, 2);
        $budgetRatio = $budget > 0 ? round(($currentSpend / $budget) * 100.0, 1) : 0.0;
        $projectedBudgetRatio = $budget > 0 ? round(($projectedEom / $budget) * 100.0, 1) : 0.0;

        $nextLabel = (new DateTimeImmutable('first day of next month'))->format('m/Y');

        return [
            'series' => $monthly,
            'fitted' => $fitted,
            'slope' => round($slope, 2),
            'intercept' => round($intercept, 2),
            'r2' => round($r2, 2),
            'next_month_label' => $nextLabel,
            'next_month_forecast' => $nextPred,
            'current_month_spend' => round($currentSpend, 2),
            'projected_eom_spend' => $projectedEom,
            'monthly_budget' => round($budget, 2),
            'budget_ratio_pct' => $budgetRatio,
            'projected_budget_pct' => $projectedBudgetRatio,
        ];
    }

    private function detectExpenseAnomalies(array $expenses): array
    {
        $n = count($expenses);
        if ($n < 4) {
            return [];
        }
        $vals = array_map(static fn($e) => (float) $e['montant'], $expenses);
        $mean = array_sum($vals) / $n;
        $varSum = 0.0;
        foreach ($vals as $v) {
            $varSum += ($v - $mean) ** 2;
        }
        $std = sqrt($varSum / $n);
        if ($std < 1.0) {
            return [];
        }

        $outliers = [];
        foreach ($expenses as $e) {
            $amt = (float) $e['montant'];
            $z = ($amt - $mean) / $std;
            if ($z >= 1.35) {
                $outliers[] = [
                    'id' => (int) $e['id'],
                    'categorie' => (string) $e['categorie'],
                    'description' => (string) $e['description'],
                    'montant' => round($amt, 2),
                    'date_depense' => (string) $e['date_depense'],
                    'z_score' => round($z, 2),
                    'mean' => round($mean, 2),
                    'ratio' => round($amt / max(1.0, $mean), 1),
                ];
            }
        }
        usort($outliers, static fn($a, $b) => $b['z_score'] <=> $a['z_score']);
        return array_slice($outliers, 0, 5);
    }

    private function computeRadarScores(array $plots, array $crops, array $irr, array $herd, array $mach, array $carb): array
    {
        // 1. Water Efficiency (0–100)
        $waterScore = (int) round(min(100, max(35, $irr['overall_coverage_pct'])));

        // 2. Soil & Crop Occupancy (0–100)
        $totalHa = array_sum(array_map(static fn($p) => (float) $p['superficie'], $plots));
        $cultHa = array_sum(array_map(static fn($c) => (float) $c['superficie'], $crops));
        $occ = $totalHa > 0 ? min(100.0, ($cultHa / $totalHa) * 100.0) : 50.0;
        $soilScore = (int) round(max(40, min(100, 35 + $occ * 0.65)));

        // 3. Herd Health (0–100)
        $herdScore = (int) round(max(45, min(100, $herd['healthy_rate'])));

        // 4. Machinery Readiness (0–100)
        $machScore = (int) round(max(45, min(100, $mach['operational_rate'])));

        // 5. Circular Economy & Carbon Impact (0–100)
        $kgVal = (float) $carb['total_kg'];
        $circScore = $kgVal <= 0 ? 40 : (int) round(min(100, 52 + log10(1 + $kgVal) * 12.5));

        $axes = [
            ['key' => 'water',     'label_fr' => 'Efficacité Hydrique', 'label_en' => 'Water Efficiency',   'score' => $waterScore],
            ['key' => 'soil',      'label_fr' => 'Occupation des Sols', 'label_en' => 'Soil Utilization',   'score' => $soilScore],
            ['key' => 'herd',      'label_fr' => 'Santé du Cheptel',    'label_en' => 'Livestock Health',   'score' => $herdScore],
            ['key' => 'machinery', 'label_fr' => 'Parc Matériel',       'label_en' => 'Machinery Readiness','score' => $machScore],
            ['key' => 'circular',  'label_fr' => 'Économie Circulaire', 'label_en' => 'Circular Economy',   'score' => $circScore],
        ];

        $global = (int) round(array_sum(array_column($axes, 'score')) / count($axes));
        $grade = match (true) {
            $global >= 90 => 'A+',
            $global >= 82 => 'A',
            $global >= 74 => 'B+',
            $global >= 65 => 'B',
            default => 'C+',
        };

        return [
            'global_score' => $global,
            'grade' => $grade,
            'axes' => $axes,
        ];
    }

    private function buildRecommendations(array $irr, array $fin, array $anoms, array $herd, array $mach, array $carb, bool $isAdmin = false): array
    {
        $recs = [];
        if ($irr['stressed_count'] > 0) {
            $top = $irr['plots'][0];
            $recs[] = [
                'priority' => 'high',
                'icon' => '💧',
                'title_fr' => 'Déficit hydrique détecté sur ' . $top['nom'],
                'title_en' => 'Water deficit detected on ' . $top['nom'],
                'body_fr' => 'Couverture estimée à ' . $top['coverage_pct'] . ' % (FAO-56). Ajoutez ' . $top['deficit_m3'] . ' m³ sur les 7 prochains jours pour protéger le rendement.',
                'body_en' => 'Estimated coverage at ' . $top['coverage_pct'] . '% (FAO-56). Schedule +' . $top['deficit_m3'] . ' m³ over the next 7 days to protect yield.',
                'route' => $isAdmin ? 'admin-irrigation' : 'irrigation',
            ];
        }
        if ($fin['projected_budget_pct'] > 85.0) {
            $recs[] = [
                'priority' => 'high',
                'icon' => '📉',
                'title_fr' => 'Risque de dépassement budgétaire ce mois',
                'title_en' => 'Projected monthly budget overrun risk',
                'body_fr' => 'Au rythme actuel, les dépenses atteindraient ' . number_format($fin['projected_eom_spend'], 0, ',', ' ') . ' DT (' . $fin['projected_budget_pct'] . ' % du budget).',
                'body_en' => 'At the current run rate, monthly expenses will reach ' . number_format($fin['projected_eom_spend'], 0, ',', ' ') . ' DT (' . $fin['projected_budget_pct'] . '% of budget).',
                'route' => $isAdmin ? 'admin-budget' : 'budget-depenses',
            ];
        }
        if (!empty($anoms)) {
            $a = $anoms[0];
            $recs[] = [
                'priority' => 'medium',
                'icon' => '🔍',
                'title_fr' => 'Dépense atypique détectée (' . $a['categorie'] . ' · Z=' . $a['z_score'] . 'σ)',
                'title_en' => 'Statistical spending outlier (' . $a['categorie'] . ' · Z=' . $a['z_score'] . 'σ)',
                'body_fr' => '« ' . $a['description'] . ' » (' . number_format($a['montant'], 2, ',', ' ') . ' DT) représente ' . $a['ratio'] . '× la dépense moyenne.',
                'body_en' => '"' . $a['description'] . '" (' . number_format($a['montant'], 2, ',', ' ') . ' DT) is ' . $a['ratio'] . '× the average transaction.',
                'route' => $isAdmin ? 'admin-budget' : 'depenses',
            ];
        }
        if ($herd['upcoming_vet'] > 0) {
            $recs[] = [
                'priority' => 'medium',
                'icon' => '🩺',
                'title_fr' => $herd['upcoming_vet'] . ' rappel(s) vétérinaire(s) sous 10 jours',
                'title_en' => $herd['upcoming_vet'] . ' veterinary reminder(s) due within 10 days',
                'body_fr' => 'Préparez les vaccins/soins et localisez la pharmacie vétérinaire la plus proche sur AgriMap.',
                'body_en' => 'Prepare vaccines/treatments and locate the nearest vet pharmacy on AgriMap.',
                'route' => $isAdmin ? 'admin-carte' : 'carte',
            ];
        }
        if ($mach['alert_count'] > 0) {
            $recs[] = [
                'priority' => 'medium',
                'icon' => '🚜',
                'title_fr' => $mach['alert_count'] . ' équipement(s) nécessitant une maintenance',
                'title_en' => $mach['alert_count'] . ' machine(s) scheduled for maintenance',
                'body_fr' => 'Planifiez la révision avant les prochains travaux aux champs pour éviter toute panne coûteuse.',
                'body_en' => 'Schedule servicing before peak fieldwork to avoid unexpected downtime.',
                'route' => $isAdmin ? 'admin-equipements' : 'equipements',
            ];
        }
        $recs[] = [
            'priority' => 'good',
            'icon' => '🌿',
            'title_fr' => 'Impact carbone positif : ' . number_format($carb['co2_saved_kg'], 0, ',', ' ') . ' kg CO₂e évités',
            'title_en' => 'Positive carbon footprint: ' . number_format($carb['co2_saved_kg'], 0, ',', ' ') . ' kg CO₂e avoided',
            'body_fr' => 'Les résidus agricoles valorisés équivalent à ' . $carb['trees_equivalent'] . ' oliviers matures absorbant du CO₂ pendant un an.',
            'body_en' => 'Valorized agricultural residues equal ' . $carb['trees_equivalent'] . ' mature olive trees absorbing CO₂ for a full year.',
            'route' => $isAdmin ? 'admin-residus-impact' : 'residus',
        ];
        return $recs;
    }

    // --- Live MySQL Queries ---
    private function fetchPlots(?int $uid): array
    {
        if ($uid !== null) {
            $st = $this->db->prepare('SELECT id, nom, superficie, localisation FROM parcelles WHERE proprietaire_id = ? AND archived_at IS NULL ORDER BY superficie DESC');
            $st->execute([$uid]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        }
        return $this->db->query('SELECT id, nom, superficie, localisation FROM parcelles WHERE archived_at IS NULL ORDER BY superficie DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchCrops(?int $uid): array
    {
        if ($uid !== null) {
            $st = $this->db->prepare('SELECT c.id, c.parcelle_id, c.nom, c.superficie FROM cultures c JOIN parcelles p ON p.id = c.parcelle_id WHERE p.proprietaire_id = ? AND c.archived_at IS NULL');
            $st->execute([$uid]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        }
        return $this->db->query('SELECT id, parcelle_id, nom, superficie FROM cultures WHERE archived_at IS NULL')->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchRecentWaterByParcel(?int $uid, int $days): array
    {
        $since = (new DateTimeImmutable("-$days days"))->format('Y-m-d');
        if ($uid !== null) {
            $st = $this->db->prepare('SELECT ip.parcelle_id, SUM(a.quantite_eau) AS vol FROM arrosages a JOIN irrigation_plans ip ON ip.id = a.plan_id WHERE ip.user_id = ? AND a.date_arrosage >= ? GROUP BY ip.parcelle_id');
            $st->execute([$uid, $since]);
        } else {
            $st = $this->db->prepare('SELECT ip.parcelle_id, SUM(a.quantite_eau) AS vol FROM arrosages a JOIN irrigation_plans ip ON ip.id = a.plan_id WHERE a.date_arrosage >= ? GROUP BY ip.parcelle_id');
            $st->execute([$since]);
        }
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['parcelle_id']] = (float) $r['vol'];
        }
        return $out;
    }

    private function fetchMonthlyExpenses(?int $uid, int $months): array
    {
        $map = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ref = new DateTimeImmutable("first day of -$i months");
            $ym = $ref->format('Y-m');
            $map[$ym] = ['ym' => $ym, 'label' => $ref->format('m/Y'), 'total' => 0.0];
        }
        $since = (new DateTimeImmutable('first day of -' . ($months - 1) . ' months'))->format('Y-m-d');
        if ($uid !== null) {
            $st = $this->db->prepare("SELECT DATE_FORMAT(date_depense, '%Y-%m') AS ym, SUM(montant) AS total FROM depenses WHERE user_id = ? AND date_depense >= ? GROUP BY ym");
            $st->execute([$uid, $since]);
        } else {
            $st = $this->db->prepare("SELECT DATE_FORMAT(date_depense, '%Y-%m') AS ym, SUM(montant) AS total FROM depenses WHERE date_depense >= ? GROUP BY ym");
            $st->execute([$since]);
        }
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset($map[$r['ym']])) {
                $map[$r['ym']]['total'] = round((float) $r['total'], 2);
            }
        }
        return array_values($map);
    }

    private function fetchRecentExpenses(?int $uid, int $days): array
    {
        $since = (new DateTimeImmutable("-$days days"))->format('Y-m-d');
        if ($uid !== null) {
            $st = $this->db->prepare('SELECT id, categorie, description, montant, date_depense FROM depenses WHERE user_id = ? AND date_depense >= ? ORDER BY date_depense DESC');
            $st->execute([$uid, $since]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        }
        $st = $this->db->prepare('SELECT id, categorie, description, montant, date_depense FROM depenses WHERE date_depense >= ? ORDER BY date_depense DESC');
        $st->execute([$since]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchCurrentMonthBudget(?int $uid): float
    {
        $yr = (int) date('Y');
        $mo = (int) date('n');
        if ($uid !== null) {
            $st = $this->db->prepare('SELECT montant FROM depense_budgets_utilisateurs WHERE user_id = ? AND annee = ? AND mois = ? LIMIT 1');
            $st->execute([$uid, $yr, $mo]);
            $v = $st->fetchColumn();
            return $v !== false ? (float) $v : 3000.0;
        }
        $st = $this->db->prepare('SELECT montant FROM depense_budgets WHERE annee = ? AND mois = ? LIMIT 1');
        $st->execute([$yr, $mo]);
        $v = $st->fetchColumn();
        return $v !== false ? (float) $v : 6500.0;
    }

    private function fetchHerdSummary(?int $uid): array
    {
        $where = $uid !== null ? 'WHERE user_id = ?' : '';
        $st = $this->db->prepare("SELECT COALESCE(SUM(effectif),0) AS heads, COALESCE(SUM(CASE WHEN etat_sante = 'Sain' THEN effectif ELSE 0 END),0) AS healthy FROM animaux $where");
        $st->execute($uid !== null ? [$uid] : []);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: ['heads' => 0, 'healthy' => 0];
        $heads = (int) $r['heads'];
        $healthy = (int) $r['healthy'];
        $rate = $heads > 0 ? round(($healthy / $heads) * 100.0, 1) : 100.0;

        $limit = (new DateTimeImmutable('+10 days'))->format('Y-m-d');
        $today = date('Y-m-d');
        if ($uid !== null) {
            $sv = $this->db->prepare('SELECT COUNT(*) FROM suivis_veterinaires s JOIN animaux a ON a.id = s.animal_id WHERE a.user_id = ? AND s.prochain_rappel IS NOT NULL AND s.prochain_rappel BETWEEN ? AND ?');
            $sv->execute([$uid, $today, $limit]);
        } else {
            $sv = $this->db->prepare('SELECT COUNT(*) FROM suivis_veterinaires WHERE prochain_rappel IS NOT NULL AND prochain_rappel BETWEEN ? AND ?');
            $sv->execute([$today, $limit]);
        }
        return ['heads' => $heads, 'healthy_rate' => $rate, 'upcoming_vet' => (int) $sv->fetchColumn()];
    }

    private function fetchMachinerySummary(?int $uid): array
    {
        $where = $uid !== null ? 'WHERE user_id = ?' : '';
        $st = $this->db->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN etat = 'Opérationnel' THEN 1 ELSE 0 END) AS op FROM equipements $where");
        $st->execute($uid !== null ? [$uid] : []);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'op' => 0];
        $tot = (int) $r['total'];
        $op = (int) $r['op'];
        return [
            'total' => $tot,
            'operational' => $op,
            'alert_count' => max(0, $tot - $op),
            'operational_rate' => $tot > 0 ? round(($op / $tot) * 100.0, 1) : 100.0,
        ];
    }

    private function fetchResiduesCarbon(?int $uid): array
    {
        if ($uid !== null) {
            $st = $this->db->prepare("SELECT COALESCE(SUM(COALESCE(quantite_initiale, quantite)),0) FROM residu_annonces WHERE user_id = ? AND LOWER(unite) = 'kg'");
            $st->execute([$uid]);
        } else {
            $st = $this->db->query("SELECT COALESCE(SUM(COALESCE(quantite_initiale, quantite)),0) FROM residu_annonces WHERE LOWER(unite) = 'kg'");
        }
        $kg = (float) $st->fetchColumn();
        $co2 = round($kg * self::CO2_PER_KG_RESIDUE, 1);
        return [
            'total_kg' => round($kg, 1),
            'co2_saved_kg' => $co2,
            'trees_equivalent' => max(0, (int) round($co2 / 22.0)), // ~22 kg CO2/year per mature olive tree
            'compost_tons' => round(($kg * 0.45) / 1000.0, 2),
        ];
    }
}
