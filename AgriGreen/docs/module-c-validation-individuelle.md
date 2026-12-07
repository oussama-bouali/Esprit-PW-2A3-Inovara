# Module C · Validation individuelle CRUD

## Présentation et audit de la grille

Le module valorise les résidus agricoles en mettant en relation l’agriculteur qui publie un lot et celui qui souhaite en demander une quantité. L’administration modère la visibilité et consulte les échanges. Les fonctionnalités avancées sont l’impact de l’attribution et le classement par critères. Les pondérations suivantes sont celles communiquées pour la validation. Aucune note n’est attribuée ici.

| Critère | Preuves et vérifications | Point à signaler |
|---|---|---|
| CRUD des deux entités et jointures FO/BO (15) | `ResidusRepository::publish/detail/changeListing/changeDemand/demands/mine/moderate`, vues FO et BO, test Node du module. | Le BO consulte et modère. Les écritures restent chez les acteurs métier. Delete de la demande est une annulation logique. Faire confirmer l’interprétation de la grille. |
| Fonctionnalités et règles métiers (15) | `lockListing`, `checkAvailability`, `accepted`, états et contrôle des propriétaires. Test PHP de deux acceptations simultanées. `ResidusAdvanced` fournit impact et recommandations. | Attribution estimée, aucune mesure de collecte réelle. |
| Compréhension et architecture (15) | Diagramme, séparation contrôleur, validation, modèles SQL et vues, questions ci-dessous. | Savoir expliquer le verrou et le dénominateur sans lire le code. |
| Validation PHP et JavaScript (10) | `ResidusInput.php`, `InputValidator`, contraintes HTML, `residus.js`, HTTP 422 sur les entrées invalides. | La validation JS ne remplace jamais le serveur. |
| Template et ergonomie (10) | Layout partagé, CSS Module C, tableaux adaptatifs, rendu Canvas et états vides. | Illustrations CSS, bibliothèque Chart.js locale absente. |
| Démonstration (10) | Déroulé de sept minutes ci-dessous sur deux comptes de test et un administrateur. | Répéter et préparer les comptes avant la séance. |
| Git/GitHub et branches (10) | Historique `feature/06-residus`, sauvegarde Git vérifiée, commits séparés et comparaison avec le remote. | La vérification de publication dépend de la connexion. |
| GitHub Project Board (5) | Présenter les cartes effectives avec liens vers commits ou preuves. | Tableau officiel distant non vérifié si GitHub reste inaccessible. |
| Transparence IA (10) | Déclaration factuelle à compléter, limites et tests reproductibles décrits ci-dessous. | Aucun niveau N1–N5 attribué sans barème officiel. |

## Entités et accès

```mermaid
erDiagram
    ANNONCE_RESIDU ||--o{ DEMANDE_RESIDU : "annonce_id"
    ANNONCE_RESIDU {
        int id PK
        int user_id FK
        decimal quantite
        string unite
        string statut
        boolean masquee
    }
    DEMANDE_RESIDU {
        int id PK
        int annonce_id FK
        int demandeur_id FK
        decimal quantite
        string statut
    }
```

| Opération | Annonce | Demande |
|---|---|---|
| Create | Le propriétaire publie en FO. | Un autre agriculteur crée une demande en FO. |
| Read | Catalogue public aux comptes autorisés, détail protégé et liste du propriétaire. Le BO lit toutes les annonces. | Le FO sépare demandes envoyées et reçues. Le BO lit les demandes associées à une annonce. |
| Update | Le propriétaire édite. Le BO masque ou rétablit selon les règles. | L’expéditeur édite en attente. Le propriétaire accepte ou refuse. |
| Delete | Le propriétaire supprime physiquement seulement sans demande. La fermeture conserve l’historique. | L’expéditeur annule une demande en attente. L’état Annulée reste auditable. Aucun effacement physique ajouté. |

