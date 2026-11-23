# AgriGreen — Plateforme de gestion agricole durable

> Projet académique **Technologies Web 2A** — **Esprit School of Engineering**, Tunisie — **année universitaire 2026–2027**.
>
> **État actuel : prototype MVC PHP avec authentification, sessions, rôles et CRUD des utilisateurs intégrés.** Les modules métier agricoles restent en partie démonstratifs et leurs données ne sont pas toutes persistées en base.

## Overview

**AgriGreen** est un projet de plateforme web destiné à faciliter l'organisation des exploitations agricoles, le suivi de l'irrigation, la valorisation des résidus, les conseils écologiques, la maintenance des équipements et le suivi des dépenses.

Cette première livraison regroupe un **Front Office** et un **Back Office** cohérents visuellement pour permettre aux **six membres de l'équipe** de développer leurs modules dans un même dépôt GitHub. Le projet a été préparé en suivant les principes de l'atelier d'intégration de templates : éléments communs extraits dans des `includes`/`partials`, navigation active et séparation MVC.

L’accueil public reprend le template approuvé `AgriGreen_Stitch_Enhanced.zip`. Sa vue se trouve dans `app/Views/front/pages/accueil.php`, ses composants dans `app/Views/front/includes/stitch/` et ses ressources dans `public/stitch/assets/`. Les annonces, les fiches et les formulaires d’accès de l’accueil utilisent encore le contenu de démonstration du template.

## Features

| Module | Fonctionnalités / écrans prévus | Branche conseillée |
|---|---|---|
| **A — Parcelles et cultures** | Parcelles, cultures, ajout, archives, statistiques | `feature/module-a-parcelles` |
| **B — Irrigation** | Plans d'irrigation, arrosages, historique | `feature/module-b-irrigation` |
| **C — Résidus agricoles** | Annonces, demandes, modération admin | `feature/module-c-residus` |
| **D — Conseils écologiques** | Consultation des articles, gestion admin | `feature/module-d-conseils` |
| **E — Équipements agricoles** | Équipements, maintenance, historique | `feature/module-e-equipements` |
| **F — Dépenses agricoles** | Dépenses, catégories, statistiques | `feature/module-f-depenses` |

**Pages visiteurs** : accueil, annonces de résidus publiées et conseils écologiques.  
**Pages agriculteur / administrateur** : interfaces de démonstration en attendant la gestion des comptes et des autorisations.

## Tech Stack

### Frontend
- HTML5, CSS3 (charte graphique partagée), JavaScript natif.
- Icônes/illustrations du projet stockées dans `public/img/`.
- Police Google Fonts : chargée en ligne, avec polices de remplacement si indisponible.

### Backend
- PHP 8+.
- Structure MVC pédagogique : `Controllers`, `Models`, `Views`, point d'entrée `index.php`.
- MySQL avec PDO et requêtes préparées.
- Authentification, sessions PHP, rôles `agriculteur` / `admin`, autorisations côté serveur.
- CRUD des utilisateurs réservé à l’administrateur.
- Hachage des mots de passe, jetons CSRF, échappement XSS et validation serveur.

## Architecture

```text
AgriGreen/
├── app/
│   ├── Controllers/        # Contrôleurs des 6 modules + administrateur
│   ├── Models/             # DemoData (données fictives uniquement)
│   ├── Views/
│   │   ├── front/
│   │   │   ├── includes/   # head, navbar, sidebar, footer, scripts, spinner
│   │   │   └── pages/      # Contenu propre à chaque page
│   │   └── back/
│   │       ├── partials/   # Composants Back Office communs
│   │       └── pages/
│   └── routes.php          # Pages reconnues et contrôleurs associés
├── public/
│   ├── css/                # Style partagé
│   ├── img/                # Assets visuels
│   └── js/                 # Interactions de démonstration
├── preview/                # Aperçus HTML statiques : NE PAS modifier comme source
├── docs/                   # Guides d'intégration, GitHub et vérifications
├── .github/                # Modèle de Pull Request
├── index.php               # Point d'entrée de l'application
└── README.md
```

**Règle d'équipe :** éditer les fichiers sous `app/Views/`, `app/Controllers/`, `app/Models/` et `public/` ; les fichiers dans `preview/` servent uniquement de **captures HTML statiques** du prototype.

## Contributors

Les six membres complètent ce tableau dans le dépôt GitHub ; ne pas inventer les identités.

| Membre | Nom complet | Module | GitHub |
|---|---|---|---|
| 1 | *À compléter* | A — Parcelles et cultures | *À compléter* |
| 2 | *À compléter* | B — Irrigation | *À compléter* |
| 3 | *À compléter* | C — Résidus agricoles | *À compléter* |
| 4 | *À compléter* | D — Conseils écologiques | *À compléter* |
| 5 | *À compléter* | E — Équipements agricoles | *À compléter* |
| 6 | *À compléter* | F — Dépenses agricoles | *À compléter* |

## Academic Context

