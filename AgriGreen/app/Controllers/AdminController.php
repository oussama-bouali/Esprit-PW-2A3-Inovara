<?php
declare(strict_types=1);

final class AdminController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $account = currentAccount();
        if (!$account || $account['role'] !== 'admin') {
            stopPage(403, 'Accès réservé aux administrateurs.');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !empty($_GET['export'])) {
            $expMod = match ($page) {
                'admin' => 'admin-global',
                'admin-articles' => 'conseils',
                'admin-categories' => 'depenses',
                default => '',
            };
            if ($expMod !== '') {
                ModuleExportService::handleExportIfRequested(database(), $expMod, null, true);
            }
        }

        $context = [
            'page' => $page,
            'title' => $title,
            'data' => [],
            'error' => '',
            'notice' => $_SESSION['admin_notice'] ?? '',
            'form' => [],
            'editing_article' => null,
        ];
        unset($_SESSION['admin_notice']);

        $adminPages = ['admin-articles', 'admin-annonces', 'admin-categories'];
        $articleFilters = $page === 'admin-articles' ? $this->readArticleFilters() : [];

        if (in_array($page, $adminPages, true)) {
            $_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
            $context['csrf'] = $_SESSION['admin_csrf'];

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
                    && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
                    http_response_code(413);
                    $context['error'] = 'Le fichier téléversé dépasse la taille maximale autorisée par le serveur (5 Mo maximum).';
                } else {
                    $token = $_POST['csrf'] ?? '';
                    if (!is_string($token) || !hash_equals($_SESSION['admin_csrf'], $token)) {
                        stopPage(403, 'Formulaire expiré.');
                    }
                    $get = static fn(string $key): string => InputValidator::post($key);
                    try {
                        $action = $get('action');
                        $id = $action === 'create' ? 0 : InputValidator::integer($get('id'), 'Identifiant');

                        if ($page === 'admin-articles') {
                            $articleValues = [
                                'titre' => $get('titre'),
                                'categorie_id' => $get('categorie_id'),
                                'categorie' => $_POST['categorie'] ?? '',
                                'contenu' => $get('contenu'),
                                'statut' => $get('statut'),
                            ];
                            $context['form'] = $articleValues + ['action' => $action, 'id' => $id];
                            $removeImage = ($get('remove_image') === '1');
                            (new ArticleModel(database()))->save(
                                (int) $_SESSION['user_id'],
                                $action,
                                $id,
                                $articleValues,
                                $_FILES['image'] ?? null,
                                $removeImage
                            );
                            $_SESSION['admin_notice'] = match ($action) {
                                'create' => 'Article écologique créé avec succès.',
                                'update' => 'Article écologique mis à jour avec succès.',
                                'delete' => 'Article écologique supprimé avec succès.',
                                default => 'Modification enregistrée.',
                            };
                            $this->redirectAdminArticles($articleFilters);
                        } elseif ($page === 'admin-categories') {
                            (new AdminModuleModel(database()))->saveCategory($action, $id, $get('nom'), $get('description'));
                        } else {
                            (new AdminModuleModel(database()))->moderate($action, $id);
                        }
                        $_SESSION['admin_notice'] = 'Modification enregistrée.';
                        redirectPage($page);
                    } catch (DomainException $error) {
                        http_response_code(422);
                        $context['error'] = $error->getMessage();
                    } catch (PDOException $error) {
                        error_log('Admin: PDOException [' . $error->getCode() . ']');
                        http_response_code(422);
                        $context['error'] = 'Opération impossible : doublon ou données liées.';
                    } catch (RuntimeException $error) {
                        error_log('Admin: RuntimeException [' . $error->getMessage() . ']');
                        http_response_code(500);
                        $context['error'] = $error->getMessage();
                    }
                }
            }
        }

        if ($page === 'admin-articles') {
            $articleModel = new ArticleModel(database());
            $categories = $articleModel->categories();
            $stats = $articleModel->statistics();
            $search = $articleModel->searchAdmin($articleFilters, $articleFilters['p'], 6);

            $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            if (!$editId && ($context['form']['action'] ?? '') === 'update' && !empty($context['form']['id'])) {
                $editId = (int) $context['form']['id'];
            }
            $editingArticle = $editId ? $articleModel->findById($editId, false) : null;

            $context['editing_article'] = $editingArticle;
            $context['data']['article_categories'] = $categories;
            $context['data']['article_stats'] = $stats;
            $context['data']['article_search'] = $search;
            $context['data']['article_records'] = $search['items'];
            $context['data']['filters'] = $articleFilters;
        } elseif ($page === 'admin-annonces') {
            $context['data']['annonce_records'] = (new AdminModuleModel(database()))->annonces();
        } elseif ($page === 'admin-categories') {
            $model = new AdminModuleModel(database());
            try {
                $search = InputValidator::text(is_string($_GET['q'] ?? null) ? $_GET['q'] : '', 'Recherche', 80, false);
            } catch (DomainException $error) {
                $search = '';
                $context['error'] = $error->getMessage();
            }
            $usage = is_string($_GET['usage'] ?? null) ? $_GET['usage'] : 'all';
            if (!in_array($usage, ['all','used','rare','unused'], true)) $usage = 'all';
            $analytics = $model->categoryAnalytics($search, $usage);
            $context['data']['category_records'] = $analytics['rows'];
            $context['data']['category_stats'] = $analytics['stats'];
            $context['data']['category_filter'] = ['q'=>$search,'usage'=>$usage];
            $context['data']['category_chart'] = array_map(static fn(array $r): array => [
                'label'=>$r['nom'],'total'=>$r['total_amount'],'count'=>$r['expense_count'],
            ],$analytics['all_rows']);
            $context['data']['usage_chart'] = [
                ['label'=>'Utilisées','total'=>$analytics['stats']['used_categories']],
                ['label'=>'Inutilisées','total'=>$analytics['stats']['unused_categories']],
            ];
            if (isset($_GET['category_id'])) {
                try {
                    $categoryId=InputValidator::integer(is_string($_GET['category_id'])?$_GET['category_id']:'','Catégorie');
                    $context['data']['category_detail']=$model->categoryDetails($categoryId);
                    if (!$context['data']['category_detail']) $context['error']='Catégorie introuvable.';
                } catch (DomainException $error) { $context['error']=$error->getMessage(); }
            }
        } elseif ($page === 'admin') {
            $db = database();
            $parcelleModel = new AdminParcelleModel($db);
            $irrigationModel = new IrrigationModel($db);
            $equipementModel = new EquipementModel($db);
            $context['data']['parcelle_records'] = $parcelleModel->parcelles();
            $context['data']['culture_records'] = $parcelleModel->cultures();
            $context['data']['article_records'] = (new ArticleModel($db))->all(false);
            $context['data']['annonce_records'] = (new AdminModuleModel($db))->annonces();
            $context['data']['category_records'] = (new AdminModuleModel($db))->categories();
            $context['data']['irrigation_kpis'] = $irrigationModel->kpis(null);
            $context['data']['equipement_records'] = $equipementModel->allForAdmin();
            $context['data']['maintenance_records'] = $equipementModel->allMaintenancesForAdmin();
            $context['data']['elevage_kpis'] = (new ElevageModel($db))->kpis(null);
            $context['data']['forum_kpis'] = (new ForumModel($db))->kpis(null);
            $context['data']['boutique_kpis'] = (new BoutiqueModel($db))->kpis(null);
            try {
                $context['data']['support_unread'] = (new SupportModel($db))->unreadCountForAdmin();
            } catch (Throwable $ignored) {
                $context['data']['support_unread'] = 0;
            }
            $context['data']['users_count'] = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $context['data']['farmers_count'] = (int) $db->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")->fetchColumn();
            $context['data']['banned_users_count'] = (int) $db->query('SELECT COUNT(*) FROM users WHERE COALESCE(is_banned, 0) = 1')->fetchColumn();
            $context['data']['recent_users'] = $db->query(
                'SELECT id, username, email, role, COALESCE(is_banned, 0) AS is_banned, created_at FROM users ORDER BY id DESC LIMIT 5'
            )->fetchAll();
            $expenseSummary = $db->query('SELECT COUNT(*) AS cnt, COALESCE(SUM(montant), 0) AS total FROM depenses')->fetch() ?: ['cnt' => 0, 'total' => 0];
            $context['data']['expenses_count'] = (int) $expenseSummary['cnt'];
            $context['data']['expenses_total'] = (float) $expenseSummary['total'];
            $context['data']['expenses_monthly'] = array_reverse($db->query(
                "SELECT SUBSTR(date_depense, 1, 7) AS ym, COALESCE(SUM(montant), 0) AS total, COUNT(*) AS cnt
                 FROM depenses GROUP BY ym ORDER BY ym DESC LIMIT 6"
            )->fetchAll());
        }

        require __DIR__ . '/../Views/back/layout.php';
    }

    private function readArticleFilters(): array
    {
        $rawQuery = $_GET['q'] ?? '';
        $q = is_string($rawQuery) ? trim(mb_substr($rawQuery, 0, 100, 'UTF-8')) : '';
        $categoryId = filter_input(INPUT_GET, 'categorie_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $rawStatus = $_GET['statut'] ?? '';
        $status = is_string($rawStatus) && in_array($rawStatus, ['Brouillon', 'Publié'], true) ? $rawStatus : '';
        $rawSort = $_GET['sort'] ?? 'newest';
        $sort = is_string($rawSort) && in_array($rawSort, ['newest', 'oldest'], true) ? $rawSort : 'newest';
        $pageNum = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

        return [
            'q' => $q,
            'categorie_id' => $categoryId,
            'statut' => $status,
            'sort' => $sort,
            'p' => $pageNum,
        ];
    }

    private function redirectAdminArticles(array $filters): never
    {
        $query = [];
        if (($filters['q'] ?? '') !== '') {
            $query['q'] = $filters['q'];
        }
        if (($filters['categorie_id'] ?? 0) > 0) {
            $query['categorie_id'] = (int) $filters['categorie_id'];
        }
        if (($filters['statut'] ?? '') !== '') {
            $query['statut'] = $filters['statut'];
        }
        if (($filters['sort'] ?? 'newest') !== 'newest') {
            $query['sort'] = $filters['sort'];
        }
        if (($filters['p'] ?? 1) > 1) {
            $query['p'] = (int) $filters['p'];
        }
        $location = route('admin-articles') . ($query ? '&' . http_build_query($query) : '');
        header('Location: ' . $location, true, 303);
        exit;
    }
}