Une demande valide a déjà été envoyée à un tiers. Même en attente elle fait partie de son historique. Il n’existe pas de brouillon privé dont la suppression aurait un effet purement local. L’annulation logique retire la demande du circuit de décision sans effacer son existence. Les demandes acceptées sont protégées et leur quantité reste comptée.

## Architecture, méthodes et données

- `index.php` applique zone, rôles et méthodes HTTP. `ResiduController::render` sélectionne les vues, traite les fragments HTML et JSON, puis vérifie CSRF avant `write` sur POST. `ResidusAdvancedController::render` sert les deux nouvelles pages en lecture et leurs réponses partielles.
- `publish` insère une annonce. `changeListing` verrouille puis vérifie le propriétaire, le statut, l’unité et les demandes liées. `changeDemand` contrôle les droits et l’état, puis crée, modifie, annule ou décide. `moderate` ne rouvre pas une annonce fermée.
- `catalogue` joint les utilisateurs, trie et pagine. `detail` applique la visibilité et calcule le stock effectif. `demands` joint l’annonce et les identités. `mine` utilise un LEFT JOIN sur les demandes préagrégées pour afficher aussi zéro demande. Les exemples exécutables sont dans [module-c-s12.sql](module-c-s12.sql).
- `lockListing` prend un verrou InnoDB avant la décision. `accepted` lit les attributions dans la transaction. `checkAvailability` compare des centièmes entiers. Une seconde transaction relit donc le stock après libération du verrou.
- `ResidusInput` et `InputValidator` vérifient unités, longueurs, quantités positives, dates et identifiants. HTML limite les champs. Le JavaScript contrôle notamment les formulaires et rafraîchit les données. PDO sépare les valeurs des instructions. Les choix de tri et d’unités SQL viennent de constantes. Les vues échappent le texte et JavaScript utilise `textContent` pour les valeurs JSON.

## Impact et recommandations

`ResidusAdvanced::impact` préagrège les demandes acceptées par annonce, joint cette agrégation une seule fois et filtre les annonces actuellement publiées et visibles selon leur date de publication et leur type. Une tonne vaut 1 000 kg. Les litres et mètres cubes sont exclus de cette analyse de masse. Les lignes sans date figurent dans les totaux sans filtre et restent hors de l’évolution mensuelle. Les attributions sont celles des annonces retenues, quelle que soit la date de demande.

Masse disponible = somme de max(quantité annoncée − quantité attribuée, 0), en kg. Taux estimé = 100 × masse attribuée ÷ masse publiée. Sans masse publiée, le taux est indisponible. Il s’agit d’un indicateur de mise à disposition, sans facteur CO₂ ni preuve de traitement réel. Exemple à expliquer : 20 kg publiés, 6 kg attribués, 14 kg disponibles, 30 % estimés.

`recommendations` exclut les annonces propres, fermées, masquées et épuisées. Elle compare le type et la localisation par égalité SQL après retrait des espaces de bord, selon la collation de la base. Elle normalise kg/t en kg et L/m³ en L pour la comparaison de quantité. Une dimension incompatible reçoit zéro point de quantité. Le score est 40 × type + 30 × lieu + 30 × quantité, chaque critère valant 0 ou 1. Le tri départage les scores égaux par identifiant décroissant. Les 24 premiers résultats sont affichés avec leurs raisons. Cet algorithme déterministe ne fait appel à aucun service d’IA.

Fetch charge un fragment HTML échappé pour les recommandations et du JSON pour l’impact. Les requêtes de saisie précédentes sont annulées. Les formulaires GET restent utilisables sans JavaScript. Les graphiques Canvas utilisent les agrégats MySQL et les tableaux présentent aussi les quantités attribuées et disponibles.

## 25 questions possibles

