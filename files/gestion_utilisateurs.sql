-- =====================================================================
-- MEDLINK : script UNIQUE de la base gestion_utilisateurs (à importer dans phpMyAdmin)
-- Regroupe les deux anciens scripts :
--   * database.sql  (projet Utilisateurs) : table users + compte administrateur
--   * module-nutrition/nutrition.sql (module Nutrition) : états de santé, conseils, repas, journal, bilans
-- Fait pour une installation neuve, mais peut être rejoué : tables en CREATE TABLE IF NOT EXISTS, données
-- ajoutées sans doublon, une base d'une ancienne version est mise à niveau, les comptes ne sont jamais touchés.
-- À savoir : sur une base déjà utilisée, les conseils d'exemple supprimés depuis le Back Office sont rajoutés.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS `gestion_utilisateurs` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gestion_utilisateurs`;

-- =====================================================================
-- Utilisateurs (projet Utilisateurs)
-- NB : config.php crée aussi cette table et le compte admin automatiquement au premier chargement du site.
-- Les tables Nutrition renvoient à users.id par des clés étrangères : users doit donc être créée en premier.
-- =====================================================================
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
-- Table `users` créée par une ancienne version (sans phone / photo) : les colonnes sont ajoutées
-- automatiquement (sans effet si elles existent déjà ; config.php le fait aussi au premier chargement).
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `age`;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `photo` VARCHAR(255) NULL DEFAULT NULL AFTER `type`;

-- Compte administrateur par défaut : admin@gmail.com / admin  (à changer via le Back Office)
-- Les mots de passe sont stockés en clair (tels que saisis) et comparés tels quels à la connexion.
-- Comme config.php, il n'est créé que si la table `users` est vide : sur une base déjà utilisée, aucun compte
-- n'est ajouté ni modifié (on ne recrée jamais un admin au mot de passe « admin » supprimé volontairement).
INSERT INTO `users` (first_name, last_name, email, age, password, type)
SELECT 'Admin', 'MEDLINK', 'admin@gmail.com', 30, 'admin', 'admin'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `users`);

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

-- États de santé de départ (sans doublon, même si le script est rejoué sur une base dont la table n'a pas de clé unique).
INSERT INTO etat_sante (type_maladie)
SELECT v.n FROM (SELECT 'Healthy' n UNION ALL SELECT 'Diabète' UNION ALL SELECT 'Hypertension' UNION ALL SELECT 'Anémie'
                 UNION ALL SELECT 'Cholestérol élevé' UNION ALL SELECT 'Troubles digestifs') v
WHERE NOT EXISTS (SELECT 1 FROM etat_sante e WHERE e.type_maladie = v.n);

INSERT INTO conseil (type_maladie, nom_conseil, conseil, precaution)
SELECT e.type_maladie, 'Repères alimentaires généraux',
       'Privilégier une alimentation variée et équilibrée, adaptée aux besoins individuels.',
       'Ces informations sont générales et ne remplacent pas un avis médical.'
FROM etat_sante e WHERE e.type_maladie='Healthy'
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
FROM etat_sante WHERE type_maladie = 'Healthy' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Pois chiches cuits', '150 g', 'chickpea', 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomate', '1', 'tomato', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Avocat', '½', 'avocado', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Concombre', '½', 'cucumber', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Carotte', '1', 'carrot', 5 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron (jus)', '½', 'lemon', 6 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Basilic', 'quelques feuilles', NULL, 7 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Huile d''olive', '1 c. à soupe', NULL, 8 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bowl arc-en-ciel aux pois chiches' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;

INSERT IGNORE INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
SELECT id_etat_sante, 'Bol d''œufs, légumes verts et concombre', 'Un repas complet et léger : œufs, légumes frais et un trait de citron.', NULL, 15, 1, 'https://images.unsplash.com/photo-1490645935967-10de6ba17061?auto=format&fit=crop&w=800&q=80',
       'Cuire les œufs 9 minutes dans l''eau bouillante, les rafraîchir puis les écaler.
Laver les épinards, puis trancher le concombre et la tomate.
Dresser les légumes dans un bol et ajouter les œufs coupés en deux.
Arroser de citron et poivrer.'
FROM etat_sante WHERE type_maladie = 'Healthy' ORDER BY id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Œufs', '2', NULL, 1 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Épinards frais', '1 poignée', 'spinach', 2 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Concombre', '½', 'cucumber', 3 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Tomate', '1', 'tomato', 4 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Citron (jus)', '¼', 'lemon', 5 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;
INSERT IGNORE INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) SELECT r.id_recette, 'Poivre', '1 pincée', NULL, 6 FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.titre = 'Bol d''œufs, légumes verts et concombre' AND e.type_maladie = 'Healthy' ORDER BY e.id_etat_sante LIMIT 1;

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
