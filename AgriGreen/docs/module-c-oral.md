# Module C | Fiche orale

1. **Qu’est-ce que MVC ?** Le modèle représente les données, la vue les affiche et le contrôleur coordonne la requête.
2. **Quel est le rôle de ResiduController ?** Il vérifie l’accès, le jeton CSRF et les champs. Il sélectionne l’action et prépare les données de la vue.
3. **Quel est le rôle de ResiduRepository ?** Il exécute les requêtes SQL, applique les conditions de propriété et de statut et transforme les résultats en objets PHP.
4. **Pourquoi utiliser PDO ?** PDO fournit une interface de connexion à MySQL et permet les requêtes préparées avec des valeurs séparées du SQL.
5. **Quel lien entre AnnonceResidu et DemandeResidu ?** Une annonce peut recevoir plusieurs demandes. Chaque demande référence une seule annonce et son demandeur.
6. **Comment sont protégées les routes ?** Le point d’entrée contrôle la méthode HTTP, la connexion et le rôle. Le contrôleur vérifie aussi le rôle et le jeton CSRF pour les POST.
7. **Comment fonctionne la session ?** Le navigateur conserve un identifiant de session. PHP conserve l’identifiant du compte et sa version côté serveur. Après 30 minutes d’inactivité, l’utilisateur doit se reconnecter.
8. **Pourquoi utiliser CSRF ?** Le jeton lie le formulaire à la session et réduit le risque qu’un autre site déclenche une action avec le cookie du compte connecté.
9. **Quelle différence entre PHP et JS ?** JavaScript donne un retour immédiat dans le navigateur. PHP valide aussi les requêtes reçues si JavaScript est désactivé ou contourné.
10. **Comment sont contrôlés les rôles ?** Le compte est relu en base. Les rôles utilisateur et agriculteur accèdent au FrontOffice et le rôle admin à la modération. Les requêtes vérifient aussi la propriété.
11. **Comment Git et GitHub ont-ils été utilisés ?** Ma branche est `feature/Résidus`. Le commit `78759b4` ajoute les modèles UML et modifie le contrôleur. La livraison locale de revue a été préparée dans la branche `review/module-c-validation-10`, créée dans une copie isolée du dépôt. La [Pull Request #6](https://github.com/oussama-bouali/Inovara-Projet-web/pull/6) est ouverte vers `dev` depuis `delivery/module-c-main`.
12. **Comment Codex a-t-il été utilisé ?** Codex a audité le code, complété les validations PHP et JS, écrit les tests isolés et préparé les documents. Je dois relire les différences et vérifier les scénarios sur les comptes de démonstration avant de les présenter.
13. **Qu’ai-je personnellement développé ?** Le commit à mon nom montre mes deux modèles UML et une adaptation initiale de `ResiduController`. Pour les écrans et les autres changements, je présente uniquement ce que je peux expliquer et rattacher à mes propres différences ou commits.
14. **Quelles limites restent ?** Une acceptation enregistre un statut sans réserver de stock. Les parcours de bout en bout de la version actuelle et l’affichage avec des comptes de démonstration restent à confirmer.