1. **Relation entre les entités ?** Une annonce peut avoir zéro à N demandes et chaque demande référence une annonce par FK.
2. **Pourquoi un LEFT JOIN ?** Pour conserver aussi les annonces sans demande.
3. **Pourquoi un INNER JOIN ?** Pour lire des demandes avec leur annonce et leurs identités liées.
4. **Pourquoi préagréger ?** Pour compter chaque annonce une seule fois même avec plusieurs demandes.
5. **Qui crée une annonce ?** Un agriculteur authentifié associé par la session.
6. **Qui modifie une annonce ?** Le propriétaire. Le back-office modère la visibilité.
7. **Peut-on supprimer une annonce liée ?** Non, les règles et la FK préservent les demandes.
8. **Que signifie annuler une demande ?** Conserver la ligne avec son état Annulée.
9. **Pourquoi protéger une demande acceptée ?** Elle représente une attribution et sert au calcul du stock.
10. **Qui accepte ?** Seulement le propriétaire de l’annonce.
11. **Peut-on demander sa propre annonce ?** Non, le serveur compare l’acteur au propriétaire.
12. **Comment éviter une sur-attribution ?** Transaction et verrou sur l’annonce, puis vérification du disponible.
13. **Pourquoi un POST pour écrire ?** La consultation GET reste en lecture et chaque écriture vérifie CSRF.
14. **Quel problème CSRF traite-t-il ?** Une requête déclenchée depuis un autre site avec le cookie de la victime.
15. **Comment limiter XSS ?** Échapper les valeurs lors du rendu ou écrire du texte via le DOM.
16. **Comment limiter les injections SQL ?** Lier les paramètres PDO et choisir les fragments structurels dans des listes internes.
17. **Pourquoi vérifier côté PHP ?** Une requête directe peut ignorer les contraintes du navigateur.
18. **Quelles unités le dashboard additionne-t-il ?** Les masses kg et t seulement.
19. **Quel est le dénominateur du taux d’impact ?** La masse publiée de la population filtrée.
20. **Pourquoi un taux estimé ?** Une acceptation n’atteste pas la collecte ou la valorisation réelle.
21. **Que faire si la masse publiée vaut zéro ?** Renvoyer null et afficher un tiret.
22. **Comment classer une annonce au stock insuffisant ?** Sans les 30 points de quantité, même avec type et lieu correspondants.
23. **Comment gérer les annonces épuisées ?** Les exclure avant le tri.
24. **Que gagne-t-on avec AJAX ?** On met à jour les résultats ou graphiques sans recharger toute la page.
25. **L’algorithme de recommandation utilise-t-il de l’IA générative ?** Non. Le score est déterministe. L’aide générative au développement est une déclaration distincte.

## Démonstration de sept minutes

1. **0:00–0:45** Montrer le diagramme, les rôles et le nom du module.
2. **0:45–1:45** Publier puis modifier une annonce de paille à Sfax. Montrer un refus de quantité invalide.
3. **1:45–2:45** Avec un second compte, demander une quantité en kg ou selon l’unité de l’annonce, modifier le message et montrer une demande annulée.
4. **2:45–3:45** Revenir au propriétaire, consulter le demandeur, accepter et expliquer comment une seconde acceptation concurrente est refusée si le stock manque.
5. **3:45–4:45** Montrer les recommandations, par exemple 100 % si les trois critères passent et 70 % si la quantité manque. Montrer dans le BO les demandes associées et la modération.
6. **4:45–6:00** Filtrer l’impact par type puis par période vide. Expliquer les unités, la distinction attribution/valorisation et présenter les tests et la déclaration IA.
7. **6:00–7:00** Depuis le détail propriétaire, générer une affiche et scanner son QR. Montrer la consultation sans compte, l’accès authentifié pour demander, la fermeture à stock zéro et la conversion QR dans le back-office.

## Stock automatique, QR et affiches

