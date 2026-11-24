# Module C | Gestion des résidus agricoles

Le FrontOffice permet à l’agriculteur de publier une annonce, de consulter les offres des autres agriculteurs, de soumettre des demandes et de les suivre. Le BackOffice permet à l’administration de masquer une annonce publiée ou de rétablir sa visibilité. Le module utilise PHP 8.1+, PDO, MySQL/MariaDB, HTML, CSS et JavaScript.

## Architecture et entités

- `app/routes.php` dirige les routes `index.php?page=residus` et `index.php?page=admin-annonces` directement vers `ResiduController`. `index.php` restreint les méthodes HTTP et le rôle selon l’interface de chaque route.
- `ResiduController` lit le compte, la session et les données de la requête, vérifie le jeton CSRF et les champs, appelle `ResiduRepository`, puis prépare les données de la vue. Après une écriture, il utilise une redirection 303 et un message temporaire. La redirection empêche le renvoi du POST lors du rafraîchissement de la page.
- `ResiduRepository` exécute les requêtes PDO préparées et convertit les résultats en objets `AnnonceResidu` et `DemandeResidu`. Les conditions de propriété et d’état font partie des opérations d’écriture SQL.
- `app/Views/front/pages/residus.php` affiche les annonces disponibles, « Mes annonces », les demandes envoyées et les demandes reçues. `app/Views/back/pages/annonces.php` affiche le tableau d’administration et les filtres d’état. Les deux vues utilisent le gabarit de l’espace de travail.
- Chaque annonce appartient à un seul compte de `users` via `idAgriculteur`. Une annonce peut recevoir plusieurs demandes. Chaque demande référence une seule annonce via `idAnnonce` ainsi que l’agriculteur demandeur via `idAgriculteur`. Les clés étrangères du schéma empêchent la suppression d’un compte ou d’une annonce référencés par des enregistrements liés.
- `DemandeResidu` conserve la méthode `getAnnonceId()` du modèle historique et propose `getIdAnnonce()` pour la compatibilité avec les anciennes pages locales.

## Installation et exécution

1. Préparez PHP 8.1+ avec `pdo_mysql` et un serveur MySQL/MariaDB. Utilisez vos paramètres de connexion existants. Le projet lit `AGRIGREEN_DSN`, `AGRIGREEN_DB_USER` et `AGRIGREEN_DB_PASSWORD`. Exemple de DSN sans secret : `mysql:host=127.0.0.1;port=3306;dbname=agrigreen;charset=utf8mb4`.
2. Vérifiez le schéma avec `php tests/module-c.php --schema-read-only`. Pour une nouvelle base de démonstration, après autorisation, l’administrateur de la base applique `docs/users.sql`, puis `docs/module-c.sql` à la base prévue. Suivez le schéma de l’équipe pour les autres pages. Le lanceur `Demarrer-AgriGreen.cmd` exécute l’installation commune au démarrage et applique automatiquement `users.sql` et `module-a.sql`. Le schéma du Module C s’applique séparément.
3. Depuis le dossier AgriGreen, lancez `php -S 127.0.0.1:8012 router.php` après avoir choisi une version compatible de PHP, configuré la connexion et vérifié que le dossier des sessions est accessible en écriture. Ouvrez `http://127.0.0.1:8012/index.php?page=connexion`. Sélectionnez « Résidus agricoles » dans l’espace agriculteur ou « Modération des annonces » dans l’administration.
4. La démonstration nécessite deux comptes d’agriculteur distincts et un compte administrateur. Un compte standard est inscrit avec le rôle `user`. La route accepte aussi l’ancien rôle `agriculteur`. Utilisez des comptes de démonstration autorisés et conservez les identifiants de connexion hors du dépôt.

## Règles des formulaires

| Action | Données saisies | Condition appliquée par le serveur |
|---|---|---|
| Publier | Titre (150 caractères), type (100), localisation (150), quantité positive et unité (20). Tous les champs sont obligatoires. | L’annonce est attribuée à l’agriculteur connecté. |
| Modifier | Identifiant, titre, type, localisation, quantité. L’unité reste fixe pour les demandes antérieures. | Seul le propriétaire peut modifier une annonce publiée et visible. |
| Envoyer une demande | Identifiant de l’annonce, quantité facultative et message facultatif de 2 000 caractères au maximum. | L’annonce est visible et appartient à un autre compte. La quantité, si elle est renseignée, ne dépasse pas la quantité disponible. |
| Accepter | Identifiant de la demande. | Propriétaire de l’annonce, demande en attente, annonce visible et publiée, et quantité inférieure ou égale à la quantité disponible au moment de l’acceptation. |
| Refuser | Identifiant de la demande. | Propriétaire de l’annonce et demande en attente. |
| Annuler | Identifiant de la demande. | Auteur de la demande, si elle est en attente. |
| Fermer | Identifiant de l’annonce. | Propriétaire de l’annonce et annonce publiée et visible. |
| Masquer ou rétablir | Identifiant de l’annonce. | Rôle `admin` et annonce publiée dans l’état de visibilité correspondant à l’action. |

