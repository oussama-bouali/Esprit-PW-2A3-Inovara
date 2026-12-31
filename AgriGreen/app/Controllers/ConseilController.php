<?php
declare(strict_types=1);

final class ConseilController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $model = new ArticleModel(database());
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $page === 'conseils') {
            ModuleExportService::handleExportIfRequested(database(), 'conseils', null, false);
        }
        $account = currentAccount();
        $isAdmin = $account !== null && $account['role'] === 'admin';

        if ($page === 'conseil' || isset($_GET['id'])) {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $article = $id ? $model->findById((int) $id, !$isAdmin) : null;

            if (!$article) {
                http_response_code(404);
                $context = [
                    'page' => 'conseil',
                    'title' => 'Article introuvable',
                    'data' => [
                        'article' => null,
                        'related' => [],
                        'is_admin' => $isAdmin,
                        'is_draft_preview' => false,
                    ],
                ];
                $file = 'conseil-detail';
                require __DIR__ . '/../Views/front/layout.php';
                return;
            }

            $isPreview = $isAdmin && (($_GET['preview'] ?? '') === '1' || $article['statut'] !== 'Publié');
            if ($article['statut'] === 'Publié' && !$isPreview) {
                $model->incrementViews((int) $article['id']);
                $article['views'] = (int) ($article['views'] ?? 0) + 1;
            }

            $relatedSearch = $model->searchPublic([
                'categorie_id' => (int) ($article['categorie_id'] ?? 0),
                'sort' => 'newest',
            ], 1, 4);
            $related = array_values(array_filter(
                $relatedSearch['items'],
                static fn(array $row): bool => (int) $row['id'] !== (int) $article['id']
            ));
            $related = array_slice($related, 0, 3);

            $article = ag_localize_article($article);
            $related = ag_localize_articles($related);

            $context = [
                'page' => 'conseil',
                'title' => (string) $article['titre'],
                'data' => [
                    'article' => $article,
                    'related' => $related,
                    'is_admin' => $isAdmin,
                    'is_draft_preview' => $article['statut'] !== 'Publié',
                ],
            ];
            $file = 'conseil-detail';
            require __DIR__ . '/../Views/front/layout.php';
            return;
        }

        $rawQuery = $_GET['q'] ?? '';
        $q = is_string($rawQuery) ? trim(mb_substr($rawQuery, 0, 100, 'UTF-8')) : '';
        $categoryId = filter_input(INPUT_GET, 'categorie_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $rawSort = $_GET['sort'] ?? 'newest';
        $sort = is_string($rawSort) && in_array($rawSort, ['newest', 'oldest', 'views'], true) ? $rawSort : 'newest';
        $currentPage = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

        $filters = [
            'q' => $q,
            'categorie_id' => $categoryId,
            'sort' => $sort,
        ];
        $search = $model->searchPublic($filters, $currentPage, 9);
        $categories = $model->categories();
        if (currentLang() === 'en') {
            $search['items'] = ag_localize_articles($search['items']);
            foreach ($categories as &$cat) {
                if (isset($cat['nom'])) {
                    $cat['nom'] = ag_localize_article_category((string) $cat['nom']);
                }
            }
            unset($cat);
        }

        $context = [
            'page' => $page,
            'title' => $title,
            'data' => [
                'articles' => $search['items'],
                'categories' => $categories,
                'filters' => $filters,
                'pagination' => [
                    'total' => $search['total'],
                    'page' => $search['page'],
                    'per_page' => $search['per_page'],
                    'total_pages' => $search['total_pages'],
                ],
                'is_admin' => $isAdmin,
            ],
        ];
        require __DIR__ . '/../Views/front/layout.php';
    }
}