- `publish` conserve la quantité et l’unité initiales. Le stock restant est la quantité déclarée révisable moins les demandes acceptées, borné à zéro pour les lectures. Sans historique initial en base, l’interface affiche la valeur disponible comme référence et la conserve lors du premier changement. Après réception d’une demande, l’unité reste fixe. Les conversions masse/volume demeurent séparées dans les filtres, les recommandations et l’impact.
- Dans `changeDemand`, le verrou de l’annonce précède la vérification de la demande. `closeIfExhausted` s’exécute dans la même transaction que l’acceptation ou la baisse de quantité. Une demande encore en attente peut être refusée ou annulée après fermeture, et ne réserve aucun stock. Les anciennes annonces déjà épuisées avant la migration gardent leur statut historique, mais leur stock empêche toute nouvelle demande. Aucune annonce n’est rouverte automatiquement. Seuil de stock faible : 20 % de la quantité déclarée.
- `ResiduPoster::url` forme l’URL publique à partir de `APP_BASE_URL` et de l’identifiant. Le contenu du QR et son rendu ne dépendent ni du titre, ni du statut, ni du stock. La correction d’erreur est de niveau M. Le PNG contient quatre modules de marge. Le téléphone consulte le stock réel, rafraîchi toutes les douze secondes. Les annonces masquées ne sont pas consultables publiquement. La connexion reprend la route interne après régénération de la session.
- Le propriétaire et l’administrateur accèdent au générateur. Le PDF vectoriel utilise un MediaBox calculé en points (`mm × 72 / 25,4`). A4 = 210 × 297 mm, A3 = 297 × 420 mm, A2 = 420 × 594 mm. Le paysage inverse largeur et hauteur. Les modèles Nature, Professionnel et Publicitaire proposent une composition et une hiérarchie typographique réglables, avec illustration stylisée, palette autorisée et QR entre 38 et 75 mm. L’aperçu utilise des règles d’impression nommées et le PDF ouvre le dialogue d’impression de votre lecteur. Les affiches utilisent une marque typographique AgriGreen et des formes originales.
- `ResiduQrMetrics::summary` compte une visite par identifiant pseudonyme de session, annonce et jour. Les actualisations JSON ne comptent pas. Une demande peut être rattachée à la dernière visite du même navigateur et de la même annonce dans les 24 h. Le taux divise le nombre de visites ayant produit au moins une demande par les visites de la période. Les PDF effectivement générés sont comptés par format, y compris ceux ouverts pour imprimer. Une visite de lien partagé compte aussi, et ne prouve pas un scan physique. Aucune IP ou donnée d’identification du navigateur n’est enregistrée dans ce suivi.

