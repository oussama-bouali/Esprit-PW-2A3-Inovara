# AgriGreen · Inovara

AgriGreen est un projet d’agriculture durable en Tunisie réalisé en PHP MVC. Un agriculteur gère ses parcelles et ses cultures. L’administrateur gère les comptes et leurs rôles. L’accueil est public. Les écrans d’irrigation, de résidus, de conseils, de matériel et de dépenses contiennent encore des démonstrations.

## Ouvrir sur Windows

1. Clonez le dépôt avec un compte GitHub autorisé et ouvrez le dossier `AgriGreen` du clone. Pendant la revue, sélectionnez la branche `feature/module-a-parcelles-cultures`. Après la fusion de la PR, utilisez `main`.
2. Double-cliquez sur **Demarrer-AgriGreen.cmd**. Il faut PHP 8.1 ou supérieur avec PDO SQLite. Le lanceur cherche XAMPP puis PHP dans le PATH. Il crée la base locale au premier lancement et conserve les données lors des lancements suivants.
3. Gardez la fenêtre ouverte. Dans votre navigateur, ouvrez **http://127.0.0.1:8012/**, cliquez sur **S’inscrire**, puis connectez-vous.
4. Pour préparer un premier administrateur, inscrivez un deuxième compte. Ouvrez CMD dans le dossier `AgriGreen` et exécutez `Demarrer-AgriGreen.cmd admin`. Entrez l’e-mail de ce deuxième compte, puis reconnectez-le. Les créations, modifications de rôles et suppressions suivantes se font depuis **Utilisateurs**.
5. Pour arrêter le serveur, appuyez sur **Ctrl+C** dans la fenêtre du lanceur. Les données SQLite sont dans `.agrigreen-local/validation.sqlite` à la racine du clone. Git ignore ce dossier.

## Installer avec MySQL ou MariaDB

Créez une base UTF-8 dédiée (par exemple `agrigreen`) et un compte SQL ayant les permissions de création de tables et d’écriture sur cette base. Avec PHP 8.1+ et PDO MySQL, ouvrez **CMD** dans le dossier `AgriGreen`. Remplacez le nom de compte et le mot de passe par les valeurs de votre machine. Voici le chemin PHP de la machine de développement.

```cmd
set "AGRIGREEN_DSN=mysql:host=127.0.0.1;port=3306;dbname=agrigreen;charset=utf8mb4"
set "AGRIGREEN_DB_USER=agrigreen"
set "AGRIGREEN_DB_PASSWORD=votre_mot_de_passe_local"
D:\xammp\php\php.exe tools\setup.php install
D:\xammp\php\php.exe -S 127.0.0.1:8012 router.php
```

L’installation crée les tables `users`, `parcelles` et `cultures`. Les scripts SQL se trouvent dans `AgriGreen/docs`. Pour accorder le rôle administrateur, exécutez `php tools/setup.php admin` avec le même PHP et les mêmes variables de connexion. Utilisez une base neuve pour la validation si votre ancien prototype emploie un autre schéma.

## Parcours et architecture

| Espace | Fonctions intégrées |
| --- | --- |
| Visiteur | Accueil, inscription d’un agriculteur et connexion par e-mail |
| Agriculteur | Ajout et modification de ses parcelles et cultures, archivage, restauration, suppression depuis les archives, statistiques |
| Administrateur | Créer, consulter, modifier et supprimer les comptes, attribuer les rôles, réinitialiser un mot de passe et invalider les anciennes sessions |

`AgriGreen/index.php` reçoit la requête et applique les droits d’accès de la route. Les contrôleurs traitent les formulaires, le modèle utilisateur représente le compte et les vues génèrent le HTML. Les sessions expirent après 30 minutes d’inactivité. Chaque écriture de formulaire vérifie son jeton CSRF. Les liens entre cultures, parcelles et propriétaires sont conservés en base.

Le [scénario de validation et le plan du tableau GitHub](AgriGreen/docs/validation-equipe.md) expliquent les essais et le partage du travail. Les [règles de ton module Parcelles et cultures](AgriGreen/docs/module-a.md) décrivent les données et les opérations attendues.
