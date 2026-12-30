<?php
declare(strict_types=1);

require_once __DIR__ . '/../Validation/ParcelleImage.php';

/**
 * Contrôleur Paramètres du compte (Front Office & Back Office) :
 * - Modification du profil (nom, e-mail)
 * - Photo de profil (téléversement sécurisé + suppression + livraison privée ?page=avatar)
 * - Changement de mot de passe avec mot de passe actuel + confirmation
 * - Changement de langue de l'interface (Français / English)
 */
final class SettingsController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        if ($page === 'langue') {
            $rawLang = $_POST['lang'] ?? $_GET['lang'] ?? 'fr';
            $lang = is_string($rawLang) && $rawLang === 'en' ? 'en' : 'fr';
            setAppLanguage($lang);
            $logged = currentAccount();
            if ($logged) {
                try {
                    (new UserController(database()))->updateLanguage((int) $logged['id'], $lang);
                } catch (Throwable) {
                    // Fallback silencieux sur session/cookie
                }
            }
            $back = $_POST['back'] ?? $_GET['back'] ?? 'index.php?page=accueil';
            if (!is_string($back) || !preg_match('/^index\.php(\?[A-Za-z0-9_=&%\-\.+]+)?$/', $back)) {
                $back = 'index.php?page=accueil';
            }
            header('Location: ' . $back, true, 303);
            exit;
        }

        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        $userId = (int) $account['id'];
        $users = new UserController(database());

        if ($page === 'avatar') {
            $this->sendAvatar($users, $userId);
        }

        $_SESSION['settings_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => $_SESSION['settings_notice'] ?? '',
            'csrf' => $_SESSION['settings_csrf'],
            'data' => [],
        ];
        unset($_SESSION['settings_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
                && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
                http_response_code(413);
                $context['error'] = 'La photo téléversée dépasse la taille autorisée par le serveur.';
            } else {
                $sentToken = $_POST['csrf'] ?? null;
                if (!is_string($sentToken) || !hash_equals($context['csrf'], $sentToken)) {
                    stopPage(403, 'Formulaire expiré. Rechargez la page.');
                }
                try {
                    $action = InputValidator::choice(
                        InputValidator::post('action'),
                        ['save_all', 'profile', 'avatar', 'remove_avatar', 'password', 'language'],
                        'Action'
                    );
                    if ($action === 'save_all') {
                        $name = InputValidator::username(InputValidator::post('name'));
                        $email = InputValidator::email(InputValidator::post('email'));
                        $lang = InputValidator::choice(InputValidator::post('lang'), ['fr', 'en'], 'Langue');
                        $users->updateProfile($userId, $name, $email);
                        $users->updateLanguage($userId, $lang);
                        setAppLanguage($lang);
                        if (!empty($_FILES['avatar']['name']) && (int) ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                            $image = ParcelleImage::read($_FILES['avatar'] ?? null, 'Photo de profil');
                            if ($image !== null) {
                                $users->updateAvatar($userId, $image);
                                $_SESSION['avatar_v'] = time();
                            }
                        }
                        $_SESSION['settings_notice'] = $lang === 'en'
                            ? 'Your profile settings have been saved.'
                            : 'Vos paramètres de profil ont été enregistrés.';
                    } elseif ($action === 'profile') {
                        $name = InputValidator::username(InputValidator::post('name'));
                        $email = InputValidator::email(InputValidator::post('email'));
                        $users->updateProfile($userId, $name, $email);
                        $_SESSION['settings_notice'] = 'Vos informations de profil ont été mises à jour.';
                    } elseif ($action === 'avatar') {
                        $image = ParcelleImage::read($_FILES['avatar'] ?? null, 'Photo de profil');
                        if ($image === null) {
                            throw new DomainException('Choisissez une image JPG, PNG ou WEBP.');
                        }
                        $users->updateAvatar($userId, $image);
                        $_SESSION['avatar_v'] = time();
                        $_SESSION['settings_notice'] = 'Votre photo de profil a été enregistrée.';
                    } elseif ($action === 'remove_avatar') {
                        $users->updateAvatar($userId, null);
                        $_SESSION['avatar_v'] = time();
                        $_SESSION['settings_notice'] = 'Votre photo de profil a été supprimée.';
                    } elseif ($action === 'password') {
                        $currentPwd = InputValidator::post('current_password', false);
                        $newPwd = InputValidator::password(InputValidator::post('password', false), true);
                        $confirmPwd = InputValidator::post('password_confirm', false);
                        if ($newPwd !== $confirmPwd) {
                            throw new DomainException('Les deux mots de passe ne correspondent pas.');
                        }
                        $newVersion = $users->updatePassword($userId, $currentPwd, $newPwd);
                        $_SESSION['session_version'] = $newVersion;
                        $_SESSION['settings_notice'] = 'Votre mot de passe a été modifié avec succès.';
                    } elseif ($action === 'language') {
                        $lang = InputValidator::choice(InputValidator::post('lang'), ['fr', 'en'], 'Langue');
                        $users->updateLanguage($userId, $lang);
                        setAppLanguage($lang);
                        $_SESSION['settings_notice'] = $lang === 'en'
                            ? 'Language switched to English.'
                            : 'La langue a été changée en français.';
                    }
                    redirectPage($page);
                } catch (DomainException $error) {
                    http_response_code(422);
                    $context['error'] = $error->getMessage();
                } catch (PDOException $error) {
                    $code = (int) ($error->errorInfo[1] ?? 0);
                    if ($code === 1062) {
                        http_response_code(409);
                        $context['error'] = 'Cet identifiant ou cette adresse e-mail est déjà utilisé.';
                    } elseif (in_array($code, [1153, 2006], true)) {
                        http_response_code(422);
                        $context['error'] = 'La photo dépasse la taille maximale acceptée par MySQL. Choisissez une image plus légère.';
                    } else {
                        error_log('SettingsController: PDOException [' . $error->getCode() . ']');
                        http_response_code(422);
                        $context['error'] = 'Impossible d’enregistrer la modification.';
                    }
                }
            }
        }

        $freshAccount = $users->byId($userId) ?: $account;
        $context['data'] = [
            'account' => $freshAccount,
            'lang' => currentLang(),
            'avatar_url' => !empty($freshAccount['has_avatar'])
                ? route('avatar') . '&v=' . (int) ($_SESSION['avatar_v'] ?? 1)
                : null,
        ];

        $layout = $zone === 'back' ? '/../Views/back/layout.php' : '/../Views/front/layout.php';
        require __DIR__ . $layout;
    }

    private function sendAvatar(UserController $users, int $userId): never
    {
        $image = $users->avatar($userId);
        if (!$image || !in_array($image['mime'], ParcelleImage::TYPES, true)) {
            http_response_code(404);
            exit;
        }
        session_write_close();
        header('Content-Type: ' . $image['mime']);
        header('Content-Length: ' . strlen($image['bytes']));
        header('Cache-Control: private, max-age=60');
        echo $image['bytes'];
        exit;
    }
}
