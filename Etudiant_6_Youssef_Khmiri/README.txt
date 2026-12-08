MODULE ATTRIBUÉ - 6/6 : Validation des saisies (JavaScript) + intégration finale
Projet : Template Projet Web (clinique MEDLINK) - PHP MVC, sans framework
Nom de l'étudiant : Youssef Khmiri

1. PÉRIMÈTRE
a) Son module : le contrôle et la validation des saisies côté navigateur (JavaScript),
   exigés par le professeur pour tous les formulaires.
b) Son rôle final : après que les autres étudiants ont fusionné leur partie, c'est lui qui
   vérifie l'ensemble, lance les tests et pousse la version finale sur la branche principale,
   avec le README.md du repository.

2. FICHIERS DE CE DOSSIER
- views/assets/app.js : le script de validation des formulaires.
- index.php (racine)  : redirige http://localhost/Template%20Projet%20Web/ vers le Front Office.

3. CE QUE FAIT LE CODE DE app.js (à pouvoir expliquer)
- Les règles sont déclarées dans le HTML par l'attribut data-rule :
    required  : champ obligatoire
    email     : format d'adresse e-mail valide (expression régulière)
    age       : entier compris entre 1 et 120
    password  : le mot de passe n'est pas « nettoyé » (espaces conservés)
    optional  : un champ vide est accepté (ex. mot de passe lors d'une modification)
- Le message d'erreur s'affiche sous le champ concerné (classes has-error / field-error).
- Le champ est contrôlé quand on le quitte (blur), puis à chaque frappe une fois en erreur.
- À l'envoi, tous les champs sont contrôlés ; s'il y a une erreur, le formulaire n'est pas
  envoyé (preventDefault) et le premier champ fautif reçoit le focus.
- Les formulaires de la page de profil utilisent l'attribut data-validate ; l'attribut data-confirm
  affiche une boîte de confirmation avant une action irréversible (suppression du compte ou de la
  photo) ; data-autosubmit envoie le formulaire dès qu'un fichier est choisi.
- Le script est utilisé par la page de connexion / inscription et la page de profil (Yasmine Ben Miled)
  et par le formulaire du Back Office (Mariem Chiboub).
- Cette validation JavaScript est une aide pour l'utilisateur : la vraie protection est la
  validation PHP faite dans le contrôleur (Khadija Arfa), qui refait tous les contrôles.

4. INTÉGRATION FINALE : ORDRE CONSEILLÉ (une fusion / pull request par étape)
  a) Mariem Marzouk (étudiant 4) : config.php, database.sql, models/User.php
  b) Khadija Arfa (étudiant 5) : UserController.php, ChatController.php, dossier uploads
  c) Tasnim Debbiche (étudiant 2) : Front Office + frontoffice.css + chatbot (interface) + logo
  d) Youssef Khmiri (étudiant 6) : app.js (validation)
  e) Yasmine Ben Miled (étudiant 1) : connexion / inscription + profil + auth.css
  f) Mariem Chiboub (étudiant 3) : Back Office + backoffice.css
  g) Youssef Khmiri (étudiant 6) : index.php, vérification complète, tests, README.md, puis push de la
     version finale
La structure respecte l'étude de cas : config.php, models/, controllers/, views/ (assets,
FrontOffice, BackOffice).

5. INSTALLATION SUR LA MACHINE DE VALIDATION (XAMPP)
1) Copier le dossier « Template Projet Web » dans C:\xampp\htdocs.
2) Démarrer Apache et MySQL dans XAMPP.
3) Ouvrir http://localhost/Template%20Projet%20Web/ : la base gestion_utilisateurs et la
   table users sont créées automatiquement (ou importer database.sql dans phpMyAdmin).
4) Compte administrateur par défaut : admin@gmail.com / admin.
5) Facultatif : pour que le chatbot utilise l'API Gemini, définir la variable d'environnement
   GEMINI_API_KEY (sans clé, il répond avec les règles locales). Les graphiques du Back Office
   et les icônes demandent une connexion Internet (CDN).

6. SCÉNARIOS DE TEST (résultat attendu)
- Visiteur non connecté ouvre le Front Office, le profil ou le Back Office -> redirigé vers la connexion.
- Connexion avec un e-mail invalide ou un mot de passe vide -> message d'erreur, pas de connexion.
- Connexion avec un mauvais mot de passe -> « E-mail ou mot de passe incorrect ».
- Inscription valide -> compte créé avec le type « normal », retour à l'onglet Connexion.
- Inscription avec âge 0 ou 200, ou e-mail déjà utilisé -> refusée avec message.
- Inscription en tentant d'envoyer type=admin -> le compte est quand même « normal ».
- Utilisateur normal connecté -> arrive au Front Office ; l'URL du Back Office le renvoie au Front Office.
- Administrateur connecté -> arrive au Back Office ; voit les indicateurs et graphiques ; peut ajouter,
  modifier, supprimer.
- Administrateur change le type d'un utilisateur en « admin » -> pris en compte immédiatement.
- Administrateur essaie de se supprimer ou de se retirer le rôle admin -> refusé.
- Profil : modifier prénom / nom / âge / téléphone -> message de succès ; téléphone « abc » -> refusé.
- Profil : changer l'e-mail ou le mot de passe sans le mot de passe actuel -> refusé.
- Profil : envoyer un fichier .txt ou une image de plus de 2 Mo comme photo -> refusé ; envoyer un PNG
  valide -> la photo apparaît dans la barre latérale ; la supprimer -> l'initiale revient.
- Profil : un utilisateur normal supprime son compte avec le bon mot de passe -> retour à la connexion
  avec un message ; un administrateur ne peut pas supprimer son compte.
- Chatbot : écrire « comment faire un don ? » -> réponse pas à pas ; « bonjour » -> message d'accueil.
- Formulaire sans jeton CSRF -> refusé.
- Déconnexion puis retour arrière -> la page protégée n'est plus accessible.
- Ouvrir directement l'adresse ...UserController.php?action=logout -> ne déconnecte pas
  (la déconnexion exige un formulaire POST avec jeton CSRF).
- 5 mots de passe faux de suite -> « Trop de tentatives échouées », connexion bloquée 60 s,
  même avec le bon mot de passe.
- Inactivité : mettre SESSION_TIMEOUT à 10 dans config.php, attendre 11 secondes, recharger
  une page protégée -> retour à la connexion avec « Votre session a expiré ». (Remettre 1800.)
- Cookie de session (outils développeur > Application > Cookies) : MEDLINKSESSID avec
  HttpOnly activé et SameSite = Lax.

7. README.md DU REPOSITORY (à rédiger / compléter avant le push final)
Présentation du projet, fonctionnalités, installation et configuration (section 5),
instructions d'exécution, répartition des tâches par étudiant, respect de la nomenclature du
repository demandée par le professeur.

8. POINTS À MAÎTRISER POUR LA VALIDATION
- Rôle de la validation client (JavaScript) par rapport à la validation serveur (PHP).
- Fonctionnement de data-rule, data-validate, data-confirm et des messages d'erreur.
- Ordre de fusion des branches et résolution d'un éventuel conflit Git.

------------------------------------------------------------
SUIVI GIT / GITHUB (à remplir par l'étudiant au fur et à mesure)
------------------------------------------------------------
Branche proposée : feature/input-validation
Les commits doivent être faits par l'étudiant lui-même, avec son compte GitHub,
afin que sa contribution soit visible dans l'historique du repository.
Exemples de messages de commit : "Validation JavaScript des formulaires", "Fusion finale, tests et README.md du repository"
Tâche à suivre dans le GitHub Project Board : "Validation des saisies, intégration finale et README"
