<?php
declare(strict_types=1);

/**
 * app/Controllers/IrrigationController.php
 * Module B — Gestion complète de l'irrigation (Plans d'irrigation & Arrosages).
 * Respecte le MVC strict, les requêtes PDO préparées, CSRF, contrôle de session et validation PHP.
 */
class IrrigationController extends BaseController
{
    private PDO $db;

    public const METHODES = [
        'Goutte-à-goutte',
        'Micro-aspersion',
        'Aspersion',
        'Gravitaire',
    ];

    public const STATUTS_PLAN = [
        'Actif',
        'Désactivé',
    ];

    public const STATUTS_ARROSAGE = [
        'Effectué',
        'Planifié',
        'Annulé',
    ];

    public const PARCELLES_SUGGESTIONS = [
        'P001' => 'P001 — Parcelle El Oliviers (Ariana)',
        'P002' => 'P002 — Parcelle Les Tomates (Manouba)',
        'P003' => 'P003 — Parcelle El Blé (Bizerte)',
        'P004' => 'P004 — Parcelle Agrumes (Nabeul)',
    ];

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // ROUTE HANDLER
    // ==============================================================

    public function handleRoute(string $zone, string $file, string $title, string $page): void
    {
        // Accès strictement réservé aux utilisateurs authentifiés
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];

