# AgriGreen · Inovara

AgriGreen est un projet d’agriculture durable en Tunisie réalisé en PHP MVC. Un agriculteur gère ses parcelles et ses cultures. L’administrateur gère les comptes et leurs rôles. L’accueil est public. Les écrans d’irrigation, de résidus, de conseils, de matériel et de dépenses contiennent encore des démonstrations.

## Ouvrir sur Windows

1. Clonez la branche `main` et ouvrez CMD dans le dossier `AgriGreen` du clone. Installez PHP 8.1 ou une version ultérieure avec l’extension PDO MySQL. Démarrez votre serveur MySQL local sur le port 3306.
2. À la première installation, exécutez les commandes ci-dessous, une par une. À l’invite, saisissez le mot de passe MySQL de votre machine. CMD affiche les caractères saisis.

   ```cmd
   set "AGRIGREEN_DB_PASSWORD="
   set /p "AGRIGREEN_DB_PASSWORD=Mot de passe MySQL root : "
   php tools\setup.php install
   set "AGRIGREEN_DB_PASSWORD="
   ```

3. Depuis ce même dossier, démarrez le site.

   ```cmd
   php -S 127.0.0.1:8013 router.php
   ```

   Au premier démarrage dans CMD, AgriGreen vous demande le mot de passe MySQL et enregistre la connexion sous forme chiffrée pour votre compte Windows. Ouvrez [AgriGreen](http://127.0.0.1:8013/) et gardez CMD ouvert. Arrêtez le serveur avec **Ctrl+C**.
4. Inscrivez un compte agriculteur pour accéder à **Mes parcelles** et **Mes cultures**. Pour promouvoir un compte déjà inscrit, renseignez à nouveau `AGRIGREEN_DB_PASSWORD` dans CMD et exécutez `php tools\setup.php admin adresse@example.test`.

## Configuration MySQL

La configuration PDO se trouve dans `AgriGreen/config/database.php`. Par défaut, elle utilise la base `agrigreen` sur `127.0.0.1:3306` avec l’utilisateur `root`. Pour une autre configuration, créez votre base puis définissez `AGRIGREEN_DSN`, `AGRIGREEN_DB_USER` et `AGRIGREEN_DB_PASSWORD` dans le terminal. Utilisez ensuite `php.exe tools\setup.php install` et `php.exe -d upload_max_filesize=5M -d post_max_size=16M -S 127.0.0.1:8013 router.php`.

Pour mettre à jour une base existante, exécutez `php tools\setup.php install` avec son mot de passe MySQL. Pour appliquer uniquement les mises à jour des fiches, photos, cartes et de la galerie de cultures, exécutez `php tools\setup.php parcelles`.

## Parcours et architecture

| Espace | Fonctions intégrées |
| --- | --- |
| Visiteur | Accueil, inscription d’un agriculteur et connexion par e-mail |
| Agriculteur | Parcelles et cultures, photos et cartes, dates de plantation et de récolte, archivage, restauration et statistiques |
| Administrateur | Créer, consulter, modifier et supprimer les comptes, attribuer les rôles, réinitialiser un mot de passe et invalider les anciennes sessions |

`AgriGreen/index.php` reçoit la requête et applique les droits d’accès de la route. Les contrôleurs traitent les formulaires, le modèle utilisateur représente le compte et les vues génèrent le HTML. Les sessions expirent après 30 minutes d’inactivité. Chaque écriture de formulaire vérifie son jeton CSRF. Les liens entre cultures, parcelles et propriétaires sont conservés en base.

Le [scénario de validation et le plan du tableau GitHub](AgriGreen/docs/validation-equipe.md) expliquent les essais et le partage du travail. Les [règles de ton module Parcelles et cultures](AgriGreen/docs/module-a.md) décrivent les données et les opérations attendues.
