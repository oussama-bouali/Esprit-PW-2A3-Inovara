# AgriGreen — intégration des modules

Le projet principal reste l’application de gestion des équipements agricoles et des exploitations. Les fonctionnalités utiles des modules du projet de groupe sont intégrées dans la même application PHP MVC, avec les routes, les contrôles d’accès et les données de l’application principale.

Pour les prérequis, l’installation et les tests, consulter le [README du projet](../README.md).

## Modules unifiés

| Domaine | Fonctionnalités |
|---|---|
| Exploitation agricole | Parcelles, cultures, archives, irrigation, arrosages, dépenses et budgets |
| Matériel agricole | Équipements, maintenances, indicateurs d’état et tâches d’intervention |
| Travail d’équipe | Création et attribution de tâches d’équipement, suivi du statut, alertes et journal d’activité |
| Agriculture durable | Résidus et demandes, recommandations, statistiques et conseils écologiques |
| Boutique | Publications agricoles, commandes, gestion du stock et modération |
| Administration | Tableau de bord, comptes, rôles, catégories de dépenses, rapports et exports |

Une tâche est rattachée à un équipement. Le propriétaire de l’équipement ou un administrateur peut gérer ses détails; le compte agriculteur assigné peut la consulter et mettre son statut à jour. Les comptes inactifs, bannis ou administrateurs ne peuvent pas être assignés comme responsables.

Les listes d’équipements acceptent une recherche sur le nom, le type, l’état ou l’identifiant, ainsi que des filtres combinables sur le type, l’état et la date d’acquisition. La base ne contient pas de champs marque, modèle ou prix; aucun filtre correspondant n’est ajouté.

## Base de données

Depuis `AgriGreen`, `php tools/setup.php install` applique les migrations SQL du projet. Les tables des tâches et de suivi de lecture des notifications sont ajoutées sans supprimer les enregistrements existants.

La table `notifications` existait avec des colonnes différentes dans les deux projets. `tools/migrate-notifications.php` conserve les anciennes colonnes et données, harmonise les titres et les types et ajoute `notification_reads` afin que chaque compte ait son propre état de lecture pour les notifications globales. La commande d’installation doit être exécutée après une sauvegarde lorsqu’elle cible une base déjà utilisée.

## Vérification

`tests/test-equipment-tasks.php` vérifie les droits et les opérations sur les tâches; `tests/test-notifications-db.php` couvre les seuils budgétaires et la lecture privée des notifications globales. Les parcours HTTP des résidus et tâches sont couverts par `tests/test-module-c.cjs`. Les tests d’intégration MySQL doivent toujours utiliser une base dédiée, jamais la base de production.
