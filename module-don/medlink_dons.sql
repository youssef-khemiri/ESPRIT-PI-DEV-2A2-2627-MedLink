-- =====================================================================
-- Base medlink_dons : fusion de la base du projet Utilisateurs
-- (ancienne gestion_utilisateurs : table users) et de la base du module
-- Gestion des dons (ancienne gestion_dons : categories, dons, don_photos,
-- notifications).
--
-- Une seule base permet de relier chaque don à son donateur par une vraie
-- clé étrangère : dons.id_user -> users.id.
--
-- Script non destructif : il peut être importé plusieurs fois et dans
-- n'importe quel ordre (avant ou après database.sql du projet Utilisateurs).
-- Remarque : les config.php du projet Utilisateurs et du module créent aussi
-- ces tables au premier chargement ; ce fichier ajoute en plus le compte
-- administrateur par défaut, les catégories et les dons d'exemple.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS medlink_dons
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE medlink_dons;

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

-- Compte administrateur par défaut du projet Utilisateurs (admin@gmail.com / admin),
-- créé seulement si la table users est vide (même règle que config.php du projet Utilisateurs)
INSERT INTO `users` (first_name, last_name, email, age, password, type)
SELECT 'Admin', 'MEDLINK', 'admin@gmail.com', 30, 'admin', 'admin' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users`);

-- Catégories d'exemple (ignorées si elles existent déjà)
INSERT IGNORE INTO categories (nom_cat, description) VALUES
  ('Médicaments', 'Médicaments non entamés et non périmés.'),
  ('Matériel médical', 'Tensiomètres, glucomètres, nébuliseurs, petit matériel de soin.'),
  ('Mobilité', 'Fauteuils roulants, béquilles, déambulateurs, cannes.'),
  ('Produits bébé', 'Lait infantile, couches, articles de puériculture.'),
  ('Hygiène', 'Produits d''hygiène et de protection.');

-- Dons d'exemple : insérés uniquement si la table dons est vide (ré-import sans doublons).
-- Ils sont rattachés au premier compte administrateur (admin@gmail.com sur une base neuve).
INSERT INTO dons (titre, description, quantite, etat_produit, urgent, localisation, date_publication, date_validation, statut, id_cat, id_user)
SELECT v.titre, v.description, v.quantite, v.etat, v.urgent, v.localisation,
       DATE_SUB(NOW(), INTERVAL v.jours DAY),
       CASE WHEN v.statut = 'en_attente' THEN NULL ELSE DATE_SUB(NOW(), INTERVAL v.jours - 1 DAY) END,
       v.statut, c.id_cat,
       (SELECT id FROM users WHERE type = 'admin' ORDER BY id LIMIT 1)
FROM (
  SELECT 'Fauteuil roulant pliable' AS titre, 'Fauteuil roulant léger et pliable, freins en bon état, idéal pour une personne âgée.' AS description, 1 AS quantite, 'bon_etat' AS etat, 1 AS urgent, 'Tunis' AS localisation, 'accepte' AS statut, 'Mobilité' AS cat, 150 AS jours
  UNION ALL SELECT 'Paire de béquilles réglables', 'Béquilles en aluminium réglables en hauteur, utilisées quelques semaines.', 2, 'bon_etat', 0, 'Ariana', 'distribue', 'Mobilité', 120
  UNION ALL SELECT 'Déambulateur à roulettes', 'Déambulateur 4 roues avec siège et panier, très stable.', 1, 'neuf', 0, 'Sousse', 'en_attente', 'Mobilité', 3
  UNION ALL SELECT 'Tensiomètre électronique', 'Tensiomètre au bras avec brassard universel et piles neuves.', 1, 'neuf', 0, 'Sfax', 'accepte', 'Matériel médical', 95
  UNION ALL SELECT 'Lecteur de glycémie + bandelettes', 'Glucomètre avec 2 boîtes de bandelettes non ouvertes (péremption 2027).', 1, 'neuf', 1, 'Monastir', 'en_attente', 'Matériel médical', 2
  UNION ALL SELECT 'Nébuliseur pour aérosols', 'Nébuliseur compact pour enfant et adulte, masques fournis.', 1, 'bon_etat', 0, 'Nabeul', 'refuse', 'Matériel médical', 70
  UNION ALL SELECT 'Boîtes de paracétamol 500 mg', 'Boîtes non entamées, date de péremption en 2027.', 6, 'neuf', 0, 'Bizerte', 'accepte', 'Médicaments', 45
  UNION ALL SELECT 'Lait infantile 1er âge', 'Lot de boîtes de lait infantile non ouvertes.', 4, 'neuf', 1, 'Kairouan', 'en_attente', 'Produits bébé', 1
  UNION ALL SELECT 'Paquets de couches taille 3', 'Paquets fermés, achetés en trop.', 5, 'neuf', 0, 'Gabès', 'distribue', 'Produits bébé', 30
  UNION ALL SELECT 'Kit d''hygiène (savon, dentifrice, gel)', 'Kits complets pour personnes hospitalisées.', 10, 'neuf', 0, 'Tunis', 'accepte', 'Hygiène', 12
) v
INNER JOIN categories c ON c.nom_cat = v.cat
WHERE NOT EXISTS (SELECT 1 FROM dons);
