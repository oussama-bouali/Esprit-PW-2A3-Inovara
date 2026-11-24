# Module C | Cartes GitHub Project

Les cartes sont prêtes à être copiées dans le tableau de l’équipe. Le statut reflète le travail vérifié localement. Renseignez le champ `Status` et ajoutez un lien vers le justificatif lorsqu’il est disponible. Aucune session GitHub donnant accès au tableau n’était disponible.

| Titre | Description | Status | Critère de clôture et justificatif actuel |
|---|---|---|---|
| Module C · Analyse UML | Examiner les entités d’annonce et de demande et leurs liens avec les utilisateurs. | Done | Documenter les relations de type un-à-plusieurs et la correspondance des clés avec `module-c.sql` et les entités du commit `78759b4`. |
| Module C · Modèles AnnonceResidu et DemandeResidu | Représenter les entités UML en PHP. | Done | Les deux entités figurent dans `78759b4` et ont passé le contrôle de syntaxe PHP. |
| Module C · Contrôleur | Relier les routes aux opérations du module et préparer les données des vues. | In Progress | Les deux routes ont été vérifiées par HTTP avec un visiteur anonyme. Clôturer la carte après vérification avec les comptes de démonstration. |
| Module C · Dépôt PDO | Exécuter les requêtes préparées et appliquer les transitions d’état selon les droits. | In Progress | Le contrôle du schéma et quatre lectures ont réussi. Clôturer la carte après vérification des écritures avec les comptes de démonstration. |
| Module C · FrontOffice | Afficher et gérer les annonces et suivre les demandes. | In Progress | L’interface est reliée au gabarit. Vérifier l’historique de l’annonce et des demandes ainsi que l’actualisation sur ordinateur et sur mobile. |
| Module C · BackOffice | Afficher, filtrer, masquer et rétablir les annonces. | In Progress | La route d’administration et le filtre sont en place. Confirmer le cycle de masquage et de rétablissement dans la version actuelle. |
| Module C · Validation PHP/JS | Compléter la validation de la quantité, de l’identifiant et des textes, ainsi que les messages des formulaires. | Done | Les tests PHP des valeurs limites et les tests d’événements JavaScript ont réussi localement. Les essais dans le navigateur relèvent des cartes FrontOffice et BackOffice. |
| Module C · Sécurité | Examiner les rôles, la propriété, la session et le jeton CSRF. | In Progress | Les restrictions sont documentées dans le code. Compléter la vérification avec la matrice des droits des comptes et le jeton de session dans l’environnement de démonstration. |
| Module C · Tests | Préparer les tests isolés et les scénarios fonctionnels. | In Progress | Les résultats des tests locaux sont disponibles. Exécuter les scénarios de démonstration après autorisation. |
| Module C · Documentation | Documenter le démarrage, MVC, UML, les limites et la préparation orale. | Done | La documentation locale `module-c.md`, `module-c-oral.md` et le rapport sont disponibles. |
| Module C · Intégration GitHub | Transférer les changements approuvés et ouvrir une Pull Request vers `main`. | Todo | Examiner le diff des fichiers et la configuration, publier la branche avec autorisation, puis lier la PR aux cartes. |
