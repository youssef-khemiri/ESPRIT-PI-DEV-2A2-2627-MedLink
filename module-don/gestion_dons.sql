-- =============================================================================
-- Base de données : gestion_dons (MEDLink - Module Dons v2)
-- Installation complète compatible UTF-8mb4 / InnoDB
-- =============================================================================

CREATE DATABASE IF NOT EXISTS gestion_dons
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_dons;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS conversations;
DROP TABLE IF EXISTS rendez_vous;
DROP TABLE IF EXISTS disponibilites_don;
DROP TABLE IF EXISTS signalements;
DROP TABLE IF EXISTS don_analyses;
DROP TABLE IF EXISTS don_historique;
DROP TABLE IF EXISTS distributions;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS demande_propositions;
DROP TABLE IF EXISTS demandes_dons;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS don_photos;
DROP TABLE IF EXISTS dons;
DROP TABLE IF EXISTS categories;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. CATEGORIES
CREATE TABLE categories (
  id_cat      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_cat     VARCHAR(100) NOT NULL,
  description TEXT NULL,
  est_systeme TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_cat),
  UNIQUE KEY uq_categories_nom_cat (nom_cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (nom_cat, description, est_systeme) VALUES
  ('Matériel médical', 'Fauteuils roulants, lits médicalisés, béquilles, tensiomètres, concentrateurs d''oxygène', 0),
  ('Produits bébé', 'Lait infantile, couches, articles de puériculture', 0),
  ('Consommables & Hygiène', 'Compresses, pansements, masques, désinfectants, gants médicaux', 0),
  ('Autre', 'Catégorie personnalisée précisée par le publiant', 1);

-- 2. DONS (Offres de dons + suivi quantités partielles + modération + contact)
CREATE TABLE dons (
  id_dons                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titre                    VARCHAR(150) NOT NULL,
  description              TEXT NOT NULL,
  quantite                 INT UNSIGNED NOT NULL DEFAULT 1,
  quantite_initiale        INT UNSIGNED NOT NULL DEFAULT 1,
  quantite_reservee        INT UNSIGNED NOT NULL DEFAULT 0,
  quantite_distribuee      INT UNSIGNED NOT NULL DEFAULT 0,
  quantite_disponible      INT UNSIGNED NOT NULL DEFAULT 1,
  etat_produit             ENUM('neuf','bon_etat','usage') NOT NULL DEFAULT 'bon_etat',
  urgent                   TINYINT(1) NOT NULL DEFAULT 0,
  photo                    VARCHAR(255) NULL,
  localisation             VARCHAR(255) NOT NULL,
  ville                    VARCHAR(100) NULL DEFAULT NULL,
  adresse                  VARCHAR(255) NULL DEFAULT NULL,
  geo_lat                  DECIMAL(10,7) NULL DEFAULT NULL,
  geo_lng                  DECIMAL(10,7) NULL DEFAULT NULL,
  nom_contact              VARCHAR(80) NULL DEFAULT NULL,
  prenom_contact           VARCHAR(80) NULL DEFAULT NULL,
  telephone                VARCHAR(30) NULL DEFAULT NULL,
  afficher_telephone       TINYINT(1) NOT NULL DEFAULT 0,
  type_utilisateur         ENUM('particulier','donateur','beneficiaire','association','professionnel_sante') NOT NULL DEFAULT 'donateur',
  email_donateur           VARCHAR(150) NULL DEFAULT NULL,
  date_publication         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_validation          DATETIME NULL DEFAULT NULL,
  statut                   ENUM('en_attente','accepte','reserve','partiellement_distribue','distribue','refuse','cloture') NOT NULL DEFAULT 'en_attente',
  id_cat                   INT UNSIGNED NOT NULL,
  categorie_personnalisee  VARCHAR(100) NULL DEFAULT NULL,
  id_user                  INT UNSIGNED NULL DEFAULT NULL,
  owner_token              VARCHAR(64) NULL DEFAULT NULL,
  risk_score               TINYINT UNSIGNED NOT NULL DEFAULT 0,
  risk_level               ENUM('faible','moyen','eleve') NOT NULL DEFAULT 'faible',
  moderation_statut        ENUM('normal','verification','en_attente_moderation','approuve','rejete') NOT NULL DEFAULT 'normal',
  moderation_note          TEXT NULL DEFAULT NULL,
  signalements_count       INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_dons),
  KEY idx_dons_id_cat (id_cat),
  KEY idx_dons_id_user (id_user),
  KEY idx_dons_owner_token (owner_token),
  KEY idx_dons_statut (statut),
  KEY idx_dons_ville (ville),
  KEY idx_dons_urgent_date (urgent, date_publication),
  CONSTRAINT fk_dons_categories FOREIGN KEY (id_cat)
    REFERENCES categories (id_cat)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. DON_PHOTOS (galerie multiple + hash anti-doublon)
CREATE TABLE don_photos (
  id_photo  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons   INT UNSIGNED NOT NULL,
  fichier   VARCHAR(255) NOT NULL,
  file_hash CHAR(64) NULL DEFAULT NULL,
  ordre     INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_photo),
  KEY idx_don_photos_id_dons (id_dons),
  KEY idx_don_photos_hash (file_hash),
  CONSTRAINT fk_don_photos_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. DEMANDES_DONS (Besoins publiés par les bénéficiaires)
CREATE TABLE demandes_dons (
  id_demande               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titre                    VARCHAR(150) NOT NULL,
  description              TEXT NOT NULL,
  id_cat                   INT UNSIGNED NOT NULL,
  categorie_personnalisee  VARCHAR(100) NULL DEFAULT NULL,
  quantite_necessaire      INT UNSIGNED NOT NULL DEFAULT 1,
  quantite_satisfaite      INT UNSIGNED NOT NULL DEFAULT 0,
  ville                    VARCHAR(100) NOT NULL,
  adresse                  VARCHAR(255) NULL DEFAULT NULL,
  localisation             VARCHAR(255) NOT NULL,
  geo_lat                  DECIMAL(10,7) NULL DEFAULT NULL,
  geo_lng                  DECIMAL(10,7) NULL DEFAULT NULL,
  nom_contact              VARCHAR(80) NULL DEFAULT NULL,
  prenom_contact           VARCHAR(80) NULL DEFAULT NULL,
  telephone                VARCHAR(30) NOT NULL,
  afficher_telephone       TINYINT(1) NOT NULL DEFAULT 0,
  email_beneficiaire       VARCHAR(150) NULL DEFAULT NULL,
  type_utilisateur         ENUM('particulier','beneficiaire','association','professionnel_sante') NOT NULL DEFAULT 'beneficiaire',
  priorite                 ENUM('faible','moyen','urgent') NOT NULL DEFAULT 'moyen',
  photo                    VARCHAR(255) NULL DEFAULT NULL,
  file_hash                CHAR(64) NULL DEFAULT NULL,
  statut                   ENUM('en_attente','en_cours','partiellement_satisfaite','satisfaite','annulee') NOT NULL DEFAULT 'en_attente',
  date_publication         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_user                  INT UNSIGNED NULL DEFAULT NULL,
  owner_token              VARCHAR(64) NULL DEFAULT NULL,
  risk_score               TINYINT UNSIGNED NOT NULL DEFAULT 0,
  risk_level               ENUM('faible','moyen','eleve') NOT NULL DEFAULT 'faible',
  moderation_statut        ENUM('normal','verification','en_attente_moderation','approuve','rejete') NOT NULL DEFAULT 'normal',
  signalements_count       INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_demande),
  KEY idx_demandes_cat (id_cat),
  KEY idx_demandes_statut (statut),
  KEY idx_demandes_priorite (priorite, date_publication),
  KEY idx_demandes_ville (ville),
  KEY idx_demandes_owner (owner_token),
  CONSTRAINT fk_demandes_categories FOREIGN KEY (id_cat)
    REFERENCES categories (id_cat)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. DEMANDE_PROPOSITIONS (Propositions de dons faites pour répondre à une demande)
CREATE TABLE demande_propositions (
  id_proposition     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_demande         INT UNSIGNED NOT NULL,
  id_dons            INT UNSIGNED NULL DEFAULT NULL,
  id_user_donateur   INT UNSIGNED NULL DEFAULT NULL,
  donor_token        VARCHAR(64) NOT NULL,
  nom_donateur       VARCHAR(120) NOT NULL,
  telephone_donateur VARCHAR(30) NULL DEFAULT NULL,
  email_donateur     VARCHAR(150) NULL DEFAULT NULL,
  quantite_proposee  INT UNSIGNED NOT NULL DEFAULT 1,
  message            TEXT NOT NULL,
  statut             ENUM('proposee','acceptee','refusee','remise') NOT NULL DEFAULT 'proposee',
  date_creation      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_proposition),
  KEY idx_prop_demande (id_demande),
  KEY idx_prop_don (id_dons),
  CONSTRAINT fk_prop_demande FOREIGN KEY (id_demande)
    REFERENCES demandes_dons (id_demande) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_prop_don FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. RESERVATIONS (Réservation temporaire 24h côté serveur)
CREATE TABLE reservations (
  id_reservation            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons                   INT UNSIGNED NOT NULL,
  id_user_beneficiaire      INT UNSIGNED NULL DEFAULT NULL,
  claimer_token             VARCHAR(64) NOT NULL,
  nom_beneficiaire          VARCHAR(120) NOT NULL,
  email_beneficiaire        VARCHAR(150) NULL DEFAULT NULL,
  telephone_beneficiaire    VARCHAR(30) NULL DEFAULT NULL,
  quantite_reservee         INT UNSIGNED NOT NULL DEFAULT 1,
  statut                    ENUM('active','confirmee','expiree','annulee') NOT NULL DEFAULT 'active',
  commentaire               TEXT NULL DEFAULT NULL,
  notifie_avant_expiration  TINYINT(1) NOT NULL DEFAULT 0,
  date_reservation          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_expiration           DATETIME NOT NULL,
  date_confirmation         DATETIME NULL DEFAULT NULL,
  date_liberation           DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id_reservation),
  KEY idx_res_don_statut (id_dons, statut),
  KEY idx_res_claimer (claimer_token),
  KEY idx_res_exp (statut, date_expiration),
  CONSTRAINT fk_res_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. DISTRIBUTIONS (Historique des distributions partielles ou complètes)
CREATE TABLE distributions (
  id_distribution       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons               INT UNSIGNED NOT NULL,
  id_reservation        INT UNSIGNED NULL DEFAULT NULL,
  id_user_beneficiaire  INT UNSIGNED NULL DEFAULT NULL,
  beneficiaire_nom      VARCHAR(120) NOT NULL,
  quantite_distribuee   INT UNSIGNED NOT NULL,
  remarque              TEXT NULL DEFAULT NULL,
  effectue_par          VARCHAR(120) NULL DEFAULT NULL,
  date_distribution     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_distribution),
  KEY idx_dist_don (id_dons),
  CONSTRAINT fk_dist_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_dist_res FOREIGN KEY (id_reservation)
    REFERENCES reservations (id_reservation) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. DON_HISTORIQUE (Traçabilité immuable)
CREATE TABLE don_historique (
  id_historique           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons                 INT UNSIGNED NOT NULL,
  action                  VARCHAR(80) NOT NULL,
  ancien_statut           VARCHAR(40) NULL DEFAULT NULL,
  nouveau_statut          VARCHAR(40) NULL DEFAULT NULL,
  id_user_responsable     INT UNSIGNED NULL DEFAULT NULL,
  utilisateur_responsable VARCHAR(120) NOT NULL DEFAULT 'Système',
  role_responsable        VARCHAR(40) NOT NULL DEFAULT 'system',
  commentaire             TEXT NULL DEFAULT NULL,
  date_evenement          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_historique),
  KEY idx_hist_don_date (id_dons, date_evenement),
  CONSTRAINT fk_hist_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. DON_ANALYSES (Détection heuristique extensible + décisions de modération)
CREATE TABLE don_analyses (
  id_analyse        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  entite_type       ENUM('don','demande') NOT NULL DEFAULT 'don',
  entite_id         INT UNSIGNED NOT NULL,
  provider          VARCHAR(60) NOT NULL DEFAULT 'heuristic_v1',
  score_risque      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  niveau_risque     ENUM('faible','moyen','eleve') NOT NULL DEFAULT 'faible',
  raisons_json      TEXT NOT NULL,
  decision_auto     ENUM('publication_normale','verification_complementaire','en_attente_moderation') NOT NULL DEFAULT 'publication_normale',
  decision_admin    ENUM('en_attente','approuve','refuse') NOT NULL DEFAULT 'en_attente',
  commentaire_admin TEXT NULL DEFAULT NULL,
  admin_auteur      VARCHAR(120) NULL DEFAULT NULL,
  date_analyse      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_decision     DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id_analyse),
  KEY idx_analyses_entite (entite_type, entite_id),
  KEY idx_analyses_risque (niveau_risque, decision_admin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. SIGNALEMENTS (Signalements par la communauté)
CREATE TABLE signalements (
  id_signalement   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  entite_type      ENUM('don','demande') NOT NULL DEFAULT 'don',
  entite_id        INT UNSIGNED NOT NULL,
  reporter_token   VARCHAR(64) NOT NULL,
  id_user_reporter INT UNSIGNED NULL DEFAULT NULL,
  motif            VARCHAR(120) NOT NULL,
  details          TEXT NULL DEFAULT NULL,
  statut           ENUM('ouvert','traite','rejete') NOT NULL DEFAULT 'ouvert',
  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_signalement),
  KEY idx_sig_entite (entite_type, entite_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. DISPONIBILITES_DON (Créneaux proposés par le donateur)
CREATE TABLE disponibilites_don (
  id_dispo    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons     INT UNSIGNED NOT NULL,
  date_dispo  DATE NOT NULL,
  heure_debut TIME NOT NULL,
  heure_fin   TIME NOT NULL,
  lieu        VARCHAR(255) NULL DEFAULT NULL,
  est_reserve TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_dispo),
  KEY idx_dispo_don (id_dons, date_dispo),
  CONSTRAINT fk_dispo_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. RENDEZ_VOUS (Prise de rendez-vous donateur / bénéficiaire)
CREATE TABLE rendez_vous (
  id_rdv               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons              INT UNSIGNED NOT NULL,
  id_reservation       INT UNSIGNED NULL DEFAULT NULL,
  id_dispo             INT UNSIGNED NULL DEFAULT NULL,
  id_user_beneficiaire INT UNSIGNED NULL DEFAULT NULL,
  beneficiaire_token   VARCHAR(64) NOT NULL,
  beneficiaire_nom     VARCHAR(120) NOT NULL,
  beneficiaire_tel     VARCHAR(30) NULL DEFAULT NULL,
  date_rdv             DATE NOT NULL,
  creneau_horaire      VARCHAR(20) NOT NULL,
  lieu                 VARCHAR(255) NOT NULL,
  note                 TEXT NULL DEFAULT NULL,
  statut               ENUM('en_attente','confirme','termine','annule','non_honore') NOT NULL DEFAULT 'en_attente',
  rappel_envoye        TINYINT(1) NOT NULL DEFAULT 0,
  date_creation        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_maj             DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id_rdv),
  KEY idx_rdv_don_slot (id_dons, date_rdv, creneau_horaire),
  KEY idx_rdv_token (beneficiaire_token),
  CONSTRAINT fk_rdv_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_rdv_res FOREIGN KEY (id_reservation)
    REFERENCES reservations (id_reservation) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. CONVERSATIONS & MESSAGES (Messagerie interne + support administrateur)
CREATE TABLE conversations (
  id_conv              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type                 ENUM('don_echange','demande_echange','support_admin') NOT NULL,
  id_dons              INT UNSIGNED NULL DEFAULT NULL,
  id_demande           INT UNSIGNED NULL DEFAULT NULL,
  sujet                VARCHAR(180) NOT NULL,
  categorie_support    VARCHAR(60) NULL DEFAULT NULL,
  initiateur_token     VARCHAR(64) NOT NULL,
  initiateur_id_user   INT UNSIGNED NULL DEFAULT NULL,
  initiateur_nom       VARCHAR(120) NOT NULL,
  destinataire_token   VARCHAR(64) NULL DEFAULT NULL,
  destinataire_id_user INT UNSIGNED NULL DEFAULT NULL,
  destinataire_nom     VARCHAR(120) NULL DEFAULT NULL,
  statut               ENUM('ouvert','en_cours','resolu','ferme') NOT NULL DEFAULT 'ouvert',
  date_creation        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_dernier_msg     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_conv),
  KEY idx_conv_type_statut (type, statut),
  KEY idx_conv_init (initiateur_token),
  KEY idx_conv_dest (destinataire_token),
  CONSTRAINT fk_conv_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_conv_demandes FOREIGN KEY (id_demande)
    REFERENCES demandes_dons (id_demande) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id_msg             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_conv            INT UNSIGNED NOT NULL,
  expediteur_role    ENUM('utilisateur','donateur','beneficiaire','admin') NOT NULL DEFAULT 'utilisateur',
  expediteur_token   VARCHAR(64) NULL DEFAULT NULL,
  expediteur_id_user INT UNSIGNED NULL DEFAULT NULL,
  expediteur_nom     VARCHAR(120) NOT NULL,
  contenu            TEXT NOT NULL,
  lu_initiateur      TINYINT(1) NOT NULL DEFAULT 0,
  lu_destinataire    TINYINT(1) NOT NULL DEFAULT 0,
  lu_admin           TINYINT(1) NOT NULL DEFAULT 0,
  date_envoi         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_msg),
  KEY idx_msg_conv_date (id_conv, date_envoi),
  CONSTRAINT fk_msg_conv FOREIGN KEY (id_conv)
    REFERENCES conversations (id_conv) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. NOTIFICATIONS
CREATE TABLE notifications (
  id_notif       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dons        INT UNSIGNED NULL DEFAULT NULL,
  type_notif     VARCHAR(40) NOT NULL DEFAULT 'statut',
  titre_don      VARCHAR(150) NOT NULL,
  ancien_statut  VARCHAR(40) NULL DEFAULT NULL,
  nouveau_statut VARCHAR(40) NOT NULL,
  message        TEXT NOT NULL,
  email_dest     VARCHAR(150) NULL DEFAULT NULL,
  email_statut   ENUM('envoye','non_configure','erreur','aucun_email') NOT NULL DEFAULT 'aucun_email',
  email_detail   VARCHAR(255) NULL DEFAULT NULL,
  id_user_dest   INT UNSIGNED NULL DEFAULT NULL,
  target_token   VARCHAR(64) NULL DEFAULT NULL,
  lien_url       VARCHAR(255) NULL DEFAULT NULL,
  lu             TINYINT(1) NOT NULL DEFAULT 0,
  date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notif),
  KEY idx_notif_lu_date (lu, date_creation),
  KEY idx_notif_token (target_token),
  CONSTRAINT fk_notif_dons FOREIGN KEY (id_dons)
    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