        // Export CSV de l'historique d'arrosages
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportArrosagesCsv($userId);
            return;
        }

        $planErrors     = [];
        $planOld        = [];
        $arrosageErrors = [];
        $arrosageOld    = [];
        $editPlan       = null;
        $editArrosage   = null;

        // Traitement des formulaires POST (tous protégés par jeton CSRF)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string) ($_POST['irrigation_action'] ?? '');

            switch ($action) {
                case 'create_plan':
                    $planErrors = $this->createPlan($userId, $_POST);
                    if (empty($planErrors)) {
                        $_SESSION['flash_success'] = "Plan d'irrigation créé avec succès.";
                        header('Location: index.php?page=irrigation');
                        exit;
                    }
                    $planOld = $_POST;
                    break;

                case 'update_plan':
                    $planId = (int) ($_POST['id'] ?? 0);
                    $planErrors = $this->updatePlan($planId, $userId, $_POST);
                    if (empty($planErrors)) {
                        $_SESSION['flash_success'] = "Plan d'irrigation modifié avec succès.";
                        header('Location: index.php?page=irrigation');
                        exit;
                    }
                    $editPlan = $this->findPlanById($planId, $userId);
                    $planOld  = $_POST;
                    break;

                case 'toggle_plan':
                    $planId = (int) ($_POST['id'] ?? 0);
                    $errs = $this->togglePlanStatus($planId, $userId, $_POST);
                    if (empty($errs)) {
                        $_SESSION['flash_success'] = "Statut du plan d'irrigation mis à jour.";
                    } else {
                        $_SESSION['flash_error'] = implode(' ', $errs);
                    }
                    header('Location: index.php?page=irrigation');
                    exit;

                case 'delete_plan':
                    $planId = (int) ($_POST['id'] ?? 0);
                    $errs = $this->deletePlan($planId, $userId, $_POST);
                    if (empty($errs)) {
                        $_SESSION['flash_success'] = "Plan d'irrigation supprimé avec succès.";
                    } else {
                        $_SESSION['flash_error'] = implode(' ', $errs);
                    }
                    header('Location: index.php?page=irrigation');
                    exit;

                case 'create_arrosage':
                    $arrosageErrors = $this->createArrosage($userId, $_POST);
                    if (empty($arrosageErrors)) {
                        $_SESSION['flash_success'] = 'Arrosage enregistré avec succès.';
                        header('Location: index.php?page=irrigation#section-arrosages');
                        exit;
                    }
                    $arrosageOld = $_POST;
                    break;

                case 'update_arrosage':
                    $arrosageId = (int) ($_POST['id'] ?? 0);
                    $arrosageErrors = $this->updateArrosage($arrosageId, $userId, $_POST);
                    if (empty($arrosageErrors)) {
                        $_SESSION['flash_success'] = 'Arrosage modifié avec succès.';
                        header('Location: index.php?page=irrigation#section-arrosages');
                        exit;
                    }
                    $editArrosage = $this->findArrosageById($arrosageId, $userId);
                    $arrosageOld  = $_POST;
                    break;

                case 'mark_arrosage_done':
                    $arrosageId = (int) ($_POST['id'] ?? 0);
                    $errs = $this->markArrosageDone($arrosageId, $userId, $_POST);
                    if (empty($errs)) {
                        $_SESSION['flash_success'] = 'Arrosage marqué comme effectué.';
                    } else {
                        $_SESSION['flash_error'] = implode(' ', $errs);
                    }
                    header('Location: index.php?page=irrigation#section-arrosages');
                    exit;

                case 'delete_arrosage':
                    $arrosageId = (int) ($_POST['id'] ?? 0);
                    $errs = $this->deleteArrosage($arrosageId, $userId, $_POST);
                    if (empty($errs)) {
                        $_SESSION['flash_success'] = 'Arrosage supprimé avec succès.';
                    } else {
                        $_SESSION['flash_error'] = implode(' ', $errs);
                    }
                    header('Location: index.php?page=irrigation#section-arrosages');
                    exit;
            }
        }

        // Pré-chargement pour édition si demandé en GET
        if ($editPlan === null && !empty($_GET['edit_plan'])) {
            $editPlan = $this->findPlanById((int) $_GET['edit_plan'], $userId);
        }
        if ($editArrosage === null && !empty($_GET['edit_arrosage'])) {
            $editArrosage = $this->findArrosageById((int) $_GET['edit_arrosage'], $userId);
        }

        // Filtres GET
        $planSearch    = trim((string) ($_GET['q_plan'] ?? ''));
        $planStatut    = trim((string) ($_GET['statut_plan'] ?? ''));
        $planMethode   = trim((string) ($_GET['methode_plan'] ?? ''));
        $arrParcelle   = trim((string) ($_GET['parcelle'] ?? ''));
        $arrStatut     = trim((string) ($_GET['statut_arrosage'] ?? ''));

        $plans          = $this->getPlansByUser($userId, $planSearch, $planStatut, $planMethode);
        $allUserPlans   = $this->getPlansByUser($userId);
        $arrosages      = $this->getArrosagesByUser($userId, $arrParcelle, $arrStatut);
        $stats          = $this->getUserIrrigationStats($userId);
        $duePlans       = $this->getDuePlans($userId);
        $waterByParcel  = $this->getWaterConsumptionByParcelle($userId);

        $this->render($zone, $file, $title, $page, [
            'plans'                => $plans,
            'allUserPlans'         => $allUserPlans,
            'arrosages'            => $arrosages,
            'stats'                => $stats,
            'duePlans'             => $duePlans,
            'waterByParcel'        => $waterByParcel,
            'editPlan'             => $editPlan,
            'editArrosage'         => $editArrosage,
            'planErrors'           => $planErrors,
            'planOld'              => $planOld,
            'arrosageErrors'       => $arrosageErrors,
            'arrosageOld'          => $arrosageOld,
            'planSearch'           => $planSearch,
            'planStatut'           => $planStatut,
            'planMethode'          => $planMethode,
            'arrParcelle'          => $arrParcelle,
            'arrStatut'            => $arrStatut,
            'methodes'             => self::METHODES,
            'statutsPlan'          => self::STATUTS_PLAN,
            'statutsArrosage'      => self::STATUTS_ARROSAGE,
            'parcellesSuggestions' => self::PARCELLES_SUGGESTIONS,
        ]);
    }

    // ==============================================================
    // DATA ACCESS & BUSINESS QUERIES (Prepared Statements)
    // ==============================================================

    /**
     * @return IrrigationPlanModel[]
     */
    public function getPlansByUser(
        int $userId,
        string $search = '',
        string $statut = '',
        string $methode = ''
    ): array {
        $sql = 'SELECT * FROM irrigation_plans WHERE user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($search !== '') {
            $sql .= ' AND (nom LIKE :q1 OR parcelle_code LIKE :q2 OR culture LIKE :q3)';
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        if (in_array($statut, self::STATUTS_PLAN, true)) {
            $sql .= ' AND statut = :statut';
            $params['statut'] = $statut;
        }

        if (in_array($methode, self::METHODES, true)) {
            $sql .= ' AND methode = :methode';
            $params['methode'] = $methode;
        }

        $sql .= ' ORDER BY statut ASC, prochain_arrosage ASC, id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(fn(array $row) => IrrigationPlanModel::fromArray($row), $stmt->fetchAll());
    }

    public function findPlanById(int $id, int $userId): ?IrrigationPlanModel
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM irrigation_plans WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? IrrigationPlanModel::fromArray($row) : null;
    }

    /**
     * @return IrrigationPlanModel[]
     */
    public function getDuePlans(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM irrigation_plans
             WHERE user_id = :user_id
               AND statut = 'Actif'
               AND prochain_arrosage IS NOT NULL
               AND prochain_arrosage <= CURDATE()
             ORDER BY prochain_arrosage ASC"
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map(fn(array $row) => IrrigationPlanModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * @return ArrosageModel[]
     */
    public function getArrosagesByUser(
        int $userId,
        string $parcelle = '',
        string $statut = ''
    ): array {
        $sql = 'SELECT a.*, COALESCE(p.nom, "") AS plan_nom
                FROM arrosages a
                LEFT JOIN irrigation_plans p ON p.id = a.plan_id
                WHERE a.user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($parcelle !== '') {
            $sql .= ' AND a.parcelle_code = :parcelle';
            $params['parcelle'] = $parcelle;
        }

        if (in_array($statut, self::STATUTS_ARROSAGE, true)) {
            $sql .= ' AND a.statut = :statut';
            $params['statut'] = $statut;
        }

        $sql .= ' ORDER BY a.date_arrosage DESC, a.heure_arrosage DESC, a.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(fn(array $row) => ArrosageModel::fromArray($row), $stmt->fetchAll());
    }

    public function findArrosageById(int $id, int $userId): ?ArrosageModel
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, COALESCE(p.nom, "") AS plan_nom
             FROM arrosages a
             LEFT JOIN irrigation_plans p ON p.id = a.plan_id
             WHERE a.id = :id AND a.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? ArrosageModel::fromArray($row) : null;
    }

    public function getUserIrrigationStats(int $userId): array
    {
        $stmtPlans = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_plans,
                SUM(CASE WHEN statut = 'Actif' THEN 1 ELSE 0 END) AS active_plans,
                COUNT(DISTINCT parcelle_code) AS total_parcelles
             FROM irrigation_plans
             WHERE user_id = :user_id"
        );
        $stmtPlans->execute(['user_id' => $userId]);
        $planRow = $stmtPlans->fetch() ?: [];

        $stmtArr = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_arrosages,
                SUM(CASE WHEN statut = 'Effectué' THEN 1 ELSE 0 END) AS arrosages_effectues,
                COALESCE(SUM(CASE WHEN statut = 'Effectué' THEN quantite_eau_m3 ELSE 0 END), 0) AS total_eau_m3,
                COALESCE(SUM(CASE WHEN statut = 'Effectué' THEN duree_minutes ELSE 0 END), 0) AS total_duree_min,
                SUM(CASE WHEN statut = 'Effectué' AND methode IN ('Goutte-à-goutte', 'Micro-aspersion') THEN 1 ELSE 0 END) AS eco_count
             FROM arrosages
             WHERE user_id = :user_id"
        );
        $stmtArr->execute(['user_id' => $userId]);
        $arrRow = $stmtArr->fetch() ?: [];

        $doneCount = (int) ($arrRow['arrosages_effectues'] ?? 0);
        $ecoCount  = (int) ($arrRow['eco_count'] ?? 0);
        $ecoRatio  = $doneCount > 0 ? (int) round(($ecoCount / $doneCount) * 100) : 0;

        return [
            'total_plans'         => (int) ($planRow['total_plans'] ?? 0),
            'active_plans'        => (int) ($planRow['active_plans'] ?? 0),
            'total_parcelles'     => (int) ($planRow['total_parcelles'] ?? 0),
            'total_arrosages'     => (int) ($arrRow['total_arrosages'] ?? 0),
            'arrosages_effectues' => $doneCount,
            'total_eau_m3'        => (float) ($arrRow['total_eau_m3'] ?? 0.0),
            'total_duree_min'     => (int) ($arrRow['total_duree_min'] ?? 0),
            'eco_ratio'           => $ecoRatio,
        ];
    }

    public function getWaterConsumptionByParcelle(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                parcelle_code,
                COUNT(*) AS nb_arrosages,
                COALESCE(SUM(quantite_eau_m3), 0) AS volume_m3,
                COALESCE(SUM(duree_minutes), 0) AS duree_min
             FROM arrosages
             WHERE user_id = :user_id AND statut = 'Effectué'
             GROUP BY parcelle_code
             ORDER BY volume_m3 DESC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    // ==============================================================
    // CRUD PLANS D'IRRIGATION + VALIDATION SERVEUR PHP
    // ==============================================================

    private function validatePlanInput(array $post): array
    {
        $errors = [];

        $nom             = trim((string) ($post['nom'] ?? ''));
        $parcelleCode    = strtoupper(trim((string) ($post['parcelle_code'] ?? '')));
        $culture         = trim((string) ($post['culture'] ?? ''));
        $methode         = trim((string) ($post['methode'] ?? ''));
        $frequenceRaw    = trim((string) ($post['frequence_jours'] ?? ''));
        $quantiteRaw     = trim((string) ($post['quantite_prevue_m3'] ?? ''));
        $dureeRaw        = trim((string) ($post['duree_prevue_min'] ?? ''));
        $prochainDate    = trim((string) ($post['prochain_arrosage'] ?? ''));
        $statut          = trim((string) ($post['statut'] ?? 'Actif'));
        $notes           = trim((string) ($post['notes'] ?? ''));

        if ($nom === '' || mb_strlen($nom) < 3 || mb_strlen($nom) > 100) {
            $errors[] = 'Le nom du plan doit contenir entre 3 et 100 caractères.';
        }
        if ($parcelleCode === '' || !preg_match('/^[A-Z0-9\-]{2,20}$/', $parcelleCode)) {
            $errors[] = 'Le code parcelle doit contenir entre 2 et 20 caractères alphanumériques (ex : P001).';
        }
        if ($culture === '' || mb_strlen($culture) < 2 || mb_strlen($culture) > 80) {
            $errors[] = 'La culture doit contenir entre 2 et 80 caractères.';
        }
        if (!in_array($methode, self::METHODES, true)) {
            $errors[] = "La méthode d'irrigation sélectionnée n'est pas valide.";
        }
        if (filter_var($frequenceRaw, FILTER_VALIDATE_INT) === false || (int) $frequenceRaw < 1 || (int) $frequenceRaw > 60) {
            $errors[] = 'La fréquence doit être un entier compris entre 1 et 60 jours.';
        }
        if (!is_numeric($quantiteRaw) || (float) $quantiteRaw < 0.1 || (float) $quantiteRaw > 5000) {
            $errors[] = "La quantité d'eau prévue doit être comprise entre 0,1 et 5000 m³.";
        }
        if (filter_var($dureeRaw, FILTER_VALIDATE_INT) === false || (int) $dureeRaw < 5 || (int) $dureeRaw > 1440) {
            $errors[] = 'La durée prévue doit être comprise entre 5 et 1440 minutes.';
        }
        if ($prochainDate !== '' && !$this->isValidDate($prochainDate)) {
            $errors[] = 'La date du prochain arrosage est invalide (format AAAA-MM-JJ).';
        }
        if (!in_array($statut, self::STATUTS_PLAN, true)) {
            $errors[] = 'Le statut du plan est invalide.';
        }
        if (mb_strlen($notes) > 500) {
            $errors[] = 'Les notes ne doivent pas dépasser 500 caractères.';
        }

        $plan = new IrrigationPlanModel();
        $plan->setNom($nom);
        $plan->setParcelleCode($parcelleCode);
        $plan->setCulture($culture);
        $plan->setMethode($methode);
        $plan->setFrequenceJours((int) $frequenceRaw);
        $plan->setQuantitePrevueM3(round((float) $quantiteRaw, 2));
        $plan->setDureePrevueMin((int) $dureeRaw);
        $plan->setProchainArrosage($prochainDate !== '' ? $prochainDate : null);
        $plan->setStatut($statut);
        $plan->setNotes($notes);

        return [$errors, $plan];
    }

    public function createPlan(int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        [$errors, $plan] = $this->validatePlanInput($post);
        if (!empty($errors)) {
            return $errors;
        }

        $plan->setUserId($userId);

        $stmt = $this->db->prepare(
            'INSERT INTO irrigation_plans
                (user_id, nom, parcelle_code, culture, methode, frequence_jours,
                 quantite_prevue_m3, duree_prevue_min, prochain_arrosage, statut, notes)
             VALUES
                (:user_id, :nom, :parcelle_code, :culture, :methode, :frequence_jours,
                 :quantite_prevue_m3, :duree_prevue_min, :prochain_arrosage, :statut, :notes)'
        );
        $stmt->execute([
            'user_id'            => $plan->getUserId(),
            'nom'                => $plan->getNom(),
            'parcelle_code'      => $plan->getParcelleCode(),
            'culture'            => $plan->getCulture(),
            'methode'            => $plan->getMethode(),
            'frequence_jours'    => $plan->getFrequenceJours(),
            'quantite_prevue_m3' => $plan->getQuantitePrevueM3(),
            'duree_prevue_min'   => $plan->getDureePrevueMin(),
            'prochain_arrosage'  => $plan->getProchainArrosage(),
            'statut'             => $plan->getStatut(),
            'notes'              => $plan->getNotes(),
        ]);

        return [];
    }

    public function updatePlan(int $id, int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        $existing = $this->findPlanById($id, $userId);
        if (!$existing) {
            return ["Plan d'irrigation introuvable ou accès non autorisé."];
        }

        [$errors, $plan] = $this->validatePlanInput($post);
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->db->prepare(
            'UPDATE irrigation_plans
             SET nom = :nom, parcelle_code = :parcelle_code, culture = :culture,
                 methode = :methode, frequence_jours = :frequence_jours,
                 quantite_prevue_m3 = :quantite_prevue_m3, duree_prevue_min = :duree_prevue_min,
                 prochain_arrosage = :prochain_arrosage, statut = :statut, notes = :notes
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'nom'                => $plan->getNom(),
            'parcelle_code'      => $plan->getParcelleCode(),
            'culture'            => $plan->getCulture(),
            'methode'            => $plan->getMethode(),
            'frequence_jours'    => $plan->getFrequenceJours(),
            'quantite_prevue_m3' => $plan->getQuantitePrevueM3(),
            'duree_prevue_min'   => $plan->getDureePrevueMin(),
            'prochain_arrosage'  => $plan->getProchainArrosage(),
            'statut'             => $plan->getStatut(),
            'notes'              => $plan->getNotes(),
            'id'                 => $id,
            'user_id'            => $userId,
        ]);

        return [];
    }

    public function togglePlanStatus(int $id, int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide.'];
        }

        $existing = $this->findPlanById($id, $userId);
        if (!$existing) {
            return ["Plan d'irrigation introuvable."];
        }

        $nextStatus = $existing->getStatut() === 'Actif' ? 'Désactivé' : 'Actif';
        $stmt = $this->db->prepare(
            'UPDATE irrigation_plans SET statut = :statut WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['statut' => $nextStatus, 'id' => $id, 'user_id' => $userId]);

        return [];
    }

    public function deletePlan(int $id, int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide.'];
        }

        $existing = $this->findPlanById($id, $userId);
        if (!$existing) {
            return ["Plan d'irrigation introuvable."];
        }

        $stmt = $this->db->prepare(
            'DELETE FROM irrigation_plans WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        return [];
    }

    // ==============================================================
    // CRUD ARROSAGES + VALIDATION SERVEUR PHP
    // ==============================================================

    private function validateArrosageInput(int $userId, array $post): array
    {
        $errors = [];

        $planIdRaw    = trim((string) ($post['plan_id'] ?? ''));
        $parcelleCode = strtoupper(trim((string) ($post['parcelle_code'] ?? '')));
        $dateArr      = trim((string) ($post['date_arrosage'] ?? ''));
        $heureArr     = trim((string) ($post['heure_arrosage'] ?? '06:30'));
        $quantiteRaw  = trim((string) ($post['quantite_eau_m3'] ?? ''));
        $dureeRaw     = trim((string) ($post['duree_minutes'] ?? ''));
        $methode      = trim((string) ($post['methode'] ?? 'Goutte-à-goutte'));
        $statut       = trim((string) ($post['statut'] ?? 'Effectué'));
        $observations = trim((string) ($post['observations'] ?? ''));

        $planId = null;
        if ($planIdRaw !== '') {
            if (filter_var($planIdRaw, FILTER_VALIDATE_INT) === false) {
                $errors[] = "Le plan d'irrigation sélectionné est invalide.";
            } else {
                $linkedPlan = $this->findPlanById((int) $planIdRaw, $userId);
                if (!$linkedPlan) {
                    $errors[] = "Le plan d'irrigation associé n'existe pas ou ne vous appartient pas.";
                } else {
                    $planId = $linkedPlan->getId();
                    if ($parcelleCode === '') {
                        $parcelleCode = $linkedPlan->getParcelleCode();
                    }
                }
            }
        }

        if ($parcelleCode === '' || !preg_match('/^[A-Z0-9\-]{2,20}$/', $parcelleCode)) {
            $errors[] = 'Le code parcelle est obligatoire (2 à 20 caractères alphanumériques, ex : P002).';
        }
        if ($dateArr === '' || !$this->isValidDate($dateArr)) {
            $errors[] = "La date d'arrosage est obligatoire et doit être au format AAAA-MM-JJ.";
        } elseif ($statut === 'Effectué' && $dateArr > date('Y-m-d')) {
            $errors[] = "Un arrosage déjà effectué ne peut pas avoir une date dans le futur (choisissez le statut « Planifié »).";
        }
        if ($heureArr !== '' && !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $heureArr)) {
            $errors[] = "L'heure d'arrosage est invalide (format HH:MM).";
        }
        if (!is_numeric($quantiteRaw) || (float) $quantiteRaw < 0.1 || (float) $quantiteRaw > 5000) {
            $errors[] = "La quantité d'eau doit être comprise entre 0,1 et 5000 m³.";
        }
        if (filter_var($dureeRaw, FILTER_VALIDATE_INT) === false || (int) $dureeRaw < 1 || (int) $dureeRaw > 1440) {
            $errors[] = "La durée d'arrosage doit être comprise entre 1 et 1440 minutes.";
        }
        if (!in_array($methode, self::METHODES, true)) {
            $errors[] = "La méthode d'irrigation est invalide.";
        }
        if (!in_array($statut, self::STATUTS_ARROSAGE, true)) {
            $errors[] = "Le statut de l'arrosage est invalide.";
        }
        if (mb_strlen($observations) > 255) {
            $errors[] = 'Les observations ne doivent pas dépasser 255 caractères.';
        }

        $arrosage = new ArrosageModel();
        $arrosage->setPlanId($planId);
        $arrosage->setUserId($userId);
        $arrosage->setParcelleCode($parcelleCode);
        $arrosage->setDateArrosage($dateArr);
        $arrosage->setHeureArrosage(strlen($heureArr) === 5 ? $heureArr . ':00' : ($heureArr !== '' ? $heureArr : '06:30:00'));
        $arrosage->setQuantiteEauM3(round((float) $quantiteRaw, 2));
        $arrosage->setDureeMinutes((int) $dureeRaw);
        $arrosage->setMethode($methode);
        $arrosage->setStatut($statut);
        $arrosage->setObservations($observations);

        return [$errors, $arrosage];
    }

    public function createArrosage(int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        [$errors, $arrosage] = $this->validateArrosageInput($userId, $post);
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO arrosages
                (plan_id, user_id, parcelle_code, date_arrosage, heure_arrosage,
                 quantite_eau_m3, duree_minutes, methode, statut, observations)
             VALUES
                (:plan_id, :user_id, :parcelle_code, :date_arrosage, :heure_arrosage,
                 :quantite_eau_m3, :duree_minutes, :methode, :statut, :observations)'
        );
        $stmt->execute([
            'plan_id'         => $arrosage->getPlanId(),
            'user_id'         => $arrosage->getUserId(),
            'parcelle_code'   => $arrosage->getParcelleCode(),
            'date_arrosage'   => $arrosage->getDateArrosage(),
            'heure_arrosage'  => $arrosage->getHeureArrosage(),
            'quantite_eau_m3' => $arrosage->getQuantiteEauM3(),
            'duree_minutes'   => $arrosage->getDureeMinutes(),
            'methode'         => $arrosage->getMethode(),
            'statut'          => $arrosage->getStatut(),
            'observations'    => $arrosage->getObservations(),
        ]);

        // Logique métier : si un arrosage lié à un plan actif est marqué Effectué,
        // on recalcule automatiquement la date du prochain arrosage du plan
        if ($arrosage->getPlanId() !== null && $arrosage->getStatut() === 'Effectué') {
            $this->advancePlanNextDate($arrosage->getPlanId(), $userId, $arrosage->getDateArrosage());
        }

        return [];
    }

    public function updateArrosage(int $id, int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide.'];
        }

        $existing = $this->findArrosageById($id, $userId);
        if (!$existing) {
            return ['Arrosage introuvable ou accès non autorisé.'];
        }

        [$errors, $arrosage] = $this->validateArrosageInput($userId, $post);
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->db->prepare(
            'UPDATE arrosages
             SET plan_id = :plan_id, parcelle_code = :parcelle_code, date_arrosage = :date_arrosage,
                 heure_arrosage = :heure_arrosage, quantite_eau_m3 = :quantite_eau_m3,
                 duree_minutes = :duree_minutes, methode = :methode, statut = :statut,
                 observations = :observations
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'plan_id'         => $arrosage->getPlanId(),
            'parcelle_code'   => $arrosage->getParcelleCode(),
            'date_arrosage'   => $arrosage->getDateArrosage(),
            'heure_arrosage'  => $arrosage->getHeureArrosage(),
            'quantite_eau_m3' => $arrosage->getQuantiteEauM3(),
            'duree_minutes'   => $arrosage->getDureeMinutes(),
            'methode'         => $arrosage->getMethode(),
            'statut'          => $arrosage->getStatut(),
            'observations'    => $arrosage->getObservations(),
            'id'              => $id,
            'user_id'         => $userId,
        ]);

        if ($arrosage->getPlanId() !== null && $arrosage->getStatut() === 'Effectué') {
            $this->advancePlanNextDate($arrosage->getPlanId(), $userId, $arrosage->getDateArrosage());
        }

        return [];
    }

    public function markArrosageDone(int $id, int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide.'];
        }

        $existing = $this->findArrosageById($id, $userId);
        if (!$existing) {
            return ['Arrosage introuvable.'];
        }

        $stmt = $this->db->prepare(
            "UPDATE arrosages SET statut = 'Effectué' WHERE id = :id AND user_id = :user_id"
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        if ($existing->getPlanId() !== null) {
            $this->advancePlanNextDate($existing->getPlanId(), $userId, $existing->getDateArrosage());
        }

        return [];
    }

    public function deleteArrosage(int $id, int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide.'];
        }

        $existing = $this->findArrosageById($id, $userId);
        if (!$existing) {
            return ['Arrosage introuvable.'];
        }

        $stmt = $this->db->prepare(
            'DELETE FROM arrosages WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        return [];
    }

    // ==============================================================
    // HELPERS
    // ==============================================================

    private function advancePlanNextDate(int $planId, int $userId, string $fromDate): void
    {
        $plan = $this->findPlanById($planId, $userId);
        if (!$plan || $plan->getStatut() !== 'Actif') {
            return;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $fromDate);
        if (!$dt) {
            return;
        }
        $dt->modify('+' . $plan->getFrequenceJours() . ' days');
        $nextDate = $dt->format('Y-m-d');

        $stmt = $this->db->prepare(
            'UPDATE irrigation_plans SET prochain_arrosage = :next_date WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'next_date' => $nextDate,
            'id'        => $planId,
            'user_id'   => $userId,
        ]);
    }

    private function isValidDate(string $date): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    private function exportArrosagesCsv(int $userId): void
    {
        $arrosages = $this->getArrosagesByUser($userId);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="historique_arrosages_agrigreen.csv"');

        $out = fopen('php://output', 'w');
        if ($out === false) {
            exit;
        }

        // BOM UTF-8 pour ouverture propre sous Excel
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Heure', 'Parcelle', 'Plan', 'Méthode', 'Quantité (m3)', 'Durée (min)', 'Statut', 'Observations'], ';');

        foreach ($arrosages as $a) {
            fputcsv($out, [
                $a->getDateArrosage(),
                substr($a->getHeureArrosage(), 0, 5),
                $this->sanitizeCsvCell($a->getParcelleCode()),
                $this->sanitizeCsvCell($a->getPlanNom() !== '' ? $a->getPlanNom() : 'Hors plan'),
                $this->sanitizeCsvCell($a->getMethode()),
                number_format($a->getQuantiteEauM3(), 2, ',', ''),
                $a->getDureeMinutes(),
                $this->sanitizeCsvCell($a->getStatut()),
                $this->sanitizeCsvCell($a->getObservations()),
            ], ';');
        }

        fclose($out);
        exit;
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
