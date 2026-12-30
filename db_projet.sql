-- ============================================================================
-- db_projet.sql — Marketplace MedLink
-- ----------------------------------------------------------------------------
-- Schema + sample data for the Marketplace module.
--
-- Import with phpMyAdmin or:
--   mysql -u root -p < db_projet.sql
--
-- The script is re-runnable:
--   * databases and tables use CREATE ... IF NOT EXISTS
--   * sample rows use INSERT ... ON DUPLICATE KEY UPDATE / NOT EXISTS guards
--   * the legacy single-product `commande` table is detected and replaced
--
-- The Marketplace owns no user entity, no user table and no user data. Orders
-- and reviews keep the user id plus display snapshots (client name/email,
-- review author name). The user module is the only owner of user accounts; the
-- foreign keys to its table are added when the two modules are merged (see the
-- commented block at the bottom of this file).
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_projet`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `db_projet`;

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Legacy migration
-- ----------------------------------------------------------------------------
-- The first version of the module stored one product per order (`id_prod`,
-- `id_client`). The new model needs multi-line orders, so the legacy table is
-- replaced. Only the legacy shape is dropped: a table that already has the new
-- `numero` column is left untouched.
DROP PROCEDURE IF EXISTS `sp_marketplace_migrate`;

DELIMITER $$
CREATE PROCEDURE `sp_marketplace_migrate`()
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande'
    ) AND NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'numero'
    ) THEN
        DROP TABLE `commande`;
    END IF;
END$$
DELIMITER ;

CALL `sp_marketplace_migrate`();
DROP PROCEDURE `sp_marketplace_migrate`;

-- ----------------------------------------------------------------------------
-- 2. Catalogue
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `produit` (
    `id_prod`     INT NOT NULL AUTO_INCREMENT,
    `nom_prod`    VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `prix`        DECIMAL(10,3) NOT NULL,
    `stock`       INT NOT NULL DEFAULT 0,
    `categorie`   VARCHAR(255) NOT NULL,
    `image`       VARCHAR(255) DEFAULT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_prod`),
    KEY `idx_produit_categorie` (`categorie`),
    CONSTRAINT `chk_produit_prix` CHECK (`prix` >= 0),
    CONSTRAINT `chk_produit_stock` CHECK (`stock` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `produit_media` (
    `id_media`   INT NOT NULL AUTO_INCREMENT,
    `id_produit` INT NOT NULL,
    `chemin`     VARCHAR(255) NOT NULL,
    `type`       ENUM('image','video') NOT NULL DEFAULT 'image',
    `ordre`      INT NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_media`),
    KEY `idx_produit_media_produit` (`id_produit`, `ordre`),
    CONSTRAINT `fk_produit_media_produit`
        FOREIGN KEY (`id_produit`) REFERENCES `produit` (`id_prod`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Orders (multi-line)
-- ----------------------------------------------------------------------------
-- id_user is the customer id owned by the user module. It is intentionally
-- NOT a foreign key here: the two modules are merged later (see bottom).
-- client_nom / client_email are snapshots taken at checkout so an order stays
-- readable even when the user module is not installed.
CREATE TABLE IF NOT EXISTS `commande` (
    `id_cmd`          INT NOT NULL AUTO_INCREMENT,
    `numero`          VARCHAR(30) NOT NULL,
    `date_cmd`        DATE NOT NULL,
    `id_user`         INT NOT NULL,
    `client_nom`      VARCHAR(255) NOT NULL DEFAULT '',
    `client_email`    VARCHAR(255) NOT NULL DEFAULT '',
    `montant_totale`  DECIMAL(10,3) NOT NULL DEFAULT 0,
    `total_ht`        DECIMAL(10,3) NOT NULL DEFAULT 0,
    `tva`             DECIMAL(10,3) NOT NULL DEFAULT 0,
    `frais_livraison` DECIMAL(10,3) NOT NULL DEFAULT 0,
    `remise`          DECIMAL(10,3) NOT NULL DEFAULT 0,
    `code_promo`      VARCHAR(50) DEFAULT NULL,
    `status`          ENUM('En attente','Confirmée','Expédiée','Livrée','Annulée')
                      NOT NULL DEFAULT 'En attente',
    `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_cmd`),
    UNIQUE KEY `uq_commande_numero` (`numero`),
    KEY `idx_commande_user` (`id_user`),
    KEY `idx_commande_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ligne_commande` (
    `id_ligne`      INT NOT NULL AUTO_INCREMENT,
    `id_commande`   INT NOT NULL,
    `id_produit`    INT DEFAULT NULL,
    `nom_produit`   VARCHAR(255) NOT NULL,
    `quantite`      INT NOT NULL,
    `prix_unitaire` DECIMAL(10,3) NOT NULL,
    PRIMARY KEY (`id_ligne`),
    KEY `idx_ligne_commande` (`id_commande`),
    KEY `idx_ligne_produit` (`id_produit`),
    CONSTRAINT `fk_ligne_commande`
        FOREIGN KEY (`id_commande`) REFERENCES `commande` (`id_cmd`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ligne_produit`
        FOREIGN KEY (`id_produit`) REFERENCES `produit` (`id_prod`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_ligne_quantite` CHECK (`quantite` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Invoices
-- ----------------------------------------------------------------------------
-- The invoice reads its customer identity from its order (client_nom /
-- client_email): it has no user column of its own.
CREATE TABLE IF NOT EXISTS `facture` (
    `id_facture`   INT NOT NULL AUTO_INCREMENT,
    `id_commande`  INT NOT NULL,
    `numero`       VARCHAR(30) NOT NULL,
    `date_emission` DATE NOT NULL,
    `total_ht`     DECIMAL(10,3) NOT NULL,
    `tva`          DECIMAL(10,3) NOT NULL,
    `total_ttc`    DECIMAL(10,3) NOT NULL,
    PRIMARY KEY (`id_facture`),
    UNIQUE KEY `uq_facture_commande` (`id_commande`),
    UNIQUE KEY `uq_facture_numero` (`numero`),
    CONSTRAINT `fk_facture_commande`
        FOREIGN KEY (`id_commande`) REFERENCES `commande` (`id_cmd`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Reviews
-- ----------------------------------------------------------------------------
-- auteur_nom is a snapshot: reviews never join a user table.
CREATE TABLE IF NOT EXISTS `avis` (
    `id_avis`      INT NOT NULL AUTO_INCREMENT,
    `id_produit`   INT NOT NULL,
    `id_user`      INT NOT NULL,
    `auteur_nom`   VARCHAR(255) NOT NULL DEFAULT '',
    `note`         TINYINT NOT NULL,
    `commentaire`  TEXT NOT NULL,
    `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_avis`),
    UNIQUE KEY `uq_avis_produit_user` (`id_produit`, `id_user`),
    KEY `idx_avis_user` (`id_user`),
    CONSTRAINT `fk_avis_produit`
        FOREIGN KEY (`id_produit`) REFERENCES `produit` (`id_prod`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_avis_note` CHECK (`note` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Upgrade existing tables
-- ----------------------------------------------------------------------------
-- MySQL 8 does not support ADD COLUMN IF NOT EXISTS / DROP FOREIGN KEY IF
-- EXISTS, so every change is checked against information_schema first. This
-- procedure runs after `commande` and `avis` exist, and migrates a database
-- created by the previous version of the module (user foreign keys and no
-- snapshots) to the standalone shape.
DROP PROCEDURE IF EXISTS `sp_marketplace_upgrade`;

DELIMITER $$
CREATE PROCEDURE `sp_marketplace_upgrade`()
BEGIN
    -- produit: image and timestamps were added after the first release.
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produit' AND COLUMN_NAME = 'image'
    ) THEN
        ALTER TABLE `produit` ADD COLUMN `image` VARCHAR(255) DEFAULT NULL AFTER `categorie`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produit' AND COLUMN_NAME = 'created_at'
    ) THEN
        ALTER TABLE `produit`
            ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produit' AND COLUMN_NAME = 'updated_at'
    ) THEN
        ALTER TABLE `produit`
            ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produit' AND INDEX_NAME = 'idx_produit_categorie'
    ) THEN
        ALTER TABLE `produit` ADD KEY `idx_produit_categorie` (`categorie`);
    END IF;

    -- commande: drop the user-module FK, add the customer snapshots.
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'commande'
          AND CONSTRAINT_NAME = 'fk_commande_user' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ) THEN
        ALTER TABLE `commande` DROP FOREIGN KEY `fk_commande_user`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'client_nom'
    ) THEN
        ALTER TABLE `commande`
            ADD COLUMN `client_nom` VARCHAR(255) NOT NULL DEFAULT '' AFTER `id_user`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'client_email'
    ) THEN
        ALTER TABLE `commande`
            ADD COLUMN `client_email` VARCHAR(255) NOT NULL DEFAULT '' AFTER `client_nom`;
    END IF;

    UPDATE `commande`
       SET `client_nom` = CONCAT('Client #', `id_user`)
     WHERE `client_nom` = '' OR `client_nom` IS NULL;

    -- avis: drop the user-module FK, add the author snapshot.
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'avis'
          AND CONSTRAINT_NAME = 'fk_avis_user' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ) THEN
        ALTER TABLE `avis` DROP FOREIGN KEY `fk_avis_user`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'avis' AND COLUMN_NAME = 'auteur_nom'
    ) THEN
        ALTER TABLE `avis`
            ADD COLUMN `auteur_nom` VARCHAR(255) NOT NULL DEFAULT '' AFTER `id_user`;
    END IF;

    UPDATE `avis`
       SET `auteur_nom` = CONCAT('Client #', `id_user`)
     WHERE `auteur_nom` = '' OR `auteur_nom` IS NULL;

    -- Upgrade monetary columns to 3 decimals for Tunisian Dinar (TND).
    ALTER TABLE `produit` MODIFY COLUMN `prix` DECIMAL(10,3) NOT NULL;
    ALTER TABLE `commande`
        MODIFY COLUMN `montant_totale`  DECIMAL(10,3) NOT NULL DEFAULT 0,
        MODIFY COLUMN `total_ht`        DECIMAL(10,3) NOT NULL DEFAULT 0,
        MODIFY COLUMN `tva`             DECIMAL(10,3) NOT NULL DEFAULT 0,
        MODIFY COLUMN `frais_livraison` DECIMAL(10,3) NOT NULL DEFAULT 0,
        MODIFY COLUMN `remise`          DECIMAL(10,3) NOT NULL DEFAULT 0;
    ALTER TABLE `ligne_commande` MODIFY COLUMN `prix_unitaire` DECIMAL(10,3) NOT NULL;
    ALTER TABLE `facture`
        MODIFY COLUMN `total_ht`  DECIMAL(10,3) NOT NULL,
        MODIFY COLUMN `tva`       DECIMAL(10,3) NOT NULL,
        MODIFY COLUMN `total_ttc` DECIMAL(10,3) NOT NULL;
    -- chatbot_messages: add user scope column and index if the table already exists.
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chatbot_messages'
    ) THEN
        IF NOT EXISTS (
            SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chatbot_messages' AND COLUMN_NAME = 'id_user'
        ) THEN
            ALTER TABLE `chatbot_messages`
                ADD COLUMN `id_user` INT NULL DEFAULT NULL AFTER `id_message`;
        END IF;

        IF NOT EXISTS (
            SELECT 1 FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chatbot_messages' AND INDEX_NAME = 'idx_chatbot_messages_user_conv'
        ) THEN
            ALTER TABLE `chatbot_messages`
                ADD INDEX `idx_chatbot_messages_user_conv` (`id_user`, `id_conversation`);
        END IF;
    END IF;
