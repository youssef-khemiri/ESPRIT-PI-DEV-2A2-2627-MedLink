-- MEDLINK : une seule base de données pour tous les modules.
-- Importer ce seul fichier (phpMyAdmin > Importer, ou mysql -u root < database.sql).
-- Il ne supprime aucune table et peut être relancé.
CREATE DATABASE IF NOT EXISTS `gestion_utilisateurs` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `gestion_utilisateurs`;
SET NAMES utf8mb4;

-- ==================== Utilisateurs ====================
-- Template Projet Web — base de données (import manuel optionnel via phpMyAdmin)
-- NB : config.php crée déjà automatiquement cette base et cette table au premier chargement.


CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name`  VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `age`        INT(11) NOT NULL,
  -- MODIF feat(database): nouvelle colonne phone
  `phone`      VARCHAR(20) NULL DEFAULT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `type`       ENUM('normal','admin') NOT NULL DEFAULT 'normal',
  -- MODIF feat(database): nouvelle colonne photo (nom du fichier de la photo de profil)
  `photo`      VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- MODIF feat(database): mise a jour du schema SQL (phone, photo)
-- Si la table `users` existait déjà SANS les colonnes phone / photo, exécuter une seule fois :
--   ALTER TABLE `users` ADD `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `age`;
--   ALTER TABLE `users` ADD `photo` VARCHAR(255) NULL DEFAULT NULL AFTER `type`;
-- (config.php le fait aussi automatiquement au premier chargement.)

-- Compte administrateur par défaut : admin@gmail.com / admin  (à changer via le Back Office)
-- Les mots de passe sont stockés en clair (tels que saisis) et comparés tels quels à la connexion.
-- Ignoré si l'e-mail existe déjà.
INSERT IGNORE INTO `users` (first_name, last_name, email, age, password, type)
VALUES ('Admin', 'MEDLINK', 'admin@gmail.com', 30, 'admin', 'admin');

-- ==================== Nutrition ====================
-- =====================================================================
-- MEDLINK : script UNIQUE de la base gestion_utilisateurs (à importer dans phpMyAdmin)
-- Regroupe les deux anciens scripts :
--   * database.sql  (projet Utilisateurs) : table users + compte administrateur
--   * module-nutrition/nutrition.sql (module Nutrition) : états de santé, conseils, repas, journal, bilans
-- Fait pour une installation neuve, mais peut être rejoué : tables en CREATE TABLE IF NOT EXISTS, données
-- ajoutées sans doublon, une base d'une ancienne version est mise à niveau, les comptes ne sont jamais touchés.
-- À savoir : sur une base déjà utilisée, les conseils d'exemple supprimés depuis le Back Office sont rajoutés.
-- =====================================================================

-- =====================================================================
-- Utilisateurs (projet Utilisateurs)
-- NB : config.php crée aussi cette table et le compte admin automatiquement au premier chargement du site.
-- Les tables Nutrition renvoient à users.id par des clés étrangères : users doit donc être créée en premier.
-- =====================================================================

-- MODIF feat(database): mise a jour du schema SQL (phone, photo)
-- Table `users` créée par une ancienne version (sans phone / photo) : les colonnes sont ajoutées
-- automatiquement (sans effet si elles existent déjà ; config.php le fait aussi au premier chargement).
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `age`;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `photo` VARCHAR(255) NULL DEFAULT NULL AFTER `type`;

-- Compte administrateur par défaut : admin@gmail.com / admin  (à changer via le Back Office)
-- Les mots de passe sont stockés en clair (tels que saisis) et comparés tels quels à la connexion.
-- Comme config.php, il n'est créé que si la table `users` est vide : sur une base déjà utilisée, aucun compte
-- n'est ajouté ni modifié (on ne recrée jamais un admin au mot de passe « admin » supprimé volontairement).

-- =====================================================================
-- Module Nutrition
-- Les coordonnées d'une personne (nom, e-mail, téléphone, âge) ne sont stockées QU'UNE FOIS, dans users :
-- bilan_objectif, objectif_brouillon et journal_repas y renvoient par une clé étrangère (id_utilisateur -> users.id).
-- =====================================================================

