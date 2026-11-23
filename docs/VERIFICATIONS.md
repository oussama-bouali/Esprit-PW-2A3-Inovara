# AgriGreen — Vérifications avant chaque Pull Request

## Installation

- [ ] Le dépôt a été cloné, et les fichiers du projet sont à la racine (pas une archive ZIP seule).
- [ ] `php -v` confirme PHP 8+.
- [ ] `php -S localhost:8000` démarre depuis la racine du projet.

## Navigation et rendu

- [ ] `index.php?page=accueil` affiche l'accueil.
- [ ] Les six modules (`parcelles`, `irrigation`, `residus`, `conseils`, `equipements`, `depenses`) s'ouvrent.
- [ ] `cultures`, `archives`, `statistiques` et `ajouter-parcelle` s'ouvrent.
- [ ] `admin`, `admin-annonces`, `admin-articles` et `admin-categories` s'ouvrent **en démonstration**.
- [ ] Les composants communs (header, navbar, sidebar, footer, scripts) ne sont pas dupliqués dans chaque vue.
- [ ] Le menu actif correspond à la page consultée.
- [ ] Le logo, les images, le CSS et le JS se chargent.
- [ ] L'affichage reste lisible sur mobile.
- [ ] Les liens et formulaires **de démonstration** sont clairement reconnus comme non persistants.

## Code et collaboration

- [ ] Syntaxe PHP validée (`php -l chemin/vers/fichier.php`).
- [ ] Pas de fichier `.env`, de mot de passe, de données personnelles ou de fichier de test temporaire ajouté au dépôt.
- [ ] Le code est dans les dossiers MVC prévus ; pas uniquement dans `preview/`.
- [ ] La branche du membre est à jour avec `main`.
- [ ] La Pull Request a un titre, un résumé et, si besoin, une capture d'écran.
- [ ] Le GitHub Project Board est mis à jour.

## Avant une mise en ligne publique (NON réalisé dans ce prototype)

- [ ] Authentification et sessions sécurisées.
- [ ] Autorisation côté serveur et séparation des rôles visiteur/agriculteur/admin.
- [ ] Validation serveur des formulaires, protection CSRF et requêtes SQL préparées.
- [ ] Politique de confidentialité, licences des images et autorisation du tuteur vérifiées.

## Authentification et gestion des utilisateurs

- [ ] Importer `database/schema.sql` dans MySQL.
- [ ] Configurer `app/Config/database.php` ou les variables `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
- [ ] Créer le premier administrateur avec `php scripts/create_admin.php` (terminal uniquement).
- [ ] Se connecter avec `index.php?page=login` et vérifier la redirection selon le rôle.
- [ ] Créer un compte agriculteur avec `index.php?page=register` ; vérifier qu'il ne peut pas choisir le rôle admin.
- [ ] Vérifier que l'agriculteur ne peut pas ouvrir `admin` ou `admin-users` directement par URL (403 / redirection).
- [ ] En admin, tester ajout, liste, modification et suppression d'un utilisateur.
- [ ] Vérifier que l'administrateur connecté ne peut pas supprimer son propre compte.
- [ ] Vérifier les erreurs pour email invalide/dupliqué, nom dupliqué et mot de passe trop court.
- [ ] Vérifier la déconnexion et l'expiration de session après 30 minutes d'inactivité.
- [ ] Vérifier que les formulaires POST contiennent un jeton CSRF et que les valeurs affichées sont échappées avec `htmlspecialchars`.
- [ ] Vérifier les autres modules métier : plusieurs formulaires restent des démonstrations et ne sont pas encore enregistrés en base.
