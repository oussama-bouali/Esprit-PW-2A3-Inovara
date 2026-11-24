# AgriGreen · application PHP MVC

Ouvrez **Demarrer-AgriGreen.cmd** sous Windows, puis accédez à <http://127.0.0.1:8012/>. Le [README du dépôt](../README.md) détaille les prérequis, l’installation MySQL et la création du premier administrateur.

* [Démonstration et suivi des tâches](docs/validation-equipe.md)
* [Parcelles et cultures](docs/module-a.md)

Les fichiers de `preview/` sont des maquettes historiques. La validation se déroule dans l’application PHP.

## Module Dépenses agricoles

Le module **Dépenses** (`index.php?page=depenses`) permet à chaque agriculteur d'enregistrer, consulter, modifier et supprimer ses dépenses d'exploitation (carburant, semences, engrais, main-d'œuvre, maintenance, etc.) avec indicateurs financiers (KPI).

### Règles de gestion et sécurité
- **Authentification obligatoire** : Toutes les routes du module exigent une session active. Les utilisateurs non authentifiés sont redirigés vers `index.php?page=connexion`.
- **Contrôle d'accès et propriété** :
  - Un utilisateur normal ne peut consulter, modifier ou supprimer **que ses propres dépenses**. Toute tentative d'accéder à la dépense d'un autre utilisateur (ex. en changeant l'identifiant dans l'URL `?page=depense-edit&id=X`) est interceptée et bloquée côté serveur avec une erreur `403 Forbidden`.
  - Un administrateur dispose d'une vue d'ensemble sur toutes les dépenses (avec affichage du nom de l'agriculteur) et peut modifier ou supprimer n'importe quelle dépense.
- **Protection CSRF** : Tous les formulaires (création, modification, suppression) incluent un jeton CSRF de session validé strictement avec `hash_equals()`.
- **Méthodes HTTP sécurisées** : Les actions créant, modifiant ou supprimant des données sont acceptées exclusivement en méthode `POST`. Les requêtes `GET` directes vers les actions de suppression sont rejetées (`405 Method Not Allowed`).
- **Échappement des sorties** : Toutes les valeurs affichées sont neutralisées avec `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')` via la fonction `e()`.
- **Validation stricte (côté serveur et client)** :
  - **Montant** : valeur numérique positive stricte (> 0 DT), formatée avec 2 décimales au maximum, jusqu'à 9 999 999,99 DT.
  - **Date** : obligatoire, format calendrier `AAAA-MM-JJ` valide (année comprise entre 2000 et 2100).
  - **Catégorie** : obligatoire, doit correspondre à une catégorie existante dans la table `categorie_depense`.
  - **Description** : obligatoire (chaîne nettoyée des espaces), longueur maximale de 255 caractères.
  - Validation client en JavaScript (`public/js/depenses.js`) avant soumission du formulaire avec alertes claires par champ, et boîte de confirmation avant toute suppression.

### Schéma de données
- Table `categorie_depense` : `id` (PK), `nom` (UNIQUE), `description`.
- Table `depense` : `id` (PK), `user_id` (FK -> `users.id`), `date_depense`, `description`, `montant`, `categorie_id` (FK -> `categorie_depense.id`), `created_at`.