CREATE TABLE IF NOT EXISTS etat_sante (
    id_etat_sante INT AUTO_INCREMENT PRIMARY KEY,
    type_maladie VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les conseils sont rattachés à un état de santé par le texte type_maladie (comme le fait le code : Models/Advice.php).
CREATE TABLE IF NOT EXISTS conseil (
    id_conseil INT AUTO_INCREMENT PRIMARY KEY,
    nom_conseil VARCHAR(150) NOT NULL,
    conseil TEXT NOT NULL,
    precaution TEXT NULL,
    image_path VARCHAR(500) NULL,
    type_maladie VARCHAR(100) NOT NULL,
    INDEX idx_conseil_type (type_maladie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- « Healthy » s'appelle désormais « Normal ».
UPDATE conseil SET type_maladie='Normal' WHERE type_maladie='Healthy';
UPDATE etat_sante SET type_maladie='Normal' WHERE type_maladie='Healthy';

-- États de santé de départ (sans doublon, même si le script est rejoué sur une base dont la table n'a pas de clé unique).
INSERT INTO etat_sante (type_maladie)
SELECT v.n FROM (SELECT 'Normal' n UNION ALL SELECT 'Diabète' UNION ALL SELECT 'Hypertension' UNION ALL SELECT 'Anémie'
                 UNION ALL SELECT 'Cholestérol élevé' UNION ALL SELECT 'Troubles digestifs') v
WHERE NOT EXISTS (SELECT 1 FROM etat_sante e WHERE e.type_maladie = v.n);

INSERT INTO conseil (type_maladie, nom_conseil, conseil, precaution)
SELECT e.type_maladie, 'Repères alimentaires généraux',
       'Privilégier une alimentation variée et équilibrée, adaptée aux besoins individuels.',
       'Ces informations sont générales et ne remplacent pas un avis médical.'
FROM etat_sante e WHERE e.type_maladie='Normal'
AND NOT EXISTS (SELECT 1 FROM conseil c WHERE c.type_maladie=e.type_maladie);

INSERT INTO conseil (type_maladie, nom_conseil, conseil, precaution, image_path)
SELECT e.type_maladie, 'Graisses de bonne qualité',
       'Limiter les graisses saturées et favoriser les huiles végétales et les poissons.',
       'Adapter les choix alimentaires avec un professionnel de santé.',
       'Views/assets/img/diabetes/graisses-bonne-qualite.webp'
FROM etat_sante e WHERE e.type_maladie='Diabète'
AND NOT EXISTS (SELECT 1 FROM conseil c WHERE c.type_maladie=e.type_maladie AND c.nom_conseil='Graisses de bonne qualité');

INSERT INTO conseil (type_maladie, nom_conseil, conseil, precaution, image_path)
SELECT e.type_maladie, 'Régularité des repas',
       'Prendre trois repas par jour et éviter de sauter un repas.',
       'Adapter le rythme des repas aux recommandations du professionnel de santé.',
       'Views/assets/img/diabetes/regularite-repas.webp'
FROM etat_sante e WHERE e.type_maladie='Diabète'
AND NOT EXISTS (SELECT 1 FROM conseil c WHERE c.type_maladie=e.type_maladie AND c.nom_conseil='Régularité des repas');

INSERT INTO conseil (type_maladie, nom_conseil, conseil, precaution, image_path)
SELECT e.type_maladie, 'Hydratation',
       'Boire suffisamment d’eau.',
       'Les besoins en eau varient selon la personne et la situation médicale.',
       'Views/assets/img/diabetes/hydratation.webp'
FROM etat_sante e WHERE e.type_maladie='Diabète'
AND NOT EXISTS (SELECT 1 FROM conseil c WHERE c.type_maladie=e.type_maladie AND c.nom_conseil='Hydratation');


-- =====================================================================
-- Repas (recettes), ingrédients et journal alimentaire
-- =====================================================================
CREATE TABLE IF NOT EXISTS recette (
    id_recette INT AUTO_INCREMENT PRIMARY KEY,
    id_etat_sante INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    description VARCHAR(500) NOT NULL,
    bienfaits VARCHAR(500) NULL,
    duree_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    portions TINYINT UNSIGNED NOT NULL DEFAULT 1,
    image_path VARCHAR(500) NULL,
    etapes TEXT NOT NULL COMMENT 'une étape par ligne',
    UNIQUE KEY uq_recette_etat_titre (id_etat_sante, titre),
    INDEX idx_recette_etat_sante (id_etat_sante),
    CONSTRAINT fk_recette_etat_sante
      FOREIGN KEY (id_etat_sante) REFERENCES etat_sante(id_etat_sante)
      ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recette_ingredient (
    id_ingredient INT AUTO_INCREMENT PRIMARY KEY,
    id_recette INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    quantite VARCHAR(60) NULL,
    icone VARCHAR(30) NULL COMMENT 'nom du fichier Views/assets/img/ingredients/<icone>.webp',
    ordre TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_ingredient_recette (id_recette, nom),
    CONSTRAINT fk_ingredient_recette
      FOREIGN KEY (id_recette) REFERENCES recette(id_recette)
      ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Bilans « Mon objectif poids » : réponses, besoins calculés et analyse.
-- Une personne est reconnue par le jeton du cookie (visiteur) ; id_utilisateur est prévu pour le futur
-- module Utilisateurs (à renseigner à l'intégration, voir README). Les états de santé pris en compte sont
-- gardés dans etats_ids et retrouvés par jointure avec etat_sante (voir Models/Bilan.php).
-- =====================================================================
CREATE TABLE IF NOT EXISTS bilan_objectif (
    id_bilan INT AUTO_INCREMENT PRIMARY KEY,
    visiteur CHAR(32) NOT NULL COMMENT 'jeton du cookie nutrition_visiteur',
    id_utilisateur INT(11) NULL COMMENT 'compte users ; NULL = visiteur anonyme (rattaché à la connexion)',
    date_bilan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sexe CHAR(1) NOT NULL,
    age TINYINT UNSIGNED NOT NULL,
    taille_cm DECIMAL(5,1) NOT NULL,
    poids_kg DECIMAL(5,1) NOT NULL,
    poids_cible_kg DECIMAL(5,1) NULL,
    objectif ENUM('perdre','maintenir','prendre') NOT NULL,
    rythme ENUM('doux','soutenu') NOT NULL DEFAULT 'doux',
    activite TINYINT UNSIGNED NOT NULL,
    grossesse TINYINT(1) NOT NULL DEFAULT 0,
    regime ENUM('omnivore','vegetarien','vegetalien') NOT NULL DEFAULT 'omnivore',
    repas_par_jour TINYINT UNSIGNED NOT NULL DEFAULT 3,
    allergies VARCHAR(200) NOT NULL DEFAULT '',
    notes VARCHAR(200) NOT NULL DEFAULT '',
    etats_ids VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'ids des états de santé du bilan, ex. 9,10 (jointure : FIND_IN_SET(etat_sante.id_etat_sante, etats_ids))',
    ia_demandee TINYINT(1) NOT NULL DEFAULT 0,
    source_analyse ENUM('ia','local') NOT NULL DEFAULT 'local',
    imc DECIMAL(4,1) NOT NULL,
    mode_plan VARCHAR(12) NOT NULL,
    calories_cibles SMALLINT UNSIGNED NOT NULL,
    besoins LONGTEXT NOT NULL COMMENT 'résultat du calcul (JSON)',
    analyse LONGTEXT NOT NULL COMMENT 'analyse personnalisée (JSON)',
    INDEX idx_bilan_visiteur_date (visiteur, date_bilan),
    INDEX idx_bilan_utilisateur (id_utilisateur),
    CONSTRAINT fk_bilan_utilisateur
      FOREIGN KEY (id_utilisateur) REFERENCES users(id)
      ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réponses sauvegardées du questionnaire « Mon objectif poids » (bouton Sauvegarder), avant et après l'analyse.
-- id_bilan = bilan produit par ces réponses (NULL tant qu'elles n'ont pas été analysées).
CREATE TABLE IF NOT EXISTS objectif_brouillon (
    id_brouillon INT AUTO_INCREMENT PRIMARY KEY,
    visiteur CHAR(32) NOT NULL COMMENT 'jeton du cookie nutrition_visiteur',
    id_utilisateur INT(11) NULL COMMENT 'compte users ; NULL = visiteur anonyme',
    id_bilan INT NULL,
    reponses TEXT NOT NULL COMMENT 'réponses du questionnaire (JSON)',
    date_maj DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_brouillon_visiteur (visiteur),
    INDEX idx_brouillon_utilisateur (id_utilisateur),
    CONSTRAINT fk_brouillon_utilisateur
      FOREIGN KEY (id_utilisateur) REFERENCES users(id)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_brouillon_bilan
      FOREIGN KEY (id_bilan) REFERENCES bilan_objectif(id_bilan)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal : un visiteur anonyme est identifié par un jeton (cookie), un utilisateur connecté par id_utilisateur.
CREATE TABLE IF NOT EXISTS journal_repas (
    id_journal INT AUTO_INCREMENT PRIMARY KEY,
    visiteur CHAR(32) NOT NULL,
    id_utilisateur INT(11) NULL COMMENT 'compte users ; NULL = visiteur anonyme',
    id_recette INT NOT NULL,
    date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_journal_visiteur_recette (visiteur, id_recette),
    INDEX idx_journal_utilisateur (id_utilisateur),
    CONSTRAINT fk_journal_utilisateur
      FOREIGN KEY (id_utilisateur) REFERENCES users(id)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_journal_recette
      FOREIGN KEY (id_recette) REFERENCES recette(id_recette)
      ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mise à niveau d'une base créée avec une ancienne version de ce script (MariaDB / XAMPP) : sans effet sur une base neuve.
-- On retire les copies de coordonnées (elles sont lues dans users) et on ajoute les clés étrangères manquantes.
ALTER TABLE bilan_objectif DROP COLUMN IF EXISTS nom, DROP COLUMN IF EXISTS prenom, DROP COLUMN IF EXISTS email, DROP COLUMN IF EXISTS telephone;
UPDATE bilan_objectif SET id_utilisateur = NULL WHERE id_utilisateur IS NOT NULL AND id_utilisateur NOT IN (SELECT id FROM users);
UPDATE journal_repas SET id_utilisateur = NULL WHERE id_utilisateur IS NOT NULL AND id_utilisateur NOT IN (SELECT id FROM users);
ALTER TABLE bilan_objectif ADD FOREIGN KEY IF NOT EXISTS fk_bilan_utilisateur (id_utilisateur) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE journal_repas ADD FOREIGN KEY IF NOT EXISTS fk_journal_utilisateur (id_utilisateur) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE;
-- Mise à niveau de etat_sante (anciennes versions) : colonne id_utilisateur inutilisée et nom non unique.
ALTER TABLE etat_sante DROP COLUMN IF EXISTS id_utilisateur;
ALTER TABLE etat_sante DROP INDEX IF EXISTS idx_etat_type;
-- Le nom devient unique seulement s'il n'y a aucun doublon (sinon l'import s'arrêterait sur une erreur).
SET @doublons := (SELECT COUNT(*) FROM (SELECT type_maladie FROM etat_sante GROUP BY type_maladie HAVING COUNT(*) > 1) d);
SET @sql := IF(@doublons = 0, 'ALTER TABLE etat_sante ADD UNIQUE KEY IF NOT EXISTS type_maladie (type_maladie)', 'DO 0');
PREPARE etape FROM @sql;
EXECUTE etape;
DEALLOCATE PREPARE etape;

-- Nouvel état de santé : maladie cœliaque
INSERT INTO etat_sante (type_maladie)
SELECT 'Maladie cœliaque' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM etat_sante WHERE type_maladie = 'Maladie cœliaque');

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Bowl arc-en-ciel aux pois chiches', 'Un bol coloré et riche en fibres, à composer en quelques minutes.', NULL, 20, 2, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=800&q=80',
       'Rincer et égoutter les pois chiches.
Couper la tomate, le concombre et l''avocat en dés, puis râper la carotte.
Disposer tous les ingrédients dans un bol.
Assaisonner avec le jus de citron, l''huile d''olive et le basilic ciselé.'
FROM etat_sante WHERE type_maladie = 'Normal' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pois chiches cuits', '150 g', 'chickpea', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomate', '1', 'tomato', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Avocat', '½', 'avocado', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Concombre', '½', 'cucumber', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carotte', '1', 'carrot', 5 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron (jus)', '½', 'lemon', 6 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Basilic', 'quelques feuilles', NULL, 7 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Huile d''olive', '1 c. à soupe', NULL, 8 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Bol d''œufs, légumes verts et concombre', 'Un repas complet et léger : œufs, légumes frais et un trait de citron.', NULL, 15, 1, 'https://images.unsplash.com/photo-1490645935967-10de6ba17061?auto=format&fit=crop&w=800&q=80',
       'Cuire les œufs 9 minutes dans l''eau bouillante, les rafraîchir puis les écaler.
Laver les épinards, puis trancher le concombre et la tomate.
Dresser les légumes dans un bol et ajouter les œufs coupés en deux.
Arroser de citron et poivrer.'
FROM etat_sante WHERE type_maladie = 'Normal' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Œufs', '2', NULL, 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Épinards frais', '1 poignée', 'spinach', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Concombre', '½', 'cucumber', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomate', '1', 'tomato', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron (jus)', '¼', 'lemon', 5 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poivre', '1 pincée', NULL, 6 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Normal' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Salade de pois chiches et poivrons', 'Une salade fraîche et colorée à base de pois chiches.', 'Fer végétal, fibres et vitamine C.', 15, 1, 'Views/assets/img/meals/salade-pois-chiches-poivrons.webp',
       'Rincer et égoutter les pois chiches.
Couper les poivrons rouges en petits dés et ciseler le persil.
Mélanger le tout dans un saladier.
Assaisonner avec le jus de citron et servir frais.'
FROM etat_sante WHERE type_maladie = 'Anémie' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pois chiches', NULL, 'chickpea', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de pois chiches et poivrons' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poivrons rouges', NULL, 'red_pepper', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de pois chiches et poivrons' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Persil', NULL, 'parsley', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de pois chiches et poivrons' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron', NULL, 'lemon', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de pois chiches et poivrons' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Saumon grillé avec quinoa', 'Un plat complet : poisson grillé, céréale et légumes verts.', 'Apporte des protéines, de la vitamine B12 et du fer.', 25, 1, 'Views/assets/img/meals/saumon-quinoa.webp',
       'Rincer le quinoa, le cuire 12 minutes dans de l''eau bouillante, puis l''égoutter.
Faire griller le saumon 4 minutes de chaque côté.
Faire tomber les épinards 2 minutes à la poêle.
Dresser le saumon sur le quinoa, ajouter les épinards et un quartier de citron.'
FROM etat_sante WHERE type_maladie = 'Anémie' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Saumon', NULL, 'salmon', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Saumon grillé avec quinoa' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Quinoa', NULL, 'quinoa', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Saumon grillé avec quinoa' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Épinards', NULL, 'spinach', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Saumon grillé avec quinoa' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron', NULL, 'lemon', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Saumon grillé avec quinoa' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Couscous aux pois chiches et légumes', 'Un couscous végétarien et généreux, plein de légumes.', 'Les pois chiches apportent du fer végétal.', 40, 1, 'Views/assets/img/meals/couscous-pois-chiches.webp',
       'Couper les carottes, le potiron et les tomates en morceaux.
Cuire les légumes 20 minutes dans un peu d''eau avec les pois chiches.
Verser de l''eau chaude sur la semoule, couvrir 5 minutes puis l''égrener à la fourchette.
Servir la semoule garnie de légumes et de pois chiches.'
FROM etat_sante WHERE type_maladie = 'Anémie' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Semoule', NULL, 'semolina', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Couscous aux pois chiches et légumes' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pois chiches', NULL, 'chickpea', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Couscous aux pois chiches et légumes' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carottes', NULL, 'carrot', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Couscous aux pois chiches et légumes' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Potiron', NULL, 'sweet_potato', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Couscous aux pois chiches et légumes' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomates', NULL, 'tomato', 5 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Couscous aux pois chiches et légumes' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Salade de sardines', 'Une salade rapide avec du poisson, des tomates et des herbes.', 'Apporte du fer, des protéines et de la vitamine B12.', 10, 1, 'Views/assets/img/meals/salade-sardines.webp',
       'Égoutter les sardines.
Couper les tomates en quartiers et émincer l''oignon.
Mélanger avec les sardines et le persil ciselé.
Arroser de jus de citron.'
FROM etat_sante WHERE type_maladie = 'Anémie' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Sardines', NULL, 'tuna', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de sardines' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomates', NULL, 'tomato', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de sardines' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Persil', NULL, 'parsley', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de sardines' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron', NULL, 'lemon', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de sardines' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Oignon', NULL, 'red_onion', 5 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de sardines' AND e.type_maladie = 'Anémie' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Poulet au quinoa', 'Un repas équilibré, riche en protéines et en légumes.', NULL, 25, 1, 'Views/assets/img/meals/poulet-quinoa.webp',
       'Cuire le quinoa 12 minutes dans de l''eau bouillante.
Faire griller le poulet 6 à 7 minutes de chaque côté, jusqu''à cuisson complète.
Cuire le brocoli à la vapeur 8 minutes.
Servir le poulet sur le quinoa, avec le brocoli.'
FROM etat_sante WHERE type_maladie = 'Diabète' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poulet', NULL, 'chicken', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au quinoa' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Quinoa', NULL, 'quinoa', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au quinoa' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Brocoli', NULL, 'broccoli', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au quinoa' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Saumon au riz complet', 'Du poisson, une céréale complète et des légumes verts.', NULL, 35, 1, 'Views/assets/img/meals/saumon-riz-complet.webp',
       'Cuire le riz complet environ 25 minutes.
Cuire le saumon à la poêle ou au four pendant 10 à 12 minutes.
Cuire le brocoli à la vapeur 8 minutes.
Dresser l''assiette en respectant une portion de riz mesurée.'
FROM etat_sante WHERE type_maladie = 'Diabète' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Saumon', NULL, 'salmon', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Saumon au riz complet' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Riz complet', NULL, 'brown_rice', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Saumon au riz complet' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Brocoli', NULL, 'broccoli', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Saumon au riz complet' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Courgettes farcies', 'Des courgettes garnies de dinde et de tomates, cuites au four.', NULL, 45, 1, 'Views/assets/img/meals/courgettes-farcies.webp',
       'Préchauffer le four à 180 °C et couper les courgettes en deux dans la longueur.
Creuser la chair des courgettes et la hacher.
Faire revenir la dinde hachée avec la chair de courgette et les tomates en dés.
Garnir les courgettes de cette farce et enfourner 25 minutes.'
FROM etat_sante WHERE type_maladie = 'Diabète' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Courgettes', NULL, 'zucchini', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Courgettes farcies' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Dinde hachée', NULL, 'turkey', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Courgettes farcies' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomates', NULL, 'tomato', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Courgettes farcies' AND e.type_maladie = 'Diabète' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Poisson grillé au citron', 'Un poisson relevé au citron et au persil, sans sel ajouté.', NULL, 20, 1, 'Views/assets/img/meals/poisson-grille-citron.webp',
       'Arroser le poisson de jus de citron.
Le faire griller 4 à 5 minutes de chaque côté, sans ajouter de sel.
Parsemer de persil ciselé et servir avec une rondelle de citron.'
FROM etat_sante WHERE type_maladie = 'Hypertension' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poisson blanc', NULL, 'white_fish', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poisson grillé au citron' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron', NULL, 'lemon', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poisson grillé au citron' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Persil', NULL, 'parsley', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poisson grillé au citron' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Poulet aux patates douces', 'Du poulet doré, des patates douces rôties et des haricots verts.', NULL, 35, 1, 'Views/assets/img/meals/poulet-patate-douce.webp',
       'Couper les patates douces en dés et les cuire au four à 200 °C pendant 25 minutes.
Cuire les haricots verts à la vapeur 10 minutes.
Faire dorer le poulet à la poêle 6 à 7 minutes de chaque côté.
Servir ensemble, assaisonné d''herbes et de poivre plutôt que de sel.'
FROM etat_sante WHERE type_maladie = 'Hypertension' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poulet', NULL, 'chicken', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet aux patates douces' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Patate douce', NULL, 'sweet_potato', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet aux patates douces' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Haricots verts', NULL, 'green_beans', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet aux patates douces' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Soupe de lentilles', 'Une soupe épaisse de lentilles, de carottes et de céleri.', NULL, 35, 1, 'Views/assets/img/meals/soupe-lentilles.webp',
       'Éplucher et couper les carottes et le céleri en dés.
Les faire revenir quelques minutes avec les lentilles rincées.
Couvrir d''eau et laisser mijoter 25 minutes.
Servir chaud, sans ajouter de sel.'
FROM etat_sante WHERE type_maladie = 'Hypertension' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Lentilles', NULL, 'lentils', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Soupe de lentilles' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carottes', NULL, 'carrot', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Soupe de lentilles' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Céleri', NULL, 'celery', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Soupe de lentilles' AND e.type_maladie = 'Hypertension' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Porridge aux fruits rouges', 'Un petit-déjeuner riche en fibres, à base de flocons d''avoine.', NULL, 10, 1, 'Views/assets/img/meals/porridge-fruits-rouges.webp',
       'Cuire les flocons d''avoine dans de l''eau ou du lait pendant 5 minutes, en remuant.
Verser le porridge dans un bol.
Garnir de fraises coupées, de myrtilles et de noix concassées.'
FROM etat_sante WHERE type_maladie = 'Cholestérol élevé' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Avoine', NULL, 'oats', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Porridge aux fruits rouges' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Fraises', NULL, 'strawberry', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Porridge aux fruits rouges' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Myrtilles', NULL, 'blueberry', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Porridge aux fruits rouges' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Noix', NULL, 'walnut', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Porridge aux fruits rouges' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Pâtes complètes aux légumes', 'Des pâtes complètes avec des courgettes et des épinards.', NULL, 25, 1, 'Views/assets/img/meals/pates-completes-legumes.webp',
       'Cuire les pâtes complètes al dente.
Faire revenir les courgettes en dés 8 minutes dans un filet d''huile d''olive.
Ajouter les épinards et laisser tomber 2 minutes.
Mélanger avec les pâtes et servir.'
FROM etat_sante WHERE type_maladie = 'Cholestérol élevé' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pâtes complètes', NULL, 'whole_pasta', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Pâtes complètes aux légumes' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Courgettes', NULL, 'zucchini', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Pâtes complètes aux légumes' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Épinards', NULL, 'spinach', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Pâtes complètes aux légumes' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Salade de haricots blancs', 'Une salade fraîche de haricots blancs, de tomates et de persil.', NULL, 10, 1, 'Views/assets/img/meals/salade-haricots-blancs.webp',
       'Rincer et égoutter les haricots blancs.
Couper les tomates en quartiers et ciseler le persil.
Mélanger le tout et assaisonner d''un filet d''huile d''olive.'
FROM etat_sante WHERE type_maladie = 'Cholestérol élevé' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Haricots blancs', NULL, 'white_beans', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de haricots blancs' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomates', NULL, 'tomato', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de haricots blancs' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Persil', NULL, 'parsley', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de haricots blancs' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Huile d''olive', NULL, NULL, 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de haricots blancs' AND e.type_maladie = 'Cholestérol élevé' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Poulet au riz', 'Un plat naturellement sans gluten : poulet, riz et courgettes grillées.', NULL, 30, 1, 'Views/assets/img/meals/poulet-riz-courgettes.webp',
       'Cuire le riz dans de l''eau bouillante.
Griller les courgettes coupées en rondelles.
Cuire le poulet à la poêle 6 à 7 minutes de chaque côté.
Servir ensemble, en vérifiant que les épices et condiments utilisés sont sans gluten.'
FROM etat_sante WHERE type_maladie = 'Maladie cœliaque' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poulet', NULL, 'chicken', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au riz' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Riz', NULL, 'rice', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au riz' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Courgettes', NULL, 'zucchini', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au riz' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Salade de quinoa', 'Une salade de quinoa colorée, sans gluten.', NULL, 20, 1, 'Views/assets/img/meals/salade-quinoa.webp',
       'Cuire le quinoa 12 minutes, puis le laisser refroidir.
Couper le concombre et les tomates en dés, râper les carottes.
Mélanger avec le quinoa et assaisonner d''un filet d''huile d''olive et de citron.'
FROM etat_sante WHERE type_maladie = 'Maladie cœliaque' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Quinoa', NULL, 'quinoa', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de quinoa' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Concombre', NULL, 'cucumber', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de quinoa' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomates', NULL, 'tomato', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de quinoa' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carottes', NULL, 'carrot', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Salade de quinoa' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Pommes de terre farcies', 'Des pommes de terre au four garnies de légumes et de fromage.', NULL, 50, 1, 'Views/assets/img/meals/pommes-terre-farcies.webp',
       'Cuire les pommes de terre au four 40 minutes à 200 °C.
Les couper en deux et creuser légèrement.
Mélanger la chair avec des légumes cuits en petits dés et garnir les pommes de terre.
Parsemer de fromage certifié sans gluten et gratiner 5 minutes.'
FROM etat_sante WHERE type_maladie = 'Maladie cœliaque' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pommes de terre', NULL, 'potato', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Pommes de terre farcies' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Légumes', NULL, 'vegetable_mix', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Pommes de terre farcies' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Fromage certifié sans gluten', NULL, 'feta', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Pommes de terre farcies' AND e.type_maladie = 'Maladie cœliaque' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Soupe de carottes et pommes de terre', 'Une soupe chaude et douce, facile à digérer.', NULL, 35, 1, 'Views/assets/img/meals/soupe-carottes-pommes-terre.webp',
       'Éplucher et couper les carottes et les pommes de terre.
Les cuire 25 minutes dans l''eau avec un filet d''huile d''olive.
Mixer ou écraser selon la texture souhaitée.'
FROM etat_sante WHERE type_maladie = 'Troubles digestifs' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carottes', NULL, 'carrot', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Soupe de carottes et pommes de terre' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pommes de terre', NULL, 'potato', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Soupe de carottes et pommes de terre' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Eau', NULL, NULL, 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Soupe de carottes et pommes de terre' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Huile d''olive', NULL, NULL, 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Soupe de carottes et pommes de terre' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Porridge à la banane', 'Un porridge doux à la banane mûre.', NULL, 10, 1, 'Views/assets/img/meals/porridge-banane.webp',
       'Chauffer le lait adapté avec les flocons d''avoine pendant 5 minutes.
Écraser ou trancher la banane mûre.
Servir le porridge garni de banane.'
FROM etat_sante WHERE type_maladie = 'Troubles digestifs' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Avoine', NULL, 'oats', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Porridge à la banane' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Banane mûre', NULL, 'banana', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Porridge à la banane' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Lait adapté', NULL, NULL, 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Porridge à la banane' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Poulet au riz', 'Un repas simple : poulet, riz blanc et carottes cuites.', NULL, 30, 1, 'Views/assets/img/meals/poulet-riz-carottes.webp',
       'Cuire le riz blanc dans de l''eau bouillante.
Cuire les carottes à la vapeur 15 minutes.
Cuire le poulet à la poêle, sans excès de matière grasse.
Servir ensemble.'
FROM etat_sante WHERE type_maladie = 'Troubles digestifs' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poulet', NULL, 'chicken', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au riz' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Riz blanc', NULL, 'rice', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au riz' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carottes', NULL, 'carrot', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poulet au riz' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Poisson blanc et purée', 'Du poisson blanc tendre servi sur une purée de pommes de terre.', NULL, 35, 1, 'Views/assets/img/meals/poisson-puree.webp',
       'Cuire les pommes de terre et les carottes 20 minutes à l''eau.
Les écraser en purée avec un filet d''huile d''olive.
Cuire le poisson à la vapeur ou au four 10 à 12 minutes.
Servir le poisson sur la purée.'
FROM etat_sante WHERE type_maladie = 'Troubles digestifs' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poisson blanc', NULL, 'white_fish', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poisson blanc et purée' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pommes de terre', NULL, 'mashed_potato', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poisson blanc et purée' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carottes', NULL, 'carrot', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Poisson blanc et purée' AND e.type_maladie = 'Troubles digestifs' ORDER BY e.id_etat_sante LIMIT 1;

-- Conseils : maladie cœliaque
INSERT INTO conseil (type_maladie, nom_conseil, conseil, precaution, image_path) SELECT e.type_maladie, 'Éviter le gluten', 'Écarter le blé, l''orge, le seigle et leurs dérivés (pain, pâtes, biscuits classiques). Privilégier le riz, le quinoa, le maïs, les pommes de terre, les légumes, les fruits, la viande, le poisson et les œufs.', 'Le régime sans gluten doit être suivi avec un professionnel de santé : ne l''arrêtez pas sans avis médical.', 'Views/assets/img/meals/salade-quinoa.webp' FROM etat_sante e WHERE e.type_maladie = 'Maladie cœliaque' AND NOT EXISTS (SELECT 1 FROM conseil c WHERE c.type_maladie = e.type_maladie AND c.nom_conseil = 'Éviter le gluten');
INSERT INTO conseil (type_maladie, nom_conseil, conseil, precaution, image_path) SELECT e.type_maladie, 'Lire les étiquettes', 'Vérifier la mention « sans gluten » sur les produits transformés : le gluten peut se cacher dans des sauces, des plats préparés ou des charcuteries.', 'Même de petites quantités de gluten peuvent poser problème : demandez conseil à votre médecin ou diététicien.', 'Views/assets/img/meals/poulet-riz-courgettes.webp' FROM etat_sante e WHERE e.type_maladie = 'Maladie cœliaque' AND NOT EXISTS (SELECT 1 FROM conseil c WHERE c.type_maladie = e.type_maladie AND c.nom_conseil = 'Lire les étiquettes');

-- ==================== Santé mentale ====================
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

-- ==================== Demande d'assistance ====================
CREATE TABLE IF NOT EXISTS PATIENT (
 idpatient INT AUTO_INCREMENT PRIMARY KEY, iduser INT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL,
 date_naissance DATE NOT NULL, tel CHAR(8) NOT NULL, adresse VARCHAR(255) NOT NULL, lat DECIMAL(10,7) NULL, lon DECIMAL(10,7) NULL, contact_urgence CHAR(8) NOT NULL, photo VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS DEMANDE_ASSISTANCE (
 iddemande INT AUTO_INCREMENT PRIMARY KEY, idpatient INT NOT NULL, type_assistance VARCHAR(100) NOT NULL,
 description TEXT NOT NULL, details_json LONGTEXT NULL, localisation VARCHAR(255) NOT NULL, date_demande DATE NOT NULL,
 priorite ENUM('Faible','Moyen','Élevé') NOT NULL DEFAULT 'Faible',
 piece_jointe VARCHAR(255) NULL,
 lat DECIMAL(10,7) NULL,
 lon DECIMAL(10,7) NULL,
 point_service VARCHAR(120) NULL,
 distance_km DECIMAL(8,2) NULL,
 statut ENUM('En attente','En cours','Traitée','Refusée') NOT NULL DEFAULT 'En attente',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_patient_demande FOREIGN KEY(idpatient) REFERENCES PATIENT(idpatient) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS NOTIFICATION (
 idnotification INT AUTO_INCREMENT PRIMARY KEY,
 iddemande INT NOT NULL,
 idpatient INT NOT NULL,
 titre VARCHAR(150) NOT NULL,
 message TEXT NOT NULL,
 ancien_statut VARCHAR(30) NULL,
 nouveau_statut VARCHAR(30) NOT NULL,
 type_notif ENUM('accepted','status_change','admin_message') NOT NULL DEFAULT 'status_change',
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_demande_notif FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS DEMANDE_MESSAGE (
 idmessage INT AUTO_INCREMENT PRIMARY KEY,
 iddemande INT NOT NULL,
 sender_role ENUM('client','admin') NOT NULL,
 message TEXT NOT NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_demande_msg FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ASSISTANCE_RDV_SYNC (
 idsync INT AUTO_INCREMENT PRIMARY KEY,
 iddemande INT NOT NULL UNIQUE,
 workflow_status VARCHAR(60) NOT NULL DEFAULT 'Nouvelle demande',
 ai_analysis_json LONGTEXT NULL,
 professionals_json LONGTEXT NULL,
 api_error TEXT NULL,
 id_professionnel VARCHAR(64) NULL,
 professionnel_nom VARCHAR(150) NULL,
 id_rdv VARCHAR(64) NULL,
 date_rdv DATE NULL,
 heure_rdv VARCHAR(20) NULL,
 rdv_statut VARCHAR(60) NULL,
 human_validated TINYINT(1) NOT NULL DEFAULT 0,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_sync_demande FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
-- Professionnels qui n'ont pas confirmé un rendez-vous (non reproposés pour la demande).
ALTER TABLE ASSISTANCE_RDV_SYNC ADD COLUMN IF NOT EXISTS pros_refuses TEXT NULL;
CREATE TABLE IF NOT EXISTS INTERVENANT_INTERNE (
 idintervenant INT AUTO_INCREMENT PRIMARY KEY,
 categorie VARCHAR(50) NOT NULL,
 nom_complet VARCHAR(120) NOT NULL,
 telephone VARCHAR(30) NOT NULL,
 vehicule_ou_specialite VARCHAR(150) NOT NULL,
 zone VARCHAR(100) NOT NULL DEFAULT 'Grand Tunis',
 disponible TINYINT(1) NOT NULL DEFAULT 1,
 notes TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS INTERVENANT_INDISPO (
 idindispo INT AUTO_INCREMENT PRIMARY KEY,
 idintervenant INT NOT NULL,
 date_occupe DATE NOT NULL,
 heure_debut VARCHAR(10) NOT NULL DEFAULT '00:00',
 heure_fin VARCHAR(10) NOT NULL DEFAULT '23:59',
 motif VARCHAR(150) NULL,
 iddemande INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_indispo_iv FOREIGN KEY(idintervenant) REFERENCES INTERVENANT_INTERNE(idintervenant) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS BO_CALENDRIER (
 idcal INT AUTO_INCREMENT PRIMARY KEY,
 iddemande INT NULL,
 titre VARCHAR(150) NOT NULL,
 categorie VARCHAR(60) NOT NULL DEFAULT 'Rendez-vous',
 intervenant_nom VARCHAR(120) NULL,
 intervenant_tel VARCHAR(30) NULL,
 patient_nom VARCHAR(120) NULL,
 date_event DATE NOT NULL,
 heure_event VARCHAR(20) NULL,
 statut VARCHAR(40) NOT NULL DEFAULT 'Planifié',
 notes TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_cal_demande FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==================== Dons ====================
-- =============================================================================
-- Base de données : gestion_dons (MEDLink - Module Dons v2)
-- Installation complète compatible UTF-8mb4 / InnoDB
-- =============================================================================


SET FOREIGN_KEY_CHECKS = 0;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. CATEGORIES
CREATE TABLE IF NOT EXISTS categories (
  id_cat      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_cat     VARCHAR(100) NOT NULL,
  description TEXT NULL,
  est_systeme TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_cat),
  UNIQUE KEY uq_categories_nom_cat (nom_cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (nom_cat, description, est_systeme) VALUES
  ('Matériel médical', 'Fauteuils roulants, lits médicalisés, béquilles, tensiomètres, concentrateurs d''oxygène', 0),
  ('Produits bébé', 'Lait infantile, couches, articles de puériculture', 0),
  ('Consommables & Hygiène', 'Compresses, pansements, masques, désinfectants, gants médicaux', 0),
  ('Autre', 'Catégorie personnalisée précisée par le publiant', 1);

-- 2. DONS (Offres de dons + suivi quantités partielles + modération + contact)
CREATE TABLE IF NOT EXISTS dons (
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
CREATE TABLE IF NOT EXISTS don_photos (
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
CREATE TABLE IF NOT EXISTS demandes_dons (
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
CREATE TABLE IF NOT EXISTS demande_propositions (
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
CREATE TABLE IF NOT EXISTS reservations (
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
CREATE TABLE IF NOT EXISTS distributions (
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
CREATE TABLE IF NOT EXISTS don_historique (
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
CREATE TABLE IF NOT EXISTS don_analyses (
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
CREATE TABLE IF NOT EXISTS signalements (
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
CREATE TABLE IF NOT EXISTS disponibilites_don (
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
CREATE TABLE IF NOT EXISTS rendez_vous (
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
CREATE TABLE IF NOT EXISTS conversations (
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

CREATE TABLE IF NOT EXISTS messages (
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
CREATE TABLE IF NOT EXISTS notifications (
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

-- ==================== Rendez-vous ====================
-- =========================================================
-- Module Rendez-vous (MEDLINK) - Script SQL complet
-- STRICTEMENT 3 tables principales :
--   1. medecins
--   2. roles_medicaux
--   3. consultations
-- =========================================================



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

-- Professionnels de DÉMONSTRATION (fictifs : e-mails example.com, numéros inexistants).
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Trabelsi', 'Amine', 'Généraliste', 'Tunis', 'Cabinet de démonstration, Tunis', 36.8065, 10.1815, '29588139', 'aminetrabelsi@gmail.com', 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='aminetrabelsi@gmail.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Gharbi', 'Salma', 'Médecin de famille', 'Ariana', 'Cabinet de démonstration, Ariana', 36.8645, 10.1976, '27698797', 'salmagharbi@outlook.com', 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='salmagharbi@outlook.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Ben Salah', 'Karim', 'Cardiologue', 'Ben Arous', 'Cabinet de démonstration, Ben Arous', 36.7571, 10.2229, '22091141', 'karimbensalah@yahoo.com', 80 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='karimbensalah@yahoo.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Jlassi', 'Ines', 'Dermatologue', 'La Marsa', 'Cabinet de démonstration, La Marsa', 36.8782, 10.3307, '55075364', 'inesjlassi@gmail.com', 90 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='inesjlassi@gmail.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Mansouri', 'Hatem', 'Neurologue', 'Sousse', 'Cabinet de démonstration, Sousse', 35.8276, 10.637, '97568151', 'hatemmansouri@outlook.com', 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='hatemmansouri@outlook.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Chaabane', 'Rim', 'Pneumologue', 'Sfax', 'Cabinet de démonstration, Sfax', 34.7446, 10.7623, '27844729', 'rimchaabane@yahoo.com', 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='rimchaabane@yahoo.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Ferchichi', 'Nabil', 'Endocrinologue', 'Monastir', 'Cabinet de démonstration, Monastir', 35.777, 10.8302, '98055761', 'nabilferchichi@gmail.com', 80 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='nabilferchichi@gmail.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Hamdi', 'Sonia', 'Ophtalmologue', 'Nabeul', 'Cabinet de démonstration, Nabeul', 36.4581, 10.7436, '52987168', 'soniahamdi@outlook.com', 90 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='soniahamdi@outlook.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Bouazizi', 'Walid', 'Orthopédiste', 'Bizerte', 'Cabinet de démonstration, Bizerte', 37.2784, 9.8739, '55684697', 'walidbouazizi@yahoo.com', 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='walidbouazizi@yahoo.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Sassi', 'Mouna', 'ORL', 'Kairouan', 'Cabinet de démonstration, Kairouan', 35.6781, 10.0983, '27809320', 'mounasassi@gmail.com', 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='mounasassi@gmail.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Ayadi', 'Leila', 'Gynécologue', 'Gabès', 'Cabinet de démonstration, Gabès', 33.8835, 10.1022, '27196727', 'leilaayadi@outlook.com', 80 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='leilaayadi@outlook.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Dridi', 'Fares', 'Obstétricien', 'Tunis', 'Cabinet de démonstration, Tunis', 36.8105, 10.1875, '22177848', 'faresdridi@yahoo.com', 90 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='faresdridi@yahoo.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Khelifi', 'Nadia', 'Psychiatre', 'Ariana', 'Cabinet de démonstration, Ariana', 36.8625, 10.1956, '52488766', 'nadiakhelifi@gmail.com', 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='nadiakhelifi@gmail.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Mejri', 'Youssef', 'Pédiatre', 'Ben Arous', 'Cabinet de démonstration, Ben Arous', 36.7551, 10.2209, '22440029', 'youssefmejri@outlook.com', 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='youssefmejri@outlook.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Baccouche', 'Emna', 'Pédopsychiatre', 'La Marsa', 'Cabinet de démonstration, La Marsa', 36.8822, 10.3287, '55875347', 'emnabaccouche@yahoo.com', 80 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='emnabaccouche@yahoo.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Zouari', 'Mehdi', 'Dentiste', 'Sousse', 'Cabinet de démonstration, Sousse', 35.8256, 10.643, '55876804', 'mehdizouari@gmail.com', 90 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='mehdizouari@gmail.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Karray', 'Yasmine', 'Orthodontiste', 'Sfax', 'Cabinet de démonstration, Sfax', 34.7426, 10.7603, '97717847', 'yasminekarray@outlook.com', 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='yasminekarray@outlook.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Ghorbel', 'Sami', 'Parodontiste', 'Monastir', 'Cabinet de démonstration, Monastir', 35.781, 10.8282, '24671475', 'samighorbel@yahoo.com', 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='samighorbel@yahoo.com');
INSERT INTO medecins (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, tarif) SELECT 'Mabrouk', 'Hela', 'Radiologue', 'Nabeul', 'Cabinet de démonstration, Nabeul', 36.4561, 10.7416, '29362701', 'helamabrouk@gmail.com', 80 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM medecins WHERE email='helamabrouk@gmail.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Amri', 'Sarra', 'Infirmier', 'Soins infirmiers à domicile', 'Tunis', 'Intervention à domicile, Tunis', 36.8035, 10.1785, '00000020', 'sarra.amri@example.com', 35 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='sarra.amri@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Nasri', 'Bilel', 'Infirmier', 'Injections et pansements à domicile', 'Ariana', 'Intervention à domicile, Ariana', 36.8595, 10.1926, '00000021', 'bilel.nasri@example.com', 40 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='bilel.nasri@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Rekik', 'Olfa', 'Infirmier', 'Soins post-opératoires', 'Ben Arous', 'Intervention à domicile, Ben Arous', 36.7501, 10.2159, '00000022', 'olfa.rekik@example.com', 45 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='olfa.rekik@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Toumi', 'Anis', 'Infirmier', 'Suivi des patients âgés', 'La Marsa', 'Intervention à domicile, La Marsa', 36.8752, 10.3217, '00000023', 'anis.toumi@example.com', 35 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='anis.toumi@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Selmi', 'Hajer', 'Aide-soignant', 'Assistance à domicile', 'Ariana', 'Intervention à domicile, Ariana', 36.8595, 10.1926, '00000024', 'hajer.selmi@example.com', 40 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='hajer.selmi@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Guesmi', 'Riadh', 'Aide-soignant', 'Assistance à domicile — personnes âgées', 'Sousse', 'Intervention à domicile, Sousse', 35.8226, 10.634, '00000025', 'riadh.guesmi@example.com', 45 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='riadh.guesmi@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Ouni', 'Manel', 'Aide-soignant', 'Assistance à domicile — handicap', 'Nabeul', 'Intervention à domicile, Nabeul', 36.4531, 10.7346, '00000026', 'manel.ouni@example.com', 35 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='manel.ouni@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Jebali', 'Slim', 'Aide-soignant', 'Garde de nuit à domicile', 'Gabès', 'Intervention à domicile, Gabès', 33.8785, 10.0952, '00000027', 'slim.jebali@example.com', 40 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='slim.jebali@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Ktari', 'Asma', 'Sage-femme', 'Suivi de grossesse à domicile', 'Ben Arous', 'Intervention à domicile, Ben Arous', 36.7501, 10.2159, '00000028', 'asma.ktari@example.com', 45 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='asma.ktari@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Zarrouk', 'Maha', 'Psychologue', 'Soutien psychologique', 'Sfax', 'Intervention à domicile, Sfax', 34.7376, 10.7573, '00000029', 'maha.zarrouk@example.com', 35 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='maha.zarrouk@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Belhaj', 'Tarek', 'Nutritionniste', 'Conseil en nutrition', 'Bizerte', 'Intervention à domicile, Bizerte', 37.2714, 9.8709, '00000030', 'tarek.belhaj@example.com', 50 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='tarek.belhaj@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Ferjani', 'Amel', 'Nutritionniste', 'Conseil en nutrition', 'Tunis', 'Intervention à domicile, Tunis', 36.8065, 10.1815, '00000031', 'amel.ferjani@example.com', 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='amel.ferjani@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif) SELECT 'Khemiri', 'Yassine', 'Nutritionniste', 'Conseil en nutrition', 'Sousse', 'Intervention à domicile, Sousse', 35.8256, 10.637, '00000032', 'yassine.khemiri@example.com', 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='yassine.khemiri@example.com');
UPDATE roles_medicaux SET tarif=50 WHERE email='tarek.belhaj@example.com' AND tarif=40;
UPDATE roles_medicaux SET tarif=70 WHERE email='amel.ferjani@example.com' AND tarif=40;
UPDATE roles_medicaux SET tarif=60 WHERE email='yassine.khemiri@example.com' AND tarif=40;
-- Photos des praticiens de démonstration
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-31.jpg' WHERE email='amel.ferjani@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-32.jpg' WHERE email='yassine.khemiri@example.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-01.jpg' WHERE email='aminetrabelsi@gmail.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-02.jpg' WHERE email='salmagharbi@outlook.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-03.jpg' WHERE email='karimbensalah@yahoo.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-04.jpg' WHERE email='inesjlassi@gmail.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-05.jpg' WHERE email='hatemmansouri@outlook.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-06.jpg' WHERE email='rimchaabane@yahoo.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-07.jpg' WHERE email='nabilferchichi@gmail.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-08.jpg' WHERE email='soniahamdi@outlook.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-09.jpg' WHERE email='walidbouazizi@yahoo.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-10.jpg' WHERE email='mounasassi@gmail.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-11.jpg' WHERE email='leilaayadi@outlook.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-12.jpg' WHERE email='faresdridi@yahoo.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-13.jpg' WHERE email='nadiakhelifi@gmail.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-14.jpg' WHERE email='youssefmejri@outlook.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-15.jpg' WHERE email='emnabaccouche@yahoo.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-16.jpg' WHERE email='mehdizouari@gmail.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-17.jpg' WHERE email='yasminekarray@outlook.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-18.jpg' WHERE email='samighorbel@yahoo.com' AND (photo IS NULL OR photo='');
UPDATE medecins SET photo='Views/assets/img/praticiens/praticien-19.jpg' WHERE email='helamabrouk@gmail.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-20.jpg' WHERE email='sarra.amri@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-21.jpg' WHERE email='bilel.nasri@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-22.jpg' WHERE email='olfa.rekik@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-23.jpg' WHERE email='anis.toumi@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-24.jpg' WHERE email='hajer.selmi@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-25.jpg' WHERE email='riadh.guesmi@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-26.jpg' WHERE email='manel.ouni@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-27.jpg' WHERE email='slim.jebali@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-28.jpg' WHERE email='asma.ktari@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-29.jpg' WHERE email='maha.zarrouk@example.com' AND (photo IS NULL OR photo='');
UPDATE roles_medicaux SET photo='Views/assets/img/praticiens/praticien-30.jpg' WHERE email='tarek.belhaj@example.com' AND (photo IS NULL OR photo='');


-- ==================== Marketplace ====================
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



SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Legacy migration
-- ----------------------------------------------------------------------------
-- The first version of the module stored one product per order (`id_prod`,
-- `id_client`). The new model needs multi-line orders, so the legacy table is
-- replaced. Only the legacy shape is dropped: a table that already has the new
-- `numero` column is left untouched.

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

-- Livraison (avec position sur la carte) et mode de paiement choisis à la commande.
ALTER TABLE commande
    ADD COLUMN IF NOT EXISTS mode_livraison ENUM('livraison','retrait') NULL,
    ADD COLUMN IF NOT EXISTS adresse_livraison VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS latitude DECIMAL(9,6) NULL,
    ADD COLUMN IF NOT EXISTS longitude DECIMAL(9,6) NULL,
    ADD COLUMN IF NOT EXISTS mode_paiement ENUM('especes','carte') NULL,
    ADD COLUMN IF NOT EXISTS type_paiement VARCHAR(30) NULL,
    ADD COLUMN IF NOT EXISTS paiement_reference VARCHAR(40) NULL;

-- Publications de vente proposées par les utilisateurs, publiées après confirmation d'un administrateur.
CREATE TABLE IF NOT EXISTS annonce (
    id_annonce INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nom VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    prix DECIMAL(10,3) NOT NULL,
    stock INT NOT NULL DEFAULT 1,
    categorie VARCHAR(255) NOT NULL,
    image VARCHAR(255) NOT NULL,
    telephone VARCHAR(30) NOT NULL,
    statut ENUM('en_attente','publiee','refusee') NOT NULL DEFAULT 'en_attente',
    id_prod INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_annonce_statut (statut, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catalogue de démonstration de la Marketplace
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Fauteuil roulant pliable', 'Fauteuil roulant en acier, assise 46 cm, repose-pieds amovibles. Pliable pour le transport.', 450.000, 8, 'Matériel médical', 'Views/assets/img/catalogue/fauteuil.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Fauteuil roulant pliable');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Lit médicalisé électrique', 'Lit médicalisé à hauteur et dossier réglables par télécommande, avec barrières latérales.', 1850.000, 3, 'Matériel médical', 'Views/assets/img/catalogue/lit.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Lit médicalisé électrique');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Concentrateur d''oxygène 5 L', 'Concentrateur d''oxygène à domicile, débit 1 à 5 L/min. À utiliser sur prescription médicale.', 2400.000, 2, 'Matériel médical', 'Views/assets/img/catalogue/oxygene.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Concentrateur d''oxygène 5 L');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Déambulateur réglable', 'Cadre de marche en aluminium, hauteur réglable, poignées antidérapantes.', 120.000, 15, 'Matériel médical', 'Views/assets/img/catalogue/deambulateur.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Déambulateur réglable');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Paire de béquilles', 'Béquilles en aluminium réglables, embouts antidérapants.', 45.000, 30, 'Matériel médical', 'Views/assets/img/catalogue/bequilles.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Paire de béquilles');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Canne de marche réglable', 'Canne légère à hauteur réglable avec poignée ergonomique.', 28.000, 40, 'Matériel médical', 'Views/assets/img/catalogue/canne.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Canne de marche réglable');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Tensiomètre électronique au bras', 'Mesure automatique de la tension et du pouls, mémoire de 90 mesures.', 95.000, 25, 'Diagnostic & Mesure', 'Views/assets/img/catalogue/tensiometre.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Tensiomètre électronique au bras');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Lecteur de glycémie', 'Lecteur de glycémie avec 25 bandelettes et autopiqueur.', 65.000, 35, 'Diagnostic & Mesure', 'Views/assets/img/catalogue/glucometre.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Lecteur de glycémie');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Thermomètre digital', 'Lecture rapide, embout souple, signal sonore.', 15.000, 80, 'Diagnostic & Mesure', 'Views/assets/img/catalogue/thermometre.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Thermomètre digital');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Oxymètre de pouls', 'Mesure la saturation en oxygène et le rythme cardiaque au doigt.', 55.000, 40, 'Diagnostic & Mesure', 'Views/assets/img/catalogue/oxymetre.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Oxymètre de pouls');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Stéthoscope double pavillon', 'Stéthoscope adulte et enfant à double pavillon.', 75.000, 20, 'Diagnostic & Mesure', 'Views/assets/img/catalogue/stethoscope.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Stéthoscope double pavillon');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Pèse-personne électronique', 'Balance numérique jusqu''à 180 kg, précision 100 g.', 60.000, 22, 'Diagnostic & Mesure', 'Views/assets/img/catalogue/balance.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Pèse-personne électronique');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Genouillère de maintien', 'Genouillère élastique avec maintien de la rotule. Tailles M à XL.', 35.000, 45, 'Orthopédie & Rééducation', 'Views/assets/img/catalogue/genouillere.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Genouillère de maintien');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Ceinture lombaire', 'Ceinture de soutien du bas du dos, fermeture réglable.', 58.000, 30, 'Orthopédie & Rééducation', 'Views/assets/img/catalogue/ceinture.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Ceinture lombaire');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Attelle de poignet', 'Attelle avec renfort amovible pour immobiliser le poignet.', 32.000, 28, 'Orthopédie & Rééducation', 'Views/assets/img/catalogue/attelle.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Attelle de poignet');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Coussin anti-escarres', 'Coussin ergonomique qui répartit les points de pression en position assise.', 85.000, 12, 'Orthopédie & Rééducation', 'Views/assets/img/catalogue/coussin.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Coussin anti-escarres');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Masques chirurgicaux (boîte de 50)', 'Masques à 3 plis avec élastiques, usage unique.', 12.000, 200, 'Consommables & Hygiène', 'Views/assets/img/catalogue/masques.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Masques chirurgicaux (boîte de 50)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Gants en nitrile (boîte de 100)', 'Gants non poudrés, sans latex. Tailles S à L.', 24.000, 150, 'Consommables & Hygiène', 'Views/assets/img/catalogue/gants.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Gants en nitrile (boîte de 100)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Gel hydroalcoolique 500 ml', 'Gel désinfectant pour les mains avec flacon pompe.', 9.500, 180, 'Consommables & Hygiène', 'Views/assets/img/catalogue/gel.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Gel hydroalcoolique 500 ml');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Solution antiseptique 125 ml', 'Antiseptique pour le nettoyage des petites plaies. Usage externe.', 7.800, 120, 'Consommables & Hygiène', 'Views/assets/img/catalogue/betadine.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Solution antiseptique 125 ml');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Compresses stériles (boîte de 50)', 'Compresses de gaze stériles 10 x 10 cm.', 8.500, 160, 'Consommables & Hygiène', 'Views/assets/img/catalogue/compresses.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Compresses stériles (boîte de 50)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Seringues stériles 5 ml (lot de 20)', 'Seringues à usage unique avec aiguille, sous emballage individuel.', 11.000, 100, 'Consommables & Hygiène', 'Views/assets/img/catalogue/seringues.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Seringues stériles 5 ml (lot de 20)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Trousse de premiers secours', 'Trousse complète de 60 pièces pour la maison ou la voiture.', 42.000, 35, 'Premiers secours', 'Views/assets/img/catalogue/trousse.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Trousse de premiers secours');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Pansements assortis (boîte de 100)', 'Pansements de différentes tailles, résistants à l’eau.', 10.000, 140, 'Premiers secours', 'Views/assets/img/catalogue/pansements.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Pansements assortis (boîte de 100)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Bandes extensibles (lot de 6)', 'Bandes de maintien élastiques, 10 cm x 4 m.', 14.000, 90, 'Premiers secours', 'Views/assets/img/catalogue/bande.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Bandes extensibles (lot de 6)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Poche chaud / froid réutilisable', 'Poche de gel pour soulager chocs et douleurs, à froid ou à chaud.', 13.500, 75, 'Premiers secours', 'Views/assets/img/catalogue/froid.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Poche chaud / froid réutilisable');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Ciseaux médicaux', 'Ciseaux à bouts ronds pour couper bandes et vêtements.', 9.000, 60, 'Premiers secours', 'Views/assets/img/catalogue/ciseaux.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Ciseaux médicaux');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Lait infantile 1er âge 400 g', 'Lait en poudre pour nourrissons de 0 à 6 mois. Demandez conseil à votre pédiatre.', 26.000, 50, 'Produits bébé', 'Views/assets/img/catalogue/lait.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Lait infantile 1er âge 400 g');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Biberon anti-colique 260 ml', 'Biberon sans BPA avec tétine souple anti-colique.', 18.000, 70, 'Produits bébé', 'Views/assets/img/catalogue/biberon.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Biberon anti-colique 260 ml');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Couches bébé taille 3 (x60)', 'Couches absorbantes pour bébés de 6 à 10 kg.', 32.000, 90, 'Produits bébé', 'Views/assets/img/catalogue/couches.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Couches bébé taille 3 (x60)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Mouche-bébé nasal', 'Aspirateur nasal doux avec embouts lavables.', 12.000, 65, 'Produits bébé', 'Views/assets/img/catalogue/mouchebebe.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Mouche-bébé nasal');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Vitamine C + Zinc (60 comprimés)', 'Complément alimentaire. Ne remplace pas une alimentation variée.', 19.000, 110, 'Bien-être & Nutrition', 'Views/assets/img/catalogue/vitamines.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Vitamine C + Zinc (60 comprimés)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Oméga 3 (90 capsules)', 'Complément alimentaire à base d’huile de poisson.', 34.000, 55, 'Bien-être & Nutrition', 'Views/assets/img/catalogue/omega.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Oméga 3 (90 capsules)');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Complément protéiné 400 g', 'Poudre hyperprotéinée pour les besoins nutritionnels accrus, sur avis médical.', 48.000, 25, 'Bien-être & Nutrition', 'Views/assets/img/catalogue/proteine.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Complément protéiné 400 g');
INSERT INTO produit (nom_prod, description, prix, stock, categorie, image) SELECT 'Pilulier hebdomadaire', 'Pilulier 7 jours pour organiser la prise des traitements.', 8.000, 130, 'Bien-être & Nutrition', 'Views/assets/img/catalogue/pilulier.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom_prod='Pilulier hebdomadaire');

-- Santé mentale : bilan rédigé par le site quand aucune clé d'IA n'est configurée.
ALTER TABLE BILAN MODIFY origine ENUM('IA','ADMIN','AUTO') NOT NULL DEFAULT 'ADMIN';

-- Santé mentale : demandes de rendez-vous avec un psychologue / psychiatre.
CREATE TABLE IF NOT EXISTS SANTE_MENTALE_RDV (
    consultation_id INT UNSIGNED NOT NULL PRIMARY KEY,
    idbilan INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Santé mentale : psychologues supplémentaires (profils de démonstration).
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif, photo) SELECT 'Trabelsi', 'Ines', 'Psychologue', 'Soutien psychologique', 'Tunis', 'Intervention à domicile, Tunis', 36.8065, 10.1815, '00000033', 'ines.trabelsi@example.com', 45, 'Views/assets/img/praticiens/praticien-33.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='ines.trabelsi@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif, photo) SELECT 'Gharbi', 'Karim', 'Psychologue', 'Soutien psychologique', 'Sousse', 'Intervention à domicile, Sousse', 35.8256, 10.637, '00000034', 'karim.gharbi@example.com', 55, 'Views/assets/img/praticiens/praticien-34.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='karim.gharbi@example.com');
INSERT INTO roles_medicaux (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, tarif, photo) SELECT 'Mansour', 'Salma', 'Psychologue', 'Soutien psychologique', 'Bizerte', 'Intervention à domicile, Bizerte', 37.2714, 9.8709, '00000035', 'salma.mansour@example.com', 65, 'Views/assets/img/praticiens/praticien-35.jpg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles_medicaux WHERE email='salma.mansour@example.com');

-- Dernière visite de la page Notifications de chaque utilisateur.
CREATE TABLE IF NOT EXISTS `gestion_utilisateurs`.`notification_vue` (`user_id` INT NOT NULL PRIMARY KEY, `vu_at` DATETIME NOT NULL);
