<?php
declare(strict_types=1);

/**
 * Hybrid AI Agronomist endpoint (`page=ai-assistant`):
 * - Injects the authenticated farmer's live MySQL farm context (plots, crops, irrigation,
 *   livestock, equipment, expenses, and published eco guides).
 * - Calls Google Gemini API when GEMINI_API_KEY (env or app/config.ai.local.php) is set.
 * - Automatically falls back to a smart bilingual (FR/EN) Tunisian agronomy & live-data
 *   assistant when offline or when no API key is configured.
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
            echo json_encode(['error' => 'Posez une question à votre assistant agricole.']);
            return;
        }

        $isEn = (function_exists('currentLang') && currentLang() === 'en') || (($_POST['lang'] ?? '') === 'en');

        try {
            $ctx = $this->gatherFarmContext($userId, (string) ($account['name'] ?? 'Agriculteur'));
            $apiKey = $this->resolveGeminiKey();
            $mode = 'local';
            $reply = '';

            if ($apiKey !== '') {
                $geminiReply = $this->askGemini($apiKey, $question, $ctx, $isEn);
                if ($geminiReply !== null && trim($geminiReply) !== '') {
                    $reply = trim($geminiReply);
                    $mode = 'gemini';
                }
            }

            if ($reply === '') {
                $reply = $this->buildLocalAnswer($question, $ctx, $isEn);
                $mode = 'local';
            }

            echo json_encode([
                'reply' => $reply,
                'mode' => $mode,
                'suggestions' => $this->suggestions($isEn),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (Throwable $error) {
            error_log('AiAssistant error: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['error' => $isEn ? 'AI Assistant is temporarily unavailable.' : 'L’assistant IA est temporairement indisponible.']);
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
        $farm = new ParcelleModel($db);
        $parcelles = $farm->list('parcelles', $userId, false);
        $cultures = $farm->list('cultures', $userId, false);
        $team = new TeamModuleModel($db);
        $plans = $team->rows('irrigation', $userId);
        $depenses = $team->rows('depenses', $userId);
        $equipements = $team->rows('equipements', $userId);
        $ik = (new IrrigationModel($db))->kpis($userId);
        $ek = (new ElevageModel($db))->kpis($userId);
        $articles = array_slice((new ArticleModel($db))->all(true), 0, 12);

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
        foreach ($equipements as $eq) {
            if (($eq['etat'] ?? 'Opérationnel') !== 'Opérationnel') {
                $brokenEquip++;
            }
        }

        return [
            'farmer_name' => $farmerName,
            'parcelles' => $parcelles,
            'cultures' => $cultures,
            'total_area' => round($totalArea, 2),
            'plans_count' => count($plans),
            'overdue_plans' => (int) ($ik['overdue_plans'] ?? 0),
            'total_water' => round((float) ($ik['total_water'] ?? 0), 1),
            'total_arrosages' => (int) ($ik['total_arrosages'] ?? 0),
            'elevage_heads' => (int) ($ek['total_heads'] ?? 0),
            'elevage_lots' => (int) ($ek['total_lots'] ?? 0),
            'elevage_healthy_rate' => round((float) ($ek['healthy_rate'] ?? 100), 1),
            'equip_count' => count($equipements),
            'equip_alerts' => $brokenEquip,
            'expenses_total' => round($totalDepenses, 2),
            'expenses_count' => count($depenses),
            'expenses_by_cat' => $byCat,
            'articles' => $articles,
        ];
    }

    private function askGemini(string $apiKey, string $question, array $ctx, bool $isEn): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $langRule = $isEn ? 'Reply in clear, concise English.' : 'Réponds en français clair et concis.';
        $parcelNames = array_map(static fn(array $p): string => (string) ($p['nom'] ?? '') . ' (' . ($p['superficie'] ?? 0) . ' ha)', array_slice($ctx['parcelles'], 0, 6));
        $cropNames = array_map(static fn(array $c): string => (string) ($c['nom'] ?? $c['type'] ?? ''), array_slice($ctx['cultures'], 0, 6));

        $sysPrompt = "You are AgriGreen AI, a practical Tunisian agronomy and farm-management assistant inside the AgriGreen platform (by INOVARA). "
            . $langRule . " Keep answers under 140 words, practical, and friendly. "
            . "Farmer live farm context: Name={$ctx['farmer_name']}; Plots=" . count($ctx['parcelles']) . " ({$ctx['total_area']} ha: " . implode(', ', $parcelNames) . "); "
            . "Crops=" . count($ctx['cultures']) . " (" . implode(', ', $cropNames) . "); "
            . "Irrigation plans={$ctx['plans_count']} (overdue={$ctx['overdue_plans']}, total water={$ctx['total_water']} m3); "
            . "Livestock={$ctx['elevage_heads']} heads across {$ctx['elevage_lots']} lots ({$ctx['elevage_healthy_rate']}% healthy); "
            . "Equipment={$ctx['equip_count']} (alerts={$ctx['equip_alerts']}); "
            . "Expenses={$ctx['expenses_total']} DT across {$ctx['expenses_count']} entries.";

        $payload = json_encode([
            'systemInstruction' => ['parts' => [['text' => $sysPrompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $question]]]],
            'generationConfig' => ['temperature' => 0.5, 'maxOutputTokens' => 320],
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

    private function buildLocalAnswer(string $question, array $ctx, bool $isEn): string
    {
        $q = mb_strtolower($question, 'UTF-8');
        $norm = strtr($q, ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','ù'=>'u','û'=>'u','ô'=>'o','î'=>'i','ï'=>'i','ç'=>'c','œ'=>'oe']);

        // 1. Greeting
        if (preg_match('/^(bonjour|salut|bonsoir|hello|hi|hey|salam)\b/', $norm)) {
            return $isEn
                ? "Hello {$ctx['farmer_name']}! I'm your AgriGreen AI Agronomist. Ask me about your farm stats, irrigation, olive/crop care, livestock health, expenses, or how to use any module."
                : "Bonjour {$ctx['farmer_name']} ! Je suis votre assistant agronome AgriGreen. Posez-moi vos questions sur votre exploitation, l’irrigation, vos cultures, votre élevage, vos dépenses ou nos modules.";
        }

        // 2. Farm overview / summary
        if (preg_match('/(resume|bilan|synthese|overview|summary|my farm|ma ferme|exploitation|stat)/', $norm)) {
            return $isEn
                ? "📊 Your live farm snapshot:\n• Plots: " . count($ctx['parcelles']) . " active ({$ctx['total_area']} ha)\n• Crops: " . count($ctx['cultures']) . " tracked\n• Livestock: {$ctx['elevage_heads']} heads ({$ctx['elevage_healthy_rate']}% healthy)\n• Irrigation: {$ctx['plans_count']} plans ({$ctx['total_water']} m³ used, {$ctx['overdue_plans']} overdue)\n• Equipment: {$ctx['equip_count']} ({$ctx['equip_alerts']} alert(s))\n• Expenses: {$ctx['expenses_total']} DT\nTip: You can export this full summary as a PDF from the 2D dashboard!"
                : "📊 Synthèse en direct de votre exploitation :\n• Parcelles : " . count($ctx['parcelles']) . " active(s) ({$ctx['total_area']} ha)\n• Cultures : " . count($ctx['cultures']) . " suivie(s)\n• Élevage : {$ctx['elevage_heads']} têtes ({$ctx['elevage_healthy_rate']}% saines)\n• Irrigation : {$ctx['plans_count']} plan(s) ({$ctx['total_water']} m³, {$ctx['overdue_plans']} en retard)\n• Équipements : {$ctx['equip_count']} ({$ctx['equip_alerts']} alerte(s))\n• Dépenses : {$ctx['expenses_total']} DT\nAstuce : cliquez sur « 📄 Rapport PDF » depuis le tableau de bord 2D pour l’imprimer.";
        }

        // 3. Expenses / budget
        if (preg_match('/(depense|budget|cout|argent|spend|expense|cost|money|dt|dinar)/', $norm)) {
            $topCat = array_key_first($ctx['expenses_by_cat']);
            $topVal = $topCat !== null ? round((float) $ctx['expenses_by_cat'][$topCat], 2) : 0;
            return $isEn
                ? "💰 Your recorded expenses total {$ctx['expenses_total']} DT across {$ctx['expenses_count']} entries."
                  . ($topCat !== null ? " Highest category: {$topCat} ({$topVal} DT)." : '')
                  . " Tip: Set a monthly budget ceiling in the Expenses module to receive automatic 70% / 90% bell alerts."
                : "💰 Vos dépenses enregistrées totalisent {$ctx['expenses_total']} DT sur {$ctx['expenses_count']} opération(s)."
                  . ($topCat !== null ? " Catégorie principale : {$topCat} ({$topVal} DT)." : '')
                  . " Conseil : fixez un plafond mensuel dans le module Dépenses pour activer les alertes automatiques à 70 % et 90 %.";
        }

        // 4. Irrigation & water
        if (preg_match('/(irrig|arros|eau|water|goutte|drip|pluie|rain|secheresse)/', $norm)) {
            $overdueNote = $ctx['overdue_plans'] > 0
                ? ($isEn ? " ⚠️ You currently have {$ctx['overdue_plans']} overdue plan(s)." : " ⚠️ Vous avez actuellement {$ctx['overdue_plans']} plan(s) en retard.")
                : ($isEn ? " ✅ All your schedules are up to date." : " ✅ Tous vos plans sont à jour.");
            return $isEn
                ? "💧 You have {$ctx['plans_count']} irrigation plan(s) ({$ctx['total_water']} m³ across {$ctx['total_arrosages']} waterings).{$overdueNote}\nAgronomic advice for Tunisia: water early morning (5–8 AM) or sunset using drip lines, apply organic mulch to cut evaporation by ~30%, and pause watering when rain probability exceeds 50%."
                : "💧 Vous suivez {$ctx['plans_count']} plan(s) d’irrigation ({$ctx['total_water']} m³ sur {$ctx['total_arrosages']} arrosages).{$overdueNote}\nConseil Tunisie : arrosez à l’aube (5h–8h) ou au coucher du soleil en goutte-à-goutte, paillez le sol pour réduire l’évaporation de ~30 %, et suspendez l’arrosage si la probabilité de pluie dépasse 50 %.";
        }

        // 5. Plots & crops
        if (preg_match('/(parcelle|culture|sol|terre|plot|crop|soil|hectare)/', $norm)) {
            $names = array_map(static fn(array $p): string => (string) ($p['nom'] ?? ''), array_slice($ctx['parcelles'], 0, 5));
            $listStr = $names ? implode(', ', $names) : ($isEn ? 'none yet' : 'aucune pour le moment');
            return $isEn
                ? "🌾 You manage " . count($ctx['parcelles']) . " active plot(s) totaling {$ctx['total_area']} ha ({$listStr}) and " . count($ctx['cultures']) . " active crop(s).\nTip: Rotate legumes (fava beans, chickpeas) with cereals to naturally enrich soil nitrogen and reduce fertilizer costs."
                : "🌾 Vous gérez " . count($ctx['parcelles']) . " parcelle(s) active(s) pour {$ctx['total_area']} ha ({$listStr}) et " . count($ctx['cultures']) . " culture(s).\nConseil : alternez légumineuses (fèves, pois chiches) et céréales pour enrichir naturellement le sol en azote.";
        }

        // 6. Livestock & animal health
        if (preg_match('/(elevage|animal|vache|bovin|mouton|ovin|brebis|chevre|poule|volaille|abeille|lait|vaccin|vet|livestock|sheep|cow|milk)/', $norm)) {
            return $isEn
                ? "🐄 Your livestock summary: {$ctx['elevage_heads']} head(s) across {$ctx['elevage_lots']} lot(s), with a {$ctx['elevage_healthy_rate']}% healthy rate.\nKey care practices: keep clean fresh water available at all times, follow seasonal vaccination schedules (enterotoxemia, bluetongue), isolate any animal showing fever or appetite loss, and log veterinary reminders in the Livestock module."
                : "🐄 Votre cheptel : {$ctx['elevage_heads']} tête(s) sur {$ctx['elevage_lots']} lot(s), avec {$ctx['elevage_healthy_rate']} % d’animaux sains.\nBonnes pratiques : assurez une eau propre en permanence, respectez le calendrier vaccinal saisonnier (entérotoxémie, langue bleue), isolez vite tout animal fiévreux et programmez vos rappels vétérinaires dans le module Élevage.";
        }

        // 7. Olive / citrus / pests / diseases
        if (preg_match('/(oliv|agrume|citron|orange|ble|tomate|maladie|oeil de paon|bouillie|parasite|pest|disease|compost|residu)/', $norm)) {
            return $isEn
                ? "🫒 Tunisian agroecology advice:\n• Olive trees: prune lightly after harvest for airflow; apply preventive copper (Bordeaux mixture) in autumn/spring against peacock spot (Spilocaea oleagina).\n• Residues: valorize olive pomace and prunings into compost or biomass via the Residues module.\n• Check our Ecological Guides section for detailed step-by-step protocols."
                : "🫒 Conseil agroécologique Tunisie :\n• Olivier : pratiquez une taille d’aération après récolte et un traitement préventif à la bouillie bordelaise (automne/printemps) contre l’œil de paon.\n• Résidus : valorisez grignons et bois de taille en compost ou biomasse via le module Résidus.\n• Consultez aussi nos Guides écologiques pour des fiches complètes.";
        }

        // 8. Equipment & maintenance
        if (preg_match('/(equipement|tracteur|materiel|panne|maintenance|repar|tractor|machine|equipment)/', $norm)) {
            return $isEn
                ? "🚜 You have {$ctx['equip_count']} equipment item(s) tracked ({$ctx['equip_alerts']} needing attention).\nTip: Inspect oil levels, air filters, and tire pressure before heavy tillage, and log preventive maintenance dates in the Equipment module to boost your fleet health score."
                : "🚜 Vous suivez {$ctx['equip_count']} équipement(s) ({$ctx['equip_alerts']} à surveiller).\nConseil : contrôlez huile, filtres à air et pression des pneus avant les gros travaux, et enregistrez vos maintenances préventives dans le module Équipements pour maximiser votre score de santé matériel.";
        }

        // 9. Match against published ecological guides in DB
        foreach ($ctx['articles'] as $art) {
            $title = (string) ($art['titre'] ?? '');
            $words = preg_split('/\s+/u', mb_strtolower($title, 'UTF-8')) ?: [];
            foreach ($words as $w) {
                if (mb_strlen($w, 'UTF-8') >= 5 && str_contains($q, $w)) {
                    $excerpt = trim(mb_strimwidth(strip_tags((string) ($art['contenu'] ?? '')), 0, 220, '…'));
                    return ($isEn ? "🌿 From our Ecological Guide « {$title} »:\n" : "🌿 Extrait de notre guide « {$title} » :\n") . $excerpt;
                }
            }
        }

        // 10. Helpful default fallback
        return $isEn
            ? "🌱 I can help you with your live farm summary, irrigation schedules, olive & crop care, livestock health, equipment maintenance, and expenses. Try asking: « Give me my farm summary », « How much did I spend? », or « Irrigation advice for olives ». For account-specific help, switch to the Admin Support tab above!"
            : "🌱 Je peux vous aider sur le bilan de votre ferme, l’irrigation, la culture de l’olivier, la santé de votre élevage, vos équipements et vos dépenses. Essayez par exemple : « Bilan de ma ferme », « Quel est le total de mes dépenses ? » ou « Conseils irrigation ». Pour contacter un administrateur, utilisez l’onglet Support ci-dessus !";
    }

    private function suggestions(bool $isEn): array
    {
        return $isEn
            ? ['📊 My farm summary', '💧 Irrigation advice', '💰 My expenses', '🫒 Olive tree care']
            : ['📊 Bilan de ma ferme', '💧 Conseils irrigation', '💰 Mes dépenses', '🫒 Entretien olivier'];
    }
}
