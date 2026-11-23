-- ============================================================================
-- Base de données : agrigreen
-- Projet : AgriGreen — Plateforme de gestion agricole durable (Esprit 2A)
-- Modules inclus : Gestion des Utilisateurs & Sécurité + Module B (Irrigation)
-- Encodage : UTF-8 (utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `agrigreen`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `agrigreen`;

-- ----------------------------------------------------------------------------
-- 1. Table `users` (conforme au Workshop Sessions & Sécurité PHP + champs métier)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `nom_complet` VARCHAR(100) NOT NULL DEFAULT '',
  `telephone` VARCHAR(20) NOT NULL DEFAULT '',
  `gouvernorat` VARCHAR(60) NOT NULL DEFAULT 'Ariana',
  `statut` ENUM('actif', 'suspendu') NOT NULL DEFAULT 'actif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table `irrigation_plans` (Module B : Plans d'irrigation)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `irrigation_plans` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `nom` VARCHAR(100) NOT NULL,
  `parcelle_code` VARCHAR(20) NOT NULL,
  `culture` VARCHAR(80) NOT NULL,
  `methode` ENUM('Goutte-à-goutte', 'Aspersion', 'Gravitaire', 'Micro-aspersion') NOT NULL DEFAULT 'Goutte-à-goutte',
  `frequence_jours` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `quantite_prevue_m3` DECIMAL(8,2) NOT NULL DEFAULT 15.00,
  `duree_prevue_min` SMALLINT UNSIGNED NOT NULL DEFAULT 45,
  `prochain_arrosage` DATE DEFAULT NULL,
  `statut` ENUM('Actif', 'Désactivé') NOT NULL DEFAULT 'Actif',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_plans_user` (`user_id`),
  INDEX `idx_plans_statut` (`statut`),
  INDEX `idx_plans_parcelle` (`parcelle_code`),
  CONSTRAINT `fk_irrigation_plans_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table `arrosages` (Module B : Historique & suivi des arrosages)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `arrosages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `plan_id` INT UNSIGNED DEFAULT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `parcelle_code` VARCHAR(20) NOT NULL,
  `date_arrosage` DATE NOT NULL,
  `heure_arrosage` TIME NOT NULL DEFAULT '06:30:00',
  `quantite_eau_m3` DECIMAL(8,2) NOT NULL,
  `duree_minutes` SMALLINT UNSIGNED NOT NULL,
  `methode` ENUM('Goutte-à-goutte', 'Aspersion', 'Gravitaire', 'Micro-aspersion') NOT NULL DEFAULT 'Goutte-à-goutte',
  `statut` ENUM('Effectué', 'Planifié', 'Annulé') NOT NULL DEFAULT 'Effectué',
  `observations` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_arrosages_user` (`user_id`),
  INDEX `idx_arrosages_plan` (`plan_id`),
  INDEX `idx_arrosages_date` (`date_arrosage`),
  CONSTRAINT `fk_arrosages_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_arrosages_plan`
    FOREIGN KEY (`plan_id`) REFERENCES `irrigation_plans` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Données initiales de démonstration
--    Mot de passe des comptes de test (haché en bcrypt via password_hash) :
--      admin@agrigreen.tn      -> User@1234  (Rôle : admin)
--      agriculteur@agrigreen.tn -> User@1234 (Rôle : user)
--      sami.benali@agrigreen.tn -> User@1234 (Rôle : user)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `users` (`id`, `username`, `email`, `password`, `role`, `nom_complet`, `telephone`, `gouvernorat`, `statut`) VALUES
(1, 'admin_agrigreen', 'admin@agrigreen.tn', '$2y$10$B9OJgl/Y9A05dLd4TYZtsuZ2.qLbFcnJYdxLHcije9.Z/hhkDxkcq', 'admin', 'Administrateur AgriGreen', '71000100', 'Tunis', 'actif'),
(2, 'agriculteur_demo', 'agriculteur@agrigreen.tn', '$2y$10$B9OJgl/Y9A05dLd4TYZtsuZ2.qLbFcnJYdxLHcije9.Z/hhkDxkcq', 'user', 'Youssef Ben Salah', '55123456', 'Ariana', 'actif'),
(3, 'sami_fermier', 'sami.benali@agrigreen.tn', '$2y$10$B9OJgl/Y9A05dLd4TYZtsuZ2.qLbFcnJYdxLHcije9.Z/hhkDxkcq', 'user', 'Sami Ben Ali', '22987654', 'Manouba', 'actif');

INSERT IGNORE INTO `irrigation_plans`
  (`id`, `user_id`, `nom`, `parcelle_code`, `culture`, `methode`, `frequence_jours`, `quantite_prevue_m3`, `duree_prevue_min`, `prochain_arrosage`, `statut`, `notes`)
VALUES
(1, 2, 'Plan Tomate P002', 'P002', 'Tomate', 'Goutte-à-goutte', 2, 15.00, 45, CURDATE(), 'Actif', 'Arrosage matinal recommandé avant 08h00 pour limiter l''évaporation.'),
(2, 2, 'Plan Olivier P001', 'P001', 'Olivier', 'Goutte-à-goutte', 7, 18.50, 60, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Actif', 'Irrigation profonde hebdomadaire pour oliveraie adulte.'),
(3, 2, 'Plan Blé P003', 'P003', 'Blé', 'Aspersion', 5, 12.00, 40, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Désactivé', 'Suspendu temporairement suite aux dernières précipitations.'),
(4, 3, 'Plan Agrumes P004', 'P004', 'Agrumes', 'Micro-aspersion', 3, 20.00, 50, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Actif', 'Micro-aspersion sous frondaison.');

INSERT IGNORE INTO `arrosages`
  (`id`, `plan_id`, `user_id`, `parcelle_code`, `date_arrosage`, `heure_arrosage`, `quantite_eau_m3`, `duree_minutes`, `methode`, `statut`, `observations`)
VALUES
(1, 1, 2, 'P002', DATE_SUB(CURDATE(), INTERVAL 2 DAY), '06:30:00', 15.00, 45, 'Goutte-à-goutte', 'Effectué', 'Humidité du sol optimale après arrosage.'),
(2, 2, 2, 'P001', DATE_SUB(CURDATE(), INTERVAL 4 DAY), '07:00:00', 18.50, 60, 'Goutte-à-goutte', 'Effectué', 'Pression des goutteurs vérifiée et stable.'),
(3, 3, 2, 'P003', DATE_SUB(CURDATE(), INTERVAL 7 DAY), '06:00:00', 10.00, 35, 'Aspersion', 'Effectué', 'Arrosage léger avant pluie annoncée.'),
(4, 1, 2, 'P002', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '06:30:00', 15.00, 45, 'Goutte-à-goutte', 'Planifié', 'Session programmée selon le plan actif.');