La migration additive `tools/migrate-residus-qr.php` ajoute la description, les valeurs initiales et la référence de visite sur les demandes, ainsi que les tables `residu_qr_visites` et `residu_qr_affiches`. TCPDF QR provient de TCPDF 6.6.2 (LGPL-3.0-or-later), avec une modification signalée pour retirer le choix aléatoire du masque. [Source TCPDF](https://github.com/tecnickcom/TCPDF) · [jsQR, Apache-2.0](https://github.com/cozmo/jsQR)

**Questions supplémentaires.** Pourquoi verrouiller l’annonce avant de décider ? Pour sérialiser le calcul de stock de toutes les demandes de ce lot. Pourquoi un QR reste-t-il valable après fermeture ? Il porte l’identifiant, et la page publique lit le statut actuel. À quoi sert la zone blanche ? À séparer le symbole de son environnement visuel. Pourquoi compter les visites converties et non les demandes au numérateur ? Une visite peut entraîner plusieurs demandes.

## Accès sur iPhone ou Android

1. Relier PC et téléphone au même Wi-Fi privé. Dans XAMPP, vérifier que MySQL écoute uniquement sur `127.0.0.1:3306`. S’il écoute sur `0.0.0.0`, faire appliquer `bind-address=127.0.0.1` dans la section `[mysqld]` et planifier le redémarrage du service MySQL. Garder le pare-feu actif.
2. Utiliser une base de démonstration dédiée. Le lanceur exige un nom de base de test. Pour réappliquer la migration à la base de démonstration déjà créée :

```powershell
$env:AGRIGREEN_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=agrigreen_module_c_s12_test_qr;charset=utf8mb4'
& 'D:\php-8.4.28-nts-Win32-vs17-x64\php.exe' tools/migrate-residus-qr.php
.\Demarrer-AgriGreen-Mobile.ps1 -Port 8081
```

3. Ouvrir l’adresse affichée depuis Safari ou Chrome mobile. Vérifier accueil, inscription, connexion, catalogue, recherche et recommandations. Avec deux comptes, publier puis demander, accepter et vérifier l’actualisation du stock. Tester aussi déconnexion et permissions administrateur avec le compte de démonstration prévu.
4. Depuis le détail propriétaire, ouvrir « Afficher mon QR et générer une affiche ». Choisir papier, orientation et modèle, puis télécharger le PDF. Imprimer à taille réelle. Tester avec la caméra native, notamment sur un QR d’une annonce épuisée. Le scanner intégré accepte un lien local ou une image traitée dans le navigateur. L’accès à la caméra web nécessite un contexte sûr, généralement HTTPS. Sur le Wi-Fi HTTP, préférer la caméra native.
5. Quand l’adresse IP, le port ou le domaine change, régénérer les affiches. Le port 8080 était occupé lors du contrôle. L’adresse Wi-Fi détectée était `192.168.1.6`, et le démarrage LAN reste conditionné à la configuration locale de MySQL et aux autorisations réseau Windows.

**Accès distant facultatif.** Après autorisation explicite, un tunnel Cloudflare de démonstration peut servir uniquement le port HTTP de l’instance dédiée. Configurer son URL HTTPS dans `APP_BASE_URL` avant la génération des affiches. Le routeur refuse l’accès direct aux configurations, outils, journaux et sessions. Les pages administratives restent protégées par les comptes et rôles. Préférer un accès contrôlé et des comptes de test. Un Quick Tunnel temporaire change de domaine au redémarrage. Aucun tunnel n’a été activé. [Cloudflare Quick Tunnels](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/)

## Tests et limites

Depuis AgriGreen, démarrer une instance sur 8018 avec un DSN pointant uniquement vers une base dédiée dont le nom commence par `agrigreen_module_c_s12_test`. Initialiser cette base avec `tools/setup.php install`. Exécuter `node tests/test-module-c.cjs CHEMIN_PHP` avec `AGRIGREEN_TEST_DB` égal au nom de cette base, et `php tests/test-module-c-advanced.php` avec son DSN. Le second lance deux processus PHP reliés à des connexions PDO distinctes. Les tests créent des fixtures sur la base dédiée. Ils ne sont pas des commandes de nettoyage.

Suivi 2 comporte deux échecs déjà reproduits sur 5091902 via sa base 163898f, `ParcelleInput` et `fitsArea` absents. La disponibilité de Chart.js CDN dépend du réseau pour la page statistique existante. La page d’impact utilise Canvas local.

La recette `node tests/test-residus-qr.cjs CHEMIN_PHP` cible le serveur de test local sur 8019. Elle a confirmé le stock 1000 → 300 → 0, le QR PNG décodé par jsQR et identique après épuisement, les permissions et les six dimensions PDF. Chrome a vérifié le chargement du PNG via le scanner du site, l’aperçu et le rendu d’impression d’une page dans les six formats/orientations. Le Wi-Fi, l’impression papier et la caméra native sur appareil physique restent à vérifier.

## Déclaration honnête de l’IA

Les définitions officielles N1–N5 n’ont pas été fournies et n’ont pas été retrouvées dans une source officielle identifiée. Utiliser la fiche de l’enseignante pour reporter ses libellés exacts, puis choisir le niveau correspondant aux faits. Ne pas extrapoler à partir d’une grille externe.

Proposition à personnaliser oralement selon ce que vous avez réellement fait : « J’ai utilisé Codex pour l’audit, l’implémentation de fonctionnalités, la préparation de tests et du dossier de soutenance. Les règles viennent de la consigne. Je peux expliquer les choix, reproduire les tests et distinguer l’annulation d’une suppression et le taux d’attribution d’un impact observé. » Préciser quelles parties vous avez personnellement relues, corrigées ou testées. Conserver un exemple de suggestion rejetée ou corrigée, comme l’effacement physique d’une demande envoyée ou le mélange des masses et volumes.
