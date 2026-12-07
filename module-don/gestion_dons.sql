-- Base de données : gestion_dons
CREATE DATABASE IF NOT EXISTS gestion_dons
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_dons;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS don_photos;
DROP TABLE IF EXISTS dons;
DROP TABLE IF EXISTS categories;

-- Table CATEGORIES (remplie par l'admin)
CREATE TABLE categories (
  id_cat      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_cat     VARCHAR(100) NOT NULL,
  description TEXT NULL,
  PRIMARY KEY (id_cat),
  UNIQUE KEY uq_categories_nom_cat (nom_cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table DONS (remplie par l'utilisateur)
CREATE TABLE dons (
  id_dons          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titre            VARCHAR(150) NOT NULL,
  description      TEXT NOT NULL,
  quantite         INT UNSIGNED NOT NULL DEFAULT 1,
  etat_produit     ENUM('neuf','bon_etat','usage') NOT NULL DEFAULT 'bon_etat',
  urgent           TINYINT(1) NOT NULL DEFAULT 0,
  photo            VARCHAR(255) NULL,
  localisation     VARCHAR(255) NOT NULL,
  email_donateur   VARCHAR(150) NULL DEFAULT NULL,
  date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_validation  DATETIME NULL DEFAULT NULL,
  statut           ENUM('en_attente','accepte','refuse','distribue') NOT NULL DEFAULT 'en_attente',
  id_cat           INT UNSIGNED NOT NULL,
  -- id_user : sera relié à la table utilisateurs lors de l'intégration (FK ajoutée plus tard)
  id_user          INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (id_dons),
  KEY idx_dons_id_cat (id_cat),
  KEY idx_dons_id_user (id_user),
  KEY idx_dons_urgent_date (urgent, date_publication),
  CONSTRAINT fk_dons_categories FOREIGN KEY (id_cat)
    REFERENCES categories (id_cat)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table DON_PHOTOS (galerie de photos multiples par don)
CREATE TABLE don_photos (
  id_photo INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons  INT UNSIGNED NOT NULL,
  fichier  VARCHAR(255) NOT NULL,
  ordre    INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_photo),
  KEY idx_don_photos_id_dons (id_dons),
  CONSTRAINT fk_don_photos_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table NOTIFICATIONS (suivi interne + trace des emails envoyés)
CREATE TABLE notifications (
  id_notif       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons        INT UNSIGNED NULL DEFAULT NULL,
  titre_don      VARCHAR(150) NOT NULL,
  ancien_statut  VARCHAR(30) NULL DEFAULT NULL,
  nouveau_statut VARCHAR(30) NOT NULL,
  message        TEXT NOT NULL,
  email_dest     VARCHAR(150) NULL DEFAULT NULL,
  email_statut   ENUM('envoye','non_configure','erreur','aucun_email') NOT NULL DEFAULT 'aucun_email',
  email_detail   VARCHAR(255) NULL DEFAULT NULL,
  lu             TINYINT(1) NOT NULL DEFAULT 0,
  date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notif),
  KEY idx_notif_lu_date (lu, date_creation),
  CONSTRAINT fk_notif_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