- **Établissement :** Esprit School of Engineering — Tunisia.
- **Projet :** Technologies Web 2A / projet intégré (préciser l'intitulé exact du PI avec le tuteur).
- **Année universitaire :** 2026–2027.
- **Classe :** *À compléter par l'équipe*.
- **Encadrant(s) :** *À compléter par l'équipe*.

Le nom du dépôt, la description publique et les topics doivent également suivre la directive de standardisation fournie par les enseignants. Voir [`docs/GITHUB_SETUP.md`](docs/GITHUB_SETUP.md).

## Getting Started

### Installation de la base de données et premier administrateur

1. Démarrer MySQL (XAMPP/WAMP) et ouvrir phpMyAdmin.
2. Importer `database/schema.sql`. Cela crée la base `agrigreen` et la table `users`.
3. Vérifier les paramètres de connexion dans `app/Config/database.php` (par défaut : hôte `127.0.0.1`, base `agrigreen`, utilisateur `root`, mot de passe vide). Vous pouvez aussi définir `DB_HOST`, `DB_NAME`, `DB_USER` et `DB_PASS` dans l’environnement.
4. Depuis le dossier `AgriGreen`, créer le premier administrateur dans un terminal :

```bash
php scripts/create_admin.php
```

Le script demande le nom, l’email et le mot de passe et stocke uniquement le hash du mot de passe. Ne rendez jamais ce script accessible via le navigateur.

### Méthode 1 — PHP installé localement

```bash
git clone URL_DE_VOTRE_DEPOT.git
cd NOM_DU_DEPOT
php -S localhost:8000
```

Ouvrir ensuite :

- **Front Office :** http://localhost:8000/index.php?page=accueil
- **Tableau de bord agriculteur :** http://localhost:8000/index.php?page=agriculteur
- **Module A :** http://localhost:8000/index.php?page=parcelles
- **Module B :** http://localhost:8000/index.php?page=irrigation
- **Module C :** http://localhost:8000/index.php?page=residus
- **Module D :** http://localhost:8000/index.php?page=conseils
- **Module E :** http://localhost:8000/index.php?page=equipements
- **Module F :** http://localhost:8000/index.php?page=depenses
- **Connexion :** http://localhost:8000/index.php?page=login
- **Inscription agriculteur :** http://localhost:8000/index.php?page=register
- **Back Office (administrateur connecté) :** http://localhost:8000/index.php?page=admin
- **Gestion des utilisateurs :** http://localhost:8000/index.php?page=admin-users

Arrêter le serveur avec `Ctrl+C` dans le terminal.

### Méthode 2 — XAMPP / WAMP

1. Copier les **fichiers extraits** du projet dans `htdocs/NOM_DU_DEPOT/` (XAMPP) ou `www/NOM_DU_DEPOT/` (WAMP).
2. Démarrer Apache.
3. Ouvrir `http://localhost/NOM_DU_DEPOT/index.php?page=accueil`.

### Prévisualisation sans PHP

Ouvrir `preview/accueil.html` dans un navigateur. Les aperçus sont **non dynamiques** et ne remplacent pas les pages PHP.

## Collaboration

1. Un seul membre place le projet commun sur `main` (ou par Pull Request si la branche est protégée).
2. Chaque membre clone le dépôt et travaille dans sa branche `feature/module-...`.
3. À chaque fonctionnalité, enregistrer un commit explicite, pousser sa branche puis ouvrir une **Pull Request** vers `main`.
4. Un second membre relit et teste avant fusion ; mettre à jour les tâches du **GitHub Project Board**.
5. Ne jamais commiter de mots de passe, de fichiers `.env`, de données personnelles ou de fichiers générés par l'éditeur.

Consulter [`docs/GITHUB_SETUP.md`](docs/GITHUB_SETUP.md) pour une procédure détaillée et [`docs/VERIFICATIONS.md`](docs/VERIFICATIONS.md) pour la checklist de tests.

## Sécurité et limites actuelles

⚠️ Les modules agricoles (parcelles, irrigation, résidus, dépenses, etc.) contiennent encore des données de démonstration et ne doivent pas être considérés comme entièrement persistants. Le module comptes utilise MySQL. Avant un déploiement public, ajouter une configuration HTTPS, des sauvegardes et une revue de sécurité complète.

Les routes publiques sont accessibles sans compte ; les pages de gestion agricole nécessitent un compte agriculteur ou administrateur ; le Back Office et le CRUD des utilisateurs nécessitent le rôle administrateur. Le rôle administrateur ne peut pas être choisi depuis le formulaire public d’inscription.

## Acknowledgments

Projet pédagogique réalisé à **Esprit School of Engineering** (Tunisie), dans le cadre de l'atelier **Intégration Template — Technologies Web 2A, 2026–2027**. Merci à l'équipe et aux encadrants pour leur accompagnement. L'équipe doit vérifier les droits d'utilisation des images et du logo avant toute publication externe.

## Licence

**À définir par l'équipe avec le tuteur.** Aucun droit de réutilisation par des tiers n'est accordé explicitement tant qu'une licence n'a pas été choisie et ajoutée au dépôt.
