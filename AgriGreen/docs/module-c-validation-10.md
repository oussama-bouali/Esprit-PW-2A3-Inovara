# Validation 10 | Module C

## Critères et justificatifs

| Critère | Poids | État |
|---|---:|---|
| CRUD des utilisateurs | 10 | Les fonctions figurent dans le code de l’équipe. Les colonnes de la table des utilisateurs ont été vérifiées en lecture seule. La création, la mise à jour et la suppression de comptes ainsi que le changement de rôle restent à tester fonctionnellement. |
| Fonctions et rôles du module | 10 | Les parcours d’annonce, de demande et de modération ont été intégrés. Les tests des routes pour les visiteurs anonymes et les lectures du dépôt PDO ont réussi. Les opérations restent à démontrer avec des comptes réels. |
| Sécurité et sessions | 12 | Les contrôles de rôle, de propriété, de session et de CSRF ainsi que l’utilisation de PDO ont été examinés. Les tests de redirection du visiteur anonyme, de rejet de PUT et de sortie HTML ont réussi. Les essais avec des comptes réels et des changements d’état restent à exécuter. |
| Compréhension de l’architecture | 8 | L’architecture MVC, les relations UML et la propriété des données sont documentées. |
| Validation PHP et JavaScript | 15 | Les 38 contrôles PHP et le test JavaScript isolé des neuf actions ont réussi. |
| Intégration UX/UI | 15 | Le rendu des deux gabarits a réussi avec des données de test. L’affichage dans Chrome et l’adaptation des pages à la taille de l’écran avec des comptes réels restent à vérifier. |
| Git, GitHub et contribution | 10 | La contribution `78759b4` a été conservée et des commits ont été ajoutés dans une branche isolée. L’actualisation des références distantes a échoué. |
| Tableau GitHub Project | 5 | Les cartes locales sont prêtes. L’état du tableau et les identifiants des tickets restent à vérifier. |
| README et nommage | 5 | La documentation dédiée renvoie aux fichiers actuels. Le README de l’équipe a été conservé. |
| Utilisation de Codex | 10 | Codex a servi à comparer les versions, à intégrer les changements dans un espace isolé et à appuyer la validation, les tests et la documentation. La contribution historique vérifiée reste documentée dans `78759b4`. |

Les poids proviennent de la grille de travail disponible. Le calcul de la note finale attend la révision de l’évaluation et la réalisation de la démonstration.

## Tests exécutés

- PHP 8.4.28 avec `pdo_mysql`. Le contrôle de syntaxe a réussi sur huit fichiers PHP ajoutés ou modifiés et sur le modèle historique d’annonce. La commande `php tests/module-c.php` a réussi.
- Node.js 22.23.1. Les commandes `node --check public/js/module-c-validation.js` et `node tests/module-c-validation.cjs` ont réussi.
- HTTP local. Sur les deux routes, GET et POST sans session authentifiée ont renvoyé une redirection `303` vers la page de connexion. PUT a renvoyé le code `405` et le fichier JavaScript a été servi avec le code `200`.
- MySQL en lecture seule. La vérification des colonnes de `users`, `annonces_residus` et `demandes_residus` avec `SELECT ... LIMIT 0` a réussi. Quatre lectures via le dépôt du module ont réussi. Aucune écriture ni migration n’a été exécutée.
- Rendu des deux gabarits avec des données fictives. La présence du champ CSRF et l’échappement des balises HTML dans un titre affiché ont été vérifiés.
- Le porteur du projet a signalé la réussite de six opérations manuelles sur une version antérieure. Le [guide de démonstration](module-c.md) explique comment les reproduire et tester la modification, la fermeture, le refus, l’annulation, les rôles et les droits liés à la propriété avec des comptes de démonstration autorisés.


## Historique et intégration

- La branche `review/module-c-validation-10` repose sur le commit `4286d3b` de `feature/Résidus`, avec `78759b4` conservé dans son historique. L’espace de travail a été créé avec `git worktree` dans une copie du dépôt historique.
- Lorsque la connexion à GitHub sur le port 443 était indisponible, les références de comparaison sont restées à `origin/main = 902d9da` et `origin/feature/Résidus = 78759b4`. La branche personnelle avait dix commits d’avance sur la référence distante conservée. Cela comprend neuf commits présents dans `main` et leur fusion dans la branche personnelle.
- L’arbre de travail historique a été conservé avec ses modifications et ses pages dédiées. La version enregistrée dans Git utilisait des données de démonstration. La version de revue utilise les pages FrontOffice et BackOffice avec le dépôt PDO réel. Le modèle de demande prend en charge `getAnnonceId()` et `getIdAnnonce()`.
- Les deux changements apportés aux fichiers partagés se limitent à l’autorisation de GET et POST pour les deux routes du module dans `index.php` et à l’affectation directe de la route d’administration au contrôleur du module dans `app/routes.php`. L’authentification, les gabarits partagés et `AdminController` ont été conservés tels qu’ils figuraient dans la version de base.
- Le commit `23490ed` intègre les fonctionnalités et la validation côté serveur et côté navigateur. Le commit `f1cbdbe` ajoute les tests. La documentation du module regroupe le rapport de test, le guide de démonstration, la préparation orale, le schéma SQL et les cartes du tableau.

## Avant la publication de la version de revue

1. Actualiser les références GitHub lorsque la connexion est disponible et comparer de nouveau la branche avec `origin/main` et `origin/feature/Résidus`.
2. Vérifier si le compte de l’équipe permet une mise à jour en avance rapide de `feature/Résidus`. Si une référence distante a changé, soumettre les différences à la revue. L’arbre de travail historique reste la source des modifications locales conservées.
3. Effectuer la démonstration avec deux comptes d’agriculteur et un compte administrateur. Les opérations d’écriture nécessitent une autorisation distincte et un environnement de démonstration approuvé.
4. Après autorisation de publier et confirmation que la mise à jour peut se faire en avance rapide, pousser la branche de revue vers la branche personnelle dans le dépôt de l’équipe selon la procédure habituelle. Ouvrir la PR après autorisation, avec `feature/Résidus` comme branche de comparaison et `main` comme branche de base. Relier les cartes aux identifiants des tickets après les avoir vérifiés.

[Tickets du dépôt](https://github.com/oussama-bouali/Inovara-Projet-web/issues) · [Tableau GitHub Project](https://github.com/oussama-bouali/Inovara-Projet-web/projects) · [Cartes du module](module-c-project-board.md)

## Brouillon de Pull Request

**Titre** — Module C · Gestion des résidus agricoles et Validation 10

Intègre la publication, la consultation, la modification et la fermeture des annonces, le suivi des demandes et la modération administrative. Les routes du module conservent les contrôles de session et de rôle du projet. Les formulaires sont validés côté PHP et JavaScript. Le dépôt PDO applique les règles de propriété et d’état.

Vérifications locales réussies. Lint PHP, 38 contrôles PHP, suite JavaScript, méthodes HTTP et redirection anonyme, rendu des deux vues avec des données fictives, schéma et requêtes MySQL en lecture seule. Les scénarios authentifiés avec écritures, la gestion des utilisateurs et la revue visuelle restent à valider sur l’environnement de démonstration. L’acceptation d’une demande ne réserve pas de stock.

La contribution UML historique est conservée dans `78759b4`. Codex a servi à comparer les versions, intégrer les changements dans un espace isolé et vérifier les tests et la documentation. Lier les Issues de développement, de validation et de démonstration à leurs cartes après vérification de leurs références.
