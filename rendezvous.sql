-- =========================================================
-- Module Rendez-vous (MEDLINK) - Script SQL complet
-- STRICTEMENT 3 tables principales :
--   1. medecins
--   2. roles_medicaux
--   3. consultations
-- =========================================================

CREATE DATABASE IF NOT EXISTS `medicare_rendezvous`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `medicare_rendezvous`;

-- ---------------------------------------------------------
-- 1. Table : medecins
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medecins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `specialite` VARCHAR(120) NOT NULL,
    `localisation` VARCHAR(120) NOT NULL,
    `adresse_cabinet` VARCHAR(255) NOT NULL,
    `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
    `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
    `telephone` VARCHAR(20) NOT NULL COMMENT 'Numéro tunisien à 8 chiffres',
    `email` VARCHAR(150) NOT NULL,
    `photo` VARCHAR(255) DEFAULT NULL,
    `disponible` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Disponible, 0 = Indisponible',
    `jours_dispo` VARCHAR(100) NOT NULL DEFAULT 'Lun,Mar,Mer,Jeu,Ven',
    `heure_debut` TIME NOT NULL DEFAULT '08:30:00',
    `heure_fin` TIME NOT NULL DEFAULT '17:30:00',
    `horaires` VARCHAR(150) NOT NULL DEFAULT 'Lun - Ven : 08:30 - 17:30',
    `tarif` DECIMAL(8,2) NOT NULL DEFAULT 60.00,
    `instructions_secretaire` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- 2. Table : roles_medicaux (Infirmier, Aide-soignant, Sage-femme, Psychologue, Nutritionniste)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles_medicaux` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `role_type` ENUM('Infirmier', 'Aide-soignant', 'Sage-femme', 'Psychologue', 'Nutritionniste') NOT NULL,
    `service` VARCHAR(120) NOT NULL,
    `localisation` VARCHAR(120) NOT NULL,
    `adresse` VARCHAR(255) NOT NULL,
    `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
    `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
    `telephone` VARCHAR(20) NOT NULL COMMENT 'Numéro tunisien à 8 chiffres',
    `email` VARCHAR(150) NOT NULL,
    `photo` VARCHAR(255) DEFAULT NULL,
    `disponible` TINYINT(1) NOT NULL DEFAULT 1,
    `jours_dispo` VARCHAR(100) NOT NULL DEFAULT 'Lun,Mar,Mer,Jeu,Ven,Sam',
    `heure_debut` TIME NOT NULL DEFAULT '08:00:00',
    `heure_fin` TIME NOT NULL DEFAULT '19:00:00',
    `horaires` VARCHAR(150) NOT NULL DEFAULT 'Lun - Sam : 08:00 - 19:00',
    `tarif` DECIMAL(8,2) NOT NULL DEFAULT 35.00,
    `instructions_secretaire` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- 3. Table : consultations (jointures vers medecins & roles_medicaux)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `consultations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Lien vers le module Utilisateurs',
    `medecin_id` INT UNSIGNED NULL DEFAULT NULL,
    `role_medical_id` INT UNSIGNED NULL DEFAULT NULL,
    `patient_nom` VARCHAR(120) NOT NULL,
    `patient_telephone` VARCHAR(20) NOT NULL COMMENT 'Numéro tunisien à 8 chiffres',
    `patient_email` VARCHAR(150) NOT NULL,
    `patient_localisation` VARCHAR(120) NOT NULL,
    `date_rdv` DATE NOT NULL,
    `heure_rdv` TIME NOT NULL,
    `type_consultation` ENUM('presentiel', 'whatsapp') NOT NULL DEFAULT 'presentiel',
    `motif` TEXT NOT NULL,
    `statut` ENUM('en_attente', 'confirmee', 'annulee', 'terminee') NOT NULL DEFAULT 'en_attente',
    `whatsapp_message` TEXT NULL,
    `whatsapp_envoye` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_consultation_medecin`
        FOREIGN KEY (`medecin_id`) REFERENCES `medecins`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_consultation_role_medical`
        FOREIGN KEY (`role_medical_id`) REFERENCES `roles_medicaux`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
