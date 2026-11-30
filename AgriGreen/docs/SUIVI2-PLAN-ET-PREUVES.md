# Suivi 2 — Plan d'équipe et preuves à présenter

## Correspondance point par point avec le message du tuteur

1. **CRUD de deux entités liées par jointure :** montrer Parcelles/Cultures en FO et BO, les `INSERT`, `SELECT JOIN`, `UPDATE`, l'archivage/restauration et le `DELETE` après archivage. Afficher les lignes dans MySQL.
2. **Back Office / Front Office :** utiliser deux comptes réels, `user` et `admin`. Pages : `?page=cultures` et `?page=admin-exploitations`.
3. **Validation des formulaires :** donner une surface négative et une fausse date. Afficher le message JS ; désactiver JS ou envoyer un POST direct pour prouver le rejet PHP. Montrer `ParcelleInput::validate()`.
4. **Règles métier simples :** une culture liée à une parcelle du même propriétaire ; parcelle active pour plantation ; refus de l'archivage si cultures actives.
5. **Règle avancée implémentée :** 5 ha de parcelle, 3 ha de blé, puis tentative de 4 ha : refus pour dépassement cumulatif. Montrer `AreaRules::fits()` et `ParcelleModel::change()`.
6. **Règles avancées proposées :** rotation et historique des cultures avec date de récolte, suivi climatique, optimisation d'eau. Ces éléments ne sont **pas implémentés** dans cette version.
7. **MVC et POO :** montrer `index.php` -> `app/routes.php` -> `ParcelleController.php` -> `ParcelleModel.php` -> vue `module-a.php`; en BO même logique avec contrôleur admin.
8. **PDO :** montrer `Database::getConnection`, `prepare`, `execute`, transactions `beginTransaction/commit/rollBack`, et la FK dans `docs/module-a.sql`.
9. **Git :** ouvrir les vrais commits, montrer plusieurs commits significatifs, une PR vers `dev` et son commentaire de revue. Aucun commit artificiel ne doit être revendiqué.
10. **GitHub Project Board :** ouvrir le tableau live et montrer chaque tâche avec membre responsable, statut, captures et lien PR.

## Script de démonstration

- Connecter l'agriculteur A ; créer `Champ Sud`, superficie `5.00`, localisation `Sfax`.
- Dans Cultures, ajouter `Blé`, `3.00`, date valide, sur `Champ Sud`.
- Essayer `Tomates`, `4.00`, sur la même parcelle : refus explicite. Essayer `2.00` : accepté.
- Tenter de réduire la parcelle à `4.00` : refus (3+2 >4).
- Tester l'archivage de la parcelle (refus), puis archiver ses cultures et enfin la parcelle.
- Restaurer la parcelle puis les cultures, vérifier que les règles sont toujours actives.
- Connecter l'agriculteur B ; vérifier qu'il ne voit pas les données de A. Une tentative POST sur un ID de A doit être refusée par le modèle.
- Connecter un administrateur ; ouvrir `?page=admin-exploitations` ; afficher **les jointures avec le nom du propriétaire**, ajouter/modifier/archiver/restaurer selon les règles.
- Montrer le suivi des autres modules `?page=admin-suivi-modules` et les catégories `?page=admin-categories`.
- Ouvrir la base dans phpMyAdmin ou MySQL CLI et vérifier les vraies relations.

## Organisation recommandée pour l'équipe

Le fichier `GITHUB-PROJECT-SUIVI2.csv` propose les cartes à recopier dans **GitHub Projects**, avec statut initial `À faire` : **les tâches ne sont pas créées automatiquement dans GitHub**. Attribuer de vrais noms, faire passer `En cours` -> `En revue` -> `Terminé` uniquement après les tests. Des captures de validation et une PR sont les preuves utiles.

Chaque membre doit créer sa branche à partir de `dev` :

```bash
git fetch origin
git switch -c feature/suivi2-parcelles-cultures origin/dev
git add AgriGreen/app/Models/ParcelleModel.php AgriGreen/app/Controllers/ParcelleController.php
git commit -m "feat(parcelles): verifier les superficies cumulees"
git push -u origin feature/suivi2-parcelles-cultures
```

Les chemins `git add` sont des exemples depuis la racine du dépôt : stagez **tous les fichiers réellement concernés** avec `git status` et `git add -p`, sans les fichiers locaux ni secrets. La PR doit viser `dev`, puis seulement `dev` -> `main` après validation.

### Découpage des tickets

- **Parcelles/Cultures** : modèle, contrôleur, jointure, règles d'occupation, vues FO/BO, tests et validations.
- **Dépenses/Catégories** : `depense_categories` + `depenses.categorie_id`, migration sans perte, CRUD FO + catégories BO, requête JOIN, tests.
- **Irrigation/Arrosages** : CRUD des deux entités en FO, contrôle du propriétaire et du plan, vues de suivi BO, statistiques.
- **Équipements/Maintenances** : CRUD FO des deux entités, FK, contrôle du propriétaire, suivi BO.
- **Résidus/Demandes** : CRUD annonces, demandes avec contrôle de stock, modération BO.
- **Conseils/Articles** : CRUD publication BO, consultation FO des articles publiés.
- **Intégration/Qualité** : un seul compte utilisateur, un seul dashboard, régressions, vérifications PHP/JS, lancement Windows, README.

## Limites d'exécution et vérification honnête

Dans l'environnement de préparation du ZIP, les tests de logique et de rendu ont été exécutés sans SGBD MySQL. **Ne pas présenter les écritures MySQL comme testées de bout en bout** tant que `php tools/setup.php install`, `php tests/verifier-modules.php` et les scénarios navigateur ne passent pas sur la machine de validation.
