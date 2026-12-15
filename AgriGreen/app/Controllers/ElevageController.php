<?php
declare(strict_types=1);

require_once __DIR__ . '/../Validation/ParcelleImage.php';

/**
 * Contrôleur Élevage & Santé Animale :
 * - Front Office : ?page=elevage (cheptel, carnet vétérinaire, journal de production, export Excel privé)
 * - Média BLOB   : ?page=elevage-media&id=X
 * - Back Office  : ?page=admin-elevage (supervision globale, CRUD multi-agriculteurs, export Excel global)
 */
final class ElevageController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $db = database();
        $model = new ElevageModel($db);

        if ($page === 'elevage-media') {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $image = $id ? $model->photo($id) : null;
            if (!$image || !in_array($image['mime'], ParcelleImage::TYPES, true)) {
                http_response_code(404);
                exit;
            }
            session_write_close();
            header('Content-Type: ' . $image['mime']);
            header('Content-Length: ' . strlen($image['bytes']));
            header('Cache-Control: private, no-cache');
            echo $image['bytes'];
            exit;
        }

        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        $userId = (int) $account['id'];
        $isAdmin = $zone === 'back';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            ModuleExportService::handleExportIfRequested($db, 'elevage', $isAdmin ? null : $userId, $isAdmin);
        }

        $_SESSION['elevage_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'csrf' => $_SESSION['elevage_csrf'],
            'error' => '',
            'notice' => $_SESSION['elevage_notice'] ?? '',
            'data' => [],
        ];
        unset($_SESSION['elevage_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
                && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
                http_response_code(413);
                $context['error'] = 'La photo téléversée dépasse la taille autorisée par le serveur.';
            } else {
                $sent = $_POST['csrf'] ?? null;
                if (!is_string($sent) || !hash_equals($context['csrf'], $sent)) {
                    stopPage(403, 'Formulaire expiré. Rechargez la page.');
                }
                try {
                    $this->handlePost($db, $model, $userId, $isAdmin);
                    redirectPage($page);
                } catch (DomainException $error) {
                    http_response_code(422);
                    $context['error'] = $error->getMessage();
                } catch (PDOException $error) {
                    $code = (int) ($error->errorInfo[1] ?? 0);
                    if (in_array($code, [1153, 2006], true)) {
                        http_response_code(422);
                        $context['error'] = 'La photo dépasse la taille maximale acceptée par MySQL. Choisissez une image plus légère.';
                    } else {
                        error_log('ElevageController: PDOException [' . $error->getCode() . '] ' . $error->getMessage());
                        http_response_code(422);
                        $context['error'] = 'Opération impossible. Vérifiez votre saisie puis réessayez.';
                    }
                }
            }
        }

        $filters = $this->readFilters();
        $scopeOwner = $isAdmin ? null : $userId;

        $farmers = [];
        if ($isAdmin) {
            $farmers = $db->query("SELECT id, username, email FROM users WHERE role <> 'admin' ORDER BY username ASC")->fetchAll();
        }

        $context['data'] = [
            'animals' => $model->listAnimals($scopeOwner, $filters),
            'all_animals' => $model->listAnimals($scopeOwner, []),
            'vet_records' => $model->listVetRecords($scopeOwner),
            'productions' => $model->listProductions($scopeOwner),
            'reminders' => $model->upcomingAndOverdueReminders($scopeOwner, 7),
            'parcelles' => $model->parcellesForOwner($scopeOwner),
            'kpis' => $model->kpis($scopeOwner),
            'filters' => $filters,
            'farmers' => $farmers,
            'today' => date('Y-m-d'),
            'user_id' => $userId,
            'account' => $account,
        ];

        require __DIR__ . '/../Views/' . ($isAdmin ? 'back' : 'front') . '/layout.php';
    }

    private function handlePost(PDO $db, ElevageModel $model, int $actorId, bool $isAdmin): void
    {
        $action = InputValidator::choice(
            InputValidator::post('action'),
            ['create_animal', 'update_animal', 'delete_animal', 'create_vet', 'update_vet', 'delete_vet', 'create_prod', 'delete_prod'],
            'Action'
        );
        $scopeOwner = $isAdmin ? null : $actorId;

        if ($action === 'create_animal') {
            $ownerId = $actorId;
            if ($isAdmin && trim(InputValidator::post('owner_id')) !== '') {
                $ownerId = InputValidator::integer(InputValidator::post('owner_id'), 'Agriculteur');
                $chk = $db->prepare('SELECT 1 FROM users WHERE id = ?');
                $chk->execute([$ownerId]);
                if (!$chk->fetchColumn()) {
                    throw new DomainException('Agriculteur sélectionné introuvable.');
                }
            }
            $data = $this->validateAnimalInput();
            $image = ParcelleImage::read($_FILES['photo'] ?? null, 'Photo de l’animal / troupeau');
            $model->createAnimal($ownerId, $data, $image);
            $_SESSION['elevage_notice'] = 'Fiche d’élevage enregistrée avec succès.';
            return;
        }

        if ($action === 'update_animal') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Animal / Troupeau');
            $data = $this->validateAnimalInput();
            $image = ParcelleImage::read($_FILES['photo'] ?? null, 'Photo de l’animal / troupeau');
            $remove = InputValidator::post('remove_photo') === '1';
            $model->updateAnimal($id, $scopeOwner, $data, $image, $remove);
            if ($image !== null || $remove) {
                $_SESSION['elv_media_v'] = ((int) ($_SESSION['elv_media_v'] ?? 1)) + 1;
            }
            $_SESSION['elevage_notice'] = 'Fiche d’élevage mise à jour.';
            return;
        }

        if ($action === 'delete_animal') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Animal / Troupeau');
            $model->deleteAnimal($id, $scopeOwner);
            $_SESSION['elevage_notice'] = 'Fiche d’élevage supprimée.';
            return;
        }

        if ($action === 'create_vet') {
            $data = $this->validateVetInput();
            $model->createVetRecord($scopeOwner, $data);
            $_SESSION['elevage_notice'] = 'Intervention vétérinaire enregistrée dans le carnet sanitaire.';
            return;
        }

        if ($action === 'update_vet') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Intervention vétérinaire');
            $data = $this->validateVetInput();
            $model->updateVetRecord($id, $scopeOwner, $data);
            $_SESSION['elevage_notice'] = 'Intervention vétérinaire mise à jour.';
            return;
        }

        if ($action === 'delete_vet') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Intervention vétérinaire');
            $model->deleteVetRecord($id, $scopeOwner);
            $_SESSION['elevage_notice'] = 'Intervention vétérinaire supprimée.';
            return;
        }

        if ($action === 'create_prod') {
            $data = $this->validateProductionInput();
            $syncBirth = InputValidator::post('sync_effectif') === '1';
            $model->createProduction($scopeOwner, $data, $syncBirth);
            if ($data['type_production'] === 'Naissances' && $syncBirth) {
                $born = max(0, (int) round((float) $data['quantite']));
                $_SESSION['elevage_notice'] = 'Production enregistrée (+' . $born . ' naissance(s) ajoutée(s) automatiquement à l’effectif).';
            } else {
                $_SESSION['elevage_notice'] = 'Production animale enregistrée.';
            }
            return;
        }

        $id = InputValidator::integer(InputValidator::post('id'), 'Production');
        $model->deleteProduction($id, $scopeOwner);
        $_SESSION['elevage_notice'] = 'Enregistrement de production supprimé.';
    }

    private function validateAnimalInput(): array
    {
        $nom = InputValidator::text(InputValidator::post('nom'), 'Nom de l’animal / troupeau', 120, true);
        if (mb_strlen($nom, 'UTF-8') < 2) {
            throw new DomainException('Nom : au moins 2 caractères requis.');
        }
        $code = InputValidator::text(InputValidator::post('code_identification'), 'Code / Boucle d’identification', 60, false);
        $espece = InputValidator::choice(InputValidator::post('espece'), ElevageModel::ESPECES, 'Espèce');
        $race = InputValidator::text(InputValidator::post('race'), 'Race', 80, false);
        $effectif = InputValidator::integer(InputValidator::post('effectif'), 'Effectif (nombre de têtes / ruches)', 1, 100000);
        $sexe = InputValidator::choice(InputValidator::post('sexe'), ElevageModel::SEXES, 'Sexe / Composition');
        $destination = InputValidator::choice(InputValidator::post('destination'), ElevageModel::DESTINATIONS, 'Destination');
        $etatSante = InputValidator::choice(InputValidator::post('etat_sante'), ElevageModel::ETATS_SANTE, 'État de santé');

        $rawParcelle = trim(InputValidator::post('parcelle_id'));
        $parcelleId = $rawParcelle !== '' ? InputValidator::integer($rawParcelle, 'Parcelle / Pâturage') : null;

        $rawBirth = trim(InputValidator::post('date_naissance'));
        $dateNaissance = null;
        if ($rawBirth !== '') {
            $dateNaissance = InputValidator::date($rawBirth, 'Date de naissance / acquisition');
            if ($dateNaissance > date('Y-m-d')) {
                throw new DomainException('Règle métier : la date de naissance / acquisition ne peut pas être dans le futur.');
            }
        }

        $rawWeight = trim(InputValidator::post('poids_moyen_kg'));
        $poidsMoyen = $rawWeight !== ''
            ? InputValidator::decimal($rawWeight, 'Poids moyen (kg)', false, 6, 9999.99)
            : null;

        $rawRation = trim(InputValidator::post('ration_jour_kg'));
        $rationJour = $rawRation !== ''
            ? InputValidator::decimal($rawRation, 'Ration journalière (kg/jour)', true, 6, 99999.99)
            : null;

        $notes = InputValidator::text(InputValidator::post('notes'), 'Notes', 1500, false);

        return [
            'parcelle_id' => $parcelleId,
            'code_identification' => $code,
            'nom' => $nom,
            'espece' => $espece,
            'race' => $race,
            'effectif' => $effectif,
            'sexe' => $sexe,
            'date_naissance' => $dateNaissance,
            'poids_moyen_kg' => $poidsMoyen,
            'destination' => $destination,
            'etat_sante' => $etatSante,
            'ration_jour_kg' => $rationJour,
            'notes' => $notes,
        ];
    }

    private function validateVetInput(): array
    {
        $animalId = InputValidator::integer(InputValidator::post('animal_id'), 'Animal / Troupeau');
        $type = InputValidator::choice(InputValidator::post('type_intervention'), ElevageModel::TYPES_INTERVENTION, 'Type d’intervention');
        $date = InputValidator::date(InputValidator::post('date_intervention'), 'Date d’intervention');
        $today = date('Y-m-d');
        if ($date > $today) {
            throw new DomainException('Règle métier : la date d’intervention vétérinaire ne peut pas être dans le futur.');
        }

        $rawRappel = trim(InputValidator::post('prochain_rappel'));
        $prochainRappel = null;
        if ($rawRappel !== '') {
            $prochainRappel = InputValidator::date($rawRappel, 'Date du prochain rappel');
            if ($prochainRappel < $date) {
                throw new DomainException('Règle métier : le prochain rappel doit être postérieur ou égal à la date d’intervention.');
            }
        }

        $veterinaire = InputValidator::text(InputValidator::post('veterinaire'), 'Vétérinaire', 100, false);
        $rawCout = trim(InputValidator::post('cout'));
        $cout = $rawCout !== ''
            ? InputValidator::decimal($rawCout, 'Coût (DT)', true, 8, 99999999.99)
            : '0.00';
        $observations = InputValidator::text(InputValidator::post('observations'), 'Observations', 500, false);

        $rawEtat = trim(InputValidator::post('nouvel_etat_sante'));
        $nouvelEtat = '';
        if ($rawEtat !== '') {
            $nouvelEtat = InputValidator::choice($rawEtat, ElevageModel::ETATS_SANTE, 'État de santé');
        }

        return [
            'animal_id' => $animalId,
            'type_intervention' => $type,
            'date_intervention' => $date,
            'prochain_rappel' => $prochainRappel,
            'veterinaire' => $veterinaire,
            'cout' => $cout,
            'observations' => $observations,
            'nouvel_etat_sante' => $nouvelEtat,
        ];
    }

    private function validateProductionInput(): array
    {
        $animalId = InputValidator::integer(InputValidator::post('animal_id'), 'Animal / Troupeau');
        $type = InputValidator::choice(InputValidator::post('type_production'), ElevageModel::TYPES_PRODUCTION, 'Type de production');
        $quantite = InputValidator::decimal(InputValidator::post('quantite'), 'Quantité produite', false, 8, 9999999.99);
        if ($type === 'Naissances' || $type === 'Œufs') {
            if (floor((float) $quantite) != (float) $quantite || (int) $quantite < 1) {
                throw new DomainException('Règle métier : pour « ' . $type . ' », saisissez un nombre entier positif.');
            }
        }
        $date = InputValidator::date(InputValidator::post('date_production'), 'Date de production');
        if ($date > date('Y-m-d')) {
            throw new DomainException('Règle métier : la date de production ne peut pas être dans le futur.');
        }
        $notes = InputValidator::text(InputValidator::post('qualite_notes'), 'Notes qualité', 250, false);

        return [
            'animal_id' => $animalId,
            'type_production' => $type,
            'quantite' => $quantite,
            'date_production' => $date,
            'qualite_notes' => $notes,
        ];
    }

    private function readFilters(): array
    {
        $str = static fn(string $k, int $max = 100): string => is_string($_GET[$k] ?? null)
            ? trim(mb_substr($_GET[$k], 0, $max, 'UTF-8'))
            : '';
        $espece = $str('espece', 50);
        if ($espece !== '' && !in_array($espece, ElevageModel::ESPECES, true)) {
            $espece = '';
        }
        $sante = $str('etat_sante', 40);
        if ($sante !== '' && !in_array($sante, ElevageModel::ETATS_SANTE, true)) {
            $sante = '';
        }
        $parcelleId = filter_input(INPUT_GET, 'parcelle_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $ownerFilter = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

        return [
            'q' => $str('q', 100),
            'espece' => $espece,
            'etat_sante' => $sante,
            'parcelle_id' => $parcelleId,
            'user_id' => $ownerFilter,
        ];
    }
}
