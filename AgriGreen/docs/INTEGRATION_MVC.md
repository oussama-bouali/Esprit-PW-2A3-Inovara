# Guide d'intégration — Projet PI AgriGreen

Cette organisation reprend la logique de l'atelier « Intégration Template » (2026–2027), fourni par les enseignants.

## 1. Choisir une charte graphique unique

Front Office et Back Office utilisent les mêmes couleurs, les mêmes composants et le même logo. Les pages HTML spécifiques aux modules ne modifient pas le `head` ni la navigation partagée.

## 2. Découper les composants communs

Pour le Front Office, les blocs du workshop se trouvent ici :

- `app/Views/front/includes/head.php`
- `app/Views/front/includes/spinner.php`
- `app/Views/front/includes/navbar.php`
- `app/Views/front/includes/sidebar.php`
- `app/Views/front/includes/footer.php`
- `app/Views/front/includes/scripts.php`

Pour le Back Office : `app/Views/back/partials/*.php` avec notamment `sidebar.php` et `header.php`.

Les composants sont inclus dans `layout.php` par `require`, équivalent au pattern `require_once` présenté dans le workshop. Les pages spécifiques ne contiennent que le contenu principal.

## 3. Menu actif

La variable `$page` est reçue depuis `index.php`. Les liens sont marqués automatiquement par `class="active"` uniquement si la page affichée correspond au lien.

## 4. Architecture MVC du cours

À ce stade, le routeur `index.php` charge des vues à partir d'une liste blanche (`app/routes.php`) et un modèle de démonstration fournit des données fictives. **Le contrôle métier doit être déplacé dans des Controllers** lorsque vous développez les modules (ne pas mettre les requêtes SQL dans les vues).

Exemple d'extension :

```
app/Controllers/ParcelleController.php
app/Models/Parcelle.php
app/Views/front/pages/parcelles.php
```

Le contrôleur reçoit la requête, valide les paramètres, appelle `Parcelle` pour récupérer la liste, puis rend `parcelles.php`.

## 5. Intégrer un nouveau module

1. Créer la vue `app/Views/front/pages/ma-page.php`.
2. Ajouter une ligne dans `app/routes.php`.
3. Ajouter le lien dans `app/Views/front/includes/sidebar.php` si nécessaire.
4. Créer le contrôleur et le modèle associés.
5. Mettre à jour le GitHub Project Board et ouvrir une pull request.

## 6. Tester

```
php -S localhost:8000
```

Tester `index.php?page=parcelles`, `?page=irrigation`, `?page=admin`, puis les vues de tous les modules. Vérifier que les liens actifs, fichiers CSS et scripts sont chargés.

## Points d'attention

- `preview/*.html` = démonstration visuelle, pas source MVC.
- `public/js/app.js` = interactions locales de démonstration, pas une API.
- Une vraie application a besoin d'identification, contrôle des rôles, validation serveur et base MySQL.
- Ne pas laisser un administrateur accéder librement aux données privées d'un agriculteur.
