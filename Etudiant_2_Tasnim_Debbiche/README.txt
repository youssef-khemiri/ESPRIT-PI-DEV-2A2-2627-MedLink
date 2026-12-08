MODULE ATTRIBUÉ - 2/6 : Front Office (accueil), charte graphique et chatbot IA (interface)
Projet : Template Projet Web (clinique MEDLINK) - PHP MVC, sans framework
Nom de l'étudiant : Tasnim Debbiche

1. PÉRIMÈTRE
Page d'accueil du Front Office (espace patient), charte graphique du Front Office et widget
« Assistant IA » (partie visible : bouton, fenêtre de discussion, script). Aucune opération CRUD
dans le Front Office.

2. FICHIERS DE CE DOSSIER
- views/FrontOffice/index.php      : la page d'accueil (espace patient).
- views/FrontOffice/_chatbot.php   : fragment HTML du widget chatbot, inclus par index.php et profile.php.
- views/assets/frontoffice.css     : charte graphique du Front Office (bleu encre #141B2D, blanc perle
                                     #F4F1EA, corail #FF5A4E ; polices DM Sans et Manrope).
- views/assets/chatbot.css         : style du bouton flottant et de la fenêtre de discussion.
- views/assets/chatbot.js          : comportement du widget (ouvrir / fermer, envoi du message en AJAX).
- views/assets/medlink-logo.png    : logo.
- views/assets/style.css           : ancienne feuille de style (turquoise / corail). Elle n'est plus
                                     appelée par aucune page ; elle est conservée pour que le dépôt
                                     reste identique au template.

3. CE QUE FAIT LE CODE (à pouvoir expliquer)
Page d'accueil (index.php)
- Accès réservé aux utilisateurs connectés : la page appelle requireLogin() du contrôleur ;
  un visiteur non connecté est redirigé vers la page de connexion.
- Disposition : barre latérale gauche (logo, Accueil, 6 modules « À venir » : Nutrition, Marketplace,
  Dons, Santé mentale, Demande d'assistance, Rendez-vous, puis Mon profil) + zone principale.
- Le lien « Back Office » de la barre latérale n'apparaît que si le type de l'utilisateur est « admin ».
- En bas de la barre latérale : photo de profil (ou initiale du prénom), nom, et bouton
  « Déconnexion ».
- Le bouton « Déconnexion » est un petit formulaire POST protégé par un jeton CSRF (la page
  demande le jeton au contrôleur avec csrfToken()) : une simple adresse ne suffit pas à
  déconnecter l'utilisateur.
- Zone principale : titre, bandeau « Bonjour, <prénom> » avec boutons « Prendre rendez-vous » et
  « Mon profil », puis grille de cartes des 6 modules (tableau PHP $modules parcouru par foreach).
- Toutes les données affichées sont échappées (htmlspecialchars).
Chatbot (interface)
- _chatbot.php : bouton rond flottant (icône robot), fenêtre de discussion, champ de saisie ; l'adresse
  du serveur est donnée par l'attribut data-endpoint (controllers/ChatController.php).
- chatbot.js : ouvre / ferme la fenêtre ; à l'envoi, affiche le message de l'utilisateur, puis
  « Réflexion en cours... », appelle le serveur avec fetch() en JSON (POST) et affiche la réponse
  (ou le message d'erreur) ; message de secours si le serveur est injoignable.
- La logique serveur du chatbot (ChatController.php) est le module de Khadija Arfa.

4. DÉPENDANCES / ORDRE D'INTÉGRATION
- Dépend de : UserController (Khadija Arfa) pour requireLogin(), les URL et ChatController.php,
  config.php (Mariem Marzouk) pour BASE_URL.
- frontoffice.css, le logo et _chatbot.php sont aussi utilisés par profile.php (Yasmine Ben Miled) :
  à fusionner avant elle. Le Back Office (Mariem Chiboub) a maintenant sa propre feuille
  (backoffice.css) et ne dépend plus de ce module.

5. POINTS À MAÎTRISER POUR LA VALIDATION
- Comment l'accès à la page est protégé (session + redirection).
- Comment le lien Back Office est conditionné au type de l'utilisateur.
- Structure de la feuille de style (variables CSS, grilles, responsive).
- Comment fonctionne un appel fetch() (JSON, POST, réponse asynchrone) et pourquoi on utilise
  textContent (et non innerHTML) pour afficher les messages du chat.

------------------------------------------------------------
SUIVI GIT / GITHUB (à remplir par l'étudiant au fur et à mesure)
------------------------------------------------------------
Branche proposée : feature/front-office
Les commits doivent être faits par l'étudiant lui-même, avec son compte GitHub,
afin que sa contribution soit visible dans l'historique du repository.
Exemples de messages de commit : "Ajout de la page d'accueil du Front Office", "Charte graphique frontoffice.css", "Ajout du widget chatbot IA (interface)"
Tâche à suivre dans le GitHub Project Board : "Front Office utilisateurs et chatbot (interface)"
