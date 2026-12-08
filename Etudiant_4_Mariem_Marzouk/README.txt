MODULE ATTRIBUÉ - 4/6 : Base de données, connexion PDO et modèle User
Projet : Template Projet Web (clinique MEDLINK) - PHP MVC, sans framework
Nom de l'étudiant : Mariem Marzouk

1. PÉRIMÈTRE
La couche données : configuration, connexion MySQL avec PDO, structure de la base et
classe modèle représentant un utilisateur.

2. FICHIERS DE CE DOSSIER
- config.php         : démarrage SÉCURISÉ de la session, en-têtes de sécurité HTTP, calcul
                       automatique de BASE_URL (le dossier contient des espaces), classe Config
                       avec la connexion PDO et l'installation automatique de la base.
- database.sql       : script à importer dans phpMyAdmin (base + table + compte admin).
- models/User.php    : classe User (entité).

3. CE QUE FAIT LE CODE (à pouvoir expliquer)
Sécurité des sessions (config.php)
- Cookie de session nommé MEDLINKSESSID : HttpOnly (illisible par JavaScript), SameSite=Lax
  (limite l'envoi depuis d'autres sites), Secure automatiquement si le site est en HTTPS,
  supprimé à la fermeture du navigateur.
- Mode strict (session.use_strict_mode) et cookies uniquement (use_only_cookies) : un
  identifiant de session inventé par un attaquant est refusé, jamais d'identifiant dans l'URL.
- Expiration automatique après 30 minutes d'inactivité (constante SESSION_TIMEOUT) : la session
  est détruite et l'utilisateur voit « Votre session a expiré par inactivité ».
- En-têtes HTTP : X-Frame-Options (anti-clickjacking), X-Content-Type-Options: nosniff,
  Referrer-Policy.
Base de données
- Connexion PDO avec gestion des exceptions (try/catch) et mode d'erreur ERRMODE_EXCEPTION ;
  requêtes préparées dans le contrôleur (protection contre l'injection SQL).
- Base : medlink_rendezvous (commune avec le module Rendez-vous, dossier rendezvous/). Si elle n'existe pas (erreur 1049), Config la crée ; la table
  `users` est créée si elle est absente (CREATE TABLE IF NOT EXISTS).
- Table users : id (clé primaire, auto-incrément), first_name, last_name, email (unique),
  age, phone (facultatif), password, type (ENUM 'normal' / 'admin', défaut 'normal'),
  photo (nom du fichier de la photo de profil, facultatif), created_at.
- MIGRATION AUTOMATIQUE : si la table existe déjà sans les colonnes phone / photo (ancienne base),
  config.php les ajoute tout seul avec ALTER TABLE (après un SHOW COLUMNS).
- Un compte administrateur par défaut est inséré uniquement si la table est vide
  (admin@gmail.com / admin) ; il sert à entrer la première fois dans le Back Office.
- Attention : le script database.sql, lui, utilise ON DUPLICATE KEY UPDATE : s'il est importé
  alors que admin@gmail.com existe déjà, il remet ce compte à « mot de passe = admin, type = admin ».
- Les mots de passe sont stockés tels que saisis et comparés directement à la connexion
  (choix du groupe pour ce projet).
- models/User.php : attributs privés, constructeur, getters / setters (y compris phone et photo),
  constantes TYPE_NORMAL et TYPE_ADMIN, méthode isAdmin() (même style que les modèles du cours).

4. DÉPENDANCES / ORDRE D'INTÉGRATION
- Utilisé par : tous les autres modules (BASE_URL, session, connexion).
- À fusionner tôt ; Khadija Arfa s'appuie directement sur Config et User.

5. POINTS À MAÎTRISER POUR LA VALIDATION
- Rôle de PDO et des requêtes préparées.
- Pourquoi l'e-mail est UNIQUE et le type est un ENUM.
- Comment le modèle (User) est séparé du contrôleur.
- Pourquoi phone et photo acceptent NULL, et comment la migration automatique évite de
  recréer la base.
- Conséquence du stockage des mots de passe en clair, et comment revenir au hachage
  (password_hash / password_verify) si le professeur l'exige.

------------------------------------------------------------
SUIVI GIT / GITHUB (à remplir par l'étudiant au fur et à mesure)
------------------------------------------------------------
Branche proposée : feature/database-model
Les commits doivent être faits par l'étudiant lui-même, avec son compte GitHub,
afin que sa contribution soit visible dans l'historique du repository.
Exemples de messages de commit : "Ajout de config.php et connexion PDO", "Création de la table users (phone, photo) et du modèle User"
Tâche à suivre dans le GitHub Project Board : "Base de données et modèle"
