-- Séance 12. Exemples de lecture, à exécuter sur le schéma AgriGreen.
-- INNER JOIN : l'annonce publique est affichée avec l'agriculteur qui la possède.
SELECT a.id, a.titre, a.quantite, a.unite, a.publie_le, u.username AS auteur
FROM residu_annonces AS a
INNER JOIN users AS u ON u.id = a.user_id
WHERE a.statut = 'Publiée' AND a.masquee = 0
ORDER BY a.publie_le IS NULL, a.publie_le DESC, a.id DESC;

-- INNER JOIN : demandes reçues, titre de l'annonce et nom de l'expéditeur.
-- Affecter @proprietaire à l'identifiant du compte de démonstration.
SELECT d.id, a.titre, s.username AS expediteur, d.quantite, a.unite, d.statut
FROM residu_demandes AS d
INNER JOIN residu_annonces AS a ON a.id = d.annonce_id
INNER JOIN users AS s ON s.id = d.demandeur_id
WHERE a.user_id = @proprietaire
ORDER BY d.id DESC;

-- LEFT JOIN : affiche aussi les annonces qui n'ont jamais reçu de demande.
SELECT a.id, a.titre, COALESCE(d.total, 0) AS nombre_demandes
FROM residu_annonces AS a
LEFT JOIN (
    SELECT annonce_id, COUNT(*) AS total
    FROM residu_demandes
    GROUP BY annonce_id
) AS d ON d.annonce_id = a.id;

-- Comptes distincts par entité. L'agrégation des annonces ne joint pas les demandes.
SELECT DATE_FORMAT(a.publie_le, '%Y-%m') AS mois, COUNT(*) AS annonces
FROM residu_annonces AS a
WHERE a.publie_le IS NOT NULL
GROUP BY mois ORDER BY mois;

SELECT d.statut, COUNT(*) AS demandes
FROM residu_demandes AS d
INNER JOIN residu_annonces AS a ON a.id = d.annonce_id
GROUP BY d.statut;
