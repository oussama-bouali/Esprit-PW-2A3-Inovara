# Module C · Séance 12 · Validation individuelle

Les consignes utilisées sont celles fournies pour la validation 3 d’IBN ELFEKIH Oumeima. Le module fonctionne depuis « Résidus agricoles » côté agriculteur et « Modération des annonces » ou « Statistiques des résidus » côté administration.

## Audit et schéma

Les routes intégrées lisaient `residu_annonces` et `residu_demandes`. L’ancien schéma `annonces_residus` / `demandes_residus` utilisait des noms, unités, dates, messages et statuts différents. Les deux générations coexistent. Seules les tables intégrées sont utilisées par le code livré. Aucune copie des lignes historiques n’est réalisée.

L’intégration ne proposait ni détail individuel, ni édition d’une demande, ni message conservé sur la demande, ni date exploitable, ni unité individuelle. Le masquage reposait sur le statut `Suspendue`. La migration ajoute `unite`, `publie_le`, `masquee`, `message`, `envoyee_le` et les index de recherche et de période. Les anciennes quantités utilisent `kg`, unité affichée par le formulaire précédent. Les dates et messages absents restent NULL. Le statut intégré `Suspendue` reste reconnu comme masqué et peut être rétabli par un administrateur. Les sauvegardes SQL et sources ont été prises avant modification.

```mermaid
classDiagram
    class AnnonceResidu {
        +titre string
        +type string
        +quantite string
        +unite string
        +localisation string
        +fields() array
        +isPublic(row) bool
    }
    class DemandeResidu {
        +quantite string
        +message string
        +nextStatus(action) string
    }
    class ResidusRepository {
        +catalogue(filters, admin) array
        +detail(id, actor, admin) array
        +publish(actor, listing)
        +changeListing(actor, id, action, listing)
        +changeDemand(actor, id, action, demand)
        +moderate(id, hide)
        +statistics(from, to) array
    }
    AnnonceResidu "1" <-- "0..*" DemandeResidu : annonce_id
    ResidusRepository ..> AnnonceResidu
    ResidusRepository ..> DemandeResidu
```

Les constructeurs reçoivent les valeurs validées. Les propriétés publiques `readonly` permettent leur lecture. Une édition construit un nouvel objet avec les nouvelles valeurs. Les identifiants, propriétaires, dates et statuts viennent de la base ou de la session. Les transitions sont écrites dans le dépôt sous transaction. La clé étrangère `residu_demandes.annonce_id → residu_annonces.id` est restrictive. Les deux tables référencent aussi `users.id`.

## MVC, CRUD et règles

| Couche | Responsabilité |
|---|---|
| Routeur et session | Autorisent le rôle, les méthodes HTTP et la session sur la copie de projet et le port. |
| `ResiduController` | Sélectionne les actions, valide le jeton CSRF, produit une page, un fragment HTML ou du JSON. |
| `ResidusInput` | Valide les champs côté serveur, les filtres, la période et les identifiants. |
| `ResidusRepository` | Exécute le SQL préparé, verrouille l’annonce pour les opérations concurrentes et applique les règles de propriété. |
| Vues et `residus.js` | Affichent les données échappées, valident les champs, actualisent le catalogue et les graphiques via Fetch. |

| Entité | Création et lecture | Modification | Suppression |
|---|---|---|---|
| Annonce | Publication, catalogue public aux agriculteurs connectés, détail autorisé, mes annonces et liste d’administration. | Le propriétaire édite les champs. Une annonce fermée ne s’édite plus. L’unité est verrouillée dès la première demande. | Suppression physique autorisée au propriétaire quand il n’y a aucune demande. Avec des demandes, fermer conserve l’annonce et son historique. |
| Demande | L’expéditeur indique la quantité et le message. Listes envoyées et reçues, détail de l’annonce et expéditeur en administration. | L’expéditeur peut éditer tant que la demande est en attente et l’annonce disponible. Le propriétaire accepte ou refuse une seule fois. | Annulation logique par l’expéditeur sur une demande en attente. La ligne reste en base avec le statut `Annulée`. |

- Quantités positives à deux décimales maximum, titre 120 octets, type 80, localisation 150 avec au moins une lettre, message 1 000. Les contraintes HTML et JavaScript complètent la validation PHP.
- Une demande est impossible sur sa propre annonce, une annonce fermée ou masquée, ou au-delà du stock disponible. Les demandes en attente ne réservent rien. La quantité déclarée reste inchangée. Le disponible correspond à la quantité déclarée moins la somme des demandes déjà acceptées, comme dans le contrôle de capacité intégré. Le dépôt vérifie aussi cette limite lors de l’acceptation et de la modification.
- Une fermeture retire du catalogue et bloque les nouvelles demandes et les acceptations. Une demande en attente peut toujours être annulée par son expéditeur ou refusée par le propriétaire. Le propriétaire ne peut pas rétablir une annonce masquée ou fermée par modification des champs.
- Un administrateur masque ou rétablit une annonce ouverte. Une annonce masquée est invisible dans le catalogue et dans la consultation directe par les tiers. L’expéditeur conserve l’historique de sa propre demande.
- Toutes les écritures utilisent POST et un jeton CSRF associé à la session. Les identifiants ne donnent aucun droit à eux seuls. Les paramètres SQL sont liés. Les clauses et tris sont sélectionnés côté serveur. Les valeurs rendues passent par `htmlspecialchars` ou `textContent`.

## Jointures, recherche et statistiques

Présenter les [requêtes SQL commentées](module-c-s12.sql). `INNER JOIN` relie annonce et auteur, puis demande, annonce et expéditeur. `LEFT JOIN` utilise un total préagrégé pour conserver une annonce sans demande. Les totaux statistiques des annonces et des demandes sont calculés séparément pour éviter le double comptage.

