-- =====================================================================
-- Module Gestion des dons (MEDLINK) — intégré au projet Utilisateurs
--
-- Les tables du module sont créées dans la MÊME base que la table `users`
-- (gestion_utilisateurs) pour pouvoir relier chaque don à son donateur
-- par une vraie clé étrangère : dons.id_user -> users.id.
--
-- Script non destructif : il peut être importé plusieurs fois et dans
-- n'importe quel ordre (avant ou après database.sql du projet Utilisateurs).
-- Remarque : config.php du module crée / met à niveau ces tables tout seul
-- au premier chargement ; l'import de ce fichier est donc facultatif
-- (il ajoute surtout les catégories d'exemple).
-- =====================================================================
CREATE DATABASE IF NOT EXISTS gestion_utilisateurs
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE gestion_utilisateurs;

-- Table USERS du projet Utilisateurs (même structure ; sans effet si elle existe déjà)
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

-- Table CATEGORIES (remplie par l'admin)
CREATE TABLE IF NOT EXISTS categories (
  id_cat      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_cat     VARCHAR(100) NOT NULL,
  description TEXT NULL,
  PRIMARY KEY (id_cat),
  UNIQUE KEY uq_categories_nom_cat (nom_cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table DONS (remplie par un utilisateur connecté)
CREATE TABLE IF NOT EXISTS dons (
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
  -- id_user : compte qui a publié le don (même type que users.id : INT signé)
  id_user          INT(11) NULL DEFAULT NULL,
  PRIMARY KEY (id_dons),
  KEY idx_dons_id_cat (id_cat),
  KEY idx_dons_id_user (id_user),
  KEY idx_dons_urgent_date (urgent, date_publication),
  CONSTRAINT fk_dons_categories FOREIGN KEY (id_cat)
    REFERENCES categories (id_cat)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  -- Compte supprimé : le don reste (historique) mais n'est plus rattaché à personne
  CONSTRAINT fk_dons_users FOREIGN KEY (id_user)
    REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table DON_PHOTOS (galerie de photos multiples par don)
CREATE TABLE IF NOT EXISTS don_photos (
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

-- Table NOTIFICATIONS (suivi interne + trace des emails envoyés), adressées au donateur (id_user)
CREATE TABLE IF NOT EXISTS notifications (
  id_notif       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons        INT UNSIGNED NULL DEFAULT NULL,
  id_user        INT(11) NULL DEFAULT NULL,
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
  KEY idx_notif_id_user (id_user),
  CONSTRAINT fk_notif_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_notif_users FOREIGN KEY (id_user)
    REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catégories d'exemple (ignorées si elles existent déjà)
INSERT IGNORE INTO categories (nom_cat, description) VALUES
  ('Médicaments', 'Médicaments non entamés et non périmés.'),
  ('Matériel médical', 'Tensiomètres, glucomètres, nébuliseurs, petit matériel de soin.'),
  ('Mobilité', 'Fauteuils roulants, béquilles, déambulateurs, cannes.'),
  ('Produits bébé', 'Lait infantile, couches, articles de puériculture.'),
  ('Hygiène', 'Produits d''hygiène et de protection.');