END$$
DELIMITER ;

CALL `sp_marketplace_upgrade`();
DROP PROCEDURE `sp_marketplace_upgrade`;

-- ----------------------------------------------------------------------------
-- 7. Promo codes
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `code_promo` (
    `code`        VARCHAR(50) NOT NULL,
    `pourcentage` INT NOT NULL,
    `actif`       TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`code`),
    CONSTRAINT `chk_promo_pourcentage` CHECK (`pourcentage` BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7b. Chatbot messages
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `chatbot_messages` (
    `id_message`      INT NOT NULL AUTO_INCREMENT,
    `id_user`         INT NULL DEFAULT NULL,
    `id_conversation` VARCHAR(64) NOT NULL,
    `role`            ENUM('user','bot') NOT NULL,
    `contenu`         TEXT NOT NULL,
    `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `edited_at`       TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id_message`),
    KEY `idx_chatbot_messages_conv` (`id_conversation`, `id_message`),
    KEY `idx_chatbot_messages_user_conv` (`id_user`, `id_conversation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Sample catalogue
-- ----------------------------------------------------------------------------
-- Catalogue intentionally left empty (no demo products or product media).

-- ----------------------------------------------------------------------------
-- 9. Sample promo codes
-- ----------------------------------------------------------------------------
INSERT INTO `code_promo` (`code`, `pourcentage`, `actif`) VALUES
('MEDLINK10', 10, 1),
('BIENVENUE5', 5, 1),
('MAINTENANCE20', 20, 0)
ON DUPLICATE KEY UPDATE
    `pourcentage` = VALUES(`pourcentage`),
    `actif` = VALUES(`actif`);

-- ----------------------------------------------------------------------------
-- 10. Sample order and invoice (standalone dev data)
-- ----------------------------------------------------------------------------
-- The sample order is created only if the order table is empty. It uses the
-- development user id 1 and the same snapshots as MARKETPLACE_DEV_USER.
-- Totals: 79.900 + 2 x 39.900 = 159.700 HT before discount, 10 % promo (-15.970),
-- 143.730 HT, TVA 27.309, livraison 7.000 TND.
INSERT INTO `commande`
    (`numero`, `date_cmd`, `id_user`, `client_nom`, `client_email`,
     `montant_totale`, `total_ht`, `tva`, `frais_livraison`, `remise`,
     `code_promo`, `status`)
SELECT
    CONCAT('CMD-', YEAR(CURDATE()), '-0001'), CURDATE(), 1,
    'Client Démo', 'demo@medlink.local',
    178.04, 143.73, 27.31, 7.00, 15.97, 'MEDLINK10', 'Livrée'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `commande`);

INSERT INTO `ligne_commande`
    (`id_commande`, `id_produit`, `nom_produit`, `quantite`, `prix_unitaire`)
SELECT c.`id_cmd`, p.`id_prod`, p.`nom_prod`, 1, p.`prix`
FROM `commande` c
JOIN `produit` p ON p.`id_prod` = 4
WHERE c.`numero` = CONCAT('CMD-', YEAR(CURDATE()), '-0001')
  AND NOT EXISTS (SELECT 1 FROM `ligne_commande` l WHERE l.`id_commande` = c.`id_cmd`);

INSERT INTO `ligne_commande`
    (`id_commande`, `id_produit`, `nom_produit`, `quantite`, `prix_unitaire`)
SELECT c.`id_cmd`, p.`id_prod`, p.`nom_prod`, 2, p.`prix`
FROM `commande` c
JOIN `produit` p ON p.`id_prod` = 6
WHERE c.`numero` = CONCAT('CMD-', YEAR(CURDATE()), '-0001')
  AND NOT EXISTS (
      SELECT 1 FROM `ligne_commande` l
      WHERE l.`id_commande` = c.`id_cmd` AND l.`id_produit` = 6
  );

INSERT INTO `facture`
    (`id_commande`, `numero`, `date_emission`, `total_ht`, `tva`, `total_ttc`)
SELECT c.`id_cmd`, CONCAT('FAC-', YEAR(CURDATE()), '-0001'), CURDATE(),
       143.73, 27.31, 178.04
FROM `commande` c
WHERE c.`numero` = CONCAT('CMD-', YEAR(CURDATE()), '-0001')
ON DUPLICATE KEY UPDATE `id_commande` = `id_commande`;

-- ----------------------------------------------------------------------------
-- 11. Sanity check
-- ----------------------------------------------------------------------------
SELECT 'produit' AS table_name, COUNT(*) AS rows_count FROM `produit`
UNION ALL SELECT 'produit_media', COUNT(*) FROM `produit_media`
UNION ALL SELECT 'commande', COUNT(*) FROM `commande`
UNION ALL SELECT 'ligne_commande', COUNT(*) FROM `ligne_commande`
UNION ALL SELECT 'facture', COUNT(*) FROM `facture`
UNION ALL SELECT 'avis', COUNT(*) FROM `avis`
UNION ALL SELECT 'code_promo', COUNT(*) FROM `code_promo`
UNION ALL SELECT 'chatbot_messages', COUNT(*) FROM `chatbot_messages`;

-- ----------------------------------------------------------------------------
-- TO RUN AT MERGE:
-- ----------------------------------------------------------------------------
-- The user module owns the user table. Once it is merged, re-create the two
-- foreign keys with its real table and primary-key column names. Nothing else
-- in this schema changes.
--
-- ALTER TABLE `commande`
--     ADD CONSTRAINT `fk_commande_user`
--     FOREIGN KEY (`id_user`) REFERENCES `<user_table>` (`<user_id_column>`)
--     ON DELETE RESTRICT ON UPDATE CASCADE;
--
-- ALTER TABLE `avis`
--     ADD CONSTRAINT `fk_avis_user`
--     FOREIGN KEY (`id_user`) REFERENCES `<user_table>` (`<user_id_column>`)
--     ON DELETE CASCADE ON UPDATE CASCADE;