Chaque opération utilise POST et un jeton CSRF. L’identifiant est un entier décimal de 1 à 2147483647. La quantité accepte jusqu’à 9 chiffres avant le séparateur et 3 après, avec un point ou une virgule. JavaScript vérifie les champs, le format de l’identifiant et le jeton, puis signale immédiatement une quantité supérieure à celle affichée. PHP valide les données saisies et compare le jeton CSRF à celui de la session. Les conditions en base de données appliquent les droits et les transitions d’état. Les textes affichés passent par `e()`.

La session utilise le mode strict de PHP et un cookie avec les attributs `HttpOnly`, `SameSite=Lax` et `Secure` sous HTTPS. L’identifiant de session est renouvelé lors d’un changement d’identité et la session expire après 30 minutes d’inactivité. Les droits du compte sont lus en base de données et le système vérifie `session_version`. L’authentification commune utilise `password_hash(PASSWORD_DEFAULT)` et `password_verify()`.

## Tests

```powershell
php tests/module-c.php
php tests/module-c.php --schema-read-only
node --check public/js/module-c-validation.js
node tests/module-c-validation.cjs
```

La deuxième commande exécute `SELECT ... LIMIT 0` sur les trois tables pour vérifier la présence des colonnes. Les tests JavaScript exécutent le fichier utilisé par les vues avec un DOM minimal. Le rapport de la tâche détaille les résultats des essais dans le navigateur et des tests fonctionnels MySQL.

### Scénarios de démonstration après autorisation d’utiliser la base et les comptes de démonstration

| Cas | Action et résultat attendu |
|---|---|
| Publier, consulter et enregistrer | A publie une annonce valide d’une quantité de 15 kg. Elle apparaît dans « Mes annonces » après le rafraîchissement de la page. B la voit dans la liste publique. |
| Modifier | A change le titre et la quantité et vérifie les valeurs après rafraîchissement avec les comptes A et B. A enregistre de nouveau les mêmes valeurs pour vérifier que l’enregistrement sans modification est accepté. |
| Envoyer et accepter une demande | B envoie une demande valide. Elle apparaît dans « Demandes envoyées » pour B et dans « Demandes reçues » pour A. A l’accepte. La date et l’état apparaissent après rafraîchissement. |
| Refuser et annuler | B envoie deux demandes distinctes sur les données de démonstration. A refuse l’une et B annule l’autre. Les deux comptes vérifient les états après rafraîchissement. |
| Masquer et rétablir | Admin masque une annonce de démonstration publiée. Elle reste visible pour son propriétaire avec l’état « Masquée » et disparaît de la liste publique de B. Admin la rétablit et B recharge sa liste. |
| Fermer | A ferme l’annonce. Elle reste visible pour A avec l’état « Fermée ». Elle disparaît de la liste de B et les demandes antérieures restent dans l’historique. |
| Limites et droits | Vérifiez les champs vides, les longueurs, la quantité et le dépassement de la quantité disponible. Vérifiez la séparation des routes d’administration et d’agriculteur ainsi que les droits liés à la propriété avec les comptes de démonstration autorisés. Vérifiez qu’un formulaire invalide déclenche un message du serveur lorsque JavaScript est désactivé. |
| Affichage | Ouvrez les deux listes à 1 280 et 390 pixels. Vérifiez les champs, les boutons, les messages d’état, les états vides et le défilement horizontal du tableau d’administration. |

### Scénarios CRUD communs après autorisation

Depuis `?page=admin-utilisateurs`, Admin crée un compte de démonstration, vérifie sa présence dans la liste, met à jour son nom et son rôle, puis recharge la liste. L’utilisateur se reconnecte pour vérifier ses nouveaux droits. Après autorisation explicite de supprimer le compte, Admin teste la suppression du seul compte isolé créé pour cet essai. On peut également vérifier l’inscription publique et le rôle `user`, le rejet des adresses de courriel en double, l’impossibilité pour Admin de supprimer son propre compte ou de retirer son propre rôle et l’impossibilité de supprimer un compte de démonstration lié à une annonce. L’audit n’a nécessité aucune modification du CRUD.

## Limites

- L’acceptation d’une demande enregistre son état et sa date. La quantité de l’annonce reste identique. Le total des demandes acceptées peut dépasser la quantité affichée. La réservation ou la déduction du stock nécessite une règle métier convenue.
- Des demandes peuvent rester en attente après le masquage ou la fermeture d’une annonce. Le refus et l’annulation restent possibles selon les droits. L’acceptation exige une annonce publiée et visible.
- L’interface rejette les quantités supérieures à la quantité affichée. Le serveur vérifie la quantité réelle si l’annonce a changé depuis l’ouverture de la page.
