CREATE DATABASE IF NOT EXISTS sante_mentale
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sante_mentale;

-- iduser est conservé pour la future intégration avec la table UTILISATEUR.
-- Il reste NULL pour le moment : aucune table UTILISATEUR n'est créée ici.
CREATE TABLE IF NOT EXISTS TESTMENTAL (
    idtest INT AUTO_INCREMENT PRIMARY KEY,
    iduser INT NULL,
    nomtest VARCHAR(150) NOT NULL DEFAULT 'Test de bien-être psychologique',
    `date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    etatmental TINYINT UNSIGNED NOT NULL,
    ideenoir TINYINT UNSIGNED NOT NULL,
    estimesoi TINYINT UNSIGNED NOT NULL,
    isolement TINYINT UNSIGNED NOT NULL,
    desepoir TINYINT UNSIGNED NOT NULL,
    souffrance TINYINT UNSIGNED NOT NULL,
    CONSTRAINT chk_etatmental CHECK (etatmental BETWEEN 0 AND 3),
    CONSTRAINT chk_ideenoir CHECK (ideenoir BETWEEN 0 AND 3),
    CONSTRAINT chk_estimesoi CHECK (estimesoi BETWEEN 0 AND 3),
    CONSTRAINT chk_isolement CHECK (isolement BETWEEN 0 AND 3),
    CONSTRAINT chk_desepoir CHECK (desepoir BETWEEN 0 AND 3),
    CONSTRAINT chk_souffrance CHECK (souffrance BETWEEN 0 AND 3)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS BILAN (
    idbilan INT AUTO_INCREMENT PRIMARY KEY,
    idtest INT NOT NULL UNIQUE,
    scoretotal TINYINT UNSIGNED NOT NULL,
    niveaustress VARCHAR(100) NOT NULL,
    etatpsychologique VARCHAR(150) NOT NULL,
    interpretation TEXT NOT NULL,
    recommandation TEXT NOT NULL,
    `date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('brouillon','publie') NOT NULL DEFAULT 'brouillon',
    date_publication DATETIME NULL,
    origine ENUM('IA','ADMIN') NOT NULL DEFAULT 'ADMIN',
    fichier_pdf VARCHAR(255) NULL,
    CONSTRAINT fk_bilan_test
      FOREIGN KEY (idtest) REFERENCES TESTMENTAL(idtest)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_scoretotal CHECK (scoretotal BETWEEN 0 AND 18)
) ENGINE=InnoDB;


-- Journal des demandes de génération IA (traçabilité et erreurs).
CREATE TABLE IF NOT EXISTS DEMANDE_BILAN_IA (
 iddemande INT AUTO_INCREMENT PRIMARY KEY,
 idtest INT NOT NULL,
 demandeur ENUM('PATIENT','ADMIN') NOT NULL,
 statut ENUM('en_attente','reussie','echec') NOT NULL DEFAULT 'en_attente',
 message_erreur TEXT NULL,
 date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 date_fin DATETIME NULL,
 CONSTRAINT fk_demande_ia_test FOREIGN KEY (idtest) REFERENCES TESTMENTAL(idtest) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS HISTORIQUE_BILAN (
 idhistorique INT AUTO_INCREMENT PRIMARY KEY, idbilan INT NOT NULL,
 action VARCHAR(80) NOT NULL, details TEXT NULL, date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_historique_bilan FOREIGN KEY (idbilan) REFERENCES BILAN(idbilan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table des utilisateurs MEDLINK (harmonisée pour l'intégration Gestion des utilisateurs)
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name`  VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `age`        INT(11) NOT NULL DEFAULT 18,
  `phone`      VARCHAR(20) NULL DEFAULT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `type`       ENUM('normal','admin') NOT NULL DEFAULT 'normal',
  `photo`      VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