La recherche combine titre, type, localisation, intervalle de quantité et ordre de publication. Les filtres rapprochent kg et t, ou L et m³. Une quantité de masse ne compare pas une annonce de volume. Seul le back-office dispose du filtre de statut. La page affiche 12 résultats au maximum, puis des liens de pagination. JavaScript temporise la saisie, annule les requêtes obsolètes et remplace uniquement les résultats. Les formulaires GET fonctionnent aussi sans JavaScript.

Le filtre de période applique les dates de publication aux annonces, et les dates d’envoi aux demandes. Les bornes sont inclusives. Une date historique inconnue entre dans le total sans période et reste hors de l’histogramme par mois. Le taux vaut acceptées ÷ (acceptées + refusées), et s’affiche « — » sans décision. Les graphiques Chart.js couvrent les statuts, les publications par mois et les types. Un rendu Canvas local prend le relais si le CDN est indisponible. La distribution UMD Chart.js 4.5.1 peut être placée à `public/vendor/chart.umd.min.js` pour une démonstration hors ligne avec Chart.js. Le fichier doit correspondre à l’intégrité indiquée dans la vue. [Installation officielle Chart.js](https://www.chartjs.org/docs/latest/getting-started/installation.html)

## Lancement et démonstration

Depuis le dossier AgriGreen, après sauvegarde de la base, appliquer la migration additive puis lancer PHP si le port est libre.

```powershell
$php = 'D:\php-8.4.28-nts-Win32-vs17-x64\php.exe'
& $php tools/migrate-module-c.php
& $php -S 127.0.0.1:8016 router.php
```

1. Ouvrir le catalogue avec un premier agriculteur, publier « Paille », 1,5 t à Sfax, puis modifier le titre et ouvrir le détail.
2. Avec un deuxième agriculteur, filtrer en kg de 1 400 à 1 600, puis envoyer une demande de 0,4 t avec un message. Essayer une quantité supérieure. Modifier le message de la demande valide.
3. Revenir au premier compte, afficher l’expéditeur dans « Demandes reçues » et accepter. Envoyer d’autres demandes avec le deuxième compte pour montrer le refus et l’annulation.
4. Dans l’administration, filtrer par statut, afficher le détail et les demandes, masquer temporairement une annonce ouverte et vérifier sa disparition du catalogue. La rétablir.
5. Fermer une annonce ayant des demandes, puis supprimer une autre annonce sans demande. Afficher les statistiques, leur période et le taux sur une période sans données.

Pour exécuter la recette HTTP, créer une base vide dédiée **agrigreen_module_c_s12_test**, puis dans un terminal distinct lancer les commandes suivantes. Le test crée des comptes et des données identifiables dans cette base. Il ne doit jamais viser la base de travail.

```powershell
$php = 'D:\php-8.4.28-nts-Win32-vs17-x64\php.exe'
$env:AGRIGREEN_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=agrigreen_module_c_s12_test;charset=utf8mb4'
& $php tools/setup.php install
& $php -S 127.0.0.1:8018 router.php
# Dans un deuxième terminal, avec Node.js 22 ou supérieur
node tests/test-module-c.cjs 'D:\php-8.4.28-nts-Win32-vs17-x64\php.exe'
```

## Explication orale

**Français.** Une annonce appartient à un agriculteur. Une demande appartient à un demandeur et pointe vers une annonce. PDO effectue les jointures et lie les valeurs des filtres. Pour une décision, le dépôt verrouille l’annonce et vérifie le rôle métier, le statut et le disponible. Le contrôleur contrôle en plus la session et le jeton CSRF. Fetch actualise les résultats. Chart.js représente des agrégats calculés par MySQL.

**العربية.** يملك المزارع إعلانًا، وقد يرتبط بالإعلان صفر من الطلبات أو عدة طلبات. لكل طلب مرسل واحد. تُرجع استعلامات الربط اسم المالك واسم المرسل وعدد الطلبات. قبل تعديل السجل أو قبول طلب يتحقق الخادم من صاحب الصلاحية والحالة والكمية المتاحة. رمز CSRF مرتبط بالجلسة. يستخدم البحث Fetch لتحديث النتائج دون إعادة تحميل الصفحة، ويعرض Chart.js الأعداد التي حسبتها قاعدة البيانات.

## Git et GitHub Projects

Le dossier source est une archive sans dépôt. L’intégration locale utilise `feature/06-residus` dans une copie indépendante du dépôt de l’équipe. Le modèle de suivi de l’équipe indique `dev` comme branche cible des PR. Comparer la branche aux références distantes après un `git fetch origin` avant la publication. La configuration de session est portée par `app/session.php` et les modifications partagées se limitent aux besoins d’intégration du Module C.

| Commit proposé | Tâche à reporter dans Projects | État dans cette archive |
|---|---|---|
| `fix(module-c): resolve session and csrf issues` | Isolation de session et contrôles des formulaires | Vérifié sur le serveur local |
| `feat(module-c): complete CRUD and business rules` | CRUD, jointures, migration et modération | Implémenté et testé HTTP |
| `feat(module-c): add advanced AJAX search` | Filtres, tri, conversion et pagination | Testé en HTTP et dans Chrome |
| `feat(module-c): add statistical dashboard` | Agrégats, période et graphiques | Agrégats et trois graphiques Canvas testés dans Chrome. Vérification Chart.js en attente d’accès au CDN ou du fichier UMD local |
| `test(module-c): validate CRUD joins and security` | Recette isolée et non-régression | Exécuté localement |
| `docs(module-c): prepare session 12 validation` | SQL commenté et démonstration bilingue | Préparé |
| — | Reporter les changements et créer les tickets dans le dépôt de l’équipe | À faire avec le dépôt de l’équipe |
