# AgriGreen — Suivi 2 (Coaching 2026/2027)

**Cette version reprend le projet AgriGreen-GitHub-Validation-PHP-JS-Corrige.zip : les pages existantes, fichiers PHP, assets, authentification et modules agricoles ont été conservés.** Des ajouts ciblés répondent au nouveau mail de coaching.

## Démonstration prioritaire : Parcelles et Cultures

- **Deux entités reliées** : `parcelles.id` ← `cultures.parcelle_id` (FK `ON DELETE RESTRICT`). `parcelles.proprietaire_id` ← `users.id`.
- **Front Office** : `?page=parcelles`, `?page=ajouter-parcelle`, `?page=cultures`, `?page=archives`, `?page=statistiques` pour les agriculteurs.
- **Back Office nouveau** : `?page=admin-exploitations`, réservé aux administrateurs. Ajouter, modifier, archiver, restaurer et supprimer les deux entités ; afficher les jointures vers le propriétaire et la parcelle.
- **Contrôleurs POO** : `ParcelleController.php` et `AdminParcelleController.php`.
- **Modèles PDO** : `ParcelleModel.php`, `AdminParcelleModel.php` ; la même méthode `change()` réapplique les règles métier en FO et BO.
- **Vues actives** : `app/Views/front/pages/module-a.php` et `app/Views/back/pages/exploitations.php`.
- **Contrôles de saisie PHP** : `app/Validation/ParcelleInput.php`, `InputValidator.php` et vérifications métier dans `ParcelleModel.php`.
- **Contrôles de saisie JavaScript** : `public/js/validation-rules.js` + `public/js/form-validation.js`, chargés dans les deux layouts. Le serveur revalide même si JS est désactivé.
- **Jointures SQL réelles** : `AdminParcelleModel::cultures()` associe `cultures JOIN parcelles JOIN users`, et `ParcelleModel::list('cultures',...)` associe `cultures JOIN parcelles` pour le contrôle du propriétaire.

## Règles métier simples et avancées

| Type | Règle | Implémentation |
|---|---|---|
| Simple | Les noms, superficies et dates doivent être valides | `ParcelleInput` et JS |
| Simple | Une culture appartient à une parcelle du même agriculteur | `ParcelleModel::change()` |
| Simple | Une parcelle avec cultures actives ne peut pas être archivée | `ParcelleModel::change()` |
| Simple | Archiver les cultures avant la parcelle ; restaurer la parcelle avant les cultures | `ParcelleModel::change()` |
| Simple | Les relations doivent rester valides lors de la suppression | Clés étrangères `ON DELETE RESTRICT` |
| Avancée **implémentée** | Somme des surfaces des **cultures actives** ≤ superficie de la parcelle | `AreaRules::fits()`, `ParcelleModel::change()` et JS |
| Avancée **à discuter** | Rotation des cultures avec périodes d'occupation et dates de récolte | **Non implémentée** ; nécessite de définir chevauchements temporels et une date de fin |
| Avancée **à discuter** | Alertes d'irrigation liées à la météo et aux besoins en eau | **Non implémentée** |

**Hypothèse de la règle cumulée :** tant qu'une culture n'est pas archivée, elle occupe sa superficie en permanence. Deux cultures de 3 ha et 4 ha ne sont pas admises simultanément sur une parcelle de 5 ha. Si le tuteur souhaite gérer les rotations et les plantations successives, définir ensuite une date de récolte afin de gérer les périodes sans ambiguïté.

## Autres modules — Front et Back

| Entités liées | Front Office (agriculteur) | Back Office (admin) |
|---|---|---|
| Dépenses / catégories | CRUD dépenses avec `categorie_id` et JOIN SQL | CRUD catégories (`admin-categories`), suivi global (`admin-suivi-modules`) |
| Irrigation / arrosages | CRUD plans et historique CRUD arrosages | Suivi joint par le plan, la parcelle, l'utilisateur (`admin-suivi-modules`) |
| Équipements / maintenances | CRUD équipements et maintenances | Suivi joint de l'équipement et du nombre de maintenances |
| Résidus / demandes | CRUD annonces et demande/réponse | Modération (`admin-annonces`), suivi global des demandes |
| Conseils / articles | Consultation des articles publiés | CRUD des articles (`admin-articles`) |

Le Back Office de **Parcelles/Cultures** assure le CRUD complet des deux entités. Les autres modules possèdent déjà leur CRUD Front Office ; leur Back Office comporte les fonctions administratives ci-dessus (suivi/modération/gestion de catégorie selon le module). Ne pas prétendre que le Back Office offre le CRUD complet de toutes les entités agricoles si cela n'a pas été développé.

## Installation Windows et résolution de « Service indisponible »

1. Activer l'extension PHP `pdo_mysql` et démarrer le service **MySQL Server**, habituellement au port `3306`.
2. Définir `AGRIGREEN_DB_PASSWORD` dans les variables d'environnement de l'utilisateur Windows avec le mot de passe de votre installation MySQL, ou lancer `Lancer-AgriGreen.ps1` qui le demande pour la session courante, sans l'enregistrer dans le dépôt. Ne **jamais** publier ce mot de passe sur GitHub.
3. Ouvrir un **nouveau** terminal si une variable Windows vient d'être créée ; les anciens terminaux ne la voient pas.
4. Dans le dossier `AgriGreen`, exécuter `php tools/setup.php install` puis `php tests/verifier-modules.php`. L'installation crée les tables puis applique la migration idempotente `categorie_id` aux anciennes bases de données (ne supprime pas les anciennes dépenses).
5. Lancer `php -S 127.0.0.1:8012 router.php`, puis ouvrir `http://127.0.0.1:8012/`.
6. Créer un compte agriculteur. Pour disposer d'un admin de démonstration, exécuter `php tools/setup.php admin` et saisir l'adresse email du compte concerné. Se reconnecter ensuite.

> **Ne relancez pas `git push` sur `main`** pour installer le projet. Faites d'abord les tests sur une branche `feature/suivi2-parcelles-cultures`, puis une PR vers `dev`.

## Tests

```bat
php tests/test-validation.php
node tests/test-validation-js.cjs
php tests/test-suivi2.php
node tests/test-suivi2-js.cjs
php tests/smoke-rendu.php
php tools/setup.php install
php tests/verifier-modules.php
```

Les cinq premiers ne nécessitent pas MySQL. Les deux derniers ont besoin d'un vrai serveur MySQL et de ses identifiants.

Consultez `docs/SUIVI2-PLAN-ET-PREUVES.md` pour le scénario de soutenance, les propositions de règles, les tâches GitHub Project et la preuve attendue de vos commits/PR. La présence des fichiers ne démontre pas à elle seule que les tâches GitHub ont été assignées : il faut les créer réellement sur GitHub.
