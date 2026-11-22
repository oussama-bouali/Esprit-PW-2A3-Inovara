# AgriGreen · Inovara

AgriGreen est un projet d’agriculture durable en Tunisie réalisé en PHP MVC. Un agriculteur gère ses parcelles et ses cultures. L’administrateur gère les comptes et leurs rôles. L’accueil est public. Les écrans d’irrigation, de résidus, de conseils, de matériel et de dépenses contiennent encore des démonstrations.

## Ouvrir sur Windows

1. Clonez le dépôt avec un compte GitHub autorisé et ouvrez le dossier `AgriGreen` du clone. Pendant la revue, sélectionnez la branche `feature/module-a-parcelles-cultures`. Après la fusion de la PR, utilisez `main`.
2. Dans XAMPP, démarrez **Apache** et **MySQL**. Ouvrez **http://localhost/phpmyadmin/**. Sur cette machine, le service MySQL de XAMPP utilise MariaDB sur le port 3306.
3. Double-cliquez sur **Demarrer-AgriGreen.cmd** (PHP 8.1+ avec PDO MySQL). Le lanceur crée la base locale `agrigreen` et les tables du projet. L’ancien fichier local, s’il existe, est importé une seule fois dans les tables vides, avec ses identifiants et mots de passe hachés. Cette importation initiale nécessite aussi PDO SQLite.
4. Gardez la fenêtre ouverte et accédez à **http://127.0.0.1:8012/**. Dans phpMyAdmin, choisissez **agrigreen**, puis **users**, **parcelles** ou **cultures** et cliquez sur **Parcourir**. Actualisez après une opération sur le site.
5. Pour promouvoir un compte déjà inscrit, ouvrez CMD dans le dossier AgriGreen et lancez `Demarrer-AgriGreen.cmd admin`. Pour arrêter le site, utilisez Ctrl+C dans la fenêtre du serveur.

## Configuration MySQL

La configuration PDO centralisée se trouve dans `AgriGreen/config/database.php`. Les valeurs par défaut correspondent à XAMPP local (127.0.0.1, port 3306, base agrigreen, utilisateur root). Pour une autre installation, créez la base dans phpMyAdmin et définissez `AGRIGREEN_DSN`, `AGRIGREEN_DB_USER` et `AGRIGREEN_DB_PASSWORD` dans le terminal qui lance le site. Exemple de DSN : `mysql:host=127.0.0.1;port=3306;dbname=agrigreen;charset=utf8mb4`. Le mode configuré installe le schéma dans la base choisie, sans import automatique de données locales.
Pour une installation manuelle avec phpMyAdmin, sélectionnez la base puis importez `AgriGreen/docs/users.sql` et ensuite `AgriGreen/docs/module-a.sql`. Les rôles SQL `user` et `admin` correspondent à Agriculteur et Administrateur. Le champ `password` contient une empreinte. La colonne supplémentaire `session_version` permet de révoquer les sessions.

## Parcours et architecture

| Espace | Fonctions intégrées |
| --- | --- |
| Visiteur | Accueil, inscription d’un agriculteur et connexion par e-mail |
| Agriculteur | Ajout et modification de ses parcelles et cultures, archivage, restauration, suppression depuis les archives, statistiques |
| Administrateur | Créer, consulter, modifier et supprimer les comptes, attribuer les rôles, réinitialiser un mot de passe et invalider les anciennes sessions |

`AgriGreen/index.php` reçoit la requête et applique les droits d’accès de la route. Les contrôleurs traitent les formulaires, le modèle utilisateur représente le compte et les vues génèrent le HTML. Les sessions expirent après 30 minutes d’inactivité. Chaque écriture de formulaire vérifie son jeton CSRF. Les liens entre cultures, parcelles et propriétaires sont conservés en base.

Le [scénario de validation et le plan du tableau GitHub](AgriGreen/docs/validation-equipe.md) expliquent les essais et le partage du travail. Les [règles de ton module Parcelles et cultures](AgriGreen/docs/module-a.md) décrivent les données et les opérations attendues.
