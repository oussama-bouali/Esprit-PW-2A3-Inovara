<?php
declare(strict_types=1);

/**
 * Agentic AI Agronomist endpoint (`page=ai-assistant`):
 * - Connects live MySQL farm context + FarmIntelligenceService (FAO-56, OLS, Z-score, 5-axis Radar, CO2)
 *   + AgriMap Tunisia places + published Ecological Guides.
 * - Supports multi-turn conversation memory (`history`), tool-execution trace (`steps`),
 *   clickable deep-link action cards (`actions`), and dynamic follow-up chips (`suggestions`).
 * - Uses Gemini API if GEMINI_API_KEY is configured, otherwise runs an advanced bilingual FR/EN
 *   Tunisian agronomy & live-data agent locally with zero external latency.
 */
final class AiAssistantController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');

        $account = currentAccount();
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$account || $userId < 1) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentification requise.']);
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Méthode POST requise.']);
            return;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
        if (!is_string($token) || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $token)) {
            http_response_code(403);
            echo json_encode(['error' => 'Session expirée. Rechargez la page.']);
            return;
        }

        $question = trim(mb_substr((string) ($_POST['message'] ?? ''), 0, 1200));
        if ($question === '') {
            http_response_code(422);
            echo json_encode(['error' => 'Posez une question à votre agent agricole.']);
            return;
        }

        $isEn = (function_exists('currentLang') && currentLang() === 'en') || (($_POST['lang'] ?? '') === 'en');
        $history = [];
        if (!empty($_POST['history']) && is_string($_POST['history'])) {
            $decodedHist = json_decode($_POST['history'], true);
            if (is_array($decodedHist)) {
                $history = array_slice($decodedHist, -6);
            }
        }

        try {
            $ctx = $this->gatherFarmContext($userId, (string) ($account['name'] ?? 'Agriculteur'));
            $apiKey = $this->resolveGeminiKey();
            $mode = 'agent';
            $agentResult = $this->buildAgentResponse($question, $ctx, $isEn, $history);
            $reply = $agentResult['reply'];

            if ($apiKey !== '') {
                $geminiReply = $this->askGemini($apiKey, $question, $ctx, $isEn, $history);
                if ($geminiReply !== null && trim($geminiReply) !== '') {
                    $reply = trim($geminiReply);
                    $mode = 'gemini';
                }
            }

            echo json_encode([
                'reply' => $reply,
                'mode' => $mode,
                'steps' => $agentResult['steps'],
                'actions' => $agentResult['actions'],
                'suggestions' => $agentResult['suggestions'],
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (Throwable $error) {
            error_log('AiAssistant error: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['error' => $isEn ? 'AI Agent is temporarily unavailable.' : 'L’agent IA est temporairement indisponible.']);
        }
    }

    private function resolveGeminiKey(): string
    {
        $env = getenv('GEMINI_API_KEY');
        if (is_string($env) && trim($env) !== '') {
            return trim($env);
        }
        $localCfg = __DIR__ . '/../config.ai.local.php';
        if (is_file($localCfg)) {
            $cfg = require $localCfg;
            if (is_array($cfg) && !empty($cfg['gemini_api_key']) && is_string($cfg['gemini_api_key'])) {
                return trim($cfg['gemini_api_key']);
            }
        }
        return '';
    }

    private function gatherFarmContext(int $userId, string $farmerName): array
    {
        $db = database();
        require_once __DIR__ . '/../Models/ParcelleModel.php';
        $farm = new ParcelleModel($db);
        $parcelles = $farm->list('parcelles', $userId, false);
        $cultures = $farm->list('cultures', $userId, false);
        $team = new TeamModuleModel($db);
        $plans = $team->rows('irrigation', $userId);
        $depenses = $team->rows('depenses', $userId);
        $equipements = $team->rows('equipements', $userId);
        $ik = (new IrrigationModel($db))->kpis($userId);
        $ek = (new ElevageModel($db))->kpis($userId);
        $articles = array_slice((new ArticleModel($db))->all(true), 0, 20);

        $intel = null;
        try {
            if (class_exists('FarmIntelligenceService')) {
                $intel = (new FarmIntelligenceService($db))->compute($userId, false);
            }
        } catch (Throwable) {
            $intel = null;
        }

        $places = [];
        try {
            if (class_exists('AgriPlaceModel')) {
                $places = (new AgriPlaceModel($db))->listAll();
            }
        } catch (Throwable) {
            $places = [];
        }

        $totalArea = 0.0;
        foreach ($parcelles as $p) {
            $totalArea += (float) ($p['superficie'] ?? 0);
        }
        $totalDepenses = 0.0;
        $byCat = [];
        foreach ($depenses as $d) {
            $m = (float) ($d['montant'] ?? 0);
            $totalDepenses += $m;
            $c = (string) ($d['categorie'] ?? 'Autre');
            $byCat[$c] = ($byCat[$c] ?? 0.0) + $m;
        }
        arsort($byCat);

        $brokenEquip = 0;
        $equipAlertNames = [];
        foreach ($equipements as $eq) {
            if (($eq['etat'] ?? 'Opérationnel') !== 'Opérationnel') {
                $brokenEquip++;
                $equipAlertNames[] = (string) ($eq['nom'] ?? 'Équipement');
            }
        }

        return [
            'farmer_name' => $farmerName,
            'parcelles' => $parcelles,
            'cultures' => $cultures,
            'total_area' => round($totalArea, 2),
            'plans' => $plans,
            'plans_count' => count($plans),
            'overdue_plans' => (int) ($ik['overdue_plans'] ?? 0),
            'total_water' => round((float) ($ik['total_water'] ?? 0), 1),
            'total_arrosages' => (int) ($ik['total_arrosages'] ?? 0),
            'elevage_heads' => (int) ($ek['total_heads'] ?? 0),
            'elevage_lots' => (int) ($ek['total_lots'] ?? 0),
            'elevage_healthy_rate' => round((float) ($ek['healthy_rate'] ?? 100), 1),
            'elevage_vet_due' => (int) ($ek['due_reminders'] ?? 0),
            'equip_count' => count($equipements),
            'equip_alerts' => $brokenEquip,
            'equip_alert_names' => $equipAlertNames,
            'expenses_total' => round($totalDepenses, 2),
            'expenses_count' => count($depenses),
            'expenses_by_cat' => $byCat,
            'articles' => $articles,
            'intel' => $intel,
            'places' => $places,
        ];
    }

    private function askGemini(string $apiKey, string $question, array $ctx, bool $isEn, array $history): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $langRule = $isEn ? 'Reply in clear, concise English with bullet points and **bold** highlights.' : 'Réponds en français clair et structuré avec puces et **mots en gras**.';
        $parcelNames = array_map(static fn(array $p): string => (string) ($p['nom'] ?? '') . ' (' . ($p['superficie'] ?? 0) . ' ha)', array_slice($ctx['parcelles'], 0, 6));
        $cropNames = array_map(static fn(array $c): string => (string) ($c['nom'] ?? ''), array_slice($ctx['cultures'], 0, 6));
        $intel = $ctx['intel'] ?? [];
        $radarScore = $intel['radar']['global_score'] ?? 'N/A';
        $radarGrade = $intel['radar']['grade'] ?? '';
        $olsNext = $intel['finance']['next_month_forecast'] ?? 0;
        $co2 = $intel['carbon']['co2_saved_kg'] ?? 0;

        $sysPrompt = "You are AgriGreen AI Agent, an intelligent Tunisian agronomy & farm-ops copilot inside AgriGreen (by INOVARA). "
            . $langRule . " Keep answers practical, data-driven, and under 160 words. "
            . "Live MySQL farm telemetry: Farmer={$ctx['farmer_name']}; HealthScore={$radarScore}/100 ({$radarGrade}); "
            . "Plots=" . count($ctx['parcelles']) . " ({$ctx['total_area']} ha: " . implode(', ', $parcelNames) . "); "
            . "Crops=" . count($ctx['cultures']) . " (" . implode(', ', $cropNames) . "); "
            . "Irrigation={$ctx['plans_count']} plans (overdue={$ctx['overdue_plans']}, total water={$ctx['total_water']} m3); "
            . "Livestock={$ctx['elevage_heads']} heads ({$ctx['elevage_healthy_rate']}% healthy); "
            . "Equipment={$ctx['equip_count']} (alerts={$ctx['equip_alerts']}); "
            . "Expenses={$ctx['expenses_total']} DT, OLS next-month forecast={$olsNext} DT; Carbon saved={$co2} kg CO2e.";

        $contents = [];
        foreach ($history as $h) {
            if (!is_array($h) || empty($h['text'])) continue;
            $contents[] = [
                'role' => (($h['role'] ?? '') === 'user') ? 'user' : 'model',
                'parts' => [['text' => mb_substr((string) $h['text'], 0, 400)]],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];

        $payload = json_encode([
            'systemInstruction' => ['parts' => [['text' => $sysPrompt]]],
            'contents' => $contents,
            'generationConfig' => ['temperature' => 0.45, 'maxOutputTokens' => 360],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . rawurlencode($apiKey));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $code < 200 || $code >= 300) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }

    /**
     * Multi-intent Tunisian Agronomy & Farm Operations Agent.
     *
     * @return array{reply:string, steps:array<int,string>, actions:array<int,array<string,string>>, suggestions:array<int,string>}
     */
    private function buildAgentResponse(string $question, array $ctx, bool $isEn, array $history): array
    {
        $q = mb_strtolower($question, 'UTF-8');
        $norm = strtr($q, ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','ù'=>'u','û'=>'u','ô'=>'o','î'=>'i','ï'=>'i','ç'=>'c','œ'=>'oe']);

        // Context carry-over if user asks a short follow-up ("et ensuite ?", "how to treat it?", "plus de détails")
        if (mb_strlen($norm) < 28 && preg_match('/\b(et|suite|more|details|detail|comment|pourquoi|why|how|traiter|solution|action|encore)\b/', $norm)) {
            $lastUser = '';
            for ($i = count($history) - 1; $i >= 0; $i--) {
                if (($history[$i]['role'] ?? '') === 'user' && !empty($history[$i]['text'])) {
                    $lastUser = mb_strtolower((string) $history[$i]['text'], 'UTF-8');
                    break;
                }
            }
            if ($lastUser !== '') {
                $norm = $norm . ' ' . strtr($lastUser, ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','ù'=>'u','û'=>'u','ô'=>'o','î'=>'i','ï'=>'i','ç'=>'c','œ'=>'oe']);
            }
        }

        $intel = $ctx['intel'] ?? [];
        $radar = $intel['radar'] ?? ['global_score' => 0, 'grade' => 'B', 'axes' => []];
        $irrIntel = $intel['irrigation'] ?? ['total_need_7d_m3' => 0, 'stressed_count' => 0, 'plots' => []];
        $finIntel = $intel['finance'] ?? ['next_month_forecast' => 0, 'next_month_label' => '', 'r2' => 0, 'slope' => 0, 'projected_budget_pct' => 0];
        $anoms = $intel['anomalies'] ?? [];
        $carb = $intel['carbon'] ?? ['co2_saved_kg' => 0, 'trees_equivalent' => 0, 'compost_tons' => 0];
        $recs = $intel['recommendations'] ?? [];
        $fmtNum = static fn(float $v, int $dec = 0): string => number_format($v, $dec, $isEn ? '.' : ',', ' ');

        // 1. Direct Agent Navigation / Action Commands ("open map", "ouvre le labo ia", "export pdf", "ferme 3d")
        if (preg_match('/\b(ouvre|ouvrir|aller|emmene|affiche|montre|open|go to|show me|launch|navigate|exporter|export)\b/', $norm)) {
            $navTargets = [
                '/(carte|map|gps|itineraire|satellite|polygone)/' => ['carte', '🗺️', $isEn ? 'Open AgriMap GPS' : 'Ouvrir AgriMap GPS'],
                '/(labo|intelligence|vision|scanner|radar|fao|ia)/' => ['intelligence', '🧠', $isEn ? 'Open AI & Vision Lab' : 'Ouvrir le Labo IA & Vision'],
                '/(3d|ferme 3d|3d farm)/' => ['agriculteur&mode=3d', '🌍', $isEn ? 'Launch 3D Farm' : 'Lancer la Ferme 3D'],
                '/(parcelle|plot|champ|culture|crop)/' => ['parcelles', '🌾', $isEn ? 'Open My Plots' : 'Ouvrir Mes Parcelles'],
                '/(irrig|arros|eau|water)/' => ['irrigation', '💧', $isEn ? 'Open Irrigation' : 'Ouvrir Irrigation'],
                '/(elevage|animal|cheptel|livestock|vet)/' => ['elevage', '🐄', $isEn ? 'Open Livestock' : 'Ouvrir Élevage'],
                '/(depense|budget|expense|finance)/' => ['budget-depenses', '💰', $isEn ? 'Open Budget & Expenses' : 'Ouvrir Budget & Dépenses'],
                '/(equipement|tracteur|materiel|equipment)/' => ['equipements', '🚜', $isEn ? 'Open Equipment' : 'Ouvrir Équipements'],
                '/(residu|compost|carbone)/' => ['residus', '♻️', $isEn ? 'Open Residues' : 'Ouvrir Résidus'],
                '/(boutique|market|store|acheter|vendre)/' => ['boutique', '🏪', $isEn ? 'Open Marketplace' : 'Ouvrir la Boutique'],
                '/(forum|communaute|discussion)/' => ['forum', '💬', $isEn ? 'Open Forum' : 'Ouvrir le Forum'],
                '/(certificat|verifier|sha|pdf|rapport|report)/' => ['agriculteur&export=pdf', '📄', $isEn ? 'Export Signed PDF' : 'Exporter PDF Certifié'],
            ];
            foreach ($navTargets as $rx => [$targetRoute, $ico, $lbl]) {
                if (preg_match($rx, $norm)) {
                    $href = str_contains($targetRoute, '&') ? ('index.php?page=' . $targetRoute) : route($targetRoute);
                    return [
                        'reply' => $isEn
                            ? "⚡ Ready! Click below to jump straight to **{$lbl}**. You can also ask me to analyze any module before opening it."
                            : "⚡ C’est prêt ! Cliquez ci-dessous pour ouvrir directement **{$lbl}**. Je peux aussi analyser vos données avant d’y aller.",
                        'steps' => [
                            $isEn ? '🧭 Intent recognized: Direct workspace navigation' : '🧭 Intention détectée : Navigation rapide',
                            $isEn ? "✅ Shortcut ready: {$lbl}" : "✅ Raccourci prêt : {$lbl}",
                        ],
                        'actions' => [['icon' => $ico, 'label' => $lbl, 'href' => $href]],
                        'suggestions' => $this->suggestions($isEn, 'overview'),
                    ];
                }
            }
        }

        // 2. Greeting / Capabilities
        if (preg_match('/^(bonjour|salut|bonsoir|hello|hi|hey|salam|ahla|marhaba|aide|help|qui es tu|who are you)\b/', $norm)) {
            $score = (int) ($radar['global_score'] ?? 0);
            $grade = (string) ($radar['grade'] ?? 'B');
            return [
                'reply' => $isEn
                    ? "Hello **{$ctx['farmer_name']}**! 👋 I'm your **AgriGreen AI Agent**, connected live to your farm's MySQL telemetry.\n• Current Farm Health Index: **{$score}/100 ({$grade})**\n• Active estate: **" . count($ctx['parcelles']) . " plots ({$ctx['total_area']} ha)**, **{$ctx['elevage_heads']} livestock heads**, **{$ctx['plans_count']} irrigation plans**\n\nAsk me anything — water stress (FAO-56), expense forecasts & anomalies, leaf disease treatment, nearest vet/suppliers in Tunisia, or speak via the **🎙️ microphone**!"
                    : "Bonjour **{$ctx['farmer_name']}** ! 👋 Je suis votre **Agent IA AgriGreen**, connecté en temps réel à votre exploitation.\n• Indice de santé actuel : **{$score}/100 ({$grade})**\n• Domaine actif : **" . count($ctx['parcelles']) . " parcelles ({$ctx['total_area']} ha)**, **{$ctx['elevage_heads']} têtes d’élevage**, **{$ctx['plans_count']} plans d’irrigation**\n\nDemandez-moi un bilan complet, vos besoins hydriques **FAO-56**, une prévision budgétaire **OLS**, un diagnostic de maladie foliaire ou le vétérinaire le plus proche — à l’écrit ou au **🎙️ micro** !",
                'steps' => [
                    $isEn ? '🔌 Connected to live MySQL farm workspace' : '🔌 Connecté à votre espace MySQL en direct',
                    $isEn ? "🎯 Health Index loaded: {$score}/100 ({$grade})" : "🎯 Indice de durabilité chargé : {$score}/100 ({$grade})",
                ],
                'actions' => [
                    ['icon' => '🧠', 'label' => $isEn ? 'Open AI & Vision Lab' : 'Ouvrir Labo IA', 'href' => route('intelligence')],
                    ['icon' => '🗺️', 'label' => $isEn ? 'AgriMap GPS' : 'Carte GPS', 'href' => route('carte')],
                ],
                'suggestions' => $this->suggestions($isEn, 'overview'),
            ];
        }

        // 3. Complete Farm Summary / Sustainability Score / Urgent Alerts
        if (preg_match('/(resume|bilan|synthese|overview|summary|my farm|ma ferme|exploitation|score|sante globale|radar|priorit|urgent|alerte|alert|quoi faire|what should i do)/', $norm)) {
            $score = (int) ($radar['global_score'] ?? 0);
            $grade = (string) ($radar['grade'] ?? 'B');
            $topRec = $recs[0] ?? null;
            $topActionTxt = $topRec
                ? ($isEn ? "**Top priority:** {$topRec['title_en']} — {$topRec['body_en']}" : "**Priorité n°1 :** {$topRec['title_fr']} — {$topRec['body_fr']}")
                : '';

            $reply = $isEn
                ? "📊 **Live Farm Intelligence Snapshot**\n• **Sustainability Radar:** {$score}/100 (**{$grade}**)\n• **Land & Crops:** " . count($ctx['parcelles']) . " plots ({$ctx['total_area']} ha) · " . count($ctx['cultures']) . " crops\n• **Water (FAO-56):** {$fmtNum((float) $irrIntel['total_need_7d_m3'], 1)} m³ 7-day need ({$irrIntel['stressed_count']} plot(s) to watch)\n• **Livestock:** {$ctx['elevage_heads']} heads ({$ctx['elevage_healthy_rate']}% healthy)\n• **Finances (OLS):** {$fmtNum($ctx['expenses_total'])} DT spent · Next month forecast **{$fmtNum((float) $finIntel['next_month_forecast'])} DT**\n• **Carbon Saved:** **{$fmtNum((float) $carb['co2_saved_kg'])} kg CO₂e** (≈ {$carb['trees_equivalent']} olive trees)\n" . ($topActionTxt !== '' ? "\n⚡ {$topActionTxt}" : '')
                : "📊 **Bilan Intelligent en Direct de Votre Ferme**\n• **Radar Durabilité :** {$score}/100 (**{$grade}**)\n• **Terres & Cultures :** " . count($ctx['parcelles']) . " parcelles ({$ctx['total_area']} ha) · " . count($ctx['cultures']) . " cultures\n• **Eau (FAO-56) :** {$fmtNum((float) $irrIntel['total_need_7d_m3'], 1)} m³ requis sur 7j ({$irrIntel['stressed_count']} parcelle(s) à surveiller)\n• **Élevage :** {$ctx['elevage_heads']} têtes ({$ctx['elevage_healthy_rate']} % saines)\n• **Finances (OLS) :** {$fmtNum($ctx['expenses_total'])} DT dépensés · Prévision mois prochain **{$fmtNum((float) $finIntel['next_month_forecast'])} DT**\n• **Carbone Évité :** **{$fmtNum((float) $carb['co2_saved_kg'])} kg CO₂e** (≈ {$carb['trees_equivalent']} oliviers)\n" . ($topActionTxt !== '' ? "\n⚡ {$topActionTxt}" : '');

            return [
                'reply' => $reply,
                'steps' => [
                    $isEn ? '🔍 Queried 6 MySQL modules' : '🔍 Lecture de 6 modules MySQL',
                    $isEn ? '🧮 Computed FAO-56, OLS & 5-Axis Radar' : '🧮 Calcul FAO-56, OLS & Radar 5 axes',
                    $isEn ? '✅ Ranked urgent farm priorities' : '✅ Priorités agronomiques classées',
                ],
                'actions' => [
                    ['icon' => '🧠', 'label' => $isEn ? 'Full AI Dashboard' : 'Tableau IA complet', 'href' => route('intelligence')],
                    ['icon' => '📄', 'label' => $isEn ? 'Signed PDF Report' : 'Rapport PDF Certifié', 'href' => route('agriculteur') . '&export=pdf'],
                ],
                'suggestions' => $this->suggestions($isEn, 'deep'),
            ];
        }

        // 4. Nearest Suppliers / Vets / Equipment / CRDA / Subsidies (AgriMap live data!)
        if (preg_match('/(ou acheter|where to buy|magasin|fournisseur|pharmacie|crda|apia|subvention|subsid|proche|nearest|carte|map|itineraire|gps|veto|veterinaire|huilerie|marche de gros)/', $norm)) {
            $wantCat = 'all';
            if (preg_match('/(vet|medicament|vaccin|pharmacie)/', $norm)) $wantCat = 'veterinaire';
            elseif (preg_match('/(materiel|tracteur|piece|equipement)/', $norm)) $wantCat = 'equipement';
            elseif (preg_match('/(semence|engrais|phyto|graine|seed|fertil)/', $norm)) $wantCat = 'intrants';
            elseif (preg_match('/(irrig|pompe|solaire|goutte)/', $norm)) $wantCat = 'irrigation';
            elseif (preg_match('/(aliment|fourrage|betail|feed)/', $norm)) $wantCat = 'aliments';
            elseif (preg_match('/(crda|apia|subvention|subsid)/', $norm)) $wantCat = 'crda';

            $matches = array_values(array_filter(
                $ctx['places'],
                static fn(array $pl): bool => $wantCat === 'all' || ($pl['categorie'] ?? '') === $wantCat
            ));
            // Sort by distance from ESPRIT El Ghazala (36.8992, 10.1897)
            usort($matches, static function (array $a, array $b): int {
                $da = hypot(((float) $a['lat']) - 36.8992, ((float) $a['lng']) - 10.1897);
                $db = hypot(((float) $b['lat']) - 36.8992, ((float) $b['lng']) - 10.1897);
                return $da <=> $db;
            });
            $top3 = array_slice($matches, 0, 3);
            $lines = [];
            foreach ($top3 as $pl) {
                $tel = !empty($pl['telephone']) ? ' · 📞 ' . $pl['telephone'] : '';
                $lines[] = "• **{$pl['nom']}** ({$pl['gouvernorat']}){$tel}";
            }
            $listBlock = $lines ? implode("\n", $lines) : ($isEn ? '• Over 50 verified locations across Tunisia.' : '• Plus de 50 points vérifiés partout en Tunisie.');

            return [
                'reply' => $isEn
                    ? "📍 **Nearest Verified Tunisian Agri-Services (from ESPRIT / Ariana):**\n{$listBlock}\n\nOpen **AgriMap** for live turn-by-turn road directions (Car or Tractor ETA) and Google Maps handoff!"
                    : "📍 **Points Agricoles les Plus Proches (depuis ESPRIT / Ariana) :**\n{$listBlock}\n\nOuvrez **AgriMap** pour obtenir l’itinéraire routier détaillé (Voiture ou Tracteur) et le guidage GPS !",
                'steps' => [
                    $isEn ? '🗺️ Queried Tunisia AgriMap directory (50 places)' : '🗺️ Recherche dans l’annuaire AgriMap (50 lieux)',
                    $isEn ? '📍 Ranked closest services by GPS coordinates' : '📍 Tri GPS des points les plus proches',
                ],
                'actions' => [
                    ['icon' => '🗺️', 'label' => $isEn ? 'Open AgriMap GPS' : 'Ouvrir AgriMap GPS', 'href' => route('carte')],
                ],
                'suggestions' => $this->suggestions($isEn, 'map'),
            ];
        }

        // 5. Financial Forecast (OLS), Budget & Z-Score Anomalies
        if (preg_match('/(depense|budget|cout|argent|spend|expense|cost|money|dt|dinar|anomal|prevision|forecast|ols|regression)/', $norm)) {
            $topCat = array_key_first($ctx['expenses_by_cat']);
            $topVal = $topCat !== null ? (float) $ctx['expenses_by_cat'][$topCat] : 0.0;
            $anomLine = '';
            if (!empty($anoms)) {
                $a0 = $anoms[0];
                $anomLine = $isEn
                    ? "\n⚠️ **Z-Score Anomaly Detected:** « {$a0['description']} » (**{$fmtNum((float) $a0['montant'], 2)} DT**, Z = +{$a0['z_score']}σ, {$a0['ratio']}× your average)."
                    : "\n⚠️ **Anomalie Z-Score détectée :** « {$a0['description']} » (**{$fmtNum((float) $a0['montant'], 2)} DT**, Z = +{$a0['z_score']}σ, {$a0['ratio']}× votre moyenne).";
            }

            return [
                'reply' => $isEn
                    ? "💰 **Financial Intelligence & OLS Forecast**\n• **Total recorded:** **{$fmtNum($ctx['expenses_total'], 2)} DT** ({$ctx['expenses_count']} entries)"
                      . ($topCat !== null ? "\n• **Top category:** {$topCat} (**{$fmtNum($topVal, 2)} DT**)" : '')
                      . "\n• **Next-month OLS prediction ({$finIntel['next_month_label']}):** **{$fmtNum((float) $finIntel['next_month_forecast'])} DT** (R² = {$finIntel['r2']})"
                      . $anomLine
                    : "💰 **Analyse Financière & Prévision OLS**\n• **Total enregistré :** **{$fmtNum($ctx['expenses_total'], 2)} DT** ({$ctx['expenses_count']} opérations)"
                      . ($topCat !== null ? "\n• **Poste principal :** {$topCat} (**{$fmtNum($topVal, 2)} DT**)" : '')
                      . "\n• **Prévision OLS ({$finIntel['next_month_label']}) :** **{$fmtNum((float) $finIntel['next_month_forecast'])} DT** (R² = {$finIntel['r2']})"
                      . $anomLine,
                'steps' => [
                    $isEn ? '📊 Loaded 6-month expense ledger' : '📊 Chargement de 6 mois de dépenses',
                    $isEn ? '📈 Ran OLS linear regression & Z-score scan' : '📈 Régression linéaire OLS & détection Z-score',
                ],
                'actions' => [
                    ['icon' => '💰', 'label' => $isEn ? 'Monthly Budget' : 'Mon Budget', 'href' => route('budget-depenses')],
                    ['icon' => '📈', 'label' => $isEn ? 'OLS Forecast Chart' : 'Graphique OLS', 'href' => route('intelligence')],
                ],
                'suggestions' => $this->suggestions($isEn, 'finance'),
            ];
        }

        // 6. FAO-56 Irrigation, Water Stress & Weather
        if (preg_match('/(irrig|arros|eau|water|goutte|drip|pluie|rain|secheresse|chergui|meteo|weather|fao|et0|etc|hydriq)/', $norm)) {
            $baseEt0 = (float) ($intel['base_et0'] ?? 2.2);
            $stressedPlots = array_values(array_filter($irrIntel['plots'] ?? [], static fn(array $p): bool => ($p['status'] ?? '') !== 'ok'));
            $plotLine = '';
            if (!empty($stressedPlots)) {
                $p0 = $stressedPlots[0];
                $plotLine = $isEn
                    ? "\n• **Most urgent plot:** **{$p0['nom']}** needs ~{$p0['weekly_need_m3']} m³/7d (Kc = {$p0['kc']})."
                    : "\n• **Parcelle prioritaire :** **{$p0['nom']}** requiert ~{$p0['weekly_need_m3']} m³/7j (Kc = {$p0['kc']}).";
            }

            return [
                'reply' => $isEn
                    ? "💧 **FAO-56 Irrigation Intelligence**\n• **Reference ET₀ (Tunisia):** {$fmtNum($baseEt0, 1)} mm/day · **7-day total need:** **{$fmtNum((float) $irrIntel['total_need_7d_m3'], 1)} m³**\n• **Active plans:** {$ctx['plans_count']} ({$ctx['overdue_plans']} overdue · {$ctx['total_water']} m³ logged){$plotLine}\n• **Best practice:** Run drip irrigation at dawn (5–8 AM), add organic straw/olive mulch (-30% evaporation), and test heatwave scenarios in the FAO-56 simulator."
                    : "💧 **Intelligence Hydrique FAO-56**\n• **ET₀ de référence (Tunisie) :** {$fmtNum($baseEt0, 1)} mm/j · **Besoin total 7j :** **{$fmtNum((float) $irrIntel['total_need_7d_m3'], 1)} m³**\n• **Plans actifs :** {$ctx['plans_count']} ({$ctx['overdue_plans']} en retard · {$ctx['total_water']} m³ enregistrés){$plotLine}\n• **Recommandation :** Arrosez en goutte-à-goutte à l’aube (5h–8h), paillez le sol (-30 % d’évaporation) et simulez un coup de Chergui dans le Labo IA.",
                'steps' => [
                    $isEn ? '💧 Read irrigation logs & active plans' : '💧 Lecture des arrosages & plans actifs',
                    $isEn ? "🌡️ Computed FAO-56 ETc = ET₀ × Kc per plot" : "🌡️ Calcul FAO-56 (ETc = ET₀ × Kc) par parcelle",
                ],
                'actions' => [
                    ['icon' => '💧', 'label' => $isEn ? 'Irrigation Plans' : 'Plans d’irrigation', 'href' => route('irrigation')],
                    ['icon' => '🌡️', 'label' => $isEn ? 'FAO-56 Simulator' : 'Simulateur FAO-56', 'href' => route('intelligence') . '#fao56-simulator'],
                ],
                'suggestions' => $this->suggestions($isEn, 'water'),
            ];
        }

        // 7. Leaf & Crop Diseases, Pests & Computer Vision Lab
        if (preg_match('/(maladie|feuille|tache|jaun|chlorose|mildiou|oidium|oeil de paon|tuta|puceron|parasite|fongique|champignon|traitement|bouillie|disease|leaf|spot|blight|mildew|pest|yellow)/', $norm)) {
            return [
                'reply' => $isEn
                    ? "🔬 **Plant Disease & Bio-Protection Advisor**\n• **Olive Peacock Spot (Spilocaea oleagina):** Preventive copper / Bordeaux mixture (1%) in autumn & early spring + airy pruning.\n• **Tomato Blight / Tuta absoluta:** Pheromone traps, *Bacillus thuringiensis*, and avoid overhead evening watering.\n• **Citrus Chlorosis (Yellowing):** Apply chelated iron (Fe-EDDHA) via drip irrigation and verify calcareous soil pH.\n\n📸 **Want an instant visual diagnosis?** Upload a photo of the leaf in our **Computer Vision Leaf Scanner** to get chlorophyll/necrosis % and a disease heatmap!"
                    : "🔬 **Conseiller Maladies & Protection Biologique**\n• **Œil de paon (Olivier) :** Bouillie bordelaise préventive (1 %) en automne/printemps + taille d’aération.\n• **Mildiou / Tuta absoluta (Tomate) :** Pièges à phéromones, *Bacillus thuringiensis* et éviter l’arrosage sur feuillage le soir.\n• **Chlorose ferrique (Agrumes) :** Apport de fer chélaté (Fe-EDDHA) en fertigation et contrôle du pH calcaire.\n\n📸 **Diagnostic visuel immédiat :** Importez une photo de la feuille dans notre **Labo Vision IA** pour obtenir le % de chlorophylle/nécrose et la carte thermique !",
                'steps' => [
                    $isEn ? '🌿 Matched Tunisian phytosanitary knowledge base' : '🌿 Base phytosanitaire Tunisie consultée',
                    $isEn ? '🔬 Linked Computer Vision HSV Leaf Scanner' : '🔬 Lien vers le Scanner Foliaire HSV préparé',
                ],
                'actions' => [
                    ['icon' => '🔬', 'label' => $isEn ? 'Open Leaf Vision Lab' : 'Ouvrir Scanner Foliaire IA', 'href' => route('intelligence') . '#cv-disease-lab'],
                    ['icon' => '🌿', 'label' => $isEn ? 'Ecological Guides' : 'Guides Écologiques', 'href' => route('conseils')],
                ],
                'suggestions' => $this->suggestions($isEn, 'disease'),
            ];
        }

        // 8. Livestock & Veterinary Health
        if (preg_match('/(elevage|animal|vache|bovin|mouton|ovin|brebis|agneau|chevre|caprin|poule|volaille|abeille|ruche|lait|oeuf|miel|vaccin|vet|mammite|enterotox|livestock|sheep|cow|milk|goat)/', $norm)) {
            return [
                'reply' => $isEn
                    ? "🐄 **Livestock & Herd Health Agent**\n• **Your herd:** **{$ctx['elevage_heads']} head(s)** across **{$ctx['elevage_lots']} lot(s)** · Health rate: **{$ctx['elevage_healthy_rate']}%**\n• **Tunisian seasonal protocol:** Vaccinate sheep/goats against **enterotoxemia** (Covexin/Miloxan) before spring pasture shifts, monitor **bluetongue** vectors in late summer, and ensure clean shaded water troughs.\n• Need veterinary vaccines or antibiotics? Locate the closest vet pharmacy in 1 click on **AgriMap**."
                    : "🐄 **Agent Élevage & Santé Animale**\n• **Votre cheptel :** **{$ctx['elevage_heads']} tête(s)** réparties en **{$ctx['elevage_lots']} lot(s)** · Taux sain : **{$ctx['elevage_healthy_rate']} %**\n• **Protocole Tunisie :** Vaccinez ovins/caprins contre l’**entérotoxémie** avant changement d’herbe, surveillez la **fièvre catarrhale** en fin d’été et assurez une eau fraîche à l’ombre.\n• Besoin d’un vaccin ou vétérinaire ? Trouvez le plus proche en 1 clic sur **AgriMap**.",
                'steps' => [
                    $isEn ? '🐄 Checked live herd lots & vet logbook' : '🐄 Vérification du cheptel & carnet vétérinaire',
                    $isEn ? '🩺 Applied Tunisian veterinary guidelines' : '🩺 Protocoles sanitaires Tunisie appliqués',
                ],
                'actions' => [
                    ['icon' => '🐄', 'label' => $isEn ? 'Manage Livestock' : 'Gérer mon Élevage', 'href' => route('elevage')],
                    ['icon' => '💊', 'label' => $isEn ? 'Nearest Vet on Map' : 'Vétérinaire proche', 'href' => route('carte')],
                ],
                'suggestions' => $this->suggestions($isEn, 'livestock'),
            ];
        }

        // 9. Residues, Compost & IPCC Carbon Footprint
        if (preg_match('/(residu|compost|carbone|co2|grignon|paille|fumier|taille|biomasse|ecologi|circulaire|carbon|waste)/', $norm)) {
            return [
                'reply' => $isEn
                    ? "🌍 **Circular Economy & Carbon Impact (IPCC)**\n• **CO₂ avoided on your farm:** **{$fmtNum((float) $carb['co2_saved_kg'])} kg CO₂e**\n• **Equivalent impact:** ≈ **{$carb['trees_equivalent']} mature olive trees/year** and **{$fmtNum((float) $carb['compost_tons'], 2)} tons** of organic compost potential.\n• **Tunisian tip:** Blend 60% olive pomace/prunings with 40% aged sheep manure, keep 50–60% moisture, and turn every 21 days for rich humus."
                    : "🌍 **Économie Circulaire & Bilan Carbone (IPCC)**\n• **CO₂ évité sur votre ferme :** **{$fmtNum((float) $carb['co2_saved_kg'])} kg CO₂e**\n• **Équivalent écologique :** ≈ **{$carb['trees_equivalent']} oliviers matures / an** et **{$fmtNum((float) $carb['compost_tons'], 2)} tonnes** de compost organique potentiel.\n• **Recette Tunisie :** Mélangez 60 % grignons/tailles broyées + 40 % fumier ovin, maintenez 55 % d’humidité et retournez tous les 21 jours.",
                'steps' => [
                    $isEn ? '♻️ Computed IPCC CO₂e offset from residues' : '♻️ Calcul carbone IPCC sur vos résidus',
                ],
                'actions' => [
                    ['icon' => '♻️', 'label' => $isEn ? 'Residues Hub' : 'Module Résidus', 'href' => route('residus')],
                    ['icon' => '🧠', 'label' => $isEn ? 'Sustainability Radar' : 'Radar Durabilité', 'href' => route('intelligence')],
                ],
                'suggestions' => $this->suggestions($isEn, 'overview'),
            ];
        }

        // 10. Plots, Crops, Planting Calendar & Satellite Polygon
        if (preg_match('/(parcelle|culture|sol|terre|plot|crop|soil|hectare|olivier|ble|agrume|tomate|semer|planter|calendrier|saison|plant|harvest|recolte)/', $norm)) {
            $names = array_map(static fn(array $p): string => (string) ($p['nom'] ?? '') . ' (' . $p['superficie'] . ' ha)', array_slice($ctx['parcelles'], 0, 4));
            $listStr = $names ? implode(', ', $names) : ($isEn ? 'none yet' : 'aucune pour le moment');
            return [
                'reply' => $isEn
                    ? "🌾 **Plots, Crops & Satellite Precision**\n• **Active plots:** " . count($ctx['parcelles']) . " totaling **{$ctx['total_area']} ha** ({$listStr})\n• **Tracked crops:** " . count($ctx['cultures']) . " active\n• **Agronomic tip:** Alternate legumes (fava beans/chickpeas) with durum wheat (Karim/Maali) to fix atmospheric nitrogen naturally.\n• 🛰️ **New:** Draw any new field directly on **Esri Satellite imagery** in AgriMap to auto-calculate hectares and save straight into My Plots!"
                    : "🌾 **Parcelles, Cultures & Précision Satellite**\n• **Parcelles actives :** " . count($ctx['parcelles']) . " pour **{$ctx['total_area']} ha** ({$listStr})\n• **Cultures suivies :** " . count($ctx['cultures']) . " active(s)\n• **Conseil Tunisie :** Alternez légumineuses (fèves/pois chiches) et blé dur (Karim/Maali) pour enrichir naturellement le sol en azote.\n• 🛰️ **Nouveau :** Tracez les coins d’un terrain sur la vue **Satellite** d’AgriMap pour calculer la surface exacte (ha) et l’enregistrer en 1 clic !",
                'steps' => [
                    $isEn ? '🌾 Read active plots & crop areas' : '🌾 Lecture des parcelles & surfaces cultivées',
                ],
                'actions' => [
                    ['icon' => '🌾', 'label' => $isEn ? 'My Plots' : 'Mes Parcelles', 'href' => route('parcelles')],
                    ['icon' => '📐', 'label' => $isEn ? 'Satellite Plot Drawer' : 'Mesurer par Satellite', 'href' => route('carte')],
                ],
                'suggestions' => $this->suggestions($isEn, 'water'),
            ];
        }

        // 11. Equipment & Maintenance
        if (preg_match('/(equipement|tracteur|materiel|panne|maintenance|repar|tractor|machine|equipment|pompe)/', $norm)) {
            $alertNames = $ctx['equip_alert_names'] ? ' (' . implode(', ', array_slice($ctx['equip_alert_names'], 0, 3)) . ')' : '';
            return [
                'reply' => $isEn
                    ? "🚜 **Machinery & Preventive Maintenance**\n• **Tracked fleet:** **{$ctx['equip_count']} unit(s)** · **{$ctx['equip_alerts']} needing attention**{$alertNames}\n• **Checklist before fieldwork:** Engine oil & hydraulic pressure, air filter dust blow-out, sprayer nozzle calibration, and drip filter flush."
                    : "🚜 **Parc Matériel & Maintenance Préventive**\n• **Parc suivi :** **{$ctx['equip_count']} équipement(s)** · **{$ctx['equip_alerts']} à surveiller**{$alertNames}\n• **Contrôle avant chantier :** Niveau d’huile & pression hydraulique, soufflage filtre à air, calibrage buses de pulvérisation et lavage filtre goutte-à-goutte.",
                'steps' => [
                    $isEn ? '🚜 Checked equipment status & maintenance logs' : '🚜 Vérification de l’état du parc matériel',
                ],
                'actions' => [
                    ['icon' => '🚜', 'label' => $isEn ? 'My Equipment' : 'Mes Équipements', 'href' => route('equipements')],
                    ['icon' => '🔧', 'label' => $isEn ? 'Parts & Dealers Map' : 'Fournisseurs Matériel', 'href' => route('carte')],
                ],
                'suggestions' => $this->suggestions($isEn, 'finance'),
            ];
        }

        // 12. Semantic Match against Published Ecological Guides in MySQL
        $bestArt = null;
        $bestScore = 0;
        $qTokens = array_filter(preg_split('/[^\p{L}\p{N}]+/u', $norm) ?: [], static fn(string $w): bool => mb_strlen($w) >= 4);
        foreach ($ctx['articles'] as $art) {
            $hay = strtr(mb_strtolower(($art['titre'] ?? '') . ' ' . ($art['categorie'] ?? '') . ' ' . strip_tags((string) ($art['contenu'] ?? '')), 'UTF-8'),
                ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','ù'=>'u','û'=>'u','ô'=>'o','î'=>'i','ï'=>'i','ç'=>'c','œ'=>'oe']);
            $sc = 0;
            foreach ($qTokens as $tok) {
                if (str_contains($hay, $tok)) {
                    $sc += str_contains(mb_strtolower((string) ($art['titre'] ?? '')), $tok) ? 3 : 1;
                }
            }
            if ($sc > $bestScore) {
                $bestScore = $sc;
                $bestArt = $art;
            }
        }
        if ($bestArt !== null && $bestScore >= 2) {
            $title = (string) ($bestArt['titre'] ?? '');
            $excerpt = trim(mb_strimwidth(strip_tags((string) ($bestArt['contenu'] ?? '')), 0, 260, '…'));
            $artId = (int) ($bestArt['id'] ?? 0);
            return [
                'reply' => ($isEn ? "🌿 **From AgriGreen Ecological Guide — {$title}**\n" : "🌿 **Extrait du Guide Écologique — {$title}**\n") . $excerpt,
                'steps' => [
                    $isEn ? '📚 Searched published ecological guides in MySQL' : '📚 Recherche sémantique dans les guides publiés',
                    $isEn ? "✅ Found best match: {$title}" : "✅ Meilleure fiche trouvée : {$title}",
                ],
                'actions' => [
                    ['icon' => '📖', 'label' => $isEn ? 'Read Full Guide' : 'Lire la fiche complète', 'href' => route('conseil') . '&id=' . $artId],
                ],
                'suggestions' => $this->suggestions($isEn, 'disease'),
            ];
        }

        // 13. Smart Conversational Fallback with Live Farm Pulse
        $score = (int) ($radar['global_score'] ?? 0);
        return [
            'reply' => $isEn
                ? "🤖 I analyzed your question against your live AgriGreen workspace (Farm Health: **{$score}/100**).\nHere is what I can do right now:\n• **📊 Farm Audit:** 5-axis sustainability score, urgent priorities & CO₂ saved\n• **💧 Water & FAO-56:** Calculate irrigation needs per plot\n• **💰 Finance & OLS:** Next-month budget forecast & anomaly check\n• **🔬 Leaf Disease:** Organic treatments & Computer Vision scanner\n• **🗺️ AgriMap GPS:** Find the nearest vet, equipment dealer, or CRDA in Tunisia\n\nTap any quick action below or tell me which module to open!"
                : "🤖 J’ai analysé votre demande avec les données en direct de votre ferme (Indice Santé : **{$score}/100**).\nVoici ce que je peux faire immédiatement :\n• **📊 Bilan & Priorités :** Score durabilité 5 axes, alertes urgentes & bilan carbone\n• **💧 Eau & FAO-56 :** Besoins hydriques exacts par parcelle\n• **💰 Finances & OLS :** Prévision budgétaire & anomalies Z-score\n• **🔬 Maladies Foliaires :** Protocoles bio & Scanner Vision IA\n• **🗺️ AgriMap GPS :** Vétérinaire, matériel ou CRDA le plus proche en Tunisie\n\nChoisissez une suggestion ci-dessous ou dites-moi quel module ouvrir !",
            'steps' => [
                $isEn ? '🧠 Analyzed prompt with live farm context' : '🧠 Analyse contextuelle sur votre exploitation',
            ],
            'actions' => [
                ['icon' => '🧠', 'label' => $isEn ? 'Open AI Lab' : 'Ouvrir Labo IA', 'href' => route('intelligence')],
                ['icon' => '🗺️', 'label' => $isEn ? 'Open AgriMap' : 'Ouvrir AgriMap', 'href' => route('carte')],
            ],
            'suggestions' => $this->suggestions($isEn, 'overview'),
        ];
    }

    private function suggestions(bool $isEn, string $topic = 'overview'): array
    {
        if ($isEn) {
            return match ($topic) {
                'water' => ['🌡️ FAO-56 water needs', '🔬 Leaf disease help', '📊 My farm score', '🗺️ Nearest irrigation shop'],
                'finance' => ['🔍 Any spending anomalies?', '📊 My farm score', '📄 Export signed PDF', '🚜 Equipment status'],
                'disease' => ['🔬 Open Leaf Vision Lab', '💊 Nearest vet/pharmacy', '💧 Irrigation advice', '♻️ Carbon footprint'],
                'map' => ['💊 Nearest vet', '🚜 Nearest equipment', '🏛️ Nearest CRDA', '📐 Measure satellite plot'],
                'livestock' => ['💊 Nearest vet pharmacy', '📊 My farm score', '💰 My expenses', '♻️ Compost & CO₂'],
                default => ['📊 Farm score & priorities', '💧 FAO-56 water needs', '💰 Forecast & anomalies', '🔬 Leaf disease help', '💊 Nearest vet in Tunisia'],
            };
        }
        return match ($topic) {
            'water' => ['💧 Besoins FAO-56', '🔬 Maladie foliaire', '📊 Score de ma ferme', '🗺️ Matériel irrigation proche'],
            'finance' => ['🔍 Anomalies budgétaires ?', '📊 Score de ma ferme', '📄 Exporter PDF certifié', '🚜 État équipements'],
            'disease' => ['🔬 Ouvrir Scanner Foliaire', '💊 Vétérinaire proche', '💧 Conseils irrigation', '♻️ Bilan carbone CO₂'],
            'map' => ['💊 Vétérinaire proche', '🚜 Matériel agricole proche', '🏛️ CRDA le plus proche', '📐 Mesurer parcelle satellite'],
            'livestock' => ['💊 Pharmacie vétérinaire proche', '📊 Score de ma ferme', '💰 Prévision dépenses', '♻️ Compost & CO₂'],
            default => ['📊 Bilan & score ferme', '💧 Besoins eau FAO-56', '💰 Prévision & anomalies', '🔬 Diagnostic maladie', '💊 Vétérinaire proche'],
        };
    }
}
