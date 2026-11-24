-- Module C uniquement. A importer apres users.sql. Aucun effacement de donnees.
-- Une annonce publiee et non masquee est publique. Fermeture et moderation sont independantes.
CREATE TABLE IF NOT EXISTS annonces_residus (
    idAnnonce INT AUTO_INCREMENT PRIMARY KEY,
    idAgriculteur INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    typeResidu VARCHAR(100) NOT NULL,
    quantite DECIMAL(12,3) NOT NULL CHECK (quantite > 0),
    unite VARCHAR(20) NOT NULL,
    localisation VARCHAR(150) NOT NULL,
    statut ENUM('publiee', 'fermee') NOT NULL DEFAULT 'publiee',
    masquee BOOLEAN NOT NULL DEFAULT FALSE,
    datePublication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_annonce_public (statut, masquee, datePublication),
    INDEX idx_annonce_auteur (idAgriculteur),
    FOREIGN KEY (idAgriculteur) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pas de UNIQUE sur idAnnonce : une annonce peut recevoir plusieurs demandes.
-- Aucun paiement, reservation, decrement de stock ou acceptation exclusive.
CREATE TABLE IF NOT EXISTS demandes_residus (
    idDemande INT AUTO_INCREMENT PRIMARY KEY,
    idAnnonce INT NOT NULL,
    idAgriculteur INT NOT NULL,
    message VARCHAR(2000) NOT NULL,
    quantiteSouhaitee DECIMAL(12,3) NULL CHECK (quantiteSouhaitee > 0),
    statut ENUM('en_attente', 'acceptee', 'refusee', 'annulee') NOT NULL DEFAULT 'en_attente',
    dateEnvoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dateReponse DATETIME NULL,
    INDEX idx_demande_annonce (idAnnonce, statut),
    INDEX idx_demande_auteur (idAgriculteur, dateEnvoi),
    FOREIGN KEY (idAnnonce) REFERENCES annonces_residus(idAnnonce) ON DELETE RESTRICT,
    FOREIGN KEY (idAgriculteur) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
