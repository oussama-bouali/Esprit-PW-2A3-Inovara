# Livraison Module C

Référence équipe : archive Esprit-PW-2A3-Inovara-main (3).zip, SHA-256 704a6e4e050cdefc76f633a40ad5359fc667d138fc8f5ec3a0a4876e73110545. Elle est identique octet pour octet à l’archive (2). Le dossier Livraison-AgriGreen est un checkout séparé.

## Périmètre

- Les fichiers des autres modules et le tableau de bord général correspondent à l’archive équipe. Le delta comparé à l’archive comprend les fichiers Module C, les tests correspondants et les raccords suivants.
- `app/routes.php` et `index.php` enregistrent les routes Résidus, leurs méthodes, les réponses de refus d’API et les redirections HTML de rôle pour ces routes.
- `app/Controllers/AccountController.php` reprend l’annonce publique après une authentification réussie. `app/session.php` isole la session locale et conserve les protections générales.
- `app/Views/back/partials/sidebar.php` ajoute l’accès aux statistiques Résidus. `app/Views/workspace/head.php` charge les feuilles Module C selon la route. `app/Views/workspace/layout.php` sélectionne le menu administrateur sur les deux pages Résidus accessibles avec plusieurs rôles. Aucun composant commun n’est redessiné.
- `tools/setup.php` branche les deux migrations additives Module C sans remplacer les migrations équipe. `.gitignore` ignore les sessions et scripts temporaires. `tests/smoke-rendu.php` adapte uniquement la fixture Résidus.

## Démarrage

Depuis le dossier AgriGreen du checkout :

```powershell
.\Demarrer-Module-C-Demo.ps1 -Mode Hotspot -Port 8081
```

Modes : `Hotspot` (adaptateur Windows 192.168.137.1), `WiFi` (interface Wi-Fi classée Privé), `Localhost` (boucle locale, aucun QR mobile sans redémarrage réseau). Le lanceur impose la base de démonstration et vérifie la boucle locale MySQL. Le routeur de démo filtre l’IPv4 cliente en fonction du préfixe de l’interface choisie. Aucun tunnel ni règle pare-feu n’est installé. Un processus déjà à l’écoute sur la même adresse et le même port doit être identifié avant tout arrêt.

## Affiches et scanner

Le PDF vectoriel préserve les dimensions physiques et protège la lisibilité du QR. Le PNG complet est généré dans le navigateur en 300 ppp avec métadonnée pHYs. L’atelier permet les formats A4/A3/A2 portrait et paysage, quatre thèmes, trois couleurs, le titre et le texte, la taille et la position du QR, et les illustrations locales. Le QR pointe vers l’annonce publique. La quantité affichée est celle disponible quand l’atelier ou le PDF est chargé. Le scanner valide la route, l’hôte et l’identifiant avant navigation. Il accepte les images JPEG, PNG et WebP par sélection ou dépôt et conserve les modes caméra et lien manuel. Aucun rendu PDF n’est installé pour le scanner.

Les visuels utilisés sont des illustrations CSS originales. Le téléchargement de nouvelles photographies externes a échoué dans cet environnement. Les illustrations sont donc le remplacement hors ligne. Aucun visuel de licence incertaine n’est ajouté au Module C.

## Livraison Git

La branche locale préserve les anciens commits. Une référence locale enregistre l’arbre de l’archive équipe sans retouche. Le delta Module C doit être comparé à cette référence. Pour une PR propre, l’équipe doit d’abord confirmer que sa branche d’intégration contient l’équivalent de cette archive. Aucun push vers main ou dev.
