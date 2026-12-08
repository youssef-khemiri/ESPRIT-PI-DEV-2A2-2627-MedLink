MODULE ATTRIBUÉ - 3/6 : Back Office (tableau de bord et administration des utilisateurs)
Projet : Template Projet Web (clinique MEDLINK) - PHP MVC, sans framework
Nom de l'étudiant : Mariem Chiboub

1. PÉRIMÈTRE
Interfaces d'administration : tableau de bord (indicateurs et graphiques), liste des utilisateurs
et formulaire d'ajout / modification. Le CRUD des utilisateurs se fait uniquement ici, réservé
aux administrateurs.

2. FICHIERS DE CE DOSSIER
- views/BackOffice/_header.php   : gabarit commun (barre supérieure, menu latéral, début du <main>).
- views/BackOffice/_footer.php   : gabarit commun (fin de page, chargement de app.js).
- views/BackOffice/index.php     : tableau de bord + liste des utilisateurs (Consultation) +
                                   boutons Modifier / Supprimer / Ajouter.
- views/BackOffice/user-form.php : formulaire d'ajout et de modification.
- views/assets/backoffice.css    : feuille de style du Back Office (barre supérieure, menu latéral,
                                   tuiles d'indicateurs, tableau, boutons, alertes, responsive).

3. CE QUE FAIT LE CODE (à pouvoir expliquer)
- Chaque page commence par requireAdmin() : un visiteur est renvoyé vers la connexion,
  un utilisateur « normal » est renvoyé vers le Front Office.
- Barre supérieure : logo, liens « Voir le site » et « Mon profil », nom de l'administrateur,
  bouton « Déconnexion » (formulaire POST avec jeton CSRF). Menu latéral : Dashboard,
  Ajouter un compte, Mon profil, Voir le site (le lien actif est repéré avec $currentScript).
- Tableau de bord (index.php) : 4 tuiles d'indicateurs (total, administrateurs, utilisateurs normaux,
  inscrits ce mois-ci) calculées en PHP à partir de la liste des utilisateurs, et 2 graphiques
  Chart.js : « Inscriptions par mois » (barres) et « Répartition par tranche d'âge » (anneau). Les
  données sont passées au JavaScript avec json_encode().
- Liste : tableau (ID, nom, e-mail, âge, type avec badge, date d'inscription, actions), messages
  de succès / d'erreur.
- Suppression : formulaire POST avec confirmation JavaScript et jeton CSRF ; le bouton
  n'est pas proposé pour son propre compte.
- Formulaire : le même fichier sert à l'ajout et à la modification (mode modification si
  ?id= est présent). Le type d'utilisateur (normal / admin) se choisit ici : c'est le seul
  endroit où un administrateur peut être créé ou un utilisateur promu administrateur.
  Le mot de passe est facultatif en modification (vide = inchangé).
  Un administrateur ne peut pas modifier son propre rôle (liste verrouillée).
- Validation JavaScript des champs (réutilise app.js de Youssef Khmiri) ; les valeurs saisies sont
  réaffichées en cas d'erreur serveur.
- Les graphiques utilisent la bibliothèque Chart.js chargée depuis un CDN : une connexion Internet
  est nécessaire pour les voir.

4. DÉPENDANCES / ORDRE D'INTÉGRATION
- Dépend de : app.js (Youssef Khmiri), UserController (Khadija Arfa) pour la liste, requireAdmin()
  et les actions admin-create / admin-update / admin-delete, config.php (Mariem Marzouk) pour BASE_URL,
  et le logo medlink-logo.png (Tasnim Debbiche).
- À fusionner après Tasnim Debbiche et Youssef Khmiri.

5. POINTS À MAÎTRISER POUR LA VALIDATION
- Opérations CRUD et leur emplacement dans l'architecture MVC (vue -> contrôleur -> modèle/BD).
- Contrôle d'accès par rôle côté serveur.
- Pourquoi la suppression passe par POST et un jeton CSRF.
- Comment les chiffres des graphiques sont calculés (tableaux PHP) puis transmis à Chart.js.

------------------------------------------------------------
SUIVI GIT / GITHUB (à remplir par l'étudiant au fur et à mesure)
------------------------------------------------------------
Branche proposée : feature/back-office
Les commits doivent être faits par l'étudiant lui-même, avec son compte GitHub,
afin que sa contribution soit visible dans l'historique du repository.
Exemples de messages de commit : "Ajout de la liste des utilisateurs (Back Office)", "Tableau de bord : indicateurs et graphiques", "Formulaire ajout/modification utilisateur"
Tâche à suivre dans le GitHub Project Board : "Back Office administrateurs"
