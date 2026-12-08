MODULE ATTRIBUÉ - 5/6 : Contrôleurs : logique métier, CRUD, profil, rôles, sécurité et serveur du chatbot
Projet : Template Projet Web (clinique MEDLINK) - PHP MVC, sans framework
Nom de l'étudiant : Khadija Arfa

1. PÉRIMÈTRE
Toute la logique métier du module utilisateurs : authentification, inscription, profil
(informations, photo, suppression du compte), CRUD administrateur, gestion des rôles, contrôle
d'accès, sessions et sécurité. Plus la partie serveur du chatbot (ChatController).

2. FICHIERS DE CE DOSSIER
- controllers/UserController.php   : classe UserController.
- controllers/ChatController.php   : point d'entrée du chatbot (répond en JSON).
- views/assets/uploads/.htaccess   : protège le dossier des photos (aucun script exécutable, pas de listing).
- views/assets/uploads/.gitkeep    : fichier vide pour que Git conserve le dossier uploads/.
(Les photos envoyées par les utilisateurs ne doivent PAS être ajoutées à Git.)

3. CE QUE FAIT LE CODE (à pouvoir expliquer)
Authentification
- login() : valide l'e-mail et le mot de passe, vérifie les identifiants, régénère
  l'identifiant de session (session_regenerate_id), puis redirige : admin -> Back Office,
  utilisateur normal -> Front Office.
- register() : valide les champs (prénom, nom, e-mail, âge 1 à 120, mot de passe),
  vérifie que l'e-mail n'est pas déjà utilisé, et enregistre toujours le type « normal ».
- Anti force brute : après 5 échecs d'identifiants, la connexion est bloquée 60 secondes
  (compteur gardé en session).
- logout() : vide la session, supprime le cookie de session, détruit la session. La
  déconnexion n'est acceptée que par POST avec jeton CSRF.
- redirectIfLoggedIn() : une seule session par navigateur ; quelqu'un déjà connecté dans un
  autre onglet est renvoyé vers son espace au lieu d'ouvrir une deuxième session.
Profil (utilisateur connecté)
- profileUpdate() : modifie prénom, nom, e-mail, âge, téléphone (8 à 15 chiffres, « + » et espaces
  acceptés) et, si demandé, le mot de passe. Changer l'e-mail ou le mot de passe exige le mot de
  passe actuel.
- profilePhoto() : envoi ou suppression de la photo. Contrôles : 2 Mo maximum, vrai fichier image
  vérifié avec getimagesize() (JPG, PNG, WEBP ou GIF), enregistrement sous un nom aléatoire
  (u<id>_<12 caractères hexa>.<extension>) dans views/assets/uploads/, ancienne photo effacée.
- profileDelete() : suppression du compte après saisie du mot de passe ; un administrateur ne peut
  pas supprimer son propre compte.
CRUD (réservé aux administrateurs)
- Create : adminCreate(), Read : getAllUsers() / findById(), Update : adminUpdate(),
  Delete : adminDelete(). Toutes les requêtes SQL sont préparées (PDO).
Rôles et contrôle d'accès
- requireLogin() : exige un utilisateur connecté.
- requireAdmin() : exige un administrateur ; le type est relu en base à chaque requête, donc
  un changement de rôle s'applique immédiatement. Un utilisateur normal est renvoyé vers le
  Front Office.
- Règles : un administrateur ne peut pas supprimer son propre compte ni retirer son propre
  rôle d'administrateur (il reste donc toujours au moins un administrateur).
Sécurité et sessions
- Jeton CSRF vérifié sur tous les formulaires POST.
- Fichier plus gros que post_max_size : PHP vide $_POST, le contrôleur le détecte et affiche
  « fichier trop volumineux » au lieu de « session expirée ».
- Pas de cache sur les pages protégées (Cache-Control) pour éviter l'accès par le bouton
  « retour » après déconnexion.
- Messages « flash » stockés en session pour afficher succès et erreurs après redirection.
Validation des saisies (PHP)
- Contrôles serveur de tous les champs (obligatoires, format e-mail, âge, type autorisé,
  longueur maximale du mot de passe).
Routage (handleRequest)
- Le fichier peut être appelé directement par les formulaires (?action=...) ; il traite la
  requête POST et redirige. Actions : login, logout, register, profile-update, profile-photo,
  profile-delete, admin-create, admin-update, admin-delete.
ChatController.php (assistant IA)
- Réservé aux utilisateurs connectés (sinon erreur 401) ; accepte seulement POST (sinon 405) ;
  message vide -> erreur 400. Répond en JSON ({"reply": ...}).
- Si la variable d'environnement GEMINI_API_KEY est définie et que cURL est disponible, la question
  est envoyée à l'API Gemini (fonction callGemini, délai maximal 12 s).
- Sinon (ou si Gemini échoue), la fonction localMedlinkAssistant() répond avec des règles locales :
  elle repère des mots-clés (don, rendez-vous, nutrition, santé mentale, marketplace, assistance,
  profil, déconnexion...) avec des expressions régulières et renvoie un guide pas à pas.

4. LIMITES À CONNAÎTRE
- Les mots de passe sont stockés en clair (voir README de Mariem Marzouk) : choix du groupe ;
  password_hash / password_verify est la solution standard si le professeur l'exige.
- Le blocage anti force brute repose sur la session : il limite un utilisateur normal mais
  pas un attaquant qui supprime ses cookies (une table de tentatives en base serait plus solide).
- L'expiration de session et les options de cookie sont dans config.php (Mariem Marzouk).
- ChatController vérifie que l'utilisateur est connecté mais ne contrôle pas de jeton CSRF
  (il ne modifie aucune donnée). Sans clé Gemini, l'assistant ne fait que des réponses préécrites.
- Ne jamais écrire la clé GEMINI_API_KEY dans le code ni dans Git.

5. DÉPENDANCES / ORDRE D'INTÉGRATION
- Dépend de : config.php et models/User.php (Mariem Marzouk).
- Utilisé par : toutes les vues (Yasmine Ben Miled, Tasnim Debbiche et Mariem Chiboub) ; le widget de
  Tasnim Debbiche appelle ChatController. À fusionner juste après Mariem Marzouk.

6. POINTS À MAÎTRISER POUR LA VALIDATION
- Cycle d'une requête : formulaire -> contrôleur -> base -> redirection.
- Différence entre authentification et autorisation.
- Protection contre CSRF, injection SQL et fixation de session.
- Sécurité d'un envoi de fichier : taille, type réel, nom aléatoire, .htaccess sans exécution PHP.
- Fonctionnement du chatbot : réponse locale par mots-clés ou appel d'une API externe.

------------------------------------------------------------
SUIVI GIT / GITHUB (à remplir par l'étudiant au fur et à mesure)
------------------------------------------------------------
Branche proposée : feature/controller-crud-security
Les commits doivent être faits par l'étudiant lui-même, avec son compte GitHub,
afin que sa contribution soit visible dans l'historique du repository.
Exemples de messages de commit : "Authentification et inscription dans UserController", "CRUD administrateur et contrôle d'accès par rôle", "Profil : modification, photo et suppression du compte", "Ajout de ChatController (assistant IA)", "Sécurité : CSRF et régénération de session"
Tâche à suivre dans le GitHub Project Board : "Contrôleur, CRUD et sécurité"
