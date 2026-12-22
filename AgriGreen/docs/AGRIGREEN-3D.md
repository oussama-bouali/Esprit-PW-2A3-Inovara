# AgriGreen 3D — Architecture & Guide de lancement

## 1. Architecture générale (MVC + WebGL)

AgriGreen 3D modernise l'espace agriculteur (`index.php?page=agriculteur`) en un environnement agricole 3D interactif tout en conservant **100 % de l'architecture PHP 8+ MVC, PDO MySQL, des contrôleurs, de la validation et de la sécurité (CSRF, CSP `script-src 'self'`, `X-Frame-Options: DENY`)**.

### Couche Backend (PHP / PDO)
- `app/Controllers/HomeController.php` :
  - Conserve le rendu standard de `agriculteur`.
  - Expose `index.php?page=agriculteur&format=json` (protégé par session et rôle agriculteur) retournant les données réelles MySQL (parcelles, cultures, plans d'irrigation & KPIs, dépenses par catégorie, parc équipements, annonces de résidus, articles écologiques publiés).
- Tous les contrôleurs métiers existants (`ParcelleController`, `IrrigationController`, `DepenseController`, `EquipementController`, `ResiduController`, `ConseilController`) restent inchangés.

### Couche Frontend 3D (`public/js/farm3d/`)
Three.js (`public/js/vendor/three.module.js` et `three.core.js`) est servi localement pour respecter `Content-Security-Policy: script-src 'self'` et fonctionner hors ligne.
- `scene.js` : WebGLRenderer, ombres douces (`PCFSoftShadowMap`), ciel méditerranéen, lumière solaire chaude, redimensionnement adaptatif et suivi de performance FPS.
- `objects.js` : Fabrique de géométries et matériaux réutilisables (oliviers, cyprès, tracteur 3D, parcelles de cultures, asperseurs).
- `environment.js` : Terrain vallonné tunisien, routes reliant les 6 pôles, puits central, nuages et bosquet périphérique.
- `zones.js` : Construction des 6 zones interactives et synchronisation temps réel avec les données MySQL :
  1. **Parcelles & Cultures** (`parcelles`)
  2. **Irrigation & Eau** (`irrigation`)
  3. **Dépenses & Budget** (`depenses`)
  4. **Équipements** (`equipements`)
  5. **Résidus Agricoles** (`residus`)
  6. **Conseils Écologiques** (`conseils`)
- `camera.js` : Survol cinématique d'entrée, orbite bornée, zoom molette, parallaxe souris et interpolation fluide vers chaque zone (avec prise en charge de `prefers-reduced-motion`).
- `interactions.js` : Raycasting 3D, survol, projection 2D des balises interactives et raccourcis clavier (`1`–`6`, `Échap`).
- `drawer.js` : Tiroir latéral affichant la synthèse temps réel et intégrant l'onglet **Gestion & CRUD** connecté aux vraies pages PHP MVC.
- `main.js` : Orchestrateur, écran de chargement, bascule **Mode 3D / Mode 2D** et repli automatique vers le tableau de bord 2D si WebGL est indisponible.

## 2. Lancer le projet en local

1. Démarrer MySQL (port `3306`, base `agrigreen`).
2. Lancer le serveur PHP intégré depuis le dossier `AgriGreen/` :
   ```powershell
   php.exe -S 127.0.0.1:8013 router.php
   ```
   *(Ou utiliser `Demarrer-AgriGreen.cmd`.)*
3. Ouvrir `http://127.0.0.1:8013/index.php?page=connexion`.
4. Pour forcer le mode 2D : `http://127.0.0.1:8013/index.php?page=agriculteur&mode=2d` ou cliquer sur **Mode 2D** dans le HUD.
