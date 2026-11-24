<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/DepenseModel.php';

class DepenseController extends BaseController
{
    private DepenseModel $model;
    private ?array $account = null;

    public function __construct(?DepenseModel $model = null)
    {
        $this->model = $model ?? new DepenseModel(database());
    }

    /**
     * Point d'entrée principal appelé par le routeur MVC.
     */
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $this->account = currentAccount();
        if (!$this->account) {
            redirectPage('connexion');
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        // Route pour la modification : page depense-edit ou action edit
        if ($page === 'depense-edit' || ($page === 'depenses' && $action === 'edit')) {
            $id = filter_var($_GET['id'] ?? ($_POST['id'] ?? null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($method === 'POST') {
                $this->update($id ?: 0);
            } else {
                $this->edit($id ?: 0, $zone, 'depense-form', 'Modifier une dépense');
            }
            return;
        }

        // Route pour la suppression : page depense-delete ou action delete (POST uniquement)
        if ($page === 'depense-delete' || ($page === 'depenses' && $action === 'delete')) {
            if ($method !== 'POST') {
                stopPage(405, 'La suppression requiert une méthode POST.');
            }
            $this->delete();
            return;
        }

        // POST standard sur la page depenses : création
        if ($method === 'POST') {
            $this->create();
            return;
        }

        // Affichage de la liste principale
        $this->index($zone, $file, $title, $page);
    }

    /**
     * Affichage de la liste des dépenses avec KPI et formulaire d'ajout.
     */
    public function index(string $zone, string $file, string $title, string $page): void
    {
        $userId = (int) $this->account['id'];
        $isAdmin = ($this->account['role'] === 'admin');

        $flashSuccess = $_SESSION['depense_success'] ?? '';
        $flashError = $_SESSION['depense_error'] ?? '';
        unset($_SESSION['depense_success'], $_SESSION['depense_error']);

        $errors = $_SESSION['depense_create_errors'] ?? [];
        $form = $_SESSION['depense_create_form'] ?? [];
        unset($_SESSION['depense_create_errors'], $_SESSION['depense_create_form']);

        $depenses = $this->model->all($userId, $isAdmin);
        $categories = $this->model->getCategories();
        $stats = $this->model->getStats($userId, $isAdmin);

        $context = [
            'page' => $page,
            'title' => $title,
            'data' => [],
            'depenses' => $depenses,
            'categories' => $categories,
            'stats' => $stats,
            'token' => $_SESSION['csrf'] ?? '',
            'account' => $this->account,
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
            'errors' => $errors,
            'form' => $form,
            'isAdmin' => $isAdmin,
            'currentUserId' => $userId,
        ];

        $view = __DIR__ . '/../Views/front/pages/depenses.php';
        $layout = __DIR__ . '/../Views/' . ($zone === 'back' ? 'back' : 'front') . '/layout.php';
        require $layout;
    }

    /**
     * Affichage du formulaire de modification pré-rempli.
     */
    public function edit(int $id, string $zone = 'front', string $file = 'depense-form', string $title = 'Modifier une dépense'): void
    {
        if ($id <= 0) {
            $_SESSION['depense_error'] = 'Identifiant de dépense invalide.';
            redirectPage('depenses');
        }

        $expense = $this->model->getById($id);
        if (!$expense) {
            $_SESSION['depense_error'] = 'Dépense introuvable.';
            redirectPage('depenses');
        }

        $userId = (int) $this->account['id'];
        $isAdmin = ($this->account['role'] === 'admin');

        // Contrôle d'accès : seul le propriétaire ou un administrateur peut modifier
        if (!$isAdmin && (int) $expense['user_id'] !== $userId) {
            stopPage(403, 'Action non autorisée. Vous ne pouvez modifier que vos propres dépenses.');
        }

        $flashError = $_SESSION['depense_error'] ?? '';
        unset($_SESSION['depense_error']);

        $errors = $_SESSION['depense_edit_errors'] ?? [];
        $savedForm = $_SESSION['depense_edit_form'] ?? [];
        unset($_SESSION['depense_edit_errors'], $_SESSION['depense_edit_form']);

        // Pré-remplissage : données saisies en cas d'erreur sinon données existantes en base
        $formData = !empty($savedForm) ? $savedForm : $expense;
        $categories = $this->model->getCategories();

        $context = [
            'page' => 'depense-edit',
            'title' => $title,
            'data' => [],
            'expense' => $expense,
            'form' => $formData,
            'categories' => $categories,
            'token' => $_SESSION['csrf'] ?? '',
            'account' => $this->account,
            'flashError' => $flashError,
            'errors' => $errors,
            'isAdmin' => $isAdmin,
            'currentUserId' => $userId,
        ];

        $view = __DIR__ . '/../Views/front/pages/depense-form.php';
        $layout = __DIR__ . '/../Views/' . ($zone === 'back' ? 'back' : 'front') . '/layout.php';
        require $layout;
    }

    /**
     * Traitement de la création d'une dépense (POST).
     */
    public function create(): void
    {
        $this->verifyCsrf();

        $date = trim((string) ($_POST['date_depense'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $montant = trim((string) ($_POST['montant'] ?? ''));
        $categorieId = filter_var($_POST['categorie_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $errors = $this->validate($date, $description, $montant, $categorieId ?: 0);

        if (!empty($errors)) {
            $_SESSION['depense_create_errors'] = $errors;
            $_SESSION['depense_create_form'] = [
                'date_depense' => $date,
                'description' => $description,
                'montant' => $montant,
                'categorie_id' => $categorieId ?: '',
            ];
            $_SESSION['depense_error'] = 'Veuillez corriger les erreurs ci-dessous.';
            redirectPage('depenses');
        }

        $this->model->create([
            'user_id' => (int) $this->account['id'],
            'date_depense' => $date,
            'description' => $description,
            'montant' => (float) str_replace(',', '.', $montant),
            'categorie_id' => $categorieId,
        ]);

        $_SESSION['depense_success'] = 'Dépense enregistrée avec succès.';
        redirectPage('depenses');
    }

    /**
     * Traitement de la mise à jour d'une dépense (POST).
     */
    public function update(int $id): void
    {
        $this->verifyCsrf();

        if ($id <= 0) {
            $_SESSION['depense_error'] = 'Identifiant de dépense invalide.';
            redirectPage('depenses');
        }

        $expense = $this->model->getById($id);
        if (!$expense) {
            $_SESSION['depense_error'] = 'Dépense introuvable.';
            redirectPage('depenses');
        }

        $userId = (int) $this->account['id'];
        $isAdmin = ($this->account['role'] === 'admin');

        // Contrôle d'accès côté serveur
        if (!$isAdmin && (int) $expense['user_id'] !== $userId) {
            stopPage(403, 'Action non autorisée. Vous ne pouvez modifier que vos propres dépenses.');
        }

        $date = trim((string) ($_POST['date_depense'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $montant = trim((string) ($_POST['montant'] ?? ''));
        $categorieId = filter_var($_POST['categorie_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $errors = $this->validate($date, $description, $montant, $categorieId ?: 0);

        if (!empty($errors)) {
            $_SESSION['depense_edit_errors'] = $errors;
            $_SESSION['depense_edit_form'] = [
                'id' => $id,
                'date_depense' => $date,
                'description' => $description,
                'montant' => $montant,
                'categorie_id' => $categorieId ?: '',
            ];
            $_SESSION['depense_error'] = 'Veuillez corriger les erreurs ci-dessous.';
            header('Location: ' . route('depense-edit') . '&id=' . $id, true, 303);
            exit;
        }

        $this->model->update($id, [
            'date_depense' => $date,
            'description' => $description,
            'montant' => (float) str_replace(',', '.', $montant),
            'categorie_id' => $categorieId,
        ]);

        $_SESSION['depense_success'] = 'Dépense modifiée avec succès.';
        redirectPage('depenses');
    }

    /**
     * Traitement de la suppression d'une dépense (POST uniquement).
     */
    public function delete(): void
    {
        $this->verifyCsrf();

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            $_SESSION['depense_error'] = 'Identifiant manquant pour la suppression.';
            redirectPage('depenses');
        }

        $expense = $this->model->getById($id);
        if (!$expense) {
            $_SESSION['depense_error'] = 'Dépense introuvable.';
            redirectPage('depenses');
        }

        $userId = (int) $this->account['id'];
        $isAdmin = ($this->account['role'] === 'admin');

        // Contrôle d'accès côté serveur
        if (!$isAdmin && (int) $expense['user_id'] !== $userId) {
            stopPage(403, 'Action non autorisée. Vous ne pouvez supprimer que vos propres dépenses.');
        }

        $this->model->delete($id);

        $_SESSION['depense_success'] = 'Dépense supprimée avec succès.';
        redirectPage('depenses');
    }

    /**
     * Validation côté serveur des données saisies pour une dépense.
     */
    private function validate(string $date, string $description, string $montant, int $categorieId): array
    {
        $errors = [];

        // 1. Validation de la date
        if ($date === '') {
            $errors['date_depense'] = 'La date de la dépense est obligatoire.';
        } else {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date) {
                $errors['date_depense'] = 'La date doit être valide au format AAAA-MM-JJ.';
            } else {
                $year = (int) $d->format('Y');
                if ($year < 2000 || $year > 2100) {
                    $errors['date_depense'] = 'L’année doit être comprise entre 2000 et 2100.';
                }
            }
        }

        // 2. Validation de la description
        if ($description === '') {
            $errors['description'] = 'La description est obligatoire.';
        } elseif (strlen($description) > 255) {
            $errors['description'] = 'La description ne doit pas dépasser 255 caractères.';
        }

        // 3. Validation du montant
        $montantNormalized = str_replace(',', '.', $montant);
        if ($montant === '' || !is_numeric($montantNormalized)) {
            $errors['montant'] = 'Le montant doit être une valeur numérique.';
        } elseif ((float) $montantNormalized <= 0) {
            $errors['montant'] = 'Le montant doit être strictement supérieur à 0.';
        } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $montantNormalized)) {
            $errors['montant'] = 'Le montant ne peut comporter que 2 chiffres après la virgule.';
        } elseif ((float) $montantNormalized > 9999999.99) {
            $errors['montant'] = 'Le montant ne peut pas dépasser 9 999 999,99 DT.';
        }

        // 4. Validation de la catégorie
        if ($categorieId <= 0) {
            $errors['categorie_id'] = 'Veuillez sélectionner une catégorie valide.';
        } else {
            $category = $this->model->getCategoryById($categorieId);
            if (!$category) {
                $errors['categorie_id'] = 'La catégorie sélectionnée est inexistante.';
            }
        }

        return $errors;
    }

    /**
     * Vérification stricte du jeton CSRF de session.
     */
    private function verifyCsrf(): void
    {
        $csrf = $_POST['csrf'] ?? '';
        if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string) $csrf)) {
            stopPage(403, 'Jeton CSRF invalide ou session expirée. Veuillez recharger la page.');
        }
    }
}
