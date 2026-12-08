-- =========================================================
-- Module Rendez-vous (MEDLINK) - Script SQL complet
-- Base commune avec le projet Utilisateurs (gestions-utilisateur) : medlink_rendezvous
--   0. users            (table du projet Utilisateurs, identique à son config.php)
--   1. medecins
--   2. roles_medicaux
--   3. consultations    (jointures vers medecins, roles_medicaux et users)
--
-- Import facultatif dans phpMyAdmin : config.php crée déjà la base et les tables au premier
-- chargement. Ce script n'efface rien ; il ajoute des praticiens d'exemple si les tables sont vides.
-- =========================================================

CREATE DATABASE IF NOT EXISTS `medlink_rendezvous`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `medlink_rendezvous`;

-- ---------------------------------------------------------
-- 0. Table : users (projet Utilisateurs)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name`  VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `age`        INT(11) NOT NULL,
  `phone`      VARCHAR(20) NULL DEFAULT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `type`       ENUM('normal','admin') NOT NULL DEFAULT 'normal',
  `photo`      VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Compte administrateur par défaut (uniquement s'il n'existe pas encore) : admin@gmail.com / admin
INSERT IGNORE INTO `users` (first_name, last_name, email, age, password, type)
VALUES ('Admin', 'MEDLINK', 'admin@gmail.com', 30, 'admin', 'admin');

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
-- 3. Table : consultations (jointures vers medecins, roles_medicaux et users)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `consultations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) NULL DEFAULT NULL COMMENT 'Compte du projet Utilisateurs qui a pris le rendez-vous',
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
    KEY `idx_consultation_user` (`user_id`),
    CONSTRAINT `fk_consultation_medecin`
        FOREIGN KEY (`medecin_id`) REFERENCES `medecins`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_consultation_role_medical`
        FOREIGN KEY (`role_medical_id`) REFERENCES `roles_medicaux`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    -- Compte supprimé : le rendez-vous reste dans l'historique, sans compte
    CONSTRAINT `fk_consultation_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Données d'exemple (fictives), seulement si les tables sont vides
-- ---------------------------------------------------------
INSERT INTO `medecins` (nom, prenom, specialite, localisation, adresse_cabinet, telephone, email, disponible, jours_dispo, heure_debut, heure_fin, horaires, tarif, instructions_secretaire)
SELECT * FROM (
    SELECT 'Ben Salah' AS nom, 'Amine' AS prenom, 'Médecine générale' AS specialite, 'Tunis' AS localisation,
           '12 rue de Marseille, Tunis' AS adresse_cabinet, '71000001' AS telephone, 'cabinet.bensalah@example.tn' AS email,
           1 AS disponible, 'Lun,Mar,Mer,Jeu,Ven' AS jours_dispo, '08:30:00' AS heure_debut, '17:30:00' AS heure_fin,
           'Lun - Ven : 08:30 - 17:30' AS horaires, 60.00 AS tarif, 'Apporter la carte CNAM et les analyses récentes.' AS instructions_secretaire
    UNION ALL
    SELECT 'Trabelsi', 'Sonia', 'Dermatologie', 'Ariana',
           '5 avenue de la République, Ariana', '71000002', 'cabinet.trabelsi@example.tn',
           1, 'Lun,Mar,Jeu,Ven', '09:00:00', '16:00:00', 'Lun, Mar, Jeu, Ven : 09:00 - 16:00', 70.00, NULL
) AS exemples
WHERE NOT EXISTS (SELECT 1 FROM `medecins`);

INSERT INTO `roles_medicaux` (nom, prenom, role_type, service, localisation, adresse, telephone, email, disponible, jours_dispo, heure_debut, heure_fin, horaires, tarif, instructions_secretaire)
SELECT * FROM (
    SELECT 'Gharbi' AS nom, 'Leila' AS prenom, 'Psychologue' AS role_type, 'Psychologie clinique' AS service, 'Tunis' AS localisation,
           '30 rue Ibn Khaldoun, Tunis' AS adresse, '71000003' AS telephone, 'leila.gharbi@example.tn' AS email,
           1 AS disponible, 'Lun,Mar,Mer,Jeu,Ven,Sam' AS jours_dispo, '08:00:00' AS heure_debut, '19:00:00' AS heure_fin,
           'Lun - Sam : 08:00 - 19:00' AS horaires, 50.00 AS tarif, NULL AS instructions_secretaire
    UNION ALL
    SELECT 'Mansouri', 'Karim', 'Infirmier', 'Soins à domicile', 'La Marsa',
           '8 rue du Lac, La Marsa', '71000004', 'karim.mansouri@example.tn',
           1, 'Lun,Mar,Mer,Jeu,Ven,Sam', '08:00:00', '19:00:00', 'Lun - Sam : 08:00 - 19:00', 35.00, NULL
) AS exemples
WHERE NOT EXISTS (SELECT 1 FROM `roles_medicaux`);
