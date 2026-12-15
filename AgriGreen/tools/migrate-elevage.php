<?php
declare(strict_types=1);

/**
 * Migration idempotente : Module Élevage & Santé Animale
 * - animaux (cheptel / troupeaux liés à users et optionnellement à parcelles)
 * - suivis_veterinaires (vaccinations, vermifugations, soins, rappels sanitaires)
 * - productions_animales (lait, œufs, miel, laine, naissances avec synchronisation d'effectif)
 */
function migrateElevage(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS animaux (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        parcelle_id INT NULL DEFAULT NULL,
        code_identification VARCHAR(60) NOT NULL DEFAULT '',
        nom VARCHAR(120) NOT NULL,
        espece VARCHAR(50) NOT NULL,
        race VARCHAR(80) NOT NULL DEFAULT '',
        effectif INT NOT NULL DEFAULT 1,
        sexe VARCHAR(30) NOT NULL DEFAULT 'Mixte (Lot)',
        date_naissance DATE NULL DEFAULT NULL,
        poids_moyen_kg DECIMAL(8,2) NULL DEFAULT NULL,
        destination VARCHAR(40) NOT NULL DEFAULT 'Mixte',
        etat_sante VARCHAR(40) NOT NULL DEFAULT 'Sain',
        ration_jour_kg DECIMAL(8,2) NULL DEFAULT NULL,
        notes TEXT NULL,
        photo_type VARCHAR(16) NULL DEFAULT NULL,
        photo MEDIUMBLOB NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_anim_user (user_id),
        INDEX idx_anim_parcelle (parcelle_id),
        INDEX idx_anim_espece (espece),
        INDEX idx_anim_sante (etat_sante),
        CONSTRAINT fk_anim_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_anim_parcelle FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS suivis_veterinaires (
        id INT AUTO_INCREMENT PRIMARY KEY,
        animal_id INT NOT NULL,
        type_intervention VARCHAR(60) NOT NULL,
        date_intervention DATE NOT NULL,
        prochain_rappel DATE NULL DEFAULT NULL,
        veterinaire VARCHAR(100) NOT NULL DEFAULT '',
        cout DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        observations VARCHAR(500) NOT NULL DEFAULT '',
        rappel_lu TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sv_animal (animal_id),
        INDEX idx_sv_rappel (prochain_rappel),
        CONSTRAINT fk_sv_animal FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS productions_animales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        animal_id INT NOT NULL,
        type_production VARCHAR(40) NOT NULL,
        quantite DECIMAL(10,2) NOT NULL,
        unite VARCHAR(20) NOT NULL DEFAULT 'L',
        date_production DATE NOT NULL,
        qualite_notes VARCHAR(250) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pa_animal (animal_id),
        INDEX idx_pa_date (date_production),
        CONSTRAINT fk_pa_animal FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
