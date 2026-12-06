MODULE ATTRIBUÉ - 1/6 : Pages de connexion, de création de compte et page « Mon profil »
Projet : Template Projet Web (clinique MEDLINK) - PHP MVC, sans framework
Nom de l'étudiant : Yasmine Ben Miled

1. PÉRIMÈTRE
a) Interface d'authentification du Front Office : une seule page avec deux onglets
   (Connexion / Créer un compte), son style et la bascule entre les onglets.
b) Page « Mon profil » de l'utilisateur connecté : photo, informations personnelles,
   suppression du compte.

2. FICHIERS DE CE DOSSIER
- views/FrontOffice/login.php   : page connexion / inscription (HTML + PHP d'affichage).
- views/FrontOffice/profile.php : page « Mon profil » (3 formulaires : photo, informations, suppression).
- views/assets/auth.css         : feuille de style de la page de connexion (thème sombre bleu/violet :
                                  en-tête, carte blanche, onglets, boutons, alertes, responsive).
(Le petit script de bascule des onglets est écrit directement en bas de login.php.
 La page de profil utilise frontoffice.css, qui appartient à Tasnim Debbiche.)

3. CE QUE FAIT LE CODE (à pouvoir expliquer)
Page de connexion / inscription (login.php)
- Onglet « Connexion » : champs e-mail et mot de passe.
- Onglet « Créer un compte » : prénom, nom, e-mail, âge, mot de passe.
- Chaque formulaire envoie ses données par POST vers controllers/UserController.php
  (?action=login ou ?action=register) et contient un jeton CSRF caché.
- Les messages d'erreur renvoyés par le contrôleur s'affichent dans un encadré rouge ;
  le message de succès (compte créé, compte supprimé) s'affiche en vert.
- Si l'inscription échoue, les valeurs saisies (sauf le mot de passe) sont réaffichées.
- Si l'utilisateur est déjà connecté, la page le redirige : admin -> Back Office,
  utilisateur normal -> Front Office.
Page « Mon profil » (profile.php)
- Accès réservé aux utilisateurs connectés (requireLogin()) ; la barre latérale affiche le lien
  « Back Office » seulement pour un administrateur.
- Formulaire PHOTO (?action=profile-photo, enctype multipart/form-data) : envoyer une photo ou
  la supprimer. Si aucune photo, l'initiale du prénom est affichée dans un cercle.
- Formulaire INFORMATIONS (?action=profile-update) : prénom, nom, e-mail, âge, téléphone,
  nouveau mot de passe facultatif, mot de passe actuel (exigé pour changer l'e-mail ou le mot de passe).
- Formulaire SUPPRESSION DU COMPTE (?action=profile-delete) : mot de passe demandé + confirmation
  JavaScript (attribut data-confirm).
- Tous les formulaires contiennent le jeton CSRF ; les valeurs affichées sont échappées
  avec htmlspecialchars (protection contre le XSS).

4. VALIDATION DES SAISIES
- Chaque champ déclare ses règles avec l'attribut data-rule (required, email, age, password,
  optional) et prévoit sous lui un emplacement pour le message d'erreur.
- Le script qui applique ces règles (app.js) est le module de Youssef Khmiri.
- La validation est doublée côté serveur (PHP) dans le contrôleur (Khadija Arfa).

5. DÉPENDANCES / ORDRE D'INTÉGRATION
- Dépend de : le contrôleur (Khadija Arfa) pour traiter les formulaires, config.php
  (Mariem Marzouk) pour BASE_URL, app.js (Youssef Khmiri) pour la validation,
  frontoffice.css, le logo et _chatbot.php (Tasnim Debbiche) pour profile.php.
- À fusionner après Mariem Marzouk, Khadija Arfa, Tasnim Debbiche et Youssef Khmiri
  (c'est le point d'entrée du site).

6. POINTS À MAÎTRISER POUR LA VALIDATION
- Différence entre validation client (JS) et validation serveur (PHP), et comment les règles
  data-rule de la page sont lues par le script de validation.
- Rôle du jeton CSRF dans les formulaires.
- Pourquoi on échappe les données affichées.
- Pourquoi le formulaire de photo utilise enctype="multipart/form-data".

------------------------------------------------------------
SUIVI GIT / GITHUB (à remplir par l'étudiant au fur et à mesure)
------------------------------------------------------------
Branche proposée : feature/login-register-pages
Les commits doivent être faits par l'étudiant lui-même, avec son compte GitHub,
afin que sa contribution soit visible dans l'historique du repository.
Exemples de messages de commit : "Ajout de la page de connexion et inscription", "Ajout de la page Mon profil (photo, infos, suppression)"
Tâche à suivre dans le GitHub Project Board : "Pages connexion / création de compte / profil"
