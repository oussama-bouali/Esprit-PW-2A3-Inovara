-- Schéma pour le module Dépenses agricoles
CREATE TABLE IF NOT EXISTS categorie_depense (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS depense (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date_depense DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    categorie_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY categorie_id (categorie_id),
    KEY user_id (user_id),
    CONSTRAINT fk_depense_categorie FOREIGN KEY (categorie_id) REFERENCES categorie_depense (id),
    CONSTRAINT fk_depense_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categorie_depense (id, nom, description) VALUES
(1, 'Carburant', 'Gasoil et essence des engins'),
(2, 'Semences', 'Achat de semences et plants'),
(3, 'Engrais', 'Engrais et produits phytosanitaires'),
(4, 'Main-d\'œuvre', 'Salaires et journées de travail'),
(5, 'Maintenance', 'Réparations et entretien');
