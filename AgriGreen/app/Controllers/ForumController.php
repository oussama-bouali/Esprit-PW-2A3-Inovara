<?php
declare(strict_types=1);

/**
 * Contrôleur Forum d'Entraide Agricole (FO ?page=forum & BO ?page=admin-forum) :
 * - Publication de questions avec acceptation obligatoire du règlement agricole (accept_rules = 1)
 * - Réponses communautaires entre agriculteurs + validation de la meilleure réponse (Résolu)
 * - Modération Admin : supprimer un sujet/une réponse, bannir/débannir ou supprimer un utilisateur
 * - Export Excel (.xlsx) harmonisé
 */
final class ForumController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        $db = database();
        $model = new ForumModel($db);
        $userId = (int) $account['id'];
        $isAdmin = $zone === 'back';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            ModuleExportService::handleExportIfRequested($db, 'forum', $isAdmin ? null : $userId, $isAdmin);
        }

        $_SESSION['forum_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'csrf' => $_SESSION['forum_csrf'],
            'error' => '',
            'notice' => $_SESSION['forum_notice'] ?? '',
            'data' => [],
        ];
        unset($_SESSION['forum_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $sent = $_POST['csrf'] ?? null;
            if (!is_string($sent) || !hash_equals($context['csrf'], $sent)) {
                stopPage(403, 'Formulaire expiré. Rechargez la page.');
            }
            try {
                if ($isAdmin) {
                    $this->handleAdminPost($db, $model, $account);
                } else {
                    $this->handleFarmerPost($model, $userId);
                }
                redirectPage($page);
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            } catch (PDOException $error) {
                error_log('ForumController: PDOException [' . $error->getCode() . '] ' . $error->getMessage());
                http_response_code(422);
                $context['error'] = 'Opération impossible. Vérifiez votre saisie puis réessayez.';
            }
        }

        $filters = $this->readFilters();
        $topics = $model->listTopics($filters, $isAdmin);

        if ($isAdmin) {
            $users = new UserController($db);
            $context['data'] = [
                'topics' => $topics,
                'kpis' => $model->kpis(null),
                'banned_users' => $users->bannedUsers(),
                'filters' => $filters,
                'categories' => ForumModel::CATEGORIES,
                'account' => $account,
            ];
            require __DIR__ . '/../Views/back/layout.php';
            return;
        }

        $context['data'] = [
            'topics' => $topics,
            'kpis' => $model->kpis(null),
            'my_kpis' => $model->kpis($userId),
            'filters' => $filters,
            'categories' => ForumModel::CATEGORIES,
            'user_id' => $userId,
        ];
        require __DIR__ . '/../Views/front/layout.php';
    }

    private function handleFarmerPost(ForumModel $model, int $userId): void
    {
        $action = InputValidator::choice(
            InputValidator::post('action'),
            ['create_topic', 'delete_topic', 'reply', 'delete_reply', 'mark_best'],
            'Action'
        );

        if ($action === 'create_topic') {
            if (InputValidator::post('accept_rules') !== '1') {
                throw new DomainException('Vous devez accepter le règlement du Forum agricole avant de publier.');
            }
            $titre = InputValidator::text(InputValidator::post('titre'), 'Titre de la question', 160, true);
            if (mb_strlen($titre, 'UTF-8') < 5) {
                throw new DomainException('Titre de la question : au moins 5 caractères requis.');
            }
            $categorie = InputValidator::choice(InputValidator::post('categorie'), ForumModel::CATEGORIES, 'Catégorie');
            $contenu = InputValidator::text(InputValidator::post('contenu'), 'Détails de la question', 3000, true);
            if (mb_strlen($contenu, 'UTF-8') < 10) {
                throw new DomainException('Détails de la question : au moins 10 caractères requis.');
            }
            $model->createTopic($userId, $titre, $categorie, $contenu);
            $_SESSION['forum_notice'] = 'Votre question a été publiée sur le Forum d’entraide agricole.';
            return;
        }

        if ($action === 'delete_topic') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Sujet');
            $model->deleteTopic($id, $userId);
            $_SESSION['forum_notice'] = 'Question supprimée.';
            return;
        }

        if ($action === 'reply') {
            $sujetId = InputValidator::integer(InputValidator::post('sujet_id'), 'Sujet');
            $contenu = InputValidator::text(InputValidator::post('contenu'), 'Réponse', 2500, true);
            if (mb_strlen($contenu, 'UTF-8') < 3) {
                throw new DomainException('Réponse : saisissez au moins 3 caractères.');
            }
            $model->createReply($userId, $sujetId, $contenu);
            $_SESSION['forum_notice'] = 'Votre réponse a été publiée.';
            return;
        }

        if ($action === 'delete_reply') {
            $replyId = InputValidator::integer(InputValidator::post('reply_id'), 'Réponse');
            $model->deleteReply($replyId, $userId);
            $_SESSION['forum_notice'] = 'Réponse supprimée.';
            return;
        }

        $sujetId = InputValidator::integer(InputValidator::post('sujet_id'), 'Sujet');
        $replyId = InputValidator::integer(InputValidator::post('reply_id'), 'Réponse');
        $model->markBestReply($userId, $sujetId, $replyId);
        $_SESSION['forum_notice'] = 'Meilleure réponse validée : la question est marquée comme « Résolu ».';
    }

    private function handleAdminPost(PDO $db, ForumModel $model, array $adminAccount): void
    {
        $action = InputValidator::choice(
            InputValidator::post('action'),
            ['admin_delete_topic', 'admin_delete_reply', 'admin_ban', 'admin_delete_topic_and_ban', 'admin_delete_reply_and_ban', 'admin_delete_user', 'admin_unban'],
            'Action'
        );
        $adminId = (int) $adminAccount['id'];
        $users = new UserController($db);

        if ($action === 'admin_delete_topic') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Sujet');
            $model->deleteTopic($id, null);
            $_SESSION['forum_notice'] = 'Sujet supprimé par la modération.';
            return;
        }

        if ($action === 'admin_delete_reply') {
            $replyId = InputValidator::integer(InputValidator::post('reply_id'), 'Réponse');
            $model->deleteReply($replyId, null);
            $_SESSION['forum_notice'] = 'Réponse supprimée par la modération.';
            return;
        }

        if ($action === 'admin_ban') {
            $targetUserId = InputValidator::integer(InputValidator::post('user_id'), 'Utilisateur');
            $reason = InputValidator::text(InputValidator::post('ban_reason'), 'Motif', 250, false);
            $users->banUser($adminId, $targetUserId, $reason);
            $_SESSION['forum_notice'] = 'Utilisateur banni et session révoquée immédiatement.';
            return;
        }

        if ($action === 'admin_delete_topic_and_ban') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Sujet');
            $reason = InputValidator::text(InputValidator::post('ban_reason'), 'Motif', 250, false);
            $deleted = $model->deleteTopic($id, null);
            if ($deleted && !empty($deleted['user_id'])) {
                $users->banUser($adminId, (int) $deleted['user_id'], $reason);
            }
            $_SESSION['forum_notice'] = 'Sujet supprimé et auteur banni avec succès.';
            return;
        }

        if ($action === 'admin_delete_reply_and_ban') {
            $replyId = InputValidator::integer(InputValidator::post('reply_id'), 'Réponse');
            $reason = InputValidator::text(InputValidator::post('ban_reason'), 'Motif', 250, false);
            $deleted = $model->deleteReply($replyId, null);
            if ($deleted && !empty($deleted['user_id'])) {
                $users->banUser($adminId, (int) $deleted['user_id'], $reason);
            }
            $_SESSION['forum_notice'] = 'Réponse supprimée et auteur banni avec succès.';
            return;
        }

        if ($action === 'admin_delete_user') {
            $targetUserId = InputValidator::integer(InputValidator::post('user_id'), 'Utilisateur');
            if ($targetUserId === $adminId) {
                throw new DomainException('Vous ne pouvez pas supprimer votre propre compte administrateur.');
            }
            $target = $users->byId($targetUserId);
            if (!$target) {
                throw new DomainException('Compte utilisateur introuvable.');
            }
            if (($target['role'] ?? '') === 'admin') {
                throw new DomainException('Impossible de supprimer un compte administrateur depuis le forum.');
            }
            // Nettoyer les tables sans CASCADE (ex. parcelles) avant suppression définitive du compte
            $db->prepare('DELETE FROM parcelles WHERE proprietaire_id = ?')->execute([$targetUserId]);
            $db->prepare('DELETE FROM users WHERE id = ?')->execute([$targetUserId]);
            $_SESSION['forum_notice'] = 'Le compte utilisateur et ses publications ont été supprimés définitivement.';
            return;
        }

        $targetUserId = InputValidator::integer(InputValidator::post('user_id'), 'Utilisateur');
        $users->unbanUser($targetUserId);
        $_SESSION['forum_notice'] = 'Le compte utilisateur a été débanni.';
    }

    private function readFilters(): array
    {
        $str = static fn(string $k, int $max = 100): string => is_string($_GET[$k] ?? null)
            ? trim(mb_substr($_GET[$k], 0, $max, 'UTF-8'))
            : '';

        $cat = $str('categorie', 60);
        if ($cat !== '' && !in_array($cat, ForumModel::CATEGORIES, true)) {
            $cat = '';
        }
        $statut = $str('statut', 24);
        if ($statut !== '' && !in_array($statut, ForumModel::STATUTS, true)) {
            $statut = '';
        }
        $sort = $str('sort', 20);
        if (!in_array($sort, ['newest', 'active', 'unanswered'], true)) {
            $sort = 'newest';
        }

        return [
            'q' => $str('q', 100),
            'categorie' => $cat,
            'statut' => $statut,
            'sort' => $sort,
        ];
    }
}
