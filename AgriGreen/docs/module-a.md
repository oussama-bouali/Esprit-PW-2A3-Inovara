# Module A · Parcelles et cultures

Le module dépend de la connexion du groupe. Celle-ci doit placer l’identifiant du compte dans `$_SESSION['user_id']`. La table `users` fournit `id` et `role`. Les rôles `user` et `agriculteur` accèdent à leurs propres parcelles. Le contrôleur relit le rôle en base à chaque requête.

1. Activez MySQL ou MariaDB et utilisez un PHP qui charge `pdo_mysql`. Sur ce PC, le PHP de XAMPP se trouve sous `D:\xammp\php\php.exe`.
2. Importez la migration utilisateurs de l’équipe dans votre base, puis `docs/module-a.sql`, par exemple via l’onglet Importer dans phpMyAdmin. Le type de `proprietaire_id` doit correspondre au type de `users.id`.
3. Dans CMD, depuis le dossier `AgriGreen`, renseignez les paramètres de la base et lancez le serveur dans la même fenêtre.

```cmd
set "AGRIGREEN_DSN=mysql:host=127.0.0.1;port=3306;dbname=agrigreen;charset=utf8mb4"
set "AGRIGREEN_DB_USER=agrigreen"
set "AGRIGREEN_DB_PASSWORD=mot_de_passe_local"
D:\xammp\php\php.exe -S localhost:8002
```

4. Ouvrez l’application sur `localhost:8002`, connectez-vous avec un compte agriculteur du groupe et ouvrez `index.php?page=parcelles`.

Pour la démonstration, ajoutez une parcelle de 3 ha et une culture de 1 ha. Modifiez la culture et rechargez la page. Essayez une surface supérieure à 3 ha et vérifiez le message. Archivez la culture avant d’archiver la parcelle. Vérifiez que le total actif baisse, puis restaurez d’abord la parcelle et ensuite la culture. Avec un second compte, vérifiez que sa liste contient seulement ses propres données. La suppression définitive se fait depuis les archives.

Les superficies sont contrôlées par culture. Le cumul selon le calendrier des rotations reste une règle métier à convenir avec le groupe. La suppression d’un compte propriétaire de parcelles est bloquée par la clé étrangère. Coordonnez le comportement à afficher avec le module utilisateurs.

Ajoutez sur votre carte GitHub Project le lien vers la PR et les résultats des essais réalisés sur la machine commune.
