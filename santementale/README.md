# APPLE – Module Santé mentale de MEDLINK

Module PHP 8+ / MySQL indépendant, organisé en architecture MVC avec un Front Office patient et un Back Office administrateur séparés.

## Accès local (XAMPP)
- **Front Office (patient)** : `http://localhost/ApplePsy/index.php?space=front`
- **Back Office (administration protégée)** : `http://localhost/ApplePsy/index.php?space=back`
  - Identifiant par défaut (environnement local) : `admin`
  - Mot de passe par défaut (environnement local) : `MedlinkAdmin2026!`
  - À modifier en production via les variables serveur ou `.env` (`APPLE_ADMIN_USER`, `APPLE_ADMIN_PASSWORD_HASH`).

## Installation depuis l'archive ZIP
1. Extraire le dossier `ApplePsy/` dans `C:/xampp/htdocs/` (vous devez obtenir `C:/xampp/htdocs/ApplePsy/index.php`).
2. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.
3. Dans `http://localhost/phpmyadmin` :
   - Pour une nouvelle installation : importer `ApplePsy.sql` (ou `sante_mentale.sql`).
   - Sur une base `sante_mentale` existante : exécuter `migration_apple.sql` afin de vérifier les colonnes `origine` et `fichier_pdf` de `BILAN`, ainsi que `DEMANDE_BILAN_IA` et `HISTORIQUE_BILAN`.
4. Activer l'IA (chatbot + génération de bilans IA) :
   - Soit via les variables d'environnement serveur Apache/Windows (`APPLE_AI_API_KEY`, `APPLE_AI_API_URL`, `APPLE_AI_MODEL`),
   - Soit en copiant `.env.example` vers `.env` dans `ApplePsy/` et en renseignant `APPLE_AI_API_KEY` (le fichier `.env` est bloqué côté HTTP par `.htaccess`).

Sans `APPLE_AI_API_KEY`, aucune donnée factice n'est simulée : l'interface indique explicitement que la clé serveur est requise.
