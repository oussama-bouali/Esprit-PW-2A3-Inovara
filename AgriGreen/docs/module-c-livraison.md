# Livraison Module C

Référence équipe : archive Esprit-PW-2A3-Inovara-main (3).zip, SHA-256 704a6e4e050cdefc76f633a40ad5359fc667d138fc8f5ec3a0a4876e73110545. Elle est identique octet pour octet à l’archive (2). Le dossier Livraison-AgriGreen est un checkout séparé.

## Périmètre

- Les fichiers des autres modules et le tableau de bord général correspondent à l’archive équipe. Le delta comparé à l’archive comprend les fichiers Module C, les tests correspondants et les raccords suivants.
- `app/routes.php` et `index.php` enregistrent les routes Résidus, leurs méthodes, les réponses de refus d’API et les redirections HTML de rôle pour ces routes.
- `app/Views/back/partials/sidebar.php` ajoute l’accès aux statistiques Résidus. `app/Views/workspace/head.php` charge les feuilles Module C selon la route. Aucun composant commun n’est redessiné.
- `tools/setup.php` branche la migration additive Module C sans remplacer les migrations équipe. `.gitignore` ignore les sessions et scripts temporaires. `tests/smoke-rendu.php` adapte uniquement la fixture Résidus.

## Démarrage

Depuis le dossier AgriGreen du checkout :

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Demarrer-Module-C-Demo.ps1 -Mode Localhost -Port 8021
```

Modes : `Hotspot` (adaptateur Windows 192.168.137.1), `WiFi` (interface Wi-Fi classée Privé), `Localhost` (boucle locale). Le lanceur impose la base de démonstration et vérifie la boucle locale MySQL. Le routeur de démo filtre l’IPv4 cliente en fonction du préfixe de l’interface choisie. Aucun tunnel ni règle pare-feu n’est installé. Un processus déjà à l’écoute sur la même adresse et le même port doit être identifié avant tout arrêt.

Les visuels utilisés sont des illustrations CSS originales. Le téléchargement de nouvelles photographies externes a échoué dans cet environnement. Les illustrations sont donc le remplacement hors ligne. Aucun visuel de licence incertaine n’est ajouté au Module C.

## Livraison Git

La branche locale préserve les anciens commits. Une référence locale enregistre l’arbre de l’archive équipe sans retouche. Le delta Module C doit être comparé à cette référence. Pour une PR propre, l’équipe doit d’abord confirmer que sa branche d’intégration contient l’équivalent de cette archive. Aucun push vers main ou dev.
